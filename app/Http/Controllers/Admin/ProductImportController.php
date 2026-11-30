<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProductImport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * رفع المنتجات بالجملة (أدمن بس): قالب → رفع → مراجعة → حفظ.
 * نتيجة المراجعة بتتخزن ساعة في الكاش، ومفتاحها في الجلسة.
 */
class ProductImportController extends Controller
{
    private const SESSION = 'product_import';

    public function create(): View
    {
        return view('admin.products.import');
    }

    public function analyze(Request $request, ProductImport $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [], ['file' => __('import.file')]);

        $file = $request->file('file');

        try {
            $parsed = $import->parse($file->getRealPath(), $file->getClientOriginalExtension() ?: $file->extension());
        } catch (\Throwable $e) {
            Log::info('Product import parse failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['file' => __('import.err_file')]);
        }

        if ($parsed['too_many']) {
            return back()->withErrors(['file' => __('import.err_too_many', ['max' => ProductImport::MAX_ROWS])]);
        }
        if ($parsed['missing']) {
            return back()->withErrors(['file' => __('import.err_missing_cols', ['list' => collect($parsed['missing'])->map(fn ($k) => __('import.cols.'.$k))->implode('، ')])]);
        }
        if (! $parsed['rows']) {
            return back()->withErrors(['file' => __('import.err_empty')]);
        }

        $analysis = $import->analyze($parsed['rows']);
        $analysis['unknown'] = $parsed['unknown'];
        $analysis['file'] = Str::limit($file->getClientOriginalName(), 80);

        $key = 'product-import:'.$request->user()->id.':'.Str::random(20);
        Cache::put($key, $analysis, now()->addHour());
        session([self::SESSION => $key]);

        return redirect()->route('admin.products.import.preview');
    }

    public function preview(): View|RedirectResponse
    {
        $analysis = $this->analysis();
        if (! $analysis) {
            return redirect()->route('admin.products.import')->with('error', __('import.expired'));
        }

        return view('admin.products.import-preview', ['a' => $analysis]);
    }

    public function store(ProductImport $import): RedirectResponse
    {
        $analysis = $this->analysis();
        if (! $analysis) {
            return redirect()->route('admin.products.import')->with('error', __('import.expired'));
        }

        $result = $import->import($analysis);
        Cache::forget(session(self::SESSION));
        session()->forget(self::SESSION);

        return redirect()->route('admin.products.index')->with('success', __('import.done', $result));
    }

    public function template(ProductImport $import): BinaryFileResponse
    {
        return $this->download($import, false, 'hf-products-template.xlsx');
    }

    public function export(ProductImport $import): BinaryFileResponse
    {
        return $this->download($import, true, 'hf-products-'.now()->format('Y-m-d').'.xlsx');
    }

    private function download(ProductImport $import, bool $withProducts, string $name): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'hfx').'.xlsx';
        $import->writeXlsx($path, $withProducts);

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function analysis(): ?array
    {
        $key = session(self::SESSION);

        return $key ? Cache::get($key) : null;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * طلب صور المنتجات من الشركات: قائمة الشركات (من دليل الأدوية) وعدد منتجاتها اللي من غير صورة،
 * وملف Excel لكل شركة فيه المنتجات واسم ملف الصورة المطلوب (الباركود أو الـ SKU) + رسالة جاهزة.
 */
class ImageRequestController extends Controller
{
    /** اسم الشركة: آخر جزء في "الوكيل > الشركة" */
    public const COMPANY = "TRIM(SUBSTRING_INDEX(JSON_UNQUOTE(JSON_EXTRACT(eg_data, '$.company')), '>', -1))";

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $onlyStocked = $request->boolean('stocked');

        $companies = $this->base($onlyStocked)
            ->selectRaw(self::COMPANY.' AS company, COUNT(*) AS total, SUM(image IS NULL) AS missing')
            ->groupByRaw(self::COMPANY)
            ->havingRaw('company NOT IN ("", "company") AND missing > 0')
            ->when($q !== '', fn ($w) => $w->havingRaw('company LIKE ?', ['%'.Str::lower($q).'%']))
            ->orderByDesc('missing')
            ->paginate(30)->withQueryString();

        return view('admin.products.image-requests', [
            'companies' => $companies,
            'q' => $q,
            'onlyStocked' => $onlyStocked,
            'store' => Setting::get('store_name_'.app()->getLocale()) ?: __('admin.brand'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $company = trim((string) $request->query('company'));
        abort_if($company === '', 404);

        $products = $this->base($request->boolean('stocked'))
            ->whereNull('image')
            ->whereRaw(self::COMPANY.' = ?', [$company])
            ->orderBy('name_en')
            ->get(['id', 'sku', 'barcode', 'name_ar', 'name_en', 'strength', 'pack_size']);
        abort_if($products->isEmpty(), 404);

        $path = tempnam(sys_get_temp_dir(), 'hfimg').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName(Str::limit(__('imgreq.sheet'), 30, ''));
        $sheet->setSheetView(new SheetView(rightToLeft: app()->getLocale() === 'ar', freezeRow: 2));
        foreach ([22, 18, 38, 34, 14, 16] as $i => $w) {
            $sheet->setColumnWidth($w, $i + 1);
        }

        $head = (new Style)->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('2B3990');
        $writer->addRow(Row::fromValuesWithStyle([
            __('imgreq.col_file'), __('imgreq.col_barcode'), __('imgreq.col_name_en'), __('imgreq.col_name_ar'), __('imgreq.col_strength'), __('imgreq.col_pack'),
        ], $head, 22));
        // باركود متكرر على أكتر من منتج: نستخدم الـ SKU علشان الصورة تروح للمنتج الصح
        $shared = Product::whereIn('barcode', $products->pluck('barcode')->filter()->unique())
            ->groupBy('barcode')->havingRaw('COUNT(*) > 1')->pluck('barcode')->flip();
        foreach ($products as $p) {
            $writer->addRow(Row::fromValues([
                self::fileName($p, isset($shared[$p->barcode])), (string) $p->barcode, $p->name_en, $p->name_ar, (string) $p->strength, (string) $p->pack_size,
            ]));
        }
        $writer->close();

        return response()->download($path, 'hf-images-'.Str::slug($company).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** اسم ملف الصورة اللي "رفع صور" هيفهمه: الباركود، ولو مفيش فالـ SKU */
    public static function fileName(Product $p, bool $sharedBarcode = false): string
    {
        return ($p->barcode && ! $sharedBarcode ? $p->barcode : $p->sku).'.jpg';
    }

    private function base(bool $onlyStocked): Builder
    {
        return Product::query()->whereNotNull('eg_data')
            ->when($onlyStocked, fn ($w) => $w->whereHas('stock', fn ($s) => $s->where('quantity', '>', 0)));
    }
}

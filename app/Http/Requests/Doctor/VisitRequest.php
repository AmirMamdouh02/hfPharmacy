<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDoctor();
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[^\d+]/', '', (string) $this->input('patient_phone'));
        // +2010... / 002010... => 010...
        $phone = preg_replace('/^(\+|00)20/', '0', $phone);

        // سطور العلاج الفاضية (من غير دوا) بتتشال
        $items = collect((array) $this->input('items', []))
            ->filter(fn ($row) => is_array($row) && filled($row['product_id'] ?? null))
            ->map(fn ($row) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row))
            ->values()
            ->all();

        $this->merge([
            'patient_name' => trim((string) $this->input('patient_name')),
            'patient_phone' => $phone,
            'items' => $items,
        ]);
    }

    public function rules(): array
    {
        return [
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['required', 'string', 'regex:/^\+?\d{8,15}$/'],
            'patient_age' => ['nullable', 'integer', 'between:0,120'],
            'patient_gender' => ['nullable', Rule::in(['male', 'female'])],
            'visit_date' => ['required', 'date', 'before_or_equal:today'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'follow_up_date' => ['nullable', 'date', 'after_or_equal:visit_date'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.dosage' => ['nullable', 'string', 'max:120'],
            'items.*.frequency' => ['nullable', 'string', 'max:120'],
            'items.*.duration' => ['nullable', 'string', 'max:120'],
            'items.*.instructions' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_name' => __('visits.patient_name'),
            'patient_phone' => __('visits.patient_phone'),
            'patient_age' => __('visits.age'),
            'patient_gender' => __('visits.gender'),
            'visit_date' => __('visits.date'),
            'diagnosis' => __('visits.diagnosis'),
            'notes' => __('visits.notes'),
            'follow_up_date' => __('visits.follow_up'),
            'items' => __('visits.treatment'),
            'items.*.product_id' => __('visits.medicine'),
            'items.*.dosage' => __('visits.dosage'),
            'items.*.frequency' => __('visits.frequency'),
            'items.*.duration' => __('visits.duration'),
            'items.*.instructions' => __('visits.instructions'),
        ];
    }

    public function messages(): array
    {
        return ['items.required' => __('visits.err_no_items'), 'items.min' => __('visits.err_no_items')];
    }
}

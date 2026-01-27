<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdminTrainerChainStatisticsExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'format' => ['required', 'in:csv,excel'],
        ];
    }

    public function exportFormat(): string
    {
        return $this->input('format');
    }
}

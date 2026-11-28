<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Query parameters. */
class ExportTrainerChainStatisticsRequest extends FormRequest
{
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

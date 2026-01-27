<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;

class AdminTrainerChainStatisticsExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithCustomCsvSettings
{
    public function __construct(
        private readonly Collection $rows
    ) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Дата завершения',
            'Ученик',
            'Цепочка',
            'Класс',
            'Тренажёр',
            'Тип тренажёра',
            'Категория',
            'Правильные ответы',
            'Всего вопросов',
            'Время (мин)',
        ];
    }

    public function map($row): array
    {
        return [
            $row['finished_at'],
            $row['student_name'],
            $row['chain_name'],
            $row['grade_range'],
            $row['trainer_name'],
            $row['trainer_type'],
            $row['trainer_category'],
            $row['correct_answers'],
            $row['total_answers'],
            $row['time_spent'],
        ];
    }

    public function getCsvSettings(): array
    {
        return [
            'use_bom' => true,
        ];
    }
}

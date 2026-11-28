<?php

namespace App\Services\Admin;

use App\Exports\AdminTrainerChainStatisticsExport;
use App\Models\Trainer;
use App\Repositories\TrainerChainSessionRepository;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel as ExcelExcel;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TrainerChainStatisticsService
{
    public function __construct(
        private readonly TrainerChainSessionRepository $trainerChainSessionRepository,
    ) {}

    public function export(string $format): BinaryFileResponse
    {
        $rows = $this->prepareExportRows();

        $export = new AdminTrainerChainStatisticsExport($rows);

        $timestamp = now()->format('Y-m-d_H-i');
        $fileName = "trainers_statistics_{$timestamp}";

        return match ($format) {
            'csv' => Excel::download(
                $export,
                "{$fileName}.csv",
                ExcelExcel::CSV
            ),
            'excel' => Excel::download(
                $export,
                "{$fileName}.xlsx",
                ExcelExcel::XLSX
            ),
        };
    }

    private function prepareExportRows(): Collection
    {
        $rows = collect();

        $this->trainerChainSessionRepository->chunkStatistics(200, function ($sessions) use ($rows) {
            foreach ($sessions as $session) {
                foreach ($session->items as $item) {
                    $rows->push([
                        'finished_at' => $session->finished_at?->toDateString(),
                        'student_name' => $session->user?->name,
                        'chain_name' => $session->chain?->name,
                        'grade_range' => $session->chain?->gradeRange?->label,
                        'trainer_name' => $item->trainer?->name,
                        'trainer_type' => Trainer::getTypeLabel($item->trainer?->type),
                        'trainer_category' => $item->trainer?->category,
                        'correct_answers' => $item->correct_answers,
                        'total_answers' => $item->total_answers,
                        'time_spent' => $this->secondsToMinutes($item->time_spent),
                    ]);
                }
            }
        });

        return $rows;
    }

    private function secondsToMinutes(?int $seconds): float
    {
        if ($seconds === null || $seconds <= 0) {
            return 0.0;
        }

        return round($seconds / 60, 2);
    }
}

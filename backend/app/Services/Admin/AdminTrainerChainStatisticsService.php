<?php

namespace App\Services\Admin;

use App\Models\Trainer;
use App\Models\TrainerChainSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Exports\AdminTrainerChainStatisticsExport;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelExcel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminTrainerChainStatisticsService
{
    public function list(int $perPage): LengthAwarePaginator
    {
        return $this->baseQuery()->paginate($perPage);
    }

    public function export(string $format): BinaryFileResponse
    {
        $rows = $this->prepareExportRows();

        $export = new AdminTrainerChainStatisticsExport($rows);

        $timestamp = now()->format('Y-m-d_H-i');
        $fileName  = "trainers_statistics_{$timestamp}";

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

    private function baseQuery()
    {
        return TrainerChainSession::query()
            ->whereNotNull('finished_at')
            ->whereHas('items')
            ->orderByDesc('id')
            ->with([
                'user:id,name',
                'chain:id,name,grade_range_id',
                'chain.gradeRange:id,label',
                'items' => function ($query) {
                    $query->orderBy('id');
                },
                'items.trainer:id,name,type,category',
            ]);
    }

    private function prepareExportRows(): Collection
    {
        $rows = collect();

        $this->baseQuery()
            ->chunkById(200, function ($sessions) use ($rows) {
                foreach ($sessions as $session) {
                    foreach ($session->items as $item) {
                        $rows->push([
                            'finished_at'      => $session->finished_at?->toDateString(),
                            'student_name'     => $session->user?->name,
                            'chain_name'       => $session->chain?->name,
                            'grade_range'      => $session->chain?->gradeRange?->label,
                            'trainer_name'     => $item->trainer?->name,
                            'trainer_type'     => Trainer::getTypeLabel($item->trainer?->type),
                            'trainer_category' => $item->trainer?->category,
                            'correct_answers'  => $item->correct_answers,
                            'total_answers'    => $item->total_answers,
                            'time_spent'       => $this->secondsToMinutes($item->time_spent),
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

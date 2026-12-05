<?php

declare(strict_types=1);

namespace Modules\Ai\Actions;

use Carbon\CarbonImmutable;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\DTOs\AiLeaveRequestPrefillData;

final class LocalLeaveRequestPrefillProvider implements AiLeaveRequestPrefillContract
{
    public function __construct(
        private readonly RedactAiPrefillInput $redactor,
    ) {}

    /**
     * @param  list<array{code: string, name: string}>  $availableLeaveTypes
     */
    public function prefill(string $message, string $today, array $availableLeaveTypes = []): AiLeaveRequestPrefillData
    {
        $message = mb_strtolower($this->redactor->handle($message));
        $parsedToday = CarbonImmutable::createFromFormat('!Y-m-d', $today);
        $todayDate = $parsedToday instanceof CarbonImmutable
            ? $parsedToday
            : CarbonImmutable::today((string) config('app.display_timezone'));

        $leaveTypeCode = null;

        if (str_contains($message, 'datang terlambat') || str_contains($message, 'terlambat') || str_contains($message, 'telat')) {
            $leaveTypeCode = 'LATE_ARRIVAL';
        } elseif (str_contains($message, 'melahirkan')) {
            $leaveTypeCode = 'MATERNITY_LEAVE';
        } elseif (str_contains($message, 'menikah') || str_contains($message, 'pernikahan')) {
            $leaveTypeCode = 'MARRIAGE_LEAVE';
        } elseif (str_contains($message, 'sakit')) {
            $leaveTypeCode = 'SICK_LEAVE';
        } elseif (str_contains($message, 'cuti tahunan') || str_contains($message, 'cuti tahunan')) {
            $leaveTypeCode = 'ANNUAL_LEAVE';
        }

        $startDate = $this->parseRelativeDate($message, $todayDate);
        $endDate = $startDate;

        $arrivalTime = null;

        if (preg_match('/(?:jam|pukul)\s*([01]?\d|2[0-3])[.:]([0-5]\d)/', $message, $matches)) {
            $arrivalTime = str_pad($matches[1], 2, '0', STR_PAD_LEFT).':'.$matches[2];
        } elseif (preg_match('/(?:jam|pukul)\s*([01]?\d|2[0-3])\b/', $message, $matches)) {
            $arrivalTime = str_pad($matches[1], 2, '0', STR_PAD_LEFT).':00';
        }

        return new AiLeaveRequestPrefillData(
            leaveTypeCode: $leaveTypeCode,
            startDate: $startDate,
            endDate: $endDate,
            arrivalTime: $arrivalTime,
        );
    }

    private function parseRelativeDate(string $message, CarbonImmutable $today): ?string
    {
        if (str_contains($message, 'besok')) {
            return $today->addDay()->toDateString();
        }

        if (str_contains($message, 'hari ini') || str_contains($message, 'sekarang')) {
            return $today->toDateString();
        }

        if (preg_match('/(\d{1,2})\s+(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\b/', $message, $matches)) {
            $months = [
                'januari' => 1,
                'februari' => 2,
                'maret' => 3,
                'april' => 4,
                'mei' => 5,
                'juni' => 6,
                'juli' => 7,
                'agustus' => 8,
                'september' => 9,
                'oktober' => 10,
                'november' => 11,
                'desember' => 12,
            ];

            $year = $today->year;
            $date = CarbonImmutable::create($year, $months[$matches[2]], (int) $matches[1]);

            return $date instanceof CarbonImmutable ? $date->toDateString() : null;
        }

        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $message, $matches)) {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $matches[1]);

            return $date instanceof CarbonImmutable && $date->toDateString() === $matches[1]
                ? $date->toDateString()
                : null;
        }

        return null;
    }
}

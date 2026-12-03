<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\RecordAuditLogContract;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MonthlyLeaveReportController
{
    public function __invoke(
        Request $request,
        LeaveRequestContract $leaveRequests,
        RecordAuditLogContract $auditLog,
    ): StreamedResponse
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        $role = $user->getAttribute('role');
        $role = $role instanceof UserRole ? $role : (is_string($role) ? UserRole::tryFrom($role) : null);

        abort_unless($role?->isAdmin() ?? false, 403);

        $year = (int) $request->query('year', now((string) config('app.display_timezone'))->year);
        $month = (int) $request->query('month', now((string) config('app.display_timezone'))->month);

        abort_unless($year >= 2000 && $year <= 2100 && $month >= 1 && $month <= 12, 422, 'Tahun atau bulan tidak valid.');

        $rows = $leaveRequests->monthlyReport($year, $month);
        $auditLog->record(
            action: 'leave_report.monthly_export',
            actorUserId: (int) $user->getKey(),
            after: [
                'year' => $year,
                'month' => $month,
                'row_count' => count($rows),
            ],
            auditableType: 'leave_report',
        );
        $filename = sprintf('rekap-pengajuan-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'ID Pengajuan',
                'Karyawan',
                'Jenis',
                'Tanggal Mulai',
                'Tanggal Selesai',
                'Hari',
                'Status',
                'Diajukan Pada',
            ]);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row->id,
                    self::safeCsvText($row->employeeName ?? ''),
                    self::safeCsvText($row->leaveTypeName ?? ''),
                    $row->startDate->toDateString(),
                    $row->endDate->toDateString(),
                    number_format((float) $row->days, 2, '.', ''),
                    $row->status->getLabel(),
                    $row->submittedAt?->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private static function safeCsvText(string $value): string
    {
        $trimmed = ltrim($value);

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$trimmed;
        }

        return $trimmed;
    }
}

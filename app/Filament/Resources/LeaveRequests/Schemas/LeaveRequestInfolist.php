<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

class LeaveRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('employee_name')
                    ->label('Karyawan')
                    ->content(function (LeaveRequest $record): string {
                        return self::getEmployeeName($record);
                    }),
                Placeholder::make('leave_type_name')
                    ->label('Jenis Cuti')
                    ->content(function (LeaveRequest $record): string {
                        return self::getLeaveTypeName($record);
                    }),
                Placeholder::make('start_date')
                    ->label('Tanggal Mulai')
                    ->content(function (LeaveRequest $record): string {
                        return $record->start_date ?? '-';
                    }),
                Placeholder::make('end_date')
                    ->label('Tanggal Selesai')
                    ->content(function (LeaveRequest $record): string {
                        return $record->end_date ?? '-';
                    }),
                Placeholder::make('days')
                    ->label('Jumlah Hari')
                    ->content(function (LeaveRequest $record): string {
                        return number_format((float) $record->days, 2).' hari';
                    }),
                Placeholder::make('status')
                    ->label('Status')
                    ->content(function (LeaveRequest $record): string {
                        return self::formatStatus($record);
                    }),
                Placeholder::make('reason')
                    ->label('Alasan')
                    ->content(function (LeaveRequest $record): string {
                        return $record->reason ?? '-';
                    })
                    ->columnSpanFull(),
                Placeholder::make('approver_name')
                    ->label('Atasan')
                    ->content(function (LeaveRequest $record): string {
                        return self::getApproverName($record);
                    }),
                Placeholder::make('submitted_at')
                    ->label('Diajukan Pada')
                    ->content(function (LeaveRequest $record): string {
                        return $record->submitted_at ?? '-';
                    }),
                Placeholder::make('attachment')
                    ->label('Lampiran')
                    ->content(function (LeaveRequest $record): string {
                        return self::getAttachmentLink($record);
                    })
                    ->columnSpanFull(),
                Placeholder::make('decision_history')
                    ->label('Riwayat Keputusan')
                    ->content(function (LeaveRequest $record): string {
                        return self::getDecisionHistoryHtml($record);
                    }),
            ]);
    }

    private static function getActorRole(): UserRole
    {
        $user = Auth::user();

        if (! $user) {
            return UserRole::Employee;
        }

        $rawRole = $user->getAttribute('role');

        if ($rawRole instanceof UserRole) {
            return $rawRole;
        }

        return is_string($rawRole) ? UserRole::tryFrom($rawRole) ?? UserRole::Employee : UserRole::Employee;
    }

    private static function getEmployeeName(LeaveRequest $record): string
    {
        $employee = Employee::find((int) $record->employee_id);

        return $employee ? $employee->getAttribute('name') : 'Karyawan #'.$record->employee_id;
    }

    private static function getLeaveTypeName(LeaveRequest $record): string
    {
        $leaveType = LeaveType::query()->find((int) $record->leave_type_id);

        return $leaveType ? $leaveType->name : 'Jenis #'.$record->leave_type_id;
    }

    private static function formatStatus(LeaveRequest $record): string
    {
        $status = $record->getAttribute('status');

        return $status instanceof RequestStatus ? $status->getLabel() : (RequestStatus::tryFrom((string) $status)?->getLabel() ?? (string) $status);
    }

    private static function getApproverName(LeaveRequest $record): string
    {
        $employee = Employee::find((int) $record->employee_id);
        if (! $employee || ! $employee->approver_id || $employee->approver_id === $employee->id) {
            return 'Super Admin';
        }
        $approver = Employee::find((int) $employee->approver_id);

        return $approver ? $approver->getAttribute('name') : 'Super Admin';
    }

    private static function getAttachmentLink(LeaveRequest $record): string
    {
        $attachmentDocumentId = $record->getAttribute('attachment_document_id');
        if (! $attachmentDocumentId) {
            return '<span class="text-slate-500">Tidak ada lampiran</span>';
        }
        $authorized = app(LeaveRequestContract::class)->documentForActor((int) $attachmentDocumentId, (int) Auth::id(), self::getActorRole());
        if (! $authorized) {
            return '<span class="text-red-500">Dokumen tidak terotorisasi</span>';
        }
        $url = route('documents.show', ['document' => $authorized->document->id]);

        return '<a href="'.$url.'" target="_blank" class="text-indigo-600 hover:underline">'.e($authorized->document->originalName).'</a>';
    }

    private static function getDecisionHistoryHtml(LeaveRequest $record): string
    {
        $decisions = app(LeaveRequestContract::class)->decisionsFor((int) $record->getKey());
        if (empty($decisions)) {
            return '<p class="text-slate-500">Belum ada keputusan.</p>';
        }

        $html = '<table class="w-full text-sm"><thead><tr class="border-b border-slate-200">';
        $html .= '<th class="px-3 py-2 text-left font-medium text-slate-500">Tanggal</th>';
        $html .= '<th class="px-3 py-2 text-left font-medium text-slate-500">Tindakan</th>';
        $html .= '<th class="px-3 py-2 text-left font-medium text-slate-500">Oleh</th>';
        $html .= '<th class="px-3 py-2 text-left font-medium text-slate-500">Catatan</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($decisions as $decision) {
            $badgeClass = match ($decision->decision->value) {
                'approved' => 'bg-emerald-100 text-emerald-700',
                'rejected' => 'bg-red-100 text-red-700',
                default => 'bg-slate-100 text-slate-700',
            };

            $html .= '<tr class="border-b border-slate-100">';
            $html .= '<td class="px-3 py-2 tabular-nums">'.e($decision->decidedAt->format('d M Y H:i')).'</td>';
            $html .= '<td class="px-3 py-2"><span class="inline-block px-2 py-0.5 rounded text-xs font-medium '.$badgeClass.'">'.e($decision->historyLabel()).'</span></td>'.
                '<td class="px-3 py-2">'.e($decision->actorName ?? '—').'</td>'.
                '<td class="px-3 py-2">'.e($decision->reason ?? $decision->confirmationNote ?? '—').'</td>'.
                '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }
}

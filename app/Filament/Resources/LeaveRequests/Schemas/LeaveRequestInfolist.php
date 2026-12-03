<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Schemas;

use Carbon\CarbonInterface;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Modules\Employee\Contracts\EmployeeContract;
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
                        $date = $record->getAttribute('start_date');

                        return $date instanceof CarbonInterface ? $date->format('d M Y') : (string) ($date ?? '-');
                    }),
                Placeholder::make('end_date')
                    ->label('Tanggal Selesai')
                    ->content(function (LeaveRequest $record): string {
                        $date = $record->getAttribute('end_date');

                        return $date instanceof CarbonInterface ? $date->format('d M Y') : (string) ($date ?? '-');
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
                        $date = $record->getAttribute('submitted_at');

                        return $date instanceof CarbonInterface ? $date->format('d M Y H:i') : (string) ($date ?? '-');
                    }),
                Placeholder::make('attachment')
                    ->label('Lampiran')
                    ->content(function (LeaveRequest $record): Htmlable {
                        return self::getAttachmentLink($record);
                    })
                    ->columnSpanFull(),
                Placeholder::make('decision_history')
                    ->label('Riwayat Keputusan')
                    ->content(function (LeaveRequest $record): Htmlable {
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
        $employee = app(EmployeeContract::class)->findById((int) $record->employee_id);

        return $employee?->name ?? 'Karyawan #'.$record->employee_id;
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
        $employee = app(EmployeeContract::class)->findById((int) $record->employee_id);

        if ($employee === null || $employee->approverId === null || $employee->approverId === $employee->id) {
            return 'Super Admin';
        }

        $approver = app(EmployeeContract::class)->findById($employee->approverId);

        return $approver?->name ?? 'Super Admin';
    }

    private static function getAttachmentLink(LeaveRequest $record): Htmlable
    {
        $attachmentDocumentId = $record->getAttribute('attachment_document_id');
        if (! $attachmentDocumentId) {
            return new HtmlString('<span class="text-slate-500">Tidak ada lampiran</span>');
        }
        $authorized = app(LeaveRequestContract::class)->documentForActor((int) $attachmentDocumentId, (int) Auth::id(), self::getActorRole());
        if (! $authorized) {
            return new HtmlString('<span class="text-red-500">Dokumen tidak terotorisasi</span>');
        }
        $url = route('documents.show', ['document' => $authorized->document->id]);

        return new HtmlString('<a href="'.e($url).'" target="_blank" class="text-indigo-600 hover:underline">'.e($authorized->document->originalName).'</a>');
    }

    private static function getDecisionHistoryHtml(LeaveRequest $record): Htmlable
    {
        $decisions = app(LeaveRequestContract::class)->decisionsFor((int) $record->getKey());
        if (empty($decisions)) {
            return new HtmlString('<p class="text-slate-500">Belum ada keputusan.</p>');
        }

        $html = '<div class="grid gap-3">';

        foreach ($decisions as $decision) {
            $badgeClass = match ($decision->decision->value) {
                'approved' => 'bg-emerald-100 text-emerald-700',
                'rejected' => 'bg-red-100 text-red-700',
                default => 'bg-slate-100 text-slate-700',
            };

            $html .= '<article class="rounded-lg border border-slate-200 p-3">';
            $html .= '<div class="flex flex-wrap items-center justify-between gap-2">';
            $html .= '<span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium '.$badgeClass.'">'.e($decision->historyLabel()).'</span>';
            $html .= '<time class="text-xs tabular-nums text-slate-500">'.e($decision->decidedAt->setTimezone((string) config('app.display_timezone'))->format('d M Y H:i')).'</time>';
            $html .= '</div>';
            $html .= '<dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">';
            $html .= '<div><dt class="font-medium text-slate-500">Oleh</dt><dd class="mt-0.5 text-slate-900">'.e($decision->actorName ?? $decision->actorRole->label()).'</dd></div>';
            if ($decision->onBehalfOfEmployeeName !== null) {
                $html .= '<div><dt class="font-medium text-slate-500">Atas nama atasan</dt><dd class="mt-0.5 text-slate-900">'.e($decision->onBehalfOfEmployeeName).'</dd></div>';
            }
            $reasonLabel = $decision->decision->value === 'approved' ? 'Catatan Persetujuan' : 'Alasan';
            $html .= '<div><dt class="font-medium text-slate-500">'.e($reasonLabel).'</dt><dd class="mt-0.5 text-slate-900">'.e($decision->reason ?? 'Tidak ada').'</dd></div>';
            $html .= '<div><dt class="font-medium text-slate-500">Konfirmasi atasan</dt><dd class="mt-0.5 text-slate-900">'.e($decision->confirmationNote ?? 'Tidak ada').'</dd></div>';
            $html .= '</dl></article>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Pages;

use App\Filament\Resources\LeaveRequests\Actions\LeaveRequestDecisionActions;
use App\Filament\Resources\LeaveRequests\LeaveRequestResource;
use Filament\Resources\Pages\ViewRecord;

class ViewLeaveRequest extends ViewRecord
{
    protected static string $resource = LeaveRequestResource::class;

    protected static ?string $title = 'Detail Pengajuan';

    protected function getHeaderActions(): array
    {
        return LeaveRequestDecisionActions::make();
    }
}

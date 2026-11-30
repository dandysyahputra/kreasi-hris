<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use Modules\Ai\Providers\AiServiceProvider;
use Modules\Approval\Providers\ApprovalServiceProvider;
use Modules\Document\Providers\DocumentServiceProvider;
use Modules\Employee\Providers\EmployeeServiceProvider;
use Modules\Identity\Providers\IdentityServiceProvider;
use Modules\Leave\Providers\LeaveServiceProvider;
use Modules\Notification\Providers\NotificationServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    AiServiceProvider::class,
    ApprovalServiceProvider::class,
    DocumentServiceProvider::class,
    EmployeeServiceProvider::class,
    IdentityServiceProvider::class,
    LeaveServiceProvider::class,
    NotificationServiceProvider::class,
];

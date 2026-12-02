<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveRequestApproved;
use Modules\Leave\Events\LeaveRequestCancelled;
use Modules\Leave\Events\LeaveRequestRejected;
use Modules\Leave\Events\LeaveRequestSubmitted;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Modules\Notification\Listeners\SendLeaveApprovedNotification;
use Modules\Notification\Listeners\SendLeaveCancelledNotification;
use Modules\Notification\Listeners\SendLeaveRejectedNotification;
use Modules\Notification\Listeners\SendLeaveSubmittedNotification;
use Modules\Notification\Notifications\LeaveRequestNotification;

beforeEach(function (): void {
    config()->set('app.display_timezone', 'Asia/Jakarta');
});

function createEmployeeWithUser(string $name, string $email, UserRole $role = UserRole::Employee, ?int $approverId = null): array
{
    $user = User::factory()->create([
        'name' => $name,
        'email' => $email,
        'role' => $role,
    ]);

    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'approver_id' => $approverId,
        'is_active' => true,
    ]);

    return [$user, $employee];
}

function createLeaveRequest(Employee $employee): LeaveRequest
{
    $leaveType = LeaveType::factory()->create(['name' => 'Cuti Tahunan']);

    return LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-11',
        'reason' => 'RAHASIA_MEDIS',
        'attachment_document_id' => 987,
        'days' => 2,
        'status' => RequestStatus::Submitted,
    ]);
}

it('queues leave notification listeners as after-commit listeners', function (): void {
    Queue::fake();

    [$requesterUser, $requester] = createEmployeeWithUser('Requester', 'requester@example.com');
    $request = createLeaveRequest($requester);

    event(new LeaveRequestSubmitted(new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Submitted, null, $requesterUser->id)));
    event(new LeaveRequestApproved(new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Approved, 1, $requesterUser->id)));
    event(new LeaveRequestRejected(new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Rejected, 2, $requesterUser->id)));
    event(new LeaveRequestCancelled(new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Cancelled, 3, $requesterUser->id)));

    Queue::assertPushed(CallQueuedListener::class, function ($job): bool {
        return $job->class === SendLeaveSubmittedNotification::class;
    });
    Queue::assertPushed(CallQueuedListener::class, fn ($job): bool => $job->class === SendLeaveApprovedNotification::class);
    Queue::assertPushed(CallQueuedListener::class, fn ($job): bool => $job->class === SendLeaveRejectedNotification::class);
    Queue::assertPushed(CallQueuedListener::class, fn ($job): bool => $job->class === SendLeaveCancelledNotification::class);
});

it('notifies approver on submitted request', function (): void {
    Notification::fake();
    Mail::fake();

    [, $approver] = createEmployeeWithUser('Approver', 'approver@example.com');
    [$requesterUser, $requester] = createEmployeeWithUser('Requester', 'requester@example.com', UserRole::Employee, $approver->id);
    $request = createLeaveRequest($requester);

    $listener = app(SendLeaveSubmittedNotification::class);
    $listener->handle(new LeaveRequestSubmitted(new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Submitted, null, $requesterUser->id)));

    Notification::assertSentTo(User::query()->whereKey($approver->user_id)->firstOrFail(), LeaveRequestNotification::class);
    Notification::assertNotSentTo($requesterUser, LeaveRequestNotification::class);
});

it('notifies super admins when submitted request has no approver', function (): void {
    Notification::fake();

    [$superAdminUser] = createEmployeeWithUser('Super Admin', 'super@example.com', UserRole::SuperAdmin);
    [$requesterUser, $requester] = createEmployeeWithUser('Requester', 'requester@example.com');
    $request = createLeaveRequest($requester);

    app(SendLeaveSubmittedNotification::class)->handle(new LeaveRequestSubmitted(new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Submitted, null, $requesterUser->id)));

    Notification::assertSentTo($superAdminUser, LeaveRequestNotification::class);
});

it('notifies requester on approval and rejection', function (): void {
    Notification::fake();

    [$requesterUser, $requester] = createEmployeeWithUser('Requester', 'requester@example.com');
    $request = createLeaveRequest($requester);
    $eventData = new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Approved, 1, 99);

    app(SendLeaveApprovedNotification::class)->handle(new LeaveRequestApproved($eventData));
    Notification::assertSentTo($requesterUser, LeaveRequestNotification::class);

    Notification::fake();
    $rejected = new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Rejected, 2, 99);
    app(SendLeaveRejectedNotification::class)->handle(new LeaveRequestRejected($rejected));
    Notification::assertSentTo($requesterUser, LeaveRequestNotification::class);
});

it('notifies approver when owner cancels and requester when admin cancels', function (): void {
    Notification::fake();

    [, $approver] = createEmployeeWithUser('Approver', 'approver@example.com');
    [$requesterUser, $requester] = createEmployeeWithUser('Requester', 'requester@example.com', UserRole::Employee, $approver->id);
    $request = createLeaveRequest($requester);

    $ownerCancel = new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Cancelled, 3, $requesterUser->id);
    app(SendLeaveCancelledNotification::class)->handle(new LeaveRequestCancelled($ownerCancel));
    Notification::assertSentTo(User::query()->findOrFail($approver->user_id), LeaveRequestNotification::class);

    Notification::fake();
    $adminCancel = new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Cancelled, 4, 999);
    app(SendLeaveCancelledNotification::class)->handle(new LeaveRequestCancelled($adminCancel));
    Notification::assertSentTo($requesterUser, LeaveRequestNotification::class);
});

it('does not include reason or attachment data in mail and database payload', function (): void {
    Notification::fake();

    [$requesterUser, $requester] = createEmployeeWithUser('Requester', 'requester@example.com');
    $request = createLeaveRequest($requester);
    $eventData = new LeaveRequestEventData($request->id, $requester->id, $request->leave_type_id, RequestStatus::Approved, 1, 99);

    app(SendLeaveApprovedNotification::class)->handle(new LeaveRequestApproved($eventData));

    Notification::assertSentTo($requesterUser, LeaveRequestNotification::class, function (LeaveRequestNotification $notification, array $channels) use ($requesterUser): bool {
        expect($channels)->toContain('mail')->toContain('database');
        $mail = $notification->toMail($requesterUser);
        $database = $notification->toArray($requesterUser);
        $serialized = json_encode([$mail->introLines, $mail->outroLines, $mail->actionText, $mail->actionUrl, $database], JSON_THROW_ON_ERROR);

        expect($serialized)->not->toContain('RAHASIA_MEDIS');
        expect($serialized)->not->toContain('987');
        expect($serialized)->not->toContain('attachment');

        return true;
    });
});

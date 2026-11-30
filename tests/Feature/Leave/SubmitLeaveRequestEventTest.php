<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveRequestSubmitted;
use Modules\Leave\Models\LeaveType;

beforeEach(function (): void {
    CarbonImmutable::setTestNow('2026-11-30 12:00:00');
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

test('submit dispatches a minimal post commit event', function (): void {
    Event::fake([LeaveRequestSubmitted::class]);

    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $leaveType = LeaveType::factory()->create(['code' => 'SUBMIT_'.fake()->unique()->lexify('???')]);

    $request = app(LeaveRequestContract::class)->submit(new SubmitLeaveRequestData(
        employeeId: $employee->id,
        leaveTypeId: $leaveType->id,
        startDate: CarbonImmutable::parse('2026-12-01'),
        endDate: CarbonImmutable::parse('2026-12-01'),
        reason: 'Keperluan keluarga.',
        attachmentDocumentId: null,
        actorUserId: $user->id,
    ));

    expect($request->status)->toBe(RequestStatus::Submitted);

    Event::assertDispatched(LeaveRequestSubmitted::class, fn (LeaveRequestSubmitted $event): bool => $event->data->requestId === $request->id
        && $event->data->employeeId === $employee->id
        && $event->data->leaveTypeId === $leaveType->id
        && $event->data->status === RequestStatus::Submitted
        && $event->data->decisionId === null
        && $event->data->actorUserId === $user->id);
});

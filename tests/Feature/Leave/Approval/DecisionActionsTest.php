<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Actions\PostLeaveBalanceEntry;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\Enums\DecisionAction;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveRequestApproved;
use Modules\Leave\Events\LeaveRequestCancelled;
use Modules\Leave\Events\LeaveRequestRejected;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveRequestDecision;
use Modules\Leave\Models\LeaveType;

/**
 * @return array<string, mixed>
 */
function approvalDecisionFixture(UserRole $actorRole, bool $withApprover = true): array
{
    $approverUser = User::factory()->create();
    $approver = Employee::factory()->create(['user_id' => $approverUser->id]);

    $requesterUser = User::factory()->create();
    $requester = Employee::factory()->create([
        'user_id' => $requesterUser->id,
        'approver_id' => $withApprover ? $approver->id : null,
    ]);

    $actorUser = User::factory()->create(['role' => $actorRole]);
    $actor = Employee::factory()->create(['user_id' => $actorUser->id]);

    $leaveType = LeaveType::factory()->annual()->create([
        'code' => 'ANNUAL_'.fake()->unique()->lexify('???'),
    ]);

    LeaveBalanceEntry::factory()->create([
        'employee_id' => $requester->id,
        'leave_type_id' => $leaveType->id,
        'amount_days' => 5,
        'reference_id' => 'fixture:'.$requester->id.':'.$leaveType->id,
    ]);

    $request = LeaveRequest::factory()->create([
        'employee_id' => $requester->id,
        'leave_type_id' => $leaveType->id,
        'days' => 2,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-02',
        'status' => RequestStatus::Submitted,
    ]);

    return [
        'approver' => $approver,
        'approverUser' => $approverUser,
        'requester' => $requester,
        'requesterUser' => $requesterUser,
        'actor' => $actor,
        'actorUser' => $actorUser,
        'leaveType' => $leaveType,
        'request' => $request,
    ];
}

test('assigned approver can approve and usage ledger is recorded once', function (): void {
    Event::fake([LeaveRequestApproved::class]);

    $fixture = approvalDecisionFixture(UserRole::Employee);
    $contract = app(LeaveRequestContract::class);

    $decision = $contract->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    ));

    expect($decision->decision)->toBe(DecisionAction::Approved)
        ->and($decision->onBehalfOfEmployeeId)->toBeNull()
        ->and($fixture['request']->fresh()->status)->toBe(RequestStatus::Approved);

    expect(LeaveRequestDecision::query()->where([
        'leave_request_id' => $fixture['request']->id,
        'decision' => 'approved',
        'actor_user_id' => $fixture['approverUser']->id,
        'on_behalf_of_employee_id' => null,
    ])->exists())->toBeTrue();

    expect(LeaveBalanceEntry::query()->where([
        'employee_id' => $fixture['requester']->id,
        'leave_type_id' => $fixture['leaveType']->id,
        'entry_type' => 'usage',
        'amount_days' => -2,
        'reference_id' => $fixture['request']->id.':usage',
    ])->exists())->toBeTrue();

    expect((float) LeaveBalanceEntry::query()
        ->where('employee_id', $fixture['requester']->id)
        ->where('leave_type_id', $fixture['leaveType']->id)
        ->sum('amount_days'))->toBe(3.0);

    expect(DB::table('audit_logs')->where([
        'action' => 'leave_request.approved',
        'actor_user_id' => $fixture['approverUser']->id,
    ])->exists())->toBeTrue();

    Event::assertDispatched(LeaveRequestApproved::class, fn (LeaveRequestApproved $event): bool => $event->data->requestId === $fixture['request']->id
        && $event->data->actorUserId === $fixture['approverUser']->id
        && $event->data->decisionId === $decision->id);

    $storedDecision = LeaveRequestDecision::query()->findOrFail($decision->id);

    expect(fn (): bool => $storedDecision->update(['reason' => 'changed']))->toThrow(LogicException::class)
        ->and(fn (): bool => $storedDecision->delete())->toThrow(LogicException::class);
});

test('approval requires a decision note with at least five non-whitespace characters', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee);
    $contract = app(LeaveRequestContract::class);

    foreach ([null, '    ', 'abcd'] as $reason) {
        expect(fn (): mixed => $contract->approve(new ApproveLeaveRequestData(
            requestId: $fixture['request']->id,
            actorUserId: $fixture['approverUser']->id,
            actorRole: UserRole::Employee,
            reason: $reason,
        )))->toThrow(InvalidArgumentException::class, 'Catatan persetujuan wajib diisi minimal 5 karakter.');
    }

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted)
        ->and(LeaveRequestDecision::query()->count())->toBe(0);
});

test('admin on behalf of an approver requires a confirmation note', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Admin);
    $contract = app(LeaveRequestContract::class);
    $data = new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['actorUser']->id,
        actorRole: UserRole::Admin,
        reason: 'Disetujui oleh admin.',
    );

    expect(fn (): mixed => $contract->approve($data))->toThrow(InvalidArgumentException::class, 'Catatan konfirmasi wajib');

    $decision = $contract->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['actorUser']->id,
        actorRole: UserRole::Admin,
        reason: 'Disetujui oleh admin.',
        confirmationNote: 'HR menghubungi atasan via WhatsApp.',
    ));

    expect($decision->onBehalfOfEmployeeId)->toBe($fixture['approver']->id)
        ->and($decision->historyLabel())->toContain('atas nama atasan');

    expect(LeaveRequestDecision::query()->where([
        'id' => $decision->id,
        'on_behalf_of_employee_id' => $fixture['approver']->id,
        'confirmation_note' => 'HR menghubungi atasan via WhatsApp.',
    ])->exists())->toBeTrue();
});

test('admin cannot decide without an approver but super admin fallback can', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Admin, withApprover: false);
    $contract = app(LeaveRequestContract::class);
    $data = new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['actorUser']->id,
        actorRole: UserRole::Admin,
        reason: 'Disetujui oleh admin.',
    );

    expect(fn (): mixed => $contract->approve($data))->toThrow(InvalidArgumentException::class, 'tidak memiliki izin');

    $superAdminUser = User::factory()->superAdmin()->create();

    $decision = $contract->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $superAdminUser->id,
        actorRole: UserRole::SuperAdmin,
        reason: 'Disetujui oleh Super Admin.',
    ));

    expect($decision->onBehalfOfEmployeeId)->toBeNull()
        ->and($fixture['request']->fresh()->status)->toBe(RequestStatus::Approved);
});

test('requester cannot approve own request even as super admin', function (): void {
    $fixture = approvalDecisionFixture(UserRole::SuperAdmin);
    $fixture['request']->update(['employee_id' => $fixture['actor']->id]);

    expect(fn (): mixed => app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['actorUser']->id,
        actorRole: UserRole::SuperAdmin,
        reason: 'Disetujui oleh Super Admin.',
    )))->toThrow(InvalidArgumentException::class, 'tidak memiliki izin');

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted);
});

test('R8 admin cannot decide own request', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Admin);
    $fixture['request']->update(['employee_id' => $fixture['actor']->id]);

    expect(fn (): mixed => app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['actorUser']->id,
        actorRole: UserRole::Admin,
        reason: 'Disetujui oleh admin.',
    )))->toThrow(InvalidArgumentException::class, 'tidak memiliki izin');

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted)
        ->and(LeaveRequestDecision::query()->count())->toBe(0);
});

test('R4_non_deducting_leave_type_approval_and_cancellation_post_no_ledger_entries', function (): void {
    Event::fake([LeaveRequestApproved::class, LeaveRequestCancelled::class]);

    $fixture = approvalDecisionFixture(UserRole::Employee);
    $fixture['leaveType']->update(['deducts_balance' => false]);
    $contract = app(LeaveRequestContract::class);

    $contract->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    ));

    expect(LeaveBalanceEntry::query()
        ->where('employee_id', $fixture['requester']->id)
        ->where('leave_type_id', $fixture['leaveType']->id)
        ->count())->toBe(1);

    $contract->cancel(new CancelLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Batal setelah disetujui.',
    ));

    expect(LeaveBalanceEntry::query()
        ->where('employee_id', $fixture['requester']->id)
        ->where('leave_type_id', $fixture['leaveType']->id)
        ->count())->toBe(1);
});

test('approval rechecks balance inside the transaction', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee);

    app(PostLeaveBalanceEntry::class)->handle(new LeaveBalanceEntryData(
        employeeId: $fixture['requester']->id,
        leaveTypeId: $fixture['leaveType']->id,
        entryType: LeaveBalanceEntryType::Adjustment,
        amountDays: -4,
        effectiveDate: $fixture['request']->start_date,
        referenceType: 'test',
        referenceId: 'low-balance',
        reason: 'Saldo diturunkan untuk uji persetujuan.',
        actorUserId: $fixture['approverUser']->id,
    ));

    expect(fn (): mixed => app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    )))->toThrow(InvalidArgumentException::class, 'Saldo cuti tidak mencukupi saat persetujuan');

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted)
        ->and(LeaveRequestDecision::query()->count())->toBe(0);
});

test('approval rechecks overlap with another submitted or approved request', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee);

    LeaveRequest::factory()->create([
        'employee_id' => $fixture['requester']->id,
        'leave_type_id' => $fixture['leaveType']->id,
        'days' => 1,
        'start_date' => '2026-12-02',
        'end_date' => '2026-12-02',
        'status' => RequestStatus::Submitted,
    ]);

    expect(fn (): mixed => app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    )))->toThrow(InvalidArgumentException::class, 'bertabrakan');

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted)
        ->and(LeaveRequestDecision::query()->count())->toBe(0)
        ->and(LeaveBalanceEntry::query()
            ->where('reference_id', $fixture['request']->id.':usage')
            ->exists())->toBeFalse();
});

test('approval rejects an inactive leave type and inactive approver', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee);
    $fixture['leaveType']->update(['is_active' => false]);

    expect(fn (): mixed => app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    )))->toThrow(InvalidArgumentException::class, 'Jenis pengajuan tidak aktif');

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted);

    $fixture['leaveType']->update(['is_active' => true]);
    $fixture['approver']->update(['is_active' => false]);

    expect(fn (): mixed => app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    )))->toThrow(InvalidArgumentException::class, 'tidak memiliki izin');

    expect($fixture['request']->fresh()->status)->toBe(RequestStatus::Submitted)
        ->and(LeaveRequestDecision::query()->count())->toBe(0);
});

test('reject requires a reason and posts no ledger entries', function (): void {
    Event::fake([LeaveRequestRejected::class]);

    $fixture = approvalDecisionFixture(UserRole::Employee);
    $contract = app(LeaveRequestContract::class);

    expect(fn (): mixed => $contract->reject(new RejectLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: '  ',
    )))->toThrow(InvalidArgumentException::class, 'Alasan wajib diisi');

    $decision = $contract->reject(new RejectLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Dokumen pendukung tidak lengkap.',
    ));

    expect($decision->decision)->toBe(DecisionAction::Rejected)
        ->and($fixture['request']->fresh()->status)->toBe(RequestStatus::Rejected)
        ->and(LeaveBalanceEntry::query()->where('reference_type', 'leave_request')->count())->toBe(0);

    Event::assertDispatched(LeaveRequestRejected::class);
});

test('requester can cancel own submitted request but cannot approve it afterwards', function (): void {
    Event::fake([LeaveRequestCancelled::class]);

    $fixture = approvalDecisionFixture(UserRole::Employee);
    $contract = app(LeaveRequestContract::class);

    $decision = $contract->cancel(new CancelLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['requesterUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Rencana berubah.',
    ));

    expect($decision->decision)->toBe(DecisionAction::Cancelled)
        ->and($fixture['request']->fresh()->status)->toBe(RequestStatus::Cancelled);

    expect(fn (): mixed => $contract->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    )))->toThrow(InvalidArgumentException::class, 'Pengajuan ini tidak dapat diproses dengan tindakan tersebut.');

    Event::assertDispatched(LeaveRequestCancelled::class);
});

test('cancelling an approved request reverses the usage entry', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee);
    $contract = app(LeaveRequestContract::class);

    $contract->approve(new ApproveLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Disetujui oleh atasan.',
    ));

    $contract->cancel(new CancelLeaveRequestData(
        requestId: $fixture['request']->id,
        actorUserId: $fixture['approverUser']->id,
        actorRole: UserRole::Employee,
        reason: 'Pengajuan dibatalkan setelah persetujuan.',
    ));

    expect(LeaveBalanceEntry::query()->where([
        'employee_id' => $fixture['requester']->id,
        'leave_type_id' => $fixture['leaveType']->id,
        'entry_type' => 'reversal',
        'amount_days' => 2,
        'reference_id' => $fixture['request']->id.':reversal',
    ])->exists())->toBeTrue();

    expect((float) LeaveBalanceEntry::query()
        ->where('employee_id', $fixture['requester']->id)
        ->where('leave_type_id', $fixture['leaveType']->id)
        ->sum('amount_days'))->toBe(5.0);
});

test('visibility and pending list respect actor roles and approver routing', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee);
    $contract = app(LeaveRequestContract::class);
    $requestId = $fixture['request']->id;

    expect($contract->findForActor($requestId, $fixture['requesterUser']->id, UserRole::Employee))->not->toBeNull()
        ->and($contract->pendingForApprover($fixture['requesterUser']->id, UserRole::Employee))->toBe([])
        ->and($contract->findForActor($requestId, $fixture['approverUser']->id, UserRole::Employee))->not->toBeNull()
        ->and($contract->pendingForApprover($fixture['approverUser']->id, UserRole::Employee))->toHaveCount(1);

    expect($contract->findForActor($requestId, $fixture['actorUser']->id, UserRole::Admin))->not->toBeNull()
        ->and($contract->pendingForApprover($fixture['actorUser']->id, UserRole::Admin))->toHaveCount(1);

    $outsiderUser = User::factory()->create();

    expect($contract->findForActor($requestId, $outsiderUser->id, UserRole::Employee))->toBeNull()
        ->and($contract->pendingForApprover($outsiderUser->id, UserRole::Employee))->toBe([]);
});

test('pending list includes no approver fallback for super admin only', function (): void {
    $fixture = approvalDecisionFixture(UserRole::Employee, withApprover: false);
    $contract = app(LeaveRequestContract::class);
    $requestId = $fixture['request']->id;

    $adminUser = User::factory()->admin()->create();

    expect($contract->pendingForApprover($adminUser->id, UserRole::Admin))->toBe([]);

    $superAdminUser = User::factory()->superAdmin()->create();

    expect($contract->pendingForApprover($superAdminUser->id, UserRole::SuperAdmin))->toHaveCount(1)
        ->and($contract->findForActor($requestId, $superAdminUser->id, UserRole::SuperAdmin))->not->toBeNull();
});

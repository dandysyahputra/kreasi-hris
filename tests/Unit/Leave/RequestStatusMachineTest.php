<?php

declare(strict_types=1);

namespace Tests\Unit\Leave;

use Modules\Leave\Approval\RequestStatusMachine;
use Modules\Leave\Enums\RequestStatus;
use PHPUnit\Framework\TestCase;

class RequestStatusMachineTest extends TestCase
{
    public function test_submitted_request_starts_as_submitted(): void
    {
        $this->assertSame(RequestStatus::Submitted, (new RequestStatusMachine)->initialStatus());
    }

    public function test_submitted_request_can_be_approved_rejected_or_cancelled(): void
    {
        $machine = new RequestStatusMachine;

        $this->assertTrue($machine->canTransition(RequestStatus::Submitted, RequestStatus::Approved));
        $this->assertTrue($machine->canTransition(RequestStatus::Submitted, RequestStatus::Rejected));
        $this->assertTrue($machine->canTransition(RequestStatus::Submitted, RequestStatus::Cancelled));
        $this->assertFalse($machine->canTransition(RequestStatus::Submitted, RequestStatus::Draft));
    }

    public function test_final_statuses_have_no_outgoing_transition(): void
    {
        $machine = new RequestStatusMachine;

        foreach ([RequestStatus::Rejected, RequestStatus::Cancelled] as $status) {
            foreach (RequestStatus::cases() as $target) {
                $this->assertFalse($machine->canTransition($status, $target));
            }
        }
    }
}

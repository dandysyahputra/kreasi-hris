<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\LeaveRequests\Pages\ListLeaveRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\LeaveRequest;
use Tests\TestCase;

class LeaveRequestResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_leave_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create(['user_id' => $admin->id]);
        $request = LeaveRequest::factory()->create(['employee_id' => $employee->id]);

        $this->actingAs($admin);

        Livewire::test(ListLeaveRequests::class)
            ->assertCanSeeTableRecords([$request]);
    }

    public function test_employee_cannot_access_leave_request_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/leave-requests')->assertForbidden();
    }
}

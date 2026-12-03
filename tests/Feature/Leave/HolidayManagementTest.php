<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\Holidays\Pages\CreateHoliday;
use App\Filament\Resources\Holidays\Pages\EditHoliday;
use App\Filament\Resources\Holidays\Pages\ListHolidays;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Leave\Contracts\HolidayCalendarContract;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;
use Tests\TestCase;

class HolidayManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_holiday_duplicate_date_and_name_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $contract = app(HolidayCalendarContract::class);

        $contract->saveHoliday(new \Modules\Leave\DTOs\HolidayData(
            id: null,
            externalId: null,
            date: \Carbon\CarbonImmutable::parse('2026-12-25'),
            name: 'Natal',
            type: HolidayType::Company,
            description: null,
            source: HolidaySource::Manual,
            year: 2026,
            isJointLeave: false,
            isActive: true,
        ), (int) $admin->id);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('kombinasi tanggal dan nama');

        $contract->saveHoliday(new \Modules\Leave\DTOs\HolidayData(
            id: null,
            externalId: null,
            date: \Carbon\CarbonImmutable::parse('2026-12-25'),
            name: 'Natal',
            type: HolidayType::National,
            description: null,
            source: HolidaySource::Manual,
            year: 2026,
            isJointLeave: false,
            isActive: true,
        ), (int) $admin->id);
    }

    public function test_holiday_policy_limits_crud_to_admin_and_super_admin(): void
    {
        $holiday = Holiday::factory()->create();
        $employee = User::factory()->create(['role' => \Modules\Identity\Enums\UserRole::Employee]);
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertFalse(Gate::forUser($employee)->allows('create', Holiday::class));
        $this->assertFalse(Gate::forUser($employee)->allows('update', $holiday));
        $this->assertFalse(Gate::forUser($employee)->allows('delete', $holiday));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Holiday::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $holiday));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $holiday));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Holiday::class));
    }

    public function test_admin_can_create_holiday_with_manual_source(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(CreateHoliday::class)
            ->fillForm([
                'date' => '2026-12-25',
                'name' => 'Natal',
                'type' => HolidayType::Company->value,
                'description' => 'Libur internal perusahaan',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('holidays', [
            'date' => '2026-12-25',
            'name' => 'Natal',
            'type' => HolidayType::Company->value,
            'source' => HolidaySource::Manual->value,
            'year' => 2026,
            'is_joint_leave' => false,
            'is_active' => true,
        ]);

        $holiday = Holiday::query()->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'holiday.created',
            'auditable_type' => Holiday::class,
            'auditable_id' => $holiday->id,
            'actor_user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_update_holiday(): void
    {
        $admin = User::factory()->admin()->create();
        $holiday = Holiday::factory()->create([
            'name' => 'Nama Lama',
            'type' => HolidayType::National,
        ]);

        $this->actingAs($admin);

        Livewire::test(EditHoliday::class, ['record' => $holiday->getRouteKey()])
            ->fillForm([
                'date' => '2026-08-17',
                'name' => 'Hari Kemerdekaan',
                'type' => HolidayType::National->value,
                'description' => null,
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('holidays', [
            'id' => $holiday->id,
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan',
            'source' => HolidaySource::Manual->value,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'holiday.updated',
            'auditable_type' => Holiday::class,
            'auditable_id' => $holiday->id,
            'actor_user_id' => $admin->id,
        ]);
    }

    public function test_deleting_holiday_is_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $holiday = Holiday::factory()->create();

        app(HolidayCalendarContract::class)->deleteHoliday((int) $holiday->id, (int) $admin->id);

        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'holiday.deleted',
            'auditable_type' => Holiday::class,
            'auditable_id' => $holiday->id,
            'actor_user_id' => $admin->id,
        ]);
    }

    public function test_api_sync_skips_manual_rows_and_tags_api_rows(): void
    {
        config([
            'services.libur.url' => 'https://use.apiindonesia.id/api/v1/libur',
            'services.libur.key' => 'test-key',
        ]);

        Http::fake([
            '*' => Http::response([
                'data' => [
                    [
                        'id' => 'hol_manual',
                        'date' => '2026-01-01',
                        'name' => 'API Tahun Baru',
                        'is_joint_leave' => 0,
                        'description' => null,
                        'source' => 'API',
                        'is_active' => 1,
                    ],
                    [
                        'id' => 'hol_api',
                        'date' => '2026-03-01',
                        'name' => 'API Diperbarui',
                        'is_joint_leave' => 1,
                        'description' => 'Cuti bersama',
                        'source' => 'API',
                        'is_active' => 1,
                    ],
                ],
            ]),
        ]);

        $manual = Holiday::factory()->create([
            'external_id' => 'hol_manual',
            'name' => 'Manual Tahun Baru',
            'source' => HolidaySource::Manual,
        ]);
        $api = Holiday::factory()->api()->create([
            'external_id' => 'hol_api',
            'name' => 'API Lama',
            'type' => HolidayType::National,
            'is_joint_leave' => false,
        ]);

        $synced = app(HolidayCalendarContract::class)->syncHolidaysFromApi(2026);

        $this->assertSame(1, $synced);
        $this->assertDatabaseHas('holidays', [
            'id' => $manual->id,
            'name' => 'Manual Tahun Baru',
            'source' => HolidaySource::Manual->value,
        ]);
        $this->assertDatabaseHas('holidays', [
            'id' => $api->id,
            'name' => 'API Diperbarui',
            'type' => HolidayType::JointLeave->value,
            'source' => HolidaySource::Api->value,
            'is_joint_leave' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'holiday.updated',
            'auditable_type' => Holiday::class,
            'auditable_id' => $api->id,
            'reason' => 'Sinkronisasi kalender libur dari API.',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'auditable_type' => Holiday::class,
            'auditable_id' => $manual->id,
        ]);
    }

    public function test_sync_action_hidden_without_api_configuration(): void
    {
        config([
            'services.libur.url' => null,
            'services.libur.key' => null,
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(ListHolidays::class)
            ->assertActionHidden('syncHolidays');
    }

    public function test_holiday_sync_is_not_scheduled(): void
    {
        $consoleRoutes = file_get_contents(base_path('routes/console.php'));

        $this->assertIsString($consoleRoutes);
        $this->assertStringNotContainsString('leave:sync-holidays', $consoleRoutes);
    }
}

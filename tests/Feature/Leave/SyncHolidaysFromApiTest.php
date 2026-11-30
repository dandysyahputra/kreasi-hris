<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Leave\Actions\SyncHolidaysFromApi;
use Tests\TestCase;
use UnexpectedValueException;

class SyncHolidaysFromApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_syncs_api_holidays_and_is_idempotent(): void
    {
        config([
            'services.libur.url' => 'https://use.apiindonesia.id/api/v1/libur',
            'services.libur.key' => 'test-key',
        ]);

        Http::fake([
            '*' => Http::response([
                'data' => [
                    [
                        'id' => 'hol_2026_001',
                        'date' => '2026-01-01',
                        'name' => 'Tahun Baru',
                        'type' => 'nasional',
                        'is_joint_leave' => 0,
                        'description' => null,
                        'source' => 'api',
                        'year' => 2026,
                        'is_active' => 1,
                    ],
                ],
            ]),
        ]);

        $action = $this->app->make(SyncHolidaysFromApi::class);

        $this->assertSame(1, $action->handle(2026));
        $action->handle(2026);
        $this->assertDatabaseCount('holidays', 1);
        $this->assertDatabaseHas('holidays', [
            'external_id' => 'hol_2026_001',
            'date' => '2026-01-01',
            'name' => 'Tahun Baru',
            'type' => 'nasional',
            'source' => 'api',
            'year' => 2026,
            'is_active' => 1,
        ]);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-api-key', 'test-key')
            && str_contains($request->url(), 'tahun=2026'));
    }

    public function test_response_without_data_array_is_rejected(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Holiday API response does not contain a data array.');

        $this->app->make(SyncHolidaysFromApi::class)->handle(2026);
    }
}

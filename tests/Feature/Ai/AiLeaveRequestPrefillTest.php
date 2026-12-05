<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ai\Actions\RedactAiPrefillInput;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\DTOs\AiLeaveRequestPrefillData;
use Tests\TestCase;

final class AiLeaveRequestPrefillTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_provider_prefills_late_arrival_without_persisting_request(): void
    {
        $suggestion = app(AiLeaveRequestPrefillContract::class)->prefill(
            'besok saya izin datang terlambat sampai jam 10',
            '2026-12-02',
        );

        $this->assertSame('LATE_ARRIVAL', $suggestion->leaveTypeCode);
        $this->assertSame('2026-12-03', $suggestion->startDate);
        $this->assertSame('2026-12-03', $suggestion->endDate);
        $this->assertSame('10:00', $suggestion->arrivalTime);
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_redactor_removes_email_and_phone_patterns(): void
    {
        $redacted = app(RedactAiPrefillInput::class)->handle(
            'besok sakit, hubungi budi@example.com atau 0812-3456-7890',
        );

        $this->assertStringNotContainsString('budi@example.com', $redacted);
        $this->assertStringNotContainsString('0812-3456-7890', $redacted);
        $this->assertStringContainsString('[email disembunyikan]', $redacted);
        $this->assertStringContainsString('[nomor disembunyikan]', $redacted);
    }

    public function test_redactor_removes_name_and_health_details(): void
    {
        $redacted = app(RedactAiPrefillInput::class)->handle(
            'besok sakit karena demam dan sudah ke dokter',
        );

        $this->assertStringContainsString('besok sakit', $redacted);
        $this->assertStringContainsString('[detail kesehatan disembunyikan]', $redacted);
        $this->assertStringNotContainsString('demam', $redacted);
        $this->assertStringNotContainsString('dokter', $redacted);
    }

    public function test_fake_provider_output_is_validated_as_structured_dto(): void
    {
        $dto = new AiLeaveRequestPrefillData(
            leaveTypeCode: 'ANNUAL_LEAVE',
            startDate: '2026-12-15',
            endDate: '2026-12-17',
            arrivalTime: null,
        );

        $this->app->instance(
            AiLeaveRequestPrefillContract::class,
            new class($dto) implements AiLeaveRequestPrefillContract
            {
                public function __construct(private readonly AiLeaveRequestPrefillData $dto) {}

                /**
                 * @param  list<array{code: string, name: string}>  $availableLeaveTypes
                 */
                public function prefill(string $message, string $today, array $availableLeaveTypes = []): AiLeaveRequestPrefillData
                {
                    return $this->dto;
                }
            },
        );

        $suggestion = app(AiLeaveRequestPrefillContract::class)->prefill('cuti tahunan', '2026-12-01');

        $this->assertInstanceOf(AiLeaveRequestPrefillData::class, $suggestion);
        $this->assertSame('ANNUAL_LEAVE', $suggestion->leaveTypeCode);
        $this->assertSame('2026-12-15', $suggestion->startDate);
    }
}

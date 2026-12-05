<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Ai\Actions\OpenCodeLeaveRequestPrefillProvider;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\Providers\AiServiceProvider;
use RuntimeException;
use Tests\TestCase;
use UnexpectedValueException;

final class OpenCodeLeaveRequestPrefillProviderTest extends TestCase
{
    public function test_it_sends_only_redacted_text_and_today_to_opencode(): void
    {
        config([
            'services.opencode.api_key' => 'test-opencode-key',
            'services.opencode.endpoint' => 'https://opencode.ai/inference/openai/v1/chat/completions',
            'services.opencode.model' => 'big-pickle',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => '{"leave_type_code":"CUSTOM_LEAVE","start_date":"2026-12-15","end_date":"2026-12-17","arrival_time":null}',
                        ],
                    ],
                ],
            ]),
        ]);

        $suggestion = app(OpenCodeLeaveRequestPrefillProvider::class)->prefill(
            'cuti tahunan tanggal 15 Desember, budi@example.com 0812-3456-7890, demam',
            '2026-12-03',
            [['code' => 'CUSTOM_LEAVE', 'name' => 'Izin Keluarga']],
        );

        expect($suggestion->leaveTypeCode)->toBe('CUSTOM_LEAVE')
            ->and($suggestion->startDate)->toBe('2026-12-15')
            ->and($suggestion->endDate)->toBe('2026-12-17');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer test-opencode-key')
            && $request->url() === 'https://opencode.ai/inference/openai/v1/chat/completions'
            && data_get($request->data(), 'model') === 'big-pickle'
            && str_contains((string) data_get($request->data(), 'messages.0.content'), 'Tanggal hari ini: 2026-12-03')
            && str_contains((string) data_get($request->data(), 'messages.0.content'), 'CUSTOM_LEAVE: Izin Keluarga')
            && str_contains((string) data_get($request->data(), 'messages.1.content'), 'cuti tahunan tanggal 15 Desember')
            && str_contains((string) data_get($request->data(), 'messages.1.content'), '[email disembunyikan]')
            && str_contains((string) data_get($request->data(), 'messages.1.content'), '[nomor disembunyikan]')
            && str_contains((string) data_get($request->data(), 'messages.1.content'), '[detail kesehatan disembunyikan]')
            && ! str_contains((string) data_get($request->data(), 'messages.1.content'), 'budi@example.com')
            && ! str_contains((string) data_get($request->data(), 'messages.1.content'), '0812-3456-7890')
            && ! str_contains((string) data_get($request->data(), 'messages.1.content'), 'demam'));
    }

    public function test_it_rejects_malformed_structured_output(): void
    {
        config(['services.opencode.api_key' => 'test-opencode-key']);

        Http::preventStrayRequests();
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'hasil bukan JSON']],
                ],
            ]),
        ]);

        expect(fn () => app(OpenCodeLeaveRequestPrefillProvider::class)->prefill(
            'cuti tahunan besok',
            '2026-12-03',
        ))->toThrow(UnexpectedValueException::class, 'OpenCode AI returned invalid structured output.');
    }

    public function test_it_rejects_leave_type_codes_not_in_the_active_options(): void
    {
        config(['services.opencode.api_key' => 'test-opencode-key']);

        Http::preventStrayRequests();
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => '{"leave_type_code":"REMOVED_LEAVE","start_date":"2026-12-15","end_date":"2026-12-15","arrival_time":null}',
                        ],
                    ],
                ],
            ]),
        ]);

        expect(fn () => app(OpenCodeLeaveRequestPrefillProvider::class)->prefill(
            'izin tanggal 15 Desember',
            '2026-12-03',
            [['code' => 'CURRENT_LEAVE', 'name' => 'Izin Aktif']],
        ))->toThrow(UnexpectedValueException::class, 'OpenCode AI returned an unknown leave type.');
    }

    public function test_it_does_not_expose_the_response_body_when_opencode_fails(): void
    {
        config(['services.opencode.api_key' => 'test-opencode-key']);

        Http::preventStrayRequests();
        Http::fake([
            'https://opencode.ai/inference/openai/v1/chat/completions' => Http::response(
                ['error' => 'private response detail'],
                429,
            ),
        ]);

        expect(fn () => app(OpenCodeLeaveRequestPrefillProvider::class)->prefill(
            'cuti tahunan besok',
            '2026-12-03',
        ))->toThrow(RuntimeException::class, 'OpenCode AI request failed with status 429.');
    }

    public function test_it_binds_the_configured_opencode_provider(): void
    {
        config(['services.ai.prefill_provider' => 'opencode']);

        (new AiServiceProvider($this->app))->register();

        expect(app(AiLeaveRequestPrefillContract::class))
            ->toBeInstanceOf(OpenCodeLeaveRequestPrefillProvider::class);
    }

    public function test_it_requires_an_api_key_before_making_a_request(): void
    {
        config(['services.opencode.api_key' => null]);

        Http::preventStrayRequests();

        expect(fn () => app(OpenCodeLeaveRequestPrefillProvider::class)->prefill(
            'cuti tahunan besok',
            '2026-12-03',
        ))->toThrow(RuntimeException::class, 'OpenCode AI is selected but its API key is not configured.');
    }
}

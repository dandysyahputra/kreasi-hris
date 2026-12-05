<?php

declare(strict_types=1);

namespace Modules\Ai\Actions;

use Illuminate\Support\Facades\Http;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\DTOs\AiLeaveRequestPrefillData;
use RuntimeException;
use UnexpectedValueException;

final class OpenCodeLeaveRequestPrefillProvider implements AiLeaveRequestPrefillContract
{
    public function __construct(
        private readonly RedactAiPrefillInput $redactor,
    ) {}

    /**
     * @param  list<array{code: string, name: string}>  $availableLeaveTypes
     */
    public function prefill(string $message, string $today, array $availableLeaveTypes = []): AiLeaveRequestPrefillData
    {
        $apiKey = config('services.opencode.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('OpenCode AI is selected but its API key is not configured.');
        }

        $leaveTypeOptions = implode("\n", array_map(
            static fn (array $leaveType): string => $leaveType['code'].': '.$leaveType['name'],
            $availableLeaveTypes,
        ));
        $instructions = "Anda membantu menyiapkan saran pengajuan cuti/izin karyawan. Jangan menyetujui atau mengirim pengajuan. Gunakan hanya informasi yang jelas dari pesan. Tanggal hari ini: {$today}. Pilih kode jenis hanya dari daftar aktif di bawah. Kembalikan hanya JSON valid dengan empat key: leave_type_code (string atau null), start_date (YYYY-MM-DD atau null), end_date (YYYY-MM-DD atau null), arrival_time (HH:MM atau null). Jika tidak yakin, gunakan null.\nJenis pengajuan aktif:\n{$leaveTypeOptions}";

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(12)
            ->post((string) config('services.opencode.endpoint'), [
                'model' => (string) config('services.opencode.model'),
                'temperature' => 0,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $instructions,
                    ],
                    [
                        'role' => 'user',
                        'content' => $this->redactor->handle($message),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenCode AI request failed with status '.$response->status().'.');
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($content)) {
            throw new UnexpectedValueException('OpenCode AI response is missing message content.');
        }

        $data = json_decode($content, true);

        $expectedKeys = ['leave_type_code', 'start_date', 'end_date', 'arrival_time'];

        if (! is_array($data)
            || array_diff($expectedKeys, array_keys($data)) !== []
            || array_diff(array_keys($data), $expectedKeys) !== []) {
            throw new UnexpectedValueException('OpenCode AI returned invalid structured output.');
        }

        $leaveTypeCode = $this->nullableString($data, 'leave_type_code');
        $startDate = $this->nullableString($data, 'start_date');
        $endDate = $this->nullableString($data, 'end_date');
        $arrivalTime = $this->nullableString($data, 'arrival_time');

        if ($leaveTypeCode !== null
            && ! in_array($leaveTypeCode, array_column($availableLeaveTypes, 'code'), true)) {
            throw new UnexpectedValueException('OpenCode AI returned an unknown leave type.');
        }

        return new AiLeaveRequestPrefillData(
            leaveTypeCode: $leaveTypeCode,
            startDate: $startDate,
            endDate: $endDate,
            arrivalTime: $arrivalTime,
        );
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function nullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if ($value !== null && ! is_string($value)) {
            throw new UnexpectedValueException('OpenCode AI returned invalid structured output.');
        }

        return $value;
    }
}

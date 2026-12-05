<?php

declare(strict_types=1);

namespace Modules\Ai\Actions;

final class RedactAiPrefillInput
{
    public function handle(string $message): string
    {
        $message = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[email disembunyikan]', $message) ?? $message;
        $message = preg_replace('/(?:\+62|62|0)\s*[0-9][0-9\s\-]{7,12}/', '[nomor disembunyikan]', $message) ?? $message;
        $message = preg_replace('/\bnama saya\s+[^,.]+/iu', 'nama disembunyikan', $message) ?? $message;
        $message = preg_replace('/\bsaya bernama\s+[^,.]+/iu', 'nama disembunyikan', $message) ?? $message;
        $message = preg_replace('/\b(?:karena|dengan gejala|diagnosa|diagnosis|dokter)\b.*$/iu', '[detail kesehatan disembunyikan]', $message) ?? $message;
        $message = preg_replace('/\b(?:demam|flu|batuk|pilek|pusing|mual|muntah|diare|nyeri|luka|cedera|gejala)\b.*$/iu', '[detail kesehatan disembunyikan]', $message) ?? $message;

        return trim(mb_substr($message, 0, 500));
    }
}

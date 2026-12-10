<?php

namespace App\Services;

use App\Models\Problem;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Thin client around the Judge0 HTTP API. */
class Judge
{
    public static function http(int $timeout = 30): PendingRequest
    {
        return Http::timeout($timeout)->baseUrl(rtrim(config('judge.url'), '/'))
            ->withHeaders(array_filter(['X-Auth-Token' => config('judge.auth_token')]));
    }

    public static function memoryKb(Problem $problem, int $languageId): int
    {
        $floor = collect(config('judge.languages'))->firstWhere('id', $languageId)['min_memory_kb'] ?? 0;
        return max($problem->memory_limit_kb, $floor);
    }

    /** Compare program output to the expected output, ignoring trailing whitespace. */
    public static function sameOutput(?string $actual, ?string $expected): bool
    {
        $norm = fn (?string $s) => rtrim(implode("\n", array_map('rtrim', preg_split('/\r\n|\r|\n/', (string) $s))));
        return $norm($actual) === $norm($expected);
    }
}

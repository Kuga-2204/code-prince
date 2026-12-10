<?php

namespace App\Jobs;

use App\Models\Problem;
use App\Services\Judge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** The "Run" button: executes the student's code on sample / custom inputs and stores the outcome for polling. */
class RunSamplesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 110;

    public function __construct(
        private string $runId,
        private int $problemId,
        private int $languageId,
        private string $code,
        private array $inputs,
    ) {}

    public static function key(string $runId): string
    {
        return "run:$runId";
    }

    public function handle(): void
    {
        $problem = Problem::findOrFail($this->problemId);
        $state = Cache::get(self::key($this->runId));
        if (!$state) return;
        Cache::put(self::key($this->runId), ['status' => 'running'] + $state, 600);

        try {
            $raw = $this->judge($problem);
        } catch (\Throwable $e) {
            Log::warning('Run failed: ' . $e->getMessage());
            Cache::put(self::key($this->runId), ['status' => 'error', 'message' => 'The judge is busy or unavailable. Please try again in a moment.'] + $state, 600);
            return;
        }

        $dec = fn ($v) => $v === null ? null : (string) base64_decode($v);
        $samples = $problem->testcases()->where('is_trivial', true)->pluck('expected_output', 'testcase');

        $results = collect($raw)->map(function ($r, $i) use ($dec, $samples) {
            $out = $dec($r['stdout'] ?? null);
            $err = $dec($r['compile_output'] ?? null) ?: $dec($r['stderr'] ?? null);
            $expected = $samples[$this->inputs[$i] ?? ''] ?? null;
            return [
                'status_id' => $r['status_id'] ?? null,
                'output' => $out,
                'error' => ($r['status_id'] ?? 3) === 5 ? 'Time Limit Exceeded' : ($err ?: null),
                'time' => isset($r['time']) ? (int) round($r['time'] * 1000) : null,
                'passed' => $expected === null ? null : trim((string) $out) === trim($expected),
            ];
        })->all();

        Cache::put(self::key($this->runId), ['status' => 'done', 'results' => $results] + $state, 600);
    }

    public function failed(\Throwable $e): void
    {
        $state = Cache::get(self::key($this->runId)) ?? [];
        Cache::put(self::key($this->runId), ['status' => 'error', 'message' => 'Running was interrupted. Please try again.'] + $state, 600);
    }

    private function judge(Problem $problem): array
    {
        $payload = array_map(fn ($in) => [
            'source_code' => base64_encode($this->code),
            'language_id' => $this->languageId,
            'stdin' => base64_encode((string) $in),
            'cpu_time_limit' => $problem->time_limit_ms / 1000,
            'memory_limit' => Judge::memoryKb($problem, $this->languageId),
        ], $this->inputs);

        $res = Judge::http()->post('/submissions/batch?base64_encoded=true', ['submissions' => $payload])->throw();
        $tokens = collect($res->json())->pluck('token')->filter()->implode(',');

        $deadline = microtime(true) + 90;
        do {
            usleep(400_000);
            $poll = Judge::http(15)->get('/submissions/batch', [
                'tokens' => $tokens, 'base64_encoded' => 'true', 'fields' => 'status_id,stdout,stderr,compile_output,time',
            ])->throw()->json('submissions') ?? [];
            $done = $poll && collect($poll)->every(fn ($r) => ($r['status_id'] ?? 1) > 2);
        } while (!$done && microtime(true) < $deadline);

        if (!$done) throw new \RuntimeException('Judge timed out');
        return $poll;
    }
}

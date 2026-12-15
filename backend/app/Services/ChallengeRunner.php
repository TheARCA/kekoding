<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class ChallengeRunner
{
    private const RESULTS = ['passed', 'failed', 'runtime_error', 'time_limit'];

    public function grade(string $source, array $cases): array
    {
        abort_unless(config('challenge_runner.enabled'), 503, 'Penilaian kode server belum diaktifkan.');
        $result = Cache::lock('coding-challenge-runner', 15)->get(fn () => $this->run($source, $cases));
        abort_if($result === false, 503, 'Penilai kode sedang sibuk. Silakan coba lagi.');

        return $result;
    }

    private function run(string $source, array $cases): array
    {
        $node = (new ExecutableFinder)->find(config('challenge_runner.node'));
        abort_unless($node, 503, 'Runtime penilaian kode belum tersedia.');

        $runner = base_path('runner');
        $environment = array_fill_keys(array_keys(getenv() + $_ENV + $_SERVER), false);
        foreach (['SystemRoot', 'WINDIR'] as $name) {
            if (getenv($name) !== false) {
                $environment[$name] = getenv($name);
            }
        }

        $process = new Process([
            $node, '--permission', '--allow-fs-read='.$runner, '--max-old-space-size=64', $runner.'/grade.mjs',
        ], $runner, $environment, json_encode(['source' => $source, 'cases' => $cases], JSON_THROW_ON_ERROR), 8);

        try {
            $process->run();
        } catch (RuntimeException) {
            $this->unavailable();
        }

        $results = json_decode($process->getOutput(), true)['results'] ?? null;
        if (!$process->isSuccessful() || !is_array($results) || !array_is_list($results)
            || count($results) !== count($cases) || array_diff($results, self::RESULTS) !== []) {
            $this->unavailable();
        }

        return $results;
    }

    private function unavailable(): never
    {
        Log::warning('Runtime penilaian coding challenge tidak tersedia.');

        abort(503, 'Runtime penilaian kode belum tersedia.');
    }
}

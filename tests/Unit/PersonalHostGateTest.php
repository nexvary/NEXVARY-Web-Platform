<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class PersonalHostGateTest extends TestCase
{
    public static function suites(): iterable
    {
        foreach (['host-gate', 'hosting-policy', 'public-modes', 'restore-history', 'qa04-mysql'] as $suite) {
            yield $suite => [$suite];
        }
    }

    #[DataProvider('suites')]
    public function test_external_preflight_in_disposable_directories(string $suite): void
    {
        if (PHP_OS_FAMILY !== 'Linux' || ! function_exists('posix_geteuid') || posix_geteuid() === 0) {
            $this->markTestSkipped('Requires an unprivileged Linux test runner.');
        }
        $repo = dirname(__DIR__, 2);
        $runtime = new Process(['python3', '-IB', '-c', 'import sys;sys.exit(sys.version_info < (3,11))']);
        $runtime->setTimeout(10);
        if ($runtime->run() !== 0) {
            $this->markTestSkipped('Requires Python 3.11 or newer.');
        }
        if ($suite === 'public-modes') {
            $digests = [
                '6.41' => 'f0d48be0efb6a8de55690e201877fcaa846c100aa03177746dcd103e8f703c85',
                '6.42' => '78c9224b01131c49b73b2ac30659c9cfd8c9da4ed6a885a5201f139765932b51',
            ];
            foreach ($digests as $version => $digest) {
                $file = $repo.'/docs/personal-site/dist/NEXVARY-ME-1.0.0-rc.'.$version.'.zip';
                self::assertFileExists($file);
                self::assertSame($digest, hash_file('sha256', $file));
            }
        }
        $process = new Process(['python3', '-IB', 'tests/personal/'.$suite.'.py'], $repo);
        $process->setTimeout(150);
        $exit = $process->run();
        if ($suite === 'qa04-mysql' && $exit === 77) {
            $this->markTestSkipped('Disposable MySQL tooling unavailable.');
        }
        self::assertSame(0, $exit, $process->getErrorOutput());
    }
}

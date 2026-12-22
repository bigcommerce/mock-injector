<?php

declare(strict_types = 1);

namespace Tests;

use PHPUnit\Framework\TestCase;

class AutoMockingTestTest extends TestCase
{
    public function testTestShouldNotBeRiskyWhenItHasProphecyExpectations(): void
    {
        [$exitCode, $output] = $this->runDummyTest('testWithProphecyExpectations');

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('OK (1 test, 1 assertion)', $output);
    }

    public function testTestShouldBeRiskyWhenItHasNoAssertions(): void
    {
        [$exitCode, $output] = $this->runDummyTest('testWithoutAssertions');

        $this->assertNotSame(0, $exitCode, $output);
        $this->assertStringContainsString('Risky: 1', $output);
    }

    /**
     * PHPUnit 13 no longer lets a test run another TestCase in-process (TestCase::runBare() is gone),
     * so run the dummy test in a separate PHPUnit process.
     *
     * @return array{int, string} exit code and combined output
     */
    private function runDummyTest(string $method): array
    {
        $command = [
            PHP_BINARY,
            dirname(__DIR__) . '/vendor/phpunit/phpunit/phpunit',
            '--no-configuration',
            '--bootstrap', dirname(__DIR__) . '/vendor/autoload.php',
            '--fail-on-risky',
            '--no-progress',
            '--colors=never',
            '--filter', '/::' . $method . '$/',
            __DIR__ . '/Dummy/DummyTest.php',
        ];

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($process);

        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output];
    }
}

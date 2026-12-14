<?php

declare(strict_types=1);

final class ReleaseWorkflowTest extends \Codeception\Test\Unit
{
    private string $directory;

    protected function _before(): void
    {
        $this->directory = sys_get_temp_dir() . '/homeledger-release-' . bin2hex(random_bytes(8));
        mkdir($this->directory . '/config', 0700, true);
        $this->setVersion('v1.27.0');
        $this->git(['init', '--quiet', '--initial-branch=main']);
        $this->git(['config', 'user.name', 'Release test']);
        $this->git(['config', 'user.email', 'release@example.test']);
        $this->git(['add', 'config/version.php']);
        $this->git(['commit', '--quiet', '-m', 'Synthetic release baseline']);
        $this->git(['tag', 'v27.2.0']);
    }

    protected function _after(): void
    {
        \yii\helpers\FileHelper::removeDirectory($this->directory);
    }

    public function testBootstrapIgnoresLegacyTagsAndRerunsAreIdempotent(): void
    {
        [$status, $output] = $this->release($this->event(10));
        $this->assertSame(0, $status, $output);
        $this->assertStringContainsString('version=v1.27.0', $this->output());
        $this->git(['commit', '--quiet', '--allow-empty', '-m', 'Release-Event: pr-10']);
        $this->git(['tag', 'v1.27.0']);
        [$status, $output] = $this->release($this->event(10));
        $this->assertSame(0, $status, $output);
        $this->assertSame("skip=true\n", $this->output());
        [$status, $output] = $this->release($this->event(1));
        $this->assertSame(0, $status, $output);
        $this->assertStringContainsString('version=v1.27.1', $this->output());
        $this->assertSame('v1.27.1', (require $this->directory . '/config/version.php')['version']);
    }

    public function testLabelsChooseMinorAndMajorWithoutShellInterpolation(): void
    {
        $this->git(['tag', 'v1.27.0']);
        foreach (['minor' => 'v1.28.0', 'major' => 'v2.0.0'] as $type => $expected) {
            $this->setVersion('v1.27.0');
            $event = $this->event();
            $event['pull_request']['labels'] = [['name' => 'release:' . $type]];
            $event['pull_request']['title'] = '$(touch ' . $this->directory . '/must-not-exist)';
            [$status, $output] = $this->release($event);
            $this->assertSame(0, $status, $output);
            $this->assertStringContainsString('version=' . $expected, $this->output());
            $this->assertFileDoesNotExist($this->directory . '/must-not-exist');
        }
    }

    public function testInvalidEventsAndNonMainCheckoutsCannotChangeVersion(): void
    {
        $event = $this->event();
        $event['pull_request']['merged'] = false;
        $this->assertRejected($event);
        $event = $this->event();
        $event['pull_request']['base']['ref'] = 'develop';
        $this->assertRejected($event);
        $event = $this->event();
        $event['pull_request']['labels'] = [['name' => 'release:major'], ['name' => 'release:minor']];
        $this->assertRejected($event);
        $this->git(['switch', '--quiet', '-c', 'fix/test']);
        $this->assertRejected($this->event());
    }

    public function testTagCollisionFailsBeforeChangingTheFile(): void
    {
        $this->git(['tag', 'v1.27.0']);
        $this->git(['tag', 'v1.27.1']);
        $this->assertRejected($this->event());
    }

    public function testManualReleaseIsRestrictedToMainAndKnownIncrements(): void
    {
        [$status, $output] = $this->release(['inputs' => ['bump' => 'patch']], 'workflow_dispatch');
        $this->assertSame(0, $status, $output);
        $this->assertStringContainsString('event=run-123', $this->output());
        [$status] = $this->release(['inputs' => ['bump' => 'major']], 'workflow_dispatch', 'refs/heads/develop');
        $this->assertSame(1, $status);
        [$status] = $this->release(['inputs' => ['bump' => '$(id)']], 'workflow_dispatch');
        $this->assertSame(1, $status);
    }

    public function testAtomicPushPublishesCommitAndTagTogether(): void
    {
        $this->git(['init', '--quiet', '--bare', $this->directory . '/remote.git']);
        $this->git(['remote', 'add', 'origin', $this->directory . '/remote.git']);
        $this->git(['push', '--quiet', 'origin', 'HEAD:refs/heads/main']);
        [$status, $output] = $this->release($this->event());
        $this->assertSame(0, $status, $output);
        $this->git(['add', 'config/version.php']);
        $this->git(['commit', '--quiet', '--allow-empty', '-m', 'Release-Event: pr-20']);
        $this->git(['tag', 'v1.27.0']);
        $this->git(['push', '--quiet', '--atomic', 'origin', 'HEAD:refs/heads/main', 'refs/tags/v1.27.0']);
        [$status, $refs] = $this->runCommand(['git', '--git-dir=' . $this->directory . '/remote.git', 'show-ref']);
        $this->assertSame(0, $status);
        $this->assertStringContainsString('refs/heads/main', $refs);
        $this->assertStringContainsString('refs/tags/v1.27.0', $refs);
    }

    public function testConcurrentBranchChangeDoesNotPublishAnOrphanTag(): void
    {
        $this->git(['init', '--quiet', '--bare', $this->directory . '/remote.git']);
        $this->git(['remote', 'add', 'origin', $this->directory . '/remote.git']);
        $this->git(['push', '--quiet', 'origin', 'HEAD:refs/heads/main']);
        $this->git(['switch', '--quiet', '-c', 'concurrent']);
        $this->git(['commit', '--quiet', '--allow-empty', '-m', 'Another merged PR']);
        $this->git(['push', '--quiet', 'origin', 'HEAD:refs/heads/main']);
        $this->git(['switch', '--quiet', 'main']);
        [$status, $output] = $this->release($this->event());
        $this->assertSame(0, $status, $output);
        $this->git(['add', 'config/version.php']);
        $this->git(['commit', '--quiet', '--allow-empty', '-m', 'Release-Event: pr-20']);
        $this->git(['tag', 'v1.27.0']);
        [$status] = $this->runCommand(['git', 'push', '--atomic', 'origin', 'HEAD:refs/heads/main', 'refs/tags/v1.27.0']);
        $this->assertNotSame(0, $status);
        [$status] = $this->runCommand(['git', '--git-dir=' . $this->directory . '/remote.git', 'show-ref', '--verify', '--quiet', 'refs/tags/v1.27.0']);
        $this->assertSame(1, $status);
    }

    private function assertRejected(array $event): void
    {
        $before = file_get_contents($this->directory . '/config/version.php');
        [$status] = $this->release($event);
        $this->assertSame(1, $status);
        $this->assertSame('', $this->output());
        $this->assertSame($before, file_get_contents($this->directory . '/config/version.php'));
    }

    private function event(int $number = 20): array
    {
        return ['action' => 'closed', 'number' => $number,
            'pull_request' => ['merged' => true, 'base' => ['ref' => 'main'], 'labels' => []]];
    }

    private function setVersion(string $version): void
    {
        file_put_contents($this->directory . '/config/version.php', "<?php return ['version' => '$version'];\n");
    }

    private function output(): string
    {
        return file_get_contents($this->directory . '/output');
    }

    private function release(array $event, string $name = 'pull_request', string $ref = 'refs/heads/main'): array
    {
        file_put_contents($this->directory . '/event.json', json_encode($event, JSON_THROW_ON_ERROR));
        file_put_contents($this->directory . '/output', '');
        return $this->runCommand([PHP_BINARY, dirname(__DIR__, 2) . '/scripts/release-version.php'], [
            'GITHUB_EVENT_NAME' => $name, 'GITHUB_REF' => $ref, 'GITHUB_RUN_ID' => '123',
            'GITHUB_EVENT_PATH' => $this->directory . '/event.json', 'GITHUB_OUTPUT' => $this->directory . '/output',
        ]);
    }

    private function git(array $arguments): void
    {
        [$status, $output] = $this->runCommand(array_merge(['git'], $arguments));
        $this->assertSame(0, $status, $output);
    }

    private function runCommand(array $command, array $environment = []): array
    {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes,
            $this->directory, array_merge(getenv(), $environment));
        if (!is_resource($process)) throw new RuntimeException('Unable to start isolated test command.');
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        return [proc_close($process), $output];
    }
}

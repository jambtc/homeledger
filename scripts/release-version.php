<?php

declare(strict_types=1);

use app\scripts\ReleaseVersion;

require __DIR__ . '/ReleaseVersion.php';

/** Execute fixed Git operations without passing event content to a shell. */
function releaseGit(array $arguments): array
{
    $process = proc_open(array_merge(['git'], $arguments), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Unable to start Git.');
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), trim($output), trim($error)];
}

try {
    $eventPath = getenv('GITHUB_EVENT_PATH');
    $outputPath = getenv('GITHUB_OUTPUT');
    if (!$eventPath || !$outputPath) throw new RuntimeException('GitHub event and output paths are required.');
    $event = json_decode(file_get_contents($eventPath), true, 512, JSON_THROW_ON_ERROR);
    if (getenv('GITHUB_EVENT_NAME') === 'pull_request') {
        $pr = $event['pull_request'] ?? [];
        if (($event['action'] ?? null) !== 'closed' || ($pr['merged'] ?? false) !== true
            || ($pr['base']['ref'] ?? null) !== 'main' || !is_int($event['number'] ?? null) || $event['number'] <= 0) {
            throw new RuntimeException('Only merged main pull requests may release.');
        }
        $type = ReleaseVersion::bumpType($pr['labels'] ?? []);
        $key = 'pr-' . $event['number'];
    } elseif (getenv('GITHUB_EVENT_NAME') === 'workflow_dispatch' && getenv('GITHUB_REF') === 'refs/heads/main') {
        $type = $event['inputs']['bump'] ?? 'patch';
        $runId = getenv('GITHUB_RUN_ID');
        if (!is_string($type) || !in_array($type, ['patch', 'minor', 'major'], true)
            || !$runId || !ctype_digit($runId)) throw new RuntimeException('Invalid manual release.');
        $key = 'run-' . $runId;
    } else {
        throw new RuntimeException('Unsupported release event.');
    }

    [$status, $head] = releaseGit(['symbolic-ref', '--short', 'HEAD']);
    if ($status !== 0 || $head !== 'main') throw new RuntimeException('Release checkout must be main.');
    [$status, $existing] = releaseGit(['log', '-1', '--format=%H', '--extended-regexp', '--grep=^Release-Event: ' . $key . '$']);
    if ($status !== 0) throw new RuntimeException('Unable to inspect release history.');
    if ($existing !== '') {
        if (file_put_contents($outputPath, "skip=true\n", FILE_APPEND) === false) {
            throw new RuntimeException('Unable to write release metadata.');
        }
        echo "Release event already published; keeping the existing version.\n";
        exit(0);
    }

    $config = require getcwd() . '/config/version.php';
    $current = $config['version'] ?? '';
    // Validate before using the value as a Git ref.
    ReleaseVersion::next($current, $type, true);
    [$status] = releaseGit(['show-ref', '--verify', '--quiet', 'refs/tags/' . $current]);
    if (!in_array($status, [0, 1], true)) throw new RuntimeException('Unable to inspect release tags.');
    $next = ReleaseVersion::next($current, $type, $status === 0);
    [$status] = releaseGit(['show-ref', '--verify', '--quiet', 'refs/tags/' . $next]);
    if ($status !== 1) throw new RuntimeException('The requested release tag already exists or cannot be checked.');

    if (file_put_contents('config/version.php', "<?php\nreturn [\n    'version' => '" . $next . "',\n];\n") === false
        || file_put_contents($outputPath, "version=$next\nevent=$key\nskip=false\n", FILE_APPEND) === false) {
        throw new RuntimeException('Unable to write release metadata.');
    }
    echo "Release $next ($type).\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Release preparation failed: ' . $error->getMessage() . "\n");
    exit(1);
}

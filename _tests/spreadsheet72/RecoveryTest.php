<?php
// Run under an unprivileged CLI user in a fresh, dedicated test directory.
// Default mode intercepts file removals and records candidates only.
namespace {
    if (PHP_SAPI !== 'cli' || !isset($argv[1]) || !function_exists('pcntl_fork')) {
        exit(2);
    }
    define('TEST_ROOT', realpath($argv[1]));
    if (!TEST_ROOT || !mkdir(TEST_ROOT . '/sheet72-private', 0700)) {
        exit(3);
    }
    function get_file_base() { return TEST_ROOT . '/site'; }
    putenv('SHEET72=test');
    putenv('SHEET72_CLEANUP=apply');
    define('APPLY_TEST', ($argv[2] ?? '') === '--apply');
    require __DIR__ . '/Scratch.php';
}
namespace Extended\Packaged72 {
    function unlink($path)
    {
        $GLOBALS['selected'][] = $path;
        return !APPLY_TEST || \unlink($path);
    }

    function rmdir($path)
    {
        return !APPLY_TEST || \rmdir($path);
    }

    function verify($result)
    {
        if (!$result) {
            throw new \RuntimeException('Recovery assertion failed');
        }
    }

    $root = TEST_ROOT . '/sheet72-private';
    $other = $root . '/job-' . str_repeat('a', 32);
    mkdir($other, 0700);
    file_put_contents($other . '/unrelated', 'keep');
    $GLOBALS['selected'] = [];
    $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    $pid = pcntl_fork();
    verify($pid !== -1);
    if ($pid === 0) {
        fclose($pair[0]);
        Scratch::during(function () use ($pair) {
            $files = [];
            for ($i = 0; $i < 4; $i++) {
                $files[] = $stream = Scratch::stream();
                verify(fwrite($stream, 'synthetic') === 9);
            }
            fwrite($pair[1], "ready\n");
            sleep(15);
        });
        exit(4);
    }
    fclose($pair[1]);
    verify(fgets($pair[0]) === "ready\n");
    $expected = array_values(array_diff(glob($root . '/job-*/*'), [$other . '/unrelated']));
    verify(count($expected) === 4 && Scratch::recover() === 0 && !$GLOBALS['selected']);
    // Use a child-owned SIGKILL via an external executable on builds without POSIX.
    if (function_exists('posix_kill')) {
        verify(posix_kill($pid, SIGKILL));
    } else {
        $process = proc_open(['/bin/kill', '-KILL', (string)$pid], [], $pipes);
        verify(proc_close($process) === 0);
    }
    verify(pcntl_waitpid($pid, $status) === $pid && pcntl_wtermsig($status) === SIGKILL);
    verify(Scratch::recover() === 1);
    sort($GLOBALS['selected']);
    sort($expected);
    verify($GLOBALS['selected'] === $expected && file_get_contents($other . '/unrelated') === 'keep');
    if (APPLY_TEST) {
        verify(!is_dir(dirname($expected[0])) && Scratch::recover() === 0);
        \unlink($other . '/unrelated');
        \rmdir($other);
        \rmdir($root);
    }
    echo PHP_VERSION, APPLY_TEST ? ' applied' : ' preview', " recovery passed\n";
}

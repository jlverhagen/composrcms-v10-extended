<?php
// Run with the installed CMS root as the only argument.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
error_reporting(E_ALL);
set_error_handler(function ($number, $message) {
    throw new ErrorException($message, 0, $number);
});
require_once $argv[1] . '/_tests/simpletest/test_case.php';

$test = new class {
    public $errors = [];
    public $missed = [];

    public function error($severity, $message, $file, $line)
    {
        $this->errors[] = [$message, $line];
    }

    public function assert($expected, $actual, $message)
    {
        $this->missed[] = [$expected, $actual];
    }
};
$queue = new SimpleErrorQueue();
$queue->setTestCase($test);
$queue->tally();
$queue->add(E_USER_WARNING, 'first', 'fixture.php', 1);
$queue->add(E_USER_NOTICE, 'second', 'fixture.php', 2);
$queue->expectError('missing', '%s');
$queue->tally();
$queue->tally();
if ($test->errors !== [['first', 1], ['second', 2]] || $test->missed !== [['missing', false]]) {
    throw new RuntimeException('Unexpected queue contents or order');
}
echo PHP_VERSION . " queue OK\n";

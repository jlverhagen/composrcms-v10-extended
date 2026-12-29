<?php
declare(strict_types=1);

namespace Extended\OfflineXFeed;

require __DIR__ . '/contract.php';

set_error_handler(static function (int $level, string $message): never {
    throw new \ErrorException($message, 0, $level);
});
$checks = 0;
function check(bool $pass): void
{
    global $checks;
    ++$checks;
    if (!$pass) {
        throw new \RuntimeException('Check ' . $checks);
    }
}

$args = [true, 'recent', 'café & #example', 5, 'site1-gen1', 'default', 'EN'];
$request = plan(...$args);
check(plan(...array_replace($args, [0 => false])) === null);
check(str_ends_with($request['url'], 'query=caf%C3%A9%20%26%20%23example'));
check(plan(...$args) === $request);
foreach ([[2 => 'another'], [3 => 2], [4 => 'site1-gen2'], [5 => 'custom'], [6 => 'FR'], [1 => 'timeline', 2 => '1']] as $delta) {
    check(plan(...array_replace($args, $delta))['key'] !== $request['key']);
}
foreach ([[1 => 'legacy'], [1 => 'timeline', 2 => '01'], [2 => ' '], [2 => "a\nb"], [2 => str_repeat('x', 513)], [3 => 0], [3 => 11], [5 => '../']] as $delta) {
    try {
        plan(...array_replace($args, $delta));
        check(false);
    } catch (\InvalidArgumentException) {
        check(true);
    }
}

$now = 1735689600;
$first = ['id' => '1', 'username' => 'alice', 'name' => 'Alice', 'protected' => false];
$second = ['id' => '2', 'username' => 'bob', 'name' => 'Bob', 'protected' => false];
$a = ['id' => '1234567890123456789', 'author_id' => '1', 'text' => '<raw> & 😀', 'created_at' => '2024-12-31T23:59:59.123Z', 'possibly_sensitive' => false];
$b = array_replace($a, ['id' => '33', 'author_id' => '2', 'created_at' => '2025-01-01T00:00:00Z']);
$fixture = static fn(array $posts, ?array $users = null): string => json_encode([
    'data' => $posts, 'includes' => ['users' => $users ?? [$second, $first]], 'meta' => ['result_count' => count($posts)],
], JSON_THROW_ON_ERROR);
$decode = static fn(string $json): array => decode_page(200, $json, $now, $request);
$body = $fixture([$a, $a, $b]);
$rows = $decode($body)['rows'];
check(count($rows) === 2);
check($rows[0]['text'] === $a['text'] && $rows[0]['created'] === $now - 1);
check($rows[0]['permalink'] === 'https://x.com/alice/status/1234567890123456789');
check($rows[1]['profile'] === 'https://x.com/bob' && $rows[1]['created'] === $now);
$timeline = plan(true, 'timeline', '2', 5, 'site1-gen1', 'default', 'EN');
check(str_starts_with($timeline['url'], 'https://api.x.com/2/users/2/tweets?'));
check(decode_page(200, $body, $now, $timeline)['rows'] === [$rows[1]]);
check(decode_page(200, $body, $now, plan(...array_replace($args, [3 => 1])))['rows'] === [$rows[0]]);
foreach ([['id' => 33], ['id' => '0'], ['author_id' => null], ['text' => []], ['possibly_sensitive' => true],
          ['referenced_tweets' => []], ['created_at' => null], ['created_at' => '2025-02-30T00:00:00Z'],
          ['created_at' => '2025-01-01T00:00:01Z'], ['created_at' => 'now']] as $delta) {
    check($decode($fixture([$a, array_replace($b, $delta)]))['rows'] === [$rows[0]]);
}
check(timestamp('2024-02-30T00:00:00Z', $now) === null);
foreach ([[], [null], [$first, $first], [array_replace($first, ['protected' => true])],
          [array_replace($first, ['username' => 'a/b'])], [array_replace($first, ['name' => null])]] as $users) {
    check($decode($fixture([$a], $users))['state'] === 'filtered');
}
check($decode($fixture([null, [], 1, $b]))['rows'] === [$rows[1]]);
check($decode('{"meta":{"result_count":0}}')['state'] === 'empty');
foreach (['null', '[]', '{', '{"data":null,"meta":{"result_count":0}}', '{"data":{},"meta":{"result_count":0}}',
          '{"errors":[{}],' . substr($body, 1), $fixture(array_fill(0, 11, $a)), str_repeat('a', 1048577)] as $bad) {
    check($decode($bad)['state'] === 'invalid');
}
foreach ([401 => 'access', 402 => 'billing', 403 => 'access', 429 => 'limited', 503 => 'unavailable', 302 => 'unavailable'] as $status => $reason) {
    check(decode_page($status, '<provider detail>', $now, $request) === ['state' => $reason, 'rows' => []]);
}
echo PHP_VERSION, ' PASS ', $checks, PHP_EOL;

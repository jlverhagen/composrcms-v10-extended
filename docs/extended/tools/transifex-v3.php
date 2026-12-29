<?php
// CLI only. The only wired transport is an exact synthetic transcript.
namespace Extended\TranslationPreview;

require_once __DIR__ . '/transifex-preview.php';

const API = 'https://rest.api.transifex.com';
const JOBS = API . '/resource_translations_async_downloads';
const MEDIA = 'application/vnd.api+json';

function private_json(string $path, int $limit = 1048576): array
{
    $hashes = [];
    check(realpath($path) === $path && fileowner($path) === fileowner('/proc/self'), 'Private file required');
    $raw = read_input(dirname($path), basename($path), true, true, $hashes, $limit);
    return json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
}

interface Transport
{
    public function request(string $method, string $url, array $headers, ?array $body): array;
    public function now(): int;
    public function delay(int $seconds): void;
}

// No URL is opened. Authentication is represented only by a boolean in fixtures.
final class Transcript implements Transport
{
    private int $index = 0;

    public function __construct(private array $rows, private int $time) {}
    public function now(): int { return $this->time; }
    public function delay(int $seconds): void { $this->time += $seconds; }

    public function request(string $method, string $url, array $headers, ?array $body): array
    {
        $row = $this->rows[$this->index++];
        check($row['request'] === [$method, $url, isset($headers['Authorization']), $body], 'Unexpected request');
        check($row['request'][2] ? $headers['Accept'] === MEDIA : !$headers, 'Unexpected headers');
        if ($row['response'] === 'interrupt') {
            exit(75); // Simulated process loss after sending the request.
        }
        return $row['response'];
    }
}

function selection(string $core, string $work, array $config): array
{
    validate_roots($core, $work);
    check(array_is_list($config) && count($config) === 5, 'Expected explicit mapping');
    [$org, $project, $locale, $lang, $files] = $config;
    check(array_is_list($files) && $files && count($files) <= 128, 'Expected selected resources');
    $targets = $ids = $items = [];
    foreach ($files as $file) {
        check(array_is_list($file) && count($file) === 3, 'Invalid mapping');
        [$resource, $format, $stem] = $file;
        foreach ([$org, $project, $locale, $lang, $resource, $stem] as $slug) {
            check(is_string($slug), 'Expected string');
        }
        $mode = match ($format) { 'txt' => 'preview-page', 'ini' => 'preview' };
        $args = ['', $mode, $core, $work, $org, $project, $resource, $locale, $lang, $stem];
        validate_mapping($args);
        check(!isset($ids[strtolower($resource)]) && !isset($targets["$stem.$format"]), 'Duplicate mapping');
        $ids[strtolower($resource)] = $targets["$stem.$format"] = true;
        $hashes = [];
        if ($format === 'ini') {
            read_ini($core, "lang/EN/$stem.ini", true, false, $hashes);
        } else {
            $source = read_input($core, "pages/comcode_custom/EN/$stem.txt", false, false, $hashes);
            if ($source === null) {
                read_input($core, "pages/comcode/EN/$stem.txt", true, false, $hashes);
            }
        }
        $items["o:$org:p:$project:r:$resource"] = ["$org/$project/$resource/$locale.$format", $args];
    }
    return $items;
}

function document(array $response, int $status): array
{
    check($response['status'] === $status && $response['type'] === MEDIA, 'Unexpected API response');
    $doc = json_decode($response['body'], false, 32, JSON_THROW_ON_ERROR);
    check(is_object($doc) && !property_exists($doc, 'errors'), 'Invalid document');
    return (array)$doc;
}

final class ExportBatch
{
    private array $state;
    private ?string $previous = null;

    public function __construct(private Transport $client, private string $work, private string $digest) {}

    private function save(): void
    {
        $this->state['updated'] = $this->client->now();
        $bytes = json_encode($this->state, JSON_THROW_ON_ERROR);
        publish($this->work . '/jobs.json', $bytes, 0600, $this->previous);
        $this->previous = hash('sha256', $bytes);
    }

    private function wait(int $attempt, ?string $retry = null): void
    {
        $seconds = min(10, 1 << min(4, $attempt)) + random_int(0, 1);
        if ($retry !== null) {
            check(preg_match('/^[0-9]{1,3}$/D', $retry) === 1, 'Unrecognized retry interval');
            $seconds = max($seconds, (int)$retry);
        }
        check($this->client->now() + $seconds < $this->state['deadline'], 'Deadline');
        $this->client->delay($seconds);
    }

    private function read(string $url, bool $delivery = false, bool $poll = false): array
    {
        for ($attempt = 0; ; $attempt++) {
            check($this->client->now() < $this->state['deadline'], 'Deadline');
            if ($poll) {
                check(++$this->state['polls'] <= 20, 'Poll limit');
                $this->save();
            }
            $headers = $delivery ? [] : ['Accept' => MEDIA, 'Authorization' => 'Bearer synthetic'];
            $r = $this->client->request('GET', $url, $headers, null);
            $status = $r['status'];
            check(is_int($status) && strlen($r['body'] ?? '') <= ($delivery ? 1048576 : 2097152)
                && ($r['encoding'] ?? 'identity') === 'identity', 'Invalid response');
            if ($status !== 0 && $status !== 429 && ($status < 500 || $status > 599)) {
                return $r;
            }
            check($attempt < 3, 'Retry limit');
            $this->wait($attempt, $r['retry'] ?? null);
        }
    }

    private function discover(string $project, array $items): void
    {
        $base = API . '/resources?filter[project]=' . rawurlencode($project);
        $url = $base;
        $seen = $pages = [];
        do {
            check(!isset($pages[$url]) && count($pages) < 20 &&
                preg_match('~^' . preg_quote($base, '~') . '(?:&page\[cursor\]=[a-zA-Z0-9._%=-]{1,512})?$~D', $url) === 1, 'Invalid pagination');
            $pages[$url] = true;
            $doc = document($this->read($url), 200);
            check(is_array($doc['data']) && property_exists($doc['links'], 'next'), 'Invalid list');
            foreach ($doc['data'] as $row) {
                $parent = $row->relationships->project->data;
                check($row->type === 'resources' && $parent->type === 'projects' && $parent->id === $project &&
                    str_starts_with($row->id, $project . ':r:') && !isset($seen[strtolower($row->id)]), 'Invalid resource');
                $seen[strtolower($row->id)] = true;
                unset($items[$row->id]);
            }
            $url = $doc['links']->next;
            check($url === null || is_string($url), 'Invalid next link');
        } while ($url !== null);
        check(!$items, 'Missing resources');
    }

    private function submit(string $id, string $locale): void
    {
        $this->state['phase'] = 'intent';
        $this->state['deadline'] = $this->client->now() + 300;
        $this->state['polls'] = 0;
        $this->save();
        $body = ['data' => ['type' => 'resource_translations_async_downloads', 'relationships' => [
            'resource' => ['data' => ['type' => 'resources', 'id' => $id]],
            'language' => ['data' => ['type' => 'languages', 'id' => 'l:' . $locale]],
        ]]];
        $r = $this->client->request('POST', JOBS, ['Accept' => MEDIA, 'Content-Type' => MEDIA, 'Authorization' => 'Bearer synthetic'], $body);
        check(strlen($r['body']) <= 2097152 && ($r['encoding'] ?? 'identity') === 'identity', 'Invalid response');
        $job = document($r, 202)['data'];
        check($job->type === $body['data']['type'] && is_string($job->id) &&
            preg_match('/^[a-zA-Z0-9_-]{1,128}$/D', $job->id) && !in_array($job->id, $this->state['jobs'], true), 'Invalid job');
        $this->state['jobs'][$id] = $job->id;
        $this->state['phase'] = 'poll';
        $this->save();
    }

    private function download(string $job): string
    {
        while (true) {
            $r = $this->read(JOBS . '/' . $job, false, true);
            if ($r['status'] === 303) {
                if (isset($r['location'])) {
                    check(preg_match('~^https://delivery\.invalid/[A-Za-z0-9._/?&=%+-]{1,4096}$~D', $r['location']), 'Unapproved location');
                    $file = $this->read($r['location'], true);
                    if (!in_array($file['status'], [403, 404, 410], true)) {
                        check($file['status'] === 200 && in_array($file['type'], ['text/plain', 'application/octet-stream'], true)
                            && trim($file['body']) !== '' && !preg_match('/^\s*(?:<|PK\x03\x04)/', $file['body']), 'Invalid delivery');
                        return $file['body'];
                    }
                }
            } else {
                $data = document($r, 200)['data'];
                check($data->type === 'resource_translations_async_downloads' && $data->id === $job &&
                    in_array($data->attributes->status, ['pending', 'processing'], true), 'Job stopped');
            }
            $this->wait($this->state['polls'], $r['retry'] ?? null);
        }
    }

    private function verify(string $stage, string $relative, array $args): array
    {
        $hashes = [];
        read_input($stage, $relative, true, true, $hashes);
        check(filesize("$stage/$relative") === $this->state['files'][$relative]['size'] &&
            $hashes[$relative] === $this->state['files'][$relative]['sha256'], 'Stage changed');
        $args[3] = $stage;
        $report = preview($args);
        return $report['groups'];
    }

    private function directories(string $stage, string $relative): void
    {
        $dir = $stage;
        foreach (explode('/', dirname($relative)) as $part) {
            $dir .= '/' . $part;
            if (!file_exists($dir)) {
                check(mkdir($dir, 0700), 'Cannot create directory');
                sync_directory(dirname($dir));
            }
            validate_roots($this->core, $dir);
        }
    }

    private function stage(string $stage, string $relative, string $bytes): void
    {
        $this->directories($stage, $relative);
        $hash = hash('sha256', $bytes);
        check(array_sum(array_column($this->state['files'], 'size')) + strlen($bytes) <= 8388608, 'Batch limit');
        $this->state['files'][$relative] = ['raw' => $hash, 'sha256' => $hash, 'size' => strlen($bytes)];
        $this->state['phase'] = 'writing';
        $this->save();
        publish("$stage/$relative", $bytes, 0600, null);
    }

    // Only a prefix of the ordered selection can have been staged. A single
    // outstanding job is possible, and only in the polling phase.
    private function resume(array $items): void
    {
        $s = $this->state;
        $count = count($s['files']);
        $jobs = count($s['jobs']);
        check($s['version'] === 1 && $s['selection'] === $this->digest &&
            in_array($s['phase'], ['next', 'poll', 'writing', 'complete'], true) &&
            ($s['phase'] !== 'complete' || $count === count($items)) &&
            ($s['phase'] !== 'writing' || $count > 0) &&
            $jobs === $count + (int)($s['phase'] === 'poll') &&
            array_keys($s['jobs']) === array_slice(array_keys($items), 0, $jobs) &&
            array_keys($s['files']) === array_slice(array_column($items, 0), 0, $count) &&
            count(array_unique($s['jobs'])) === $jobs, 'Reconciliation required');
        foreach ($s['jobs'] as $job) {
            check(is_string($job) && preg_match('/^[a-zA-Z0-9_-]{1,128}$/D', $job), 'Invalid stored job');
        }
        foreach ($s['files'] as $file) {
            check(is_int($file['size']) && $file['size'] > 0 && $file['size'] <= 1048576 &&
                $file['raw'] === $file['sha256'], 'Invalid file record');
        }
        if ($jobs) {
            check(is_int($s['polls']) && $s['polls'] >= 0 && $s['polls'] <= 20, 'Invalid poll count');
        }
        check(is_int($s['updated']) && is_int($s['deadline']) && $s['deadline'] <= $s['updated'] + 300, 'Invalid time');
        $this->client->delay(max(0, $s['updated'] - $this->client->now()));
    }

    private string $core;

    public function run(string $core, array $items): array
    {
        $this->core = $core;
        $journal = $this->work . '/jobs.json';
        $stage = $this->work . '/pending';
        $ready = $this->work . '/ready';
        if (file_exists($journal)) {
            $this->state = private_json($journal);
            $this->previous = hash_file('sha256', $journal);
            $this->resume($items);
        } else {
            check(count(scandir($this->work)) === 2, 'Expected empty batch');
            $this->state = ['version' => 1, 'selection' => $this->digest, 'created' => $this->client->now(),
                'deadline' => $this->client->now() + 300, 'jobs' => [], 'files' => [], 'phase' => 'next'];
            $this->discover(explode(':r:', array_key_first($items))[0], $items);
            check(mkdir($stage, 0700), 'Cannot create batch');
            $this->save();
        }
        check(!is_link($ready) && !is_link($stage), 'Invalid stage');
        if (file_exists($ready)) {
            check(!file_exists($stage) && $this->state['phase'] === 'complete', 'Unexpected stage');
            $stage = $ready;
        }
        validate_roots($core, $stage);
        $reports = [];
        foreach ($items as $id => [$relative, $args]) {
            if (!isset($this->state['files'][$relative])) {
                if ($this->state['phase'] === 'next') {
                    $this->submit($id, $args[7]);
                }
                check($this->state['phase'] === 'poll', 'Inconsistent state');
                try {
                    $bytes = $this->download($this->state['jobs'][$id]);
                } catch (\Throwable $error) {
                    $this->state['phase'] = 'stopped';
                    $this->save();
                    throw $error;
                }
                $this->stage($stage, $relative, $bytes);
            } elseif ($this->state['phase'] === 'writing' && array_key_last($this->state['files']) === $relative &&
                !file_exists("$stage/$relative")) {
                $bytes = $this->download($this->state['jobs'][$id]);
                check(hash('sha256', $bytes) === $this->state['files'][$relative]['raw'], 'Delivery changed');
                $this->directories($stage, $relative);
                publish("$stage/$relative", $bytes, 0600, null);
            }
            $reports[$relative] = $this->verify($stage, $relative, $args);
            if ($this->state['phase'] === 'writing' && array_key_last($this->state['files']) === $relative) {
                $this->state['phase'] = 'next';
                $this->save();
            }
        }
        if ($stage !== $ready) {
            check(in_array($this->state['phase'], ['next', 'complete'], true), 'Incomplete batch');
            $this->state['phase'] = 'complete';
            $this->save();
            check(!file_exists($ready) && !is_link($ready) && rename($stage, $ready), 'Cannot finalize');
            sync_directory($this->work);
        }
        return ['synthetic' => true, 'stage' => $ready, 'review' => $reports];
    }
}

function adapter(array $argv): array
{
    check(count($argv) === 5 || count($argv) === 7, 'Invalid arguments');
    [, $mode, $core, $work, $map] = $argv;
    umask(0077);
    $items = selection($core, $work, private_json($map));
    check(fileowner($work) === fileowner('/proc/self'), 'Private batch required');
    $digest = hash('sha256', json_encode($items, JSON_THROW_ON_ERROR));
    if ($mode === 'plan' && count($argv) === 5) {
        return ['selection' => $digest, 'operations' => ['list resources', 'submit and poll exports', 'stage for review'], 'items' => $items];
    }
    check($mode === 'simulate' && count($argv) === 7 && hash_equals($digest, $argv[6]), 'Confirmation required');
    $lock = fopen($work, 'r');
    check(flock($lock, LOCK_EX | LOCK_NB), 'Batch busy');
    $client = new Transcript(private_json($argv[5], 33554432), time());
    return (new ExportBatch($client, $work, $digest))->run($core, $items);
}

set_error_handler(static function () { throw new \RuntimeException('Input unavailable'); });
try {
    echo json_encode(adapter($argv), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), "\n";
} catch (\Throwable $error) {
    fwrite(STDERR, "Synthetic export stopped. Review the private mapping, transcript and job state before retrying.\n");
    exit(1);
}

<?php
declare(strict_types=1);

namespace Extended\OfflineXFeed;

if (PHP_SAPI !== 'cli') {
    exit;
}

// Offline prototype. No transport, secrets, CMS bootstrap, rendering or persistent cache.
function valid_id(mixed $value): bool
{
    return is_string($value) && preg_match('/\A[1-9][0-9]{0,18}\z/', $value) === 1;
}

function plan(bool $enabled, string $mode, string $source, int $count, string $credentialRevision, string $template, string $locale): ?array
{
    if (!$enabled) {
        return null;
    }
    foreach ([$credentialRevision, $template, $locale] as $label) {
        if (!preg_match('/\A[a-zA-Z0-9_.-]{1,64}\z/', $label)) {
            throw new \InvalidArgumentException('invalid_label');
        }
    }
    if ($count < 1 || $count > 10) {
        throw new \InvalidArgumentException('invalid_count');
    }
    $params = [
        'max_results' => 10,
        'expansions' => 'author_id',
        'tweet.fields' => 'author_id,created_at,entities,referenced_tweets,possibly_sensitive',
        'user.fields' => 'username,name,protected,profile_image_url',
    ];
    if ($mode === 'timeline' && valid_id($source)) {
        $path = '/users/' . $source . '/tweets';
    } elseif ($mode === 'recent' && strlen($source) <= 512 && trim($source) !== '' &&
        preg_match('/\A[^\p{Cc}]+\z/u', $source) === 1) {
        $path = '/tweets/search/recent';
        $params['query'] = $source;
    } else {
        throw new \InvalidArgumentException('invalid_source');
    }
    $url = 'https://api.x.com/2' . $path . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    // Revision is an opaque site-specific configuration generation, never a token.
    return [
        'url' => $url,
        'limit' => $count,
        'author' => $mode === 'timeline' ? $source : null,
        'key' => hash('sha256', json_encode(['v1', $url, $count, $credentialRevision, $template, $locale], JSON_THROW_ON_ERROR)),
    ];
}

function timestamp(mixed $value, int $now): ?int
{
    if (!is_string($value) || !preg_match('/\A[1-9]\d{3}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d{1,6})?Z\z/', $value)) {
        return null;
    }
    $date = \DateTimeImmutable::createFromFormat(str_contains($value, '.') ? '!Y-m-d\TH:i:s.u\Z' : '!Y-m-d\TH:i:s\Z', $value, new \DateTimeZone('UTC'));
    if (!$date || \DateTimeImmutable::getLastErrors() !== false || $date->getTimestamp() > $now) {
        return null;
    }
    return $date->getTimestamp();
}

function decode_page(int $status, string $body, int $now, array $request): array
{
    $limit = $request['limit'];
    $failure = static fn(string $reason): array => ['state' => $reason, 'rows' => []];
    if ($status !== 200) {
        return $failure(match ($status) {
            401, 403 => 'access',
            402 => 'billing',
            429 => 'limited',
            default => 'unavailable',
        });
    }
    if ($limit < 1 || $limit > 10 || strlen($body) > 1048576) {
        return $failure('invalid');
    }
    // Preserve the distinction between a JSON object and an array. Numeric IDs are invalid.
    $page = json_decode($body, false, 32);
    if (!is_object($page) || property_exists($page, 'errors') || property_exists($page, 'error')) {
        return $failure('invalid');
    }
    $count = $page->meta->result_count ?? null;
    $posts = property_exists($page, 'data') ? $page->data : [];
    if (!is_array($posts) || count($posts) !== $count || $count > 10) {
        return $failure('invalid');
    }
    if ($count === 0) {
        return $failure('empty');
    }
    $users = $page->includes->users ?? null;
    if (!is_array($users)) {
        return $failure('invalid');
    }
    $authors = [];
    foreach ($users as $user) {
        if (!valid_id($user->id ?? null)) {
            continue;
        }
        $key = 'u' . $user->id;
        if (array_key_exists($key, $authors) || ($user->protected ?? null) !== false ||
            !is_string($user->username ?? null) || !preg_match('/\A[A-Za-z0-9_]{1,15}\z/', $user->username) ||
            !is_string($user->name ?? null) || trim($user->name) === '') {
            $authors[$key] = null;
            continue;
        }
        $authors[$key] = $user;
    }
    $rows = [];
    $seen = [];
    foreach ($posts as $post) {
        if (!valid_id($post->id ?? null) || !valid_id($post->author_id ?? null) ||
            !is_string($post->text ?? null) || trim($post->text) === '' ||
            ($post->possibly_sensitive ?? null) !== false || property_exists($post, 'referenced_tweets')) {
            continue;
        }
        $author = $authors['u' . $post->author_id] ?? null;
        $time = timestamp($post->created_at ?? null, $now);
        if (($request['author'] !== null && $request['author'] !== $post->author_id) || $author === null || $time === null || isset($seen[$post->id])) {
            continue;
        }
        $seen[$post->id] = true;
        $profile = 'https://x.com/' . $author->username;
        $rows[] = [
            'id' => $post->id, 'author_id' => $post->author_id, 'username' => $author->username,
            'name' => $author->name, 'text' => $post->text, 'created' => $time,
            'profile' => $profile, 'permalink' => $profile . '/status/' . $post->id,
        ];
        if (count($rows) === $limit) {
            break;
        }
    }
    return ['state' => $rows === [] ? 'filtered' : 'ok', 'rows' => $rows];
}

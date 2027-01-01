<?php
// @package youtube_channel_integration_block

class Hook_cron_youtube_channel
{
    public function run()
    {
        require_code('youtube_channel');
        $db = $GLOBALS['SITE_DB'];
        $table = Youtube_channel_feed::TABLE;
        if (!$db->table_exists($table)) {
            return;
        }
        $now = time();
        $db->query_delete($table, null, 'WHERE y_seen<' . strval($now - Youtube_channel_feed::IDLE));
        $rows = $db->query_select($table, ['*'], null, 'WHERE y_due<=' . strval($now) . ' ORDER BY y_due,y_id', 3);
        $deadline = microtime(true) + 24;
        foreach ($rows as $row) {
            if (microtime(true) >= $deadline) {
                break;
            }
            $claim = ['y_id' => $row['y_id'], 'y_due' => $row['y_due']];
            $lease = time() + 120;
            if (!$db->query_update($table, ['y_due' => $lease], $claim, '', null, null, true)) {
                continue;
            }
            $claim['y_due'] = $lease;
            try {
                $key = Youtube_channel_feed::credential($row);
                if ($key === null) {
                    // Rotated configuration. A new view registers a new identity.
                    $db->query_delete($table, $claim);
                    continue;
                }
                $data = $this->refresh($row['y_type'], $row['y_source'], $key);
                $encoded = json_encode($data, JSON_THROW_ON_ERROR);
                if (strlen($encoded) > 3145728) {
                    throw new RuntimeException();
                }
                $changes = ['y_saved' => time(), 'y_due' => time() + Youtube_channel_feed::interval(),
                    'y_data' => $encoded, 'y_fail' => 0];
            } catch (Throwable $error) {
                $fail = min(6, $row['y_fail'] + 1);
                $wait = min(3600, 60 * (2 ** $fail));
                if (in_array($error->getCode(), [403, 429], true)) {
                    $wait = max($wait, 3600);
                }
                $changes = ['y_due' => time() + $wait, 'y_fail' => $fail];
            }
            // A worker that lost its lease cannot overwrite newer results.
            $db->query_update($table, $changes, $claim);
        }
    }

    public function refresh($type, $source, $key)
    {
        $title = '';
        $channel = '';
        $playlist = $source;
        if ($type !== 'playlistId') {
            if (!in_array($type, ['id', 'forHandle', 'forUsername'], true)) {
                throw new RuntimeException();
            }
            $channelRow = $this->request('channels', ['part' => 'snippet,contentDetails', $type => $source,
                'fields' => 'items(id,snippet(title),contentDetails(relatedPlaylists(uploads)))'], $key)['items'][0] ?? [];
            $playlist = $channelRow['contentDetails']['relatedPlaylists']['uploads'] ?? '';
            $title = $channelRow['snippet']['title'] ?? '';
            $channel = $channelRow['id'] ?? '';
        }
        if (!is_string($playlist) || !preg_match('/^[a-zA-Z0-9_-]{1,160}$/D', $playlist)) {
            throw new RuntimeException();
        }

        // Two pages cover start_video 1..50 plus up to 50 results. Preserve
        // playlist order, even when videos.list reorders or omits a record.
        $videos = [];
        $token = '';
        for ($page = 0; $page < 2; $page++) {
            $params = ['part' => 'contentDetails', 'playlistId' => $playlist, 'maxResults' => 50,
                'fields' => 'nextPageToken,items(contentDetails(videoId))'];
            if ($token !== '') {
                $params['pageToken'] = $token;
            }
            $list = $this->request('playlistItems', $params, $key);
            $ids = [];
            foreach ($this->items($list) as $item) {
                $id = $item['contentDetails']['videoId'] ?? null;
                if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) {
                    $ids[] = $id;
                }
            }
            $index = [];
            if ($ids) {
                $batch = $this->request('videos', ['part' => 'snippet,contentDetails,status,statistics,liveStreamingDetails',
                    'id' => implode(',', array_unique($ids)), 'fields' => 'items(id,snippet(liveBroadcastContent,title,description,channelId,channelTitle,publishedAt),contentDetails(duration),liveStreamingDetails(actualEndTime),status(uploadStatus,embeddable,privacyStatus),statistics(viewCount,likeCount))'], $key);
                foreach ($this->items($batch) as $video) {
                    $id = $video['id'] ?? null;
                    if (!is_string($id) || !in_array($id, $ids, true) || ($video['status']['privacyStatus'] ?? '') !== 'public') {
                        continue;
                    }
                    $snippet = $video['snippet'] ?? [];
                    $duration = $video['contentDetails']['duration'] ?? null;
                    $broadcast = $snippet['liveBroadcastContent'] ?? 'none';
                    $live = $broadcast === 'live';
                    $upload = $video['status']['uploadStatus'] ?? 'processed';
                    if (!is_string($snippet['title'] ?? null) || !in_array($broadcast, ['none', 'live'], true)
                        || ($live && isset($video['liveStreamingDetails']['actualEndTime']))
                        || ($upload !== 'processed' && !($live && $upload === 'uploaded'))) {
                        continue;
                    }
                    // A finished broadcast may have a separate recording with the same title.
                    if ($live) {
                        $duration = 'PT0S';
                    } elseif (!Youtube_channel_feed::recording($duration)) {
                        continue;
                    }
                    $date = $snippet['publishedAt'] ?? '';
                    $description = $snippet['description'] ?? '';
                    $index[$id] = ['id' => $id, 'title' => $snippet['title'],
                        'description' => is_string($description) ? $description : '',
                        'date' => is_string($date) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?Z$/D', $date) ? $date : '',
                        'duration' => $duration, 'live' => $live, 'embed' => ($video['status']['embeddable'] ?? false) === true,
                        'views' => self::count_text($video['statistics']['viewCount'] ?? null),
                        'likes' => self::count_text($video['statistics']['likeCount'] ?? null)];
                    if ($title === '') {
                        $title = $snippet['channelTitle'] ?? '';
                        $channel = $snippet['channelId'] ?? '';
                    }
                }
            }
            foreach ($ids as $id) {
                if (isset($index[$id])) {
                    $videos[] = $index[$id];
                }
            }
            $next = $list['nextPageToken'] ?? '';
            if (!is_string($next) || $next === '' || $next === $token || strlen($next) > 1024) {
                break;
            }
            $token = $next;
        }
        $url = ($type !== 'playlistId' && is_string($channel) && preg_match('/^[a-zA-Z0-9_-]+$/D', $channel))
            ? 'https://www.youtube.com/channel/' . $channel : 'https://www.youtube.com/playlist?list=' . $playlist;
        return ['name' => is_string($title) ? $title : '', 'url' => $url, 'videos' => $videos];
    }

    private function items($doc)
    {
        if (!is_array($doc['items'] ?? null) || !array_is_list($doc['items']) || count($doc['items']) > 50) {
            throw new RuntimeException();
        }
        return $doc['items'];
    }

    private static function count_text($value)
    {
        return is_string($value) && preg_match('/^\d{1,20}$/D', $value) ? $value : '';
    }

    protected function request($method, $params, $key)
    {
        $body = '';
        $ch = curl_init('https://www.googleapis.com/youtube/v3/' . $method . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986));
        curl_setopt_array($ch, [
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Goog-Api-Key: ' . $key],
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 2097152) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if (!$ok || $status !== 200) {
            throw new RuntimeException('YouTube metadata unavailable', $status);
        }
        return json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    }
}

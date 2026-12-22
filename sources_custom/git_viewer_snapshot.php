<?php
/** Read a bounded local snapshot. No request parameter selects files or commands. */
function extended_git_viewer_read($path, $web_root)
{
    if ($path === null || $path === '') {
        return 'No snapshot configured. Archive installations do not require a checkout.';
    }
    if (!is_string($path) || !str_starts_with($path, '/') || str_contains($path, "\0")) {
        return 'Configure an absolute local snapshot path.';
    }
    $real = @realpath($path);
    $root = realpath($web_root);
    if ($real === false || $root === false || !is_file($real)) {
        return 'Snapshot unavailable. Check its location and read permissions.';
    }
    if ($path !== $real || str_starts_with($real, $root . '/')) {
        return 'Use a canonical file path outside the installation.';
    }
    $data = @file_get_contents($real, false, null, 0, 2097153);
    if ($data === false || strlen($data) > 2097152) {
        return 'Snapshot unreadable or larger than 2 MiB.';
    }
    $doc = json_decode($data, true, 12);
    if (($doc['version'] ?? null) !== 1 || !is_int($doc['captured'] ?? null)
        || $doc['captured'] < 1 || $doc['captured'] > time() + 300
        || !is_array($doc['repos'] ?? null) || empty($doc['repos'])
        || array_diff(array_keys($doc['repos']), array('Core', 'Hub'))) {
        return 'Invalid snapshot. Run the collector again.';
    }
    return $doc;
}

function extended_git_viewer_escape($value)
{
    return htmlspecialchars(is_string($value) ? $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function extended_git_viewer_repo($label, $repo)
{
    $html = '<section><h2>' . extended_git_viewer_escape($label) . '</h2>';
    if (is_string($repo['error'] ?? null)) {
        return $html . '<p>' . extended_git_viewer_escape($repo['error']) . '</p></section>';
    }
    if (!is_string($repo['branch'] ?? null) || !is_string($repo['commit'] ?? null)
        || !is_array($repo['changes'] ?? null) || !is_int($repo['total'] ?? null)
        || !is_int($repo['hidden'] ?? null) || $repo['hidden'] < 0
        || $repo['total'] < count($repo['changes']) + $repo['hidden']) {
        return $html . '<p>Invalid repository data.</p></section>';
    }
    $html .= '<p>Branch <code>' . extended_git_viewer_escape($repo['branch']) . '</code>'
        . ' &middot; Commit <code>' . extended_git_viewer_escape($repo['commit']) . '</code></p>';
    if (is_string($repo['upstream'] ?? null)) {
        $html .= '<p>Upstream <code>' . extended_git_viewer_escape($repo['upstream']) . '</code>';
        $a = $repo['ahead'] ?? null;
        $b = $repo['behind'] ?? null;
        if (is_int($a) && is_int($b)) {
            $html .= ' &middot; ' . ($a && $b ? 'Diverged &middot; ' : '') . $a . ' ahead, ' . $b . ' behind';
        } else {
            $html .= ' &middot; Comparison unavailable';
        }
        if (is_int($repo['upstream_commit_time'] ?? null)) {
            $html .= '<br />Upstream commit dated ' . gmdate('Y-m-d H:i', $repo['upstream_commit_time']) . ' UTC';
        }
        $html .= '</p>';
    } else {
        $html .= '<p>No upstream configured.</p>';
    }
    $omitted = $repo['total'] - $repo['hidden'] - count($repo['changes']);
    $html .= '<p>' . ($repo['total'] === 0 ? 'Clean' : 'Dirty &middot; ' . $repo['total'] . ' changes')
        . ($repo['hidden'] ? ' &middot; ' . $repo['hidden'] . ' redacted' : '')
        . ($omitted ? ' &middot; ' . $omitted . ' omitted' : '') . '</p>';
    if ($repo['changes']) {
        $html .= '<p>Git status columns show the index and working tree. A dot means unchanged, ?? means untracked.</p><ul>';
        foreach (array_slice($repo['changes'], 0, 150) as $row) {
            if (!is_string($row['state'] ?? null) || !is_string($row['path'] ?? null) || !is_array($row['patches'] ?? null)) {
                $html .= '<li>Invalid change record</li>';
                continue;
            }
            $html .= '<li><code>' . extended_git_viewer_escape($row['state']) . ' '
                . extended_git_viewer_escape($row['path']) . '</code>';
            foreach (array_slice($row['patches'], 0, 2) as $patch) {
                if (is_string($patch[0] ?? null) && is_string($patch[1] ?? null)) {
                    $html .= '<details><summary>' . extended_git_viewer_escape($patch[0]) . ' diff</summary><pre>'
                        . extended_git_viewer_escape($patch[1]) . '</pre></details>';
                }
            }
            $html .= ' ' . extended_git_viewer_escape($row['note'] ?? '') . '</li>';
        }
        $html .= '</ul>';
    }
    return $html . '</section>';
}

function extended_git_viewer_render($snapshot)
{
    if (is_string($snapshot)) {
        return '<p>' . extended_git_viewer_escape($snapshot) . '</p>';
    }
    $age = max(0, time() - $snapshot['captured']);
    $html = '<p>' . ($age >= 86400 ? '<strong>Stale snapshot.</strong> ' : '')
        . 'Captured ' . gmdate('Y-m-d H:i', $snapshot['captured']) . ' UTC (' . intdiv($age, 60)
        . ' minutes ago). Local refs only. Last remote refresh unknown.</p>';
    foreach ($snapshot['repos'] as $label => $repo) {
        $html .= extended_git_viewer_repo($label, $repo);
    }
    return $html;
}

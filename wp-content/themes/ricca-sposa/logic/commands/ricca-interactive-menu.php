<?php
/**
 * Interactive launcher for Ricca WP-CLI commands (yuliialobachova.com theme).
 *
 * Usage:
 *   wp ricca menu
 *   wp ricca menu --default-background
 *
 * Background: nohup, logs under wp-content/ricca-cli-logs/ (override with RICCA_CLI_LOG_DIR).
 * Root: background adds --allow-root when posix euid is 0.
 *
 * Task history: wp-content/ricca-cli-logs/task-history.jsonl
 * CLI: wp ricca tasks list [--limit=N] [--running]   |   wp ricca tasks tail [--lines=N] [<log-basename>]
 */

if (!defined('WP_CLI') || !WP_CLI) {
    return;
}


function ricca_menu_read_line($question, $default = '')
{
    $hint = ($default !== '' && $default !== null) ? " [{$default}]" : '';
    fwrite(STDOUT, $question . $hint . ': ');
    $line = fgets(STDIN);
    if ($line === false) {
        return $default;
    }
    $line = trim($line);
    if ($line === '' && $default !== '' && $default !== null) {
        return $default;
    }
    return $line;
}

function ricca_menu_prompt_bool($question, $default = false)
{
    $def = $default ? 'Y/n' : 'y/N';
    fwrite(STDOUT, "{$question} ({$def}): ");
    $line = fgets(STDIN);
    if ($line === false) {
        return $default;
    }
    $line = trim((string) $line);
    if ($line === '') {
        return $default;
    }
    $c = strtolower($line[0]);
    if (in_array($c, ['y', '1'], true)) {
        return true;
    }
    if (in_array($c, ['n', '0'], true)) {
        return false;
    }
    return $default;
}

function ricca_menu_wp_path_token()
{
    if (!defined('ABSPATH')) {
        return '';
    }
    $p = rtrim(str_replace('\\', '/', ABSPATH), '/');
    return '--path=' . $p;
}

/**
 * @return string[]
 */
function ricca_menu_wp_global_cli_tokens()
{
    $out = [];
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
        $out[] = '--allow-root';
    }
    return $out;
}

function ricca_menu_log_directory()
{
    $override = getenv('RICCA_CLI_LOG_DIR');
    if (is_string($override) && $override !== '') {
        $override = rtrim($override, '/\\');
        if (is_dir($override) && is_writable($override)) {
            return $override;
        }
    }
    $dir = WP_CONTENT_DIR . '/ricca-cli-logs';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    return $dir;
}

function ricca_task_history_file_path()
{
    return ricca_menu_log_directory() . '/task-history.jsonl';
}

/**
 * @param array<string, mixed> $record
 */
function ricca_task_history_append(array $record)
{
    $record['t'] = $record['t'] ?? gmdate('Y-m-d\TH:i:s\Z');
    $path = ricca_task_history_file_path();
    $line = wp_json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($line === false) {
        return;
    }
    @file_put_contents($path, $line . "\n", FILE_APPEND | LOCK_EX);
}

/**
 * @return array<int, array<string, mixed>>
 */
function ricca_task_history_read_last($max_lines = 500)
{
    $path = ricca_task_history_file_path();
    if (!is_readable($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return [];
    }
    $lines = preg_split('/\r\n|\r|\n/', trim($raw));
    if (!is_array($lines)) {
        return [];
    }
    $lines = array_slice(array_filter($lines, 'strlen'), -$max_lines);
    $out = [];
    foreach ($lines as $ln) {
        $d = json_decode($ln, true);
        if (is_array($d)) {
            $out[] = $d;
        }
    }
    return $out;
}

function ricca_task_pid_is_alive($pid)
{
    if ($pid === null || $pid === '' || !ctype_digit((string) $pid)) {
        return false;
    }
    $n = (int) $pid;
    if ($n <= 0) {
        return false;
    }
    if (function_exists('posix_kill')) {
        return @posix_kill($n, 0);
    }
    if (stripos(PHP_OS, 'WIN') === 0) {
        return false;
    }
    $out = @shell_exec('kill -0 ' . (int) $n . ' 2>/dev/null; echo $?');
    return trim((string) $out) === '0';
}

/**
 * @return string|false absolute path
 */
function ricca_task_resolve_log_path($basename)
{
    $basename = basename((string) $basename);
    if ($basename === '' || $basename === '.' || $basename === '..') {
        return false;
    }
    if (!preg_match('/\.log$/i', $basename)) {
        return false;
    }
    $dir = realpath(ricca_menu_log_directory());
    if ($dir === false) {
        return false;
    }
    $full = $dir . DIRECTORY_SEPARATOR . $basename;
    $real = realpath($full);
    if ($real === false || strpos($real, $dir) !== 0) {
        return false;
    }
    return $real;
}

function ricca_task_tail_file($abs_path, $max_lines = 80, $max_read_bytes = 262144)
{
    if (!is_readable($abs_path)) {
        return '(unreadable log)';
    }
    $size = @filesize($abs_path);
    if ($size === false || $size === 0) {
        return '(empty log)';
    }
    $read = (int) min($size, $max_read_bytes);
    $h = @fopen($abs_path, 'rb');
    if (!$h) {
        return '(could not open log)';
    }
    fseek($h, $size - $read);
    $chunk = (string) fread($h, $read);
    fclose($h);
    $parts = preg_split('/\r\n|\r|\n/', $chunk);
    if (!is_array($parts)) {
        return $chunk;
    }
    $parts = array_slice($parts, -$max_lines);
    return implode("\n", $parts);
}

/**
 * @return array<int, array<string, mixed>>
 */
function ricca_task_query_entries($limit, $running_only)
{
    $entries = ricca_task_history_read_last(2000);
    if ($running_only) {
        $entries = array_values(array_filter($entries, function ($e) {
            if (($e['type'] ?? '') !== 'background') {
                return false;
            }
            $pid = $e['pid'] ?? null;
            return $pid !== null && $pid !== '' && ctype_digit((string) $pid) && ricca_task_pid_is_alive($pid);
        }));
        return array_slice($entries, -$limit);
    }
    return array_slice($entries, -$limit);
}

/**
 * @param array<int, array<string, mixed>> $entries
 * @return array<int, array<string, string>>
 */
function ricca_task_entries_to_rows(array $entries)
{
    $rows = [];
    foreach ($entries as $e) {
        $type = $e['type'] ?? '?';
        $t = $e['t'] ?? '';
        $cmd = $e['cmd'] ?? '';
        if (strlen($cmd) > 120) {
            $cmd = substr($cmd, 0, 117) . '...';
        }
        $pid = $e['pid'] ?? '';
        $log = $e['log'] ?? '';
        if (is_string($log) && strlen($log) > 60) {
            $log = '…' . substr($log, -58);
        }
        if ($type === 'background' && $pid !== '' && ctype_digit((string) $pid)) {
            $run = ricca_task_pid_is_alive($pid) ? 'running' : 'ended';
        } elseif ($type === 'background') {
            $run = 'pid?';
        } elseif ($type === 'foreground_done') {
            $run = isset($e['seconds']) ? (string) $e['seconds'] . 's' : 'done';
        } elseif ($type === 'foreground_start') {
            $run = 'started';
        } else {
            $run = '—';
        }
        $rows[] = ['time' => $t, 'type' => $type, 'pid' => (string) $pid, 'state' => $run, 'cmd' => $cmd, 'log' => $log];
    }
    return $rows;
}

function ricca_cli_tasks_list_cmd($args, $assoc_args)
{
    $limit = isset($assoc_args['limit']) ? max(1, min(500, (int) $assoc_args['limit'])) : 40;
    $running_only = !empty($assoc_args['running']);
    $json = !empty($assoc_args['json']);

    $entries = ricca_task_query_entries($limit, $running_only);

    if ($json) {
        WP_CLI::line(wp_json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return;
    }

    if ($entries === []) {
        WP_CLI::log('No task history yet. Run jobs from `wp ricca menu` (background) or they will appear when foreground commands finish.');
        return;
    }

    $rows = ricca_task_entries_to_rows($entries);
    WP_CLI\Utils\format_items('table', $rows, ['time', 'type', 'pid', 'state', 'cmd', 'log']);
}

function ricca_cli_tasks_tail_cmd($args, $assoc_args)
{
    $lines = isset($assoc_args['lines']) ? max(5, min(500, (int) $assoc_args['lines'])) : 80;
    $basename = $args[0] ?? null;
    if ($basename === null || $basename === '') {
        $hist = ricca_task_history_read_last(200);
        for ($i = count($hist) - 1; $i >= 0; $i--) {
            if (!empty($hist[$i]['log']) && is_string($hist[$i]['log'])) {
                $basename = basename($hist[$i]['log']);
                break;
            }
        }
    }
    if ($basename === null || $basename === '') {
        WP_CLI::error('No log in history; pass a basename, e.g. run-2026-04-19T120000Z.log');
    }
    $path = ricca_task_resolve_log_path($basename);
    if ($path === false) {
        WP_CLI::error('Log not found or not under ricca-cli-logs: ' . $basename);
    }
    WP_CLI::log(WP_CLI::colorize('%C' . $path . '%n'));
    WP_CLI::line(ricca_task_tail_file($path, $lines));
}

function ricca_menu_screen_task_history()
{
    $entries = ricca_task_query_entries(35, false);
    if ($entries === []) {
        WP_CLI::log('No task history yet.');
        return;
    }
    WP_CLI\Utils\format_items('table', ricca_task_entries_to_rows($entries), ['time', 'type', 'pid', 'state', 'cmd', 'log']);
}

function ricca_menu_screen_task_running()
{
    $entries = ricca_task_query_entries(80, true);
    if ($entries === []) {
        WP_CLI::log('No background jobs with live PIDs in recent history.');
        return;
    }
    WP_CLI\Utils\format_items('table', ricca_task_entries_to_rows($entries), ['time', 'type', 'pid', 'state', 'cmd', 'log']);
}

function ricca_menu_screen_task_tail()
{
    $hist = ricca_task_history_read_last(30);
    $logs = [];
    for ($i = count($hist) - 1; $i >= 0; $i--) {
        if (!empty($hist[$i]['log']) && is_string($hist[$i]['log'])) {
            $b = basename($hist[$i]['log']);
            if ($b !== '' && !in_array($b, $logs, true)) {
                $logs[] = $b;
            }
        }
        if (count($logs) >= 8) {
            break;
        }
    }
    if ($logs === []) {
        WP_CLI::warning('No logs in history yet.');
        return;
    }
    $idx = 1;
    foreach ($logs as $b) {
        WP_CLI::log("  {$idx}) {$b}");
        $idx++;
    }
    $choice = ricca_menu_read_line('Pick log number (0 = cancel)', '1');
    $n = (int) $choice;
    if ($n < 1 || $n > count($logs)) {
        WP_CLI::log('Cancelled.');
        return;
    }
    $lines = ricca_menu_read_line('Lines to show', '80');
    $lines = ctype_digit($lines) ? max(5, min(300, (int) $lines)) : 80;
    $path = ricca_task_resolve_log_path($logs[$n - 1]);
    if ($path === false) {
        WP_CLI::warning('Invalid log.');
        return;
    }
    WP_CLI::log(WP_CLI::colorize('%C' . $path . '%n'));
    WP_CLI::line(ricca_task_tail_file($path, $lines));
    WP_CLI::log('Live follow: tail -f ' . escapeshellarg($path));
}

/**
 * @param string[] $tokens_after_wp
 */
function ricca_menu_run_background(array $tokens_after_wp)
{
    $log_dir = ricca_menu_log_directory();
    if (!is_dir($log_dir) || !is_writable($log_dir)) {
        WP_CLI::error("Log directory missing or not writable: {$log_dir}");
    }

    $log_file = $log_dir . '/run-' . gmdate('Y-m-d\THis') . 'Z.log';
    $wp_tokens = ['wp'];
    $wp_tokens = array_merge($wp_tokens, ricca_menu_wp_global_cli_tokens());
    $path = ricca_menu_wp_path_token();
    if ($path !== '') {
        $wp_tokens[] = $path;
    }
    $wp_tokens = array_merge($wp_tokens, $tokens_after_wp);

    $escaped = implode(' ', array_map('escapeshellarg', $wp_tokens));
    $bash_script = 'nohup ' . $escaped . ' >> ' . escapeshellarg($log_file) . ' 2>&1 & echo $!';

    $pid = trim((string) shell_exec('bash -c ' . escapeshellarg($bash_script)));
    $preview = 'wp ' . implode(' ', $tokens_after_wp);
    if ($pid === '' || !ctype_digit($pid)) {
        WP_CLI::warning('Could not read background PID. Check log: ' . $log_file);
        ricca_task_history_append([
            'type' => 'background',
            'cmd' => $preview,
            'log' => $log_file,
            'pid' => null,
        ]);
    } else {
        WP_CLI::success("Started in background (PID {$pid})");
        ricca_task_history_append([
            'type' => 'background',
            'cmd' => $preview,
            'log' => $log_file,
            'pid' => (int) $pid,
        ]);
    }
    WP_CLI::log('Log file: ' . $log_file);
    WP_CLI::log('Follow output: tail -f ' . escapeshellarg($log_file));
}

/**
 * @param string[] $tokens_after_wp
 */
function ricca_menu_run_foreground(array $tokens_after_wp)
{
    $cmd = implode(' ', $tokens_after_wp);
    $preview = 'wp ' . $cmd;
    $t0 = microtime(true);
    ricca_task_history_append([
        'type' => 'foreground_start',
        'cmd' => $preview,
        'log' => '',
    ]);
    WP_CLI::runcommand($cmd, ['launch' => true, 'exit_error' => false]);
    ricca_task_history_append([
        'type' => 'foreground_done',
        'cmd' => $preview,
        'log' => '',
        'seconds' => round(microtime(true) - $t0, 2),
    ]);
}

/**
 * @return string[]|null
 */
function ricca_menu_build_photos_sync()
{
    WP_CLI::log(WP_CLI::colorize('%GPhotos sync from Google Drive (ricca photos_sync)%n'));

    $collection = ricca_menu_read_line('Collection term ID or slug (empty = use Drive folder ID only)', '');
    $folder = '';
    if ($collection === '') {
        $folder = ricca_menu_read_line('Google Drive parent folder ID (required without collection)', '');
        if ($folder === '') {
            WP_CLI::warning('Provide a collection (uses photos_drive_link) or a folder ID.');
            return null;
        }
    }

    $create_missing = ricca_menu_prompt_bool('Create missing dresses from folder names?', true);
    $skip_existing = ricca_menu_prompt_bool('Skip dresses that already have images?', false);
    $overwrite = ricca_menu_prompt_bool('Overwrite existing images (clear gallery, re-import)?', false);
    $purge = ricca_menu_prompt_bool('Purge existing attachments (deletes media files)?', false);
    $dry = ricca_menu_prompt_bool('Dry run?', false);
    $drive_link = ricca_menu_read_line('Override --drive-link URL or folder ID (optional)', '');

    $tokens = ['ricca', 'photos_sync'];
    if ($collection === '') {
        $tokens[] = $folder;
    } else {
        $tokens[] = '--collection=' . $collection;
    }

    if (!$create_missing) {
        $tokens[] = '--create-missing=false';
    }
    if ($skip_existing) {
        $tokens[] = '--skip-update-existing';
    }
    if ($overwrite) {
        $tokens[] = '--overwrite-existing=true';
    }
    if ($purge) {
        $tokens[] = '--purge-existing=true';
    }
    if ($dry) {
        $tokens[] = '--dry-run';
    }
    if ($drive_link !== '') {
        $tokens[] = '--drive-link=' . $drive_link;
    }

    return $tokens;
}

/**
 * @return string[]|null
 */
function ricca_menu_build_drive_import_dresses()
{
    WP_CLI::log(WP_CLI::colorize('%GDrive import dresses (ricca drive_import_dresses)%n'));

    $mode = ricca_menu_read_line('Mode: [1] collection only (photos_drive_link + optional sheet)  [2] folder ID + collection ID', '1');
    $tokens = ['ricca', 'drive_import_dresses'];

    if ($mode === '2') {
        $folder = ricca_menu_read_line('Google Drive folder ID', '');
        $term = ricca_menu_read_line('Collection term ID or slug', '');
        if ($folder === '' || $term === '') {
            WP_CLI::warning('Folder ID and collection are required.');
            return null;
        }
        $tokens[] = $folder;
        $tokens[] = $term;
        $sheet = ricca_menu_read_line('Google Sheet ID for dress metadata (optional)', '');
        if ($sheet !== '') {
            $tokens[] = $sheet;
        }
    } else {
        $term = ricca_menu_read_line('Collection term ID or slug', '');
        if ($term === '') {
            WP_CLI::warning('Collection is required for mode 1.');
            return null;
        }
        $sheet = ricca_menu_read_line('Google Sheet ID (optional; first positional with --collection)', '');
        if ($sheet !== '') {
            $tokens = ['ricca', 'drive_import_dresses', $sheet, '--collection=' . $term];
        } else {
            $tokens[] = '--collection=' . $term;
        }
    }

    if (ricca_menu_prompt_bool('Overwrite images for existing dresses?', false)) {
        $tokens[] = '--overwrite-existing=true';
    }
    if (ricca_menu_prompt_bool('Skip updating existing dress fields (only with overwrite off)?', false)) {
        $tokens[] = '--skip-update-existing';
    }
    if (ricca_menu_prompt_bool('Photos only (no new dress posts)?', false)) {
        $tokens[] = '--photos-only';
    }
    $override = ricca_menu_read_line('Optional --drive-link URL/ID (leave empty)', '');
    if ($override !== '') {
        $tokens[] = '--drive-link=' . $override;
    }

    return $tokens;
}

/**
 * @return string[]|null
 */
function ricca_menu_build_drive_import_videos()
{
    WP_CLI::log(WP_CLI::colorize('%GDrive import videos (ricca drive_import_videos)%n'));
    $dir = ricca_menu_read_line('Google Drive parent folder ID', '');
    if ($dir === '') {
        return null;
    }
    return ['ricca', 'drive_import_videos', $dir];
}

/**
 * @return string[]|null
 */
function ricca_menu_build_price_list_sync()
{
    WP_CLI::log(WP_CLI::colorize('%GPrice list sync (ricca price_list_sync)%n'));
    WP_CLI::log('(Real sync, not dry-run, refreshes dress order meta automatically when sync finishes.)');

    $scope = ricca_menu_read_line('Scope: [1] all collections (simple)  [2] filters (collection / dry-run / …)', '1');
    $tokens = ['ricca', 'price_list_sync'];

    if ($scope === '1') {
        if (ricca_menu_prompt_bool('Dry run? (adds --collection=all --dry-run)', false)) {
            $tokens[] = '--collection=all';
            $tokens[] = '--dry-run';
        }
        return $tokens;
    }

    $cid = ricca_menu_read_line('Collection ID, slug, or "all"', 'all');
    $tokens[] = '--collection=' . $cid;
    if (ricca_menu_prompt_bool('Dry run?', false)) {
        $tokens[] = '--dry-run';
    }
    if (ricca_menu_prompt_bool('Force-update flag?', false)) {
        $tokens[] = '--force-update';
    }
    $batch = ricca_menu_read_line('Batch size (empty = default 50)', '');
    if ($batch !== '' && ctype_digit($batch)) {
        $tokens[] = '--batch-size=' . intval($batch);
    }
    $start = ricca_menu_read_line('Start row (empty = default 2)', '');
    if ($start !== '' && ctype_digit($start)) {
        $tokens[] = '--start-row=' . intval($start);
    }

    return $tokens;
}

/**
 * @return string[]|null
 */
function ricca_menu_build_update_dresses_order()
{
    WP_CLI::log(WP_CLI::colorize('%GUpdate dress order meta (ricca update_dresses_order)%n'));
    WP_CLI::log('Default: sort by number parsed from post title within each collection (matches catalog).');
    if (ricca_menu_prompt_bool('Use SKU-based sort instead (--by-sku)?', false)) {
        return ['ricca', 'update_dresses_order', '--by-sku'];
    }
    return ['ricca', 'update_dresses_order'];
}

/**
 * @return string[]|null
 */
function ricca_menu_build_list_sheets()
{
    WP_CLI::log(WP_CLI::colorize('%GList spreadsheet sheets (ricca list_sheets)%n'));
    $id = ricca_menu_read_line('Google Spreadsheet ID', '');
    if ($id === '') {
        return null;
    }
    return ['ricca', 'list_sheets', $id];
}

/**
 * @return string[]|null
 */
function ricca_menu_build_dealers_import()
{
    WP_CLI::log(WP_CLI::colorize('%GDealers import from Google Sheet (ricca dealers_import)%n'));
    $tokens = ['ricca', 'dealers_import'];
    $sheet = ricca_menu_read_line('Sheet tab name override (optional first arg)', '');
    if ($sheet !== '') {
        $tokens[] = $sheet;
    }
    if (ricca_menu_prompt_bool('Clean all dealers first (--clean)?', false)) {
        $tokens[] = '--clean';
    }
    return $tokens;
}

/**
 * @return string[]|null
 */
function ricca_menu_build_dealer_replace()
{
    WP_CLI::log(WP_CLI::colorize('%GReplace dealers from Excel (ricca dealer_replace)%n'));
    $path = ricca_menu_read_line('Path to .xlsx file', '');
    if ($path === '') {
        return null;
    }
    return ['ricca', 'dealer_replace', $path];
}

/**
 * @return string[]|null
 */
function ricca_menu_build_cleanup_countries()
{
    WP_CLI::log(WP_CLI::colorize('%GCleanup invalid country terms (ricca cleanup_countries)%n'));
    return ['ricca', 'cleanup_countries'];
}

/**
 * @return string[]|null
 */
function ricca_menu_build_custom_foreground()
{
    WP_CLI::log(WP_CLI::colorize('%YCustom command (foreground only)%n'));
    WP_CLI::log('Enter everything after `wp`, e.g. ricca photos_sync --collection=856');
    $line = ricca_menu_read_line('Arguments', '');
    if ($line === '') {
        return null;
    }
    if (!preg_match('/^ricca\s+/i', $line)) {
        WP_CLI::error('Input must start with "ricca ".');
    }
    return preg_split('/\s+/', $line, -1, PREG_SPLIT_NO_EMPTY);
}

function ricca_interactive_menu_main($args, $assoc_args)
{
    $default_bg = !empty($assoc_args['default-background']);

    $categories = [
        'Google Drive & photos' => [
            '1' => ['label' => 'Photos sync (Drive folders → dress images)', 'builder' => 'ricca_menu_build_photos_sync'],
            '2' => ['label' => 'Drive import dresses (folders + sheet metadata)', 'builder' => 'ricca_menu_build_drive_import_dresses'],
            '3' => ['label' => 'Drive import videos', 'builder' => 'ricca_menu_build_drive_import_videos'],
        ],
        'Sheets & dealers' => [
            '1' => ['label' => 'Price list sync (collections)', 'builder' => 'ricca_menu_build_price_list_sync'],
            '2' => ['label' => 'Update dress order meta (after title/SKU changes)', 'builder' => 'ricca_menu_build_update_dresses_order'],
            '3' => ['label' => 'List sheets in a spreadsheet', 'builder' => 'ricca_menu_build_list_sheets'],
            '4' => ['label' => 'Dealers import (Google Sheet)', 'builder' => 'ricca_menu_build_dealers_import'],
            '5' => ['label' => 'Dealer replace from Excel file', 'builder' => 'ricca_menu_build_dealer_replace'],
            '6' => ['label' => 'Cleanup invalid country terms', 'builder' => 'ricca_menu_build_cleanup_countries'],
        ],
        'Tasks & logs' => [
            '1' => ['label' => 'Recent task history', 'handler' => 'ricca_menu_screen_task_history'],
            '2' => ['label' => 'Running background jobs (live PID check)', 'handler' => 'ricca_menu_screen_task_running'],
            '3' => ['label' => 'Tail a log file (last lines)', 'handler' => 'ricca_menu_screen_task_tail'],
        ],
        'Advanced' => [
            '1' => ['label' => 'Delete ALL dealers (ricca dealers_clean) — foreground', 'builder' => 'ricca_menu_build_dealers_clean', 'foreground_only' => true],
            '2' => ['label' => 'Custom ricca … command (foreground only)', 'builder' => 'ricca_menu_build_custom_foreground', 'foreground_only' => true],
        ],
    ];

    while (true) {
        WP_CLI::log('');
        WP_CLI::log(WP_CLI::colorize('%YRicca interactive menu (YL site)%n'));
        $idx = 1;
        $flat = [];
        foreach ($categories as $title => $items) {
            WP_CLI::log(WP_CLI::colorize("%C{$title}%n"));
            foreach ($items as $key => $meta) {
                WP_CLI::log("  {$idx}) {$meta['label']}");
                $flat[$idx] = $meta;
                $idx++;
            }
        }
        WP_CLI::log("  0) Exit");

        $choice = ricca_menu_read_line('Choose', '');
        if ($choice === '0' || $choice === '') {
            WP_CLI::log('Bye.');
            return;
        }
        $n = intval($choice, 10);
        if (!isset($flat[$n])) {
            WP_CLI::warning('Invalid choice.');
            continue;
        }

        $meta = $flat[$n];
        if (!empty($meta['handler'])) {
            $handler = $meta['handler'];
            if (!is_callable($handler)) {
                WP_CLI::error('Invalid menu handler.');
            }
            call_user_func($handler);
            continue;
        }
        $builder = $meta['builder'];
        if (!is_callable($builder)) {
            WP_CLI::error('Invalid menu configuration.');
        }
        $tokens = call_user_func($builder);
        if ($tokens === null || $tokens === []) {
            WP_CLI::warning('Cancelled or missing required input.');
            continue;
        }

        $preview = 'wp ' . implode(' ', $tokens);
        WP_CLI::log('');
        WP_CLI::log(WP_CLI::colorize('%GWill run:%n'));
        WP_CLI::log($preview);

        $foreground_only = !empty($meta['foreground_only']);
        if ($foreground_only) {
            WP_CLI::confirm('Run this command now?');
            ricca_menu_run_foreground($tokens);
            continue;
        }

        $bg = ricca_menu_prompt_bool(
            'Run in background (nohup — survives SSH disconnect; log under wp-content/ricca-cli-logs)?',
            $default_bg
        );

        WP_CLI::confirm('Proceed?');

        if ($bg) {
            ricca_menu_run_background($tokens);
        } else {
            ricca_menu_run_foreground($tokens);
        }
    }
}

/**
 * @return string[]|null
 */
function ricca_menu_build_dealers_clean()
{
    return ['ricca', 'dealers_clean'];
}

WP_CLI::add_command(
    'ricca menu',
    'ricca_interactive_menu_main',
    [
        'shortdesc' => 'Interactive menu for Ricca WP-CLI commands on this site (optional background / nohup).',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'default-background',
                'description' => 'Default “run in background?” to Yes.',
                'optional' => true,
            ],
        ],
        'longdesc' => "## EXAMPLES\n\n    wp ricca menu\n    wp ricca menu --default-background\n\nSet RICCA_CLI_LOG_DIR to override the log directory for background runs.\n\nTask history: wp-content/ricca-cli-logs/task-history.jsonl\n    wp ricca tasks list\n    wp ricca tasks list --running\n    wp ricca tasks tail --lines=120\n    wp ricca tasks tail run-2026-04-19T120000Z.log",
    ]
);

WP_CLI::add_command(
    'ricca tasks list',
    'ricca_cli_tasks_list_cmd',
    [
        'shortdesc' => 'List Ricca CLI task history (background starts + foreground runs).',
        'synopsis' => [
            [
                'type' => 'assoc',
                'name' => 'limit',
                'description' => 'Max rows (default 40, max 500)',
                'optional' => true,
            ],
            [
                'type' => 'flag',
                'name' => 'running',
                'description' => 'Only background jobs whose PID is still alive',
                'optional' => true,
            ],
            [
                'type' => 'flag',
                'name' => 'json',
                'description' => 'Output raw JSON array',
                'optional' => true,
            ],
        ],
    ]
);

WP_CLI::add_command(
    'ricca tasks tail',
    'ricca_cli_tasks_tail_cmd',
    [
        'shortdesc' => 'Print the end of a run log under ricca-cli-logs.',
        'synopsis' => [
            [
                'type' => 'positional',
                'name' => 'log-basename',
                'description' => 'e.g. run-2026-04-19T120000Z.log (default: latest from history)',
                'optional' => true,
            ],
            [
                'type' => 'assoc',
                'name' => 'lines',
                'description' => 'Lines from end of file (default 80, max 500)',
                'optional' => true,
            ],
        ],
    ]
);

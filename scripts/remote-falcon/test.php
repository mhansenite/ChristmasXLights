<?php
// Run beside isolated copies of the patched listener_actions.php and listener_logic.php.
foreach (['listener_http.php', 'listener_log.php'] as $stub) {
    if (file_get_contents(__DIR__ . '/' . $stub) !== '') {
        throw new RuntimeException("Expected empty stub for $stub");
    }
}
require __DIR__ . '/listener_actions.php';
function logEntry($message) {}
function logEntry_verbose($message) {}
function rf_backoff_active() { return false; }
function rf_http_rf_update_next_scheduled() { return true; }
function rf_http_rf_get_next_in_queue() {
    $GLOBALS['fetches']++;
    return (object)['nextPlaylist' => $GLOBALS['request'], 'playlistIndex' => 5];
}
function rf_http_fpp_insert_after_current($url, $playlist, $index) {
    $GLOBALS['inserts'][] = [$playlist, $index];
    return true;
}

$remotePlaylist = 'Falcon Remote ';
$pluginsApiPath = '';
$rfStatusFile = __DIR__ . '/test-status.json';
$nextScheduledInRF = '';
$songs = ['12 Days', 'Feel Like Christmas', 'Mr. Grinch (Thurl Ravenscroft)', 'Christmas Love', 'Hot Chocolate'];
$details = (object)['mainPlaylist' => array_map(fn($s) => (object)['sequenceName' => "$s.fseq", 'enabled' => 1], $songs)];
rf_playlist_cache_put('Christmas', $details, microtime(true));
$schedule = (object)['playlistName' => 'Christmas', 'actualStartTime' => 100, 'secondsRemaining' => 900];
$status = (object)['scheduler' => (object)['currentPlaylist' => $schedule], 'repeat_mode' => 1, 'seconds_remaining' => 2];

function checkRequest($label, $current, $index, $requested, $insert) {
    global $status, $remotePlaylist, $nextScheduledInRF, $request, $inserts, $fetches;
    $request = $requested;
    $inserts = [];
    $fetches = 0;
    $GLOBALS['lastQueuedTime'] = 0;
    $status->current_sequence = "$current.fseq";
    $status->current_playlist = (object)['playlist' => $index ? 'Christmas' : $remotePlaylist, 'index' => $index, 'count' => 5];
    $status->scheduler->currentPlaylist->playlistName = $status->current_playlist->playlist;
    updateNextScheduledSequence($status, $current, $nextScheduledInRF, '');
    // Cancel the listener's sleep in this isolated test.
    doNonInterruptStuff($status, 3, 'jukebox', -3, $remotePlaylist, '');
    if ($fetches !== 1 || $inserts !== ($insert ? [[rawurlencode($remotePlaylist), 5]] : [])) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

checkRequest('unknown resume slot', 'Carol', 0, $songs[2], true);
checkRequest('Grinch scheduled next', $songs[1], 2, $songs[2], false);
checkRequest('different request', $songs[1], 2, 'Carol', true);
checkRequest('Grinch after another request', 'Carol', 0, $songs[2], false);
checkRequest('following song advances', $songs[2], 3, $songs[3], false);
checkRequest('PSA before Hot Chocolate', $songs[3], 4, 'ScanCodeVoice', true);
checkRequest('Hot Chocolate after PSA', 'ScanCodeVoice', 0, $songs[4], false);
checkRequest('playlist wraps', $songs[4], 5, $songs[0], false);
$schedule->actualStartTime++;
checkRequest('new show', 'Carol', 0, $songs[0], true);
checkRequest('unexpected position', $songs[1], 4, $songs[2], true);
$schedule->secondsRemaining = 1;
checkRequest('schedule ending', $songs[1], 2, $songs[2], true);

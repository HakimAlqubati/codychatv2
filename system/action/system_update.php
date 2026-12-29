<?php
require(__DIR__ . '/../config_session.php');

function getAvailableUpdateVersions()
{
    $updates = [];
    $path = BOOM_PATH . '/updates';

    if (!is_dir($path)) {
        return $updates;
    }

    foreach (scandir($path) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        if (is_dir($path . '/' . $item)) {
            $updates[] = $item;
        }
    }

    natsort($updates);
    return array_values($updates);
}

function installSystemUpdate()
{
    global $mysqli;

    if (!boomAllow(100)) {
        return boomError('error');
    }

    if (!isset($_POST['version_install'])) {
        return boomError('error');
    }

    $version = escape($_POST['version_install']);

    if (!in_array($version, getAvailableUpdateVersions(), true)) {
        return boomError('error');
    }

    $zipFile = BOOM_PATH . '/updates/' . $version . '/files.zip';

    if (!is_file($zipFile)) {
        return boomError('error');
    }

    $zip = new ZipArchive();

    if ($zip->open($zipFile) !== true) {
        return boomError('error');
    }

    if (!$zip->extractTo(BOOM_PATH)) {
        $zip->close();
        return boomError('error');
    }

    $zip->close();

	$updateScript = BOOM_PATH . '/updates/' . $version . '/update.php';
    if (file_exists($updateScript)) {
        require_once $updateScript;
    }
    $mysqli->query("UPDATE boom_setting SET version = '" . $mysqli->real_escape_string($version) . "' WHERE id = '1'");

    boomSaveSettings();

    return boomSuccess('action_complete');
}

if (isset($_POST['aca_sys_update'])) {
    echo installSystemUpdate();
    exit;
}

exit;
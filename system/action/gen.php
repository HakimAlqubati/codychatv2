<?php
 
 
if (!function_exists('validAjax')) {
    function validAjax() {
        global $data;
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] != 'XMLHttpRequest') {
            return false;
        }
        return true;
    }
}

function uploadMax() {
    global $setting;
    return $setting['max_file_upload'] ?? 2048;
}

function actionDelay() {
    global $data;
    if (isset($data['last_action']) && $data['last_action'] > (time() - 2)) {
        return true;
    }
    return false;
}

function validAction() {
    if (!validAjax()) {
        return false;
    }
    if (actionDelay()) {
        return false;
    }
    return true;
}

?>
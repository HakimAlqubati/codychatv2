<?php
require(__DIR__ . '/../config_session.php');

function handleAddWord() {
    global $mysqli, $setting;
    $word = escape($_POST['word']);
    $type = escape($_POST['type']);
    if (!boomAllow($setting['can_mfilter'])) {
        echo boomError('error');
        die();
    }
    $check = $mysqli->query("SELECT * FROM boom_filter WHERE word = '$word' AND word_type = '$type'");
    if ($check->num_rows > 0) {
        echo boomError('data_exist');
        die();
    }
    if ($word != '') {
        $mysqli->query("INSERT INTO boom_filter (word, word_type) VALUE ('$word', '$type')");
        $id = $mysqli->insert_id;
        $word_data = array('id' => $id, 'word' => $word);
        $html = boomTemplate('element/word', $word_data);
        $list_map = [
            'word' => 'badword_list',
            'spam' => 'spam_list',
            'username' => 'name_list',
            'email' => 'email_list'
        ];
        $input_map = [
            'word' => 'badword_source',
            'spam' => 'spam_source',
            'username' => 'name_source',
            'email' => 'email_source'
        ];
        $list_id = isset($list_map[$type]) ? $list_map[$type] : $type . '_list';
        $input_id = isset($input_map[$type]) ? $input_map[$type] : $type . '_source';
        echo batch(
            ['etype' => 'delete_id', 'eitem' => 'empt_' . $type],
            batchPrepend($list_id, $html),
            ['etype' => 'reset', 'eitem' => $input_id]
        );
    } else {
        echo boomError('empty_field');
    }
    die();
}

function handleEmailFilter() {
    global $mysqli;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    $action = escape($_POST['sva_email_filter'], true);
    $mysqli->query("UPDATE boom_setting SET email_filter = '$action' WHERE id = 1");
    boomSaveSettings();
    echo batch(batchSuccess('saved'));
    die();
}

function handleDeleteWord() {
    global $mysqli, $setting;
    $id = escape($_POST['id'], true);
    if (!boomAllow($setting['can_mfilter'])) {
        echo boomError('error');
        die();
    }
    $mysqli->query("DELETE FROM boom_filter WHERE id = '$id'");
    echo batch(
        batchDelete('afword' . $id),
        batchSuccess('action_complete')
    );
    die();
}

function handleSpamAction() {
    global $mysqli;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    $action = escape($_POST['action'], true);
    $delay = escape($_POST['delay'], true);
    $mysqli->query("UPDATE boom_setting SET spam_action = '$action', spam_delay = '$delay' WHERE id = 1");
    boomSaveSettings();
    echo batch(batchSuccess('saved'));
    die();
}

function handleWordAction() {
    global $mysqli;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    $action = escape($_POST['action'], true);
    $delay = escape($_POST['delay'], true);
    $mysqli->query("UPDATE boom_setting SET word_action = '$action', word_delay = '$delay' WHERE id = 1");
    boomSaveSettings();
    echo batch(batchSuccess('saved'));
    die();
}

if (isset($_POST['acs_add_word'])) {
    handleAddWord();
    die();
}
if (isset($_POST['sva_email_filter'])) {
    handleEmailFilter();
    die();
}
if (isset($_POST['acs_del_word'])) {
    handleDeleteWord();
    die();
}
if (isset($_POST['sva_spam_act'])) {
    handleSpamAction();
    die();
}
if (isset($_POST['sva_word_act'])) {
    handleWordAction();
    die();
}
die();

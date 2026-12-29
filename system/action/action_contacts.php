<?php
require(__DIR__ . '/../config_session.php');

function deleteStaffContact() {
    global $mysqli, $data;
    if (!canManageContact()) {
        echo boomError('error');
        die();
    }
    if (!setPost('id')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $mysqli->query("DELETE FROM boom_contact WHERE id = '$id'");
    echo batch(
        batchDelete('contact' . $id),
        batchHideModal(),
        batchSuccess('action_complete')
    );
    die();
}

function deleteStaffAllContacts() {
    global $mysqli, $data, $lang;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    $mysqli->query("TRUNCATE boom_contact");
    echo batch(
        batchHideModal(),
        batchContent('contact_listing', emptyZone($lang['empty'])),
        batchSuccess('action_complete')
    );
    die();
}

function replyStaffContact() {
    global $mysqli, $data;
    if (!canManageContact()) {
        echo boomError('error');
        die();
    }
    if (!setPost('id', 'content')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $content = escape($_POST['content']);
    $contact = $mysqli->query("SELECT * FROM boom_contact WHERE id = '$id'");
    if (!$contact || $contact->num_rows == 0) {
        echo boomError('error');
        die();
    }
    $contact_data = $contact->fetch_assoc();
    sendContact($contact_data['cname'], $contact_data['cemail'], $content, $contact_data['id']);
    echo batch(
        batchHideModal(),
        batchSuccess('action_complete')
    );
    die();
}

if (isset($_POST['acs_del_contact'])) {
    deleteStaffContact();
    die();
}
if (isset($_POST['acs_del_contacts'])) {
    deleteStaffAllContacts();
    die();
}
if (isset($_POST['acs_reply_contact'])) {
    replyStaffContact();
    die();
}
die();

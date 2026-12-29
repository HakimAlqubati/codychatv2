<?php
require(__DIR__ . '/../config_session.php');

function addStyle() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('name')) {
        die();
    }
    $name = escape($_POST['name']);
    $ref = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($name)));
    $check = $mysqli->query("SELECT id FROM boom_style WHERE style_ref = '$ref'");
    if ($check->num_rows > 0) {
        $ref .= '_' . time();
    }
    $mysqli->query("INSERT INTO boom_style (style_ref, style_name, style_active, style_wrap, style_top, style_avatar, style_menu, style_content, style_custom) VALUES ('$ref', '$name', 0, '', '', '', '', '', '')");
    $id = $mysqli->insert_id;
    $html = '<div id="astyle' . $id . '" class="style_item sub_list_item blisting btauto boom_request" data-boom="box/edit_style" data-id="' . $id . '"><div class="sub_list_name vpad5">' . $name . '</div></div>';
    echo batch(
        batchHideModal(),
        batchSuccess('action_complete'),
        batchPrepend('style_list', $html)
    );
    die();
}

function saveStyle() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('id', 'name', 'active', 'wrap', 'top', 'avatar', 'menu', 'content', 'custom')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $name = escape($_POST['name']);
    $active = escape($_POST['active'], true);
    $wrap = escape($_POST['wrap']);
    $top = escape($_POST['top']);
    $avatar = escape($_POST['avatar']);
    $menu = escape($_POST['menu']);
    $content = escape($_POST['content']);
    $custom = escape($_POST['custom']);
    $mysqli->query("UPDATE boom_style SET style_name = '$name', style_active = '$active', style_wrap = '$wrap', style_top = '$top', style_avatar = '$avatar', style_menu = '$menu', style_content = '$content', style_custom = '$custom' WHERE id = '$id'");
    $html = '<div id="astyle' . $id . '" class="style_item sub_list_item blisting btauto boom_request" data-boom="box/edit_style" data-id="' . $id . '"><div class="sub_list_name vpad5">' . $name . '</div></div>';
    echo batch(
        batchHideModal(),
        batchReplace('astyle' . $id, $html),
        batchSuccess('action_complete')
    );
    die();
}

function deleteStyle() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('id')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $mysqli->query("DELETE FROM boom_style WHERE id = '$id'");
    echo batch(
        batchHideModal(),
        batchSuccess('action_complete'),
        batchDelete('astyle' . $id)
    );
    die();
}

function getStyle() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('style', 'id')) {
        die();
    }
    $style = escape($_POST['style']);
    $path = BOOM_PATH . '/pstyle/' . $style . '/install.php';
    if (!file_exists($path)) {
        echo boomError('error');
        die();
    }
    require($path);
    $name = isset($name) ? $name : $style;
    $active = isset($active) ? $active : 1;
    $wrap = isset($wrap) ? $wrap : '';
    $top = isset($top) ? $top : '';
    $avatar = isset($avatar) ? $avatar : '';
    $menu = isset($menu) ? $menu : '';
    $content = isset($content) ? $content : '';
    $custom = isset($custom) ? $custom : '';
    $chk = $mysqli->query("SELECT id FROM boom_style WHERE style_ref = '$style' LIMIT 1");
    if ($chk && $chk->num_rows > 0) {
        echo boomError('data_exist');
        die();
    }
    $mysqli->query("INSERT INTO boom_style (style_ref, style_name, style_active, style_wrap, style_top, style_avatar, style_menu, style_content, style_custom) VALUES ('$style', '$name', '$active', '$wrap', '$top', '$avatar', '$menu', '$content', '$custom')");
    echo batch(
        batchHideModal(),
        batchSuccess('action_complete'),
        batchRequest('system/pages/admin/setting_style.php')
    );
    die();
}

if (isset($_POST['sva_add_style'])) {
    addStyle();
    die();
}
if (isset($_POST['sva_save_style'])) {
    saveStyle();
    die();
}
if (isset($_POST['aca_del_style'])) {
    deleteStyle();
    die();
}
if (isset($_POST['sva_get_style'])) {
    getStyle();
    die();
}
die();

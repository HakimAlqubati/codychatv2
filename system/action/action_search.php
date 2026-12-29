<?php
require(__DIR__ . '/../config_session.php');

function handleSearchMember() {
    global $mysqli, $lang;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $target = cleanSearch(escape($_POST['find']));
    $list = '';
    if ($target === '') {
        $list = listLastMembers();
    } elseif (filter_var($target, FILTER_VALIDATE_EMAIL)) {
        $get = $mysqli->query("SELECT * FROM boom_users WHERE user_email = '$target' ORDER BY user_name ASC LIMIT 200");
        if ($get && $get->num_rows > 0) {
            while ($row = $get->fetch_assoc()) {
                $list .= boomTemplate('element/admin_user', $row);
            }
        } else {
            $list .= emptyZone($lang['empty']);
        }
    } elseif (filter_var($target, FILTER_VALIDATE_IP)) {
        $get = $mysqli->query("SELECT * FROM boom_users WHERE user_ip = '$target' ORDER BY user_name ASC LIMIT 200");
        if ($get && $get->num_rows > 0) {
            while ($row = $get->fetch_assoc()) {
                $list .= boomTemplate('element/admin_user', $row);
            }
        } else {
            $list .= emptyZone($lang['empty']);
        }
    } else {
        $get = $mysqli->query("SELECT * FROM boom_users WHERE user_name LIKE '%$target%' OR user_ip LIKE '$target%' ORDER BY user_name ASC LIMIT 200");
        if ($get && $get->num_rows > 0) {
            while ($row = $get->fetch_assoc()) {
                $list .= boomTemplate('element/admin_user', $row);
            }
        } else {
            $list .= emptyZone($lang['empty']);
        }
    }
    echo batch(
        batchContent('member_list', $list),
        batchHide('more_admin_container')
    );
    die();
}

function handleSearchCritera() {
    global $mysqli, $lang;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $criteria = escape($_POST['acs_search_critera']);
    if (($criteria == 'invisible' || $criteria == 11) && !canViewInvisible()) {
        echo boomError('error');
        die();
    }
    $list = '';
    $count = 0;
    $last_id = 0;
    $where = getCritera($criteria);
    $get = $mysqli->query("SELECT * FROM boom_users WHERE $where ORDER BY user_id ASC LIMIT 50");
    if ($get && $get->num_rows > 0) {
        while ($row = $get->fetch_assoc()) {
            $list .= boomTemplate('element/admin_user', $row);
            $last_id = (int) $row['user_id'];
        }
        $cnt = $mysqli->query("SELECT COUNT(*) as total FROM boom_users WHERE $where");
        if ($cnt) {
            $count = (int) $cnt->fetch_assoc()['total'];
        }
    } else {
        $list .= emptyZone($lang['empty']);
    }
    $commands = [
        batchContent('member_list', $list)
    ];
    if ($count > 50 && $last_id > 0) {
        $commands[] = batchAttr('more_admin', 'data-last', $last_id);
        $commands[] = batchAttr('more_admin', 'data-critera', $criteria);
        $commands[] = batchShow('more_admin_container');
    } else {
        $commands[] = batchHide('more_admin_container');
    }
    echo batch(...$commands);
    die();
}

function handleSearchMore() {
    global $mysqli;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $criteria = escape($_POST['critera']);
    $last = escape($_POST['last'], true);
    if (($criteria == 'invisible' || $criteria == 11) && !canViewInvisible()) {
        echo boomError('error');
        die();
    }
    $list = '';
    $last_id = $last;
    $loaded = 0;
    $where = getCritera($criteria);
    $get = $mysqli->query("SELECT * FROM boom_users WHERE $where AND user_id > '$last' ORDER BY user_id ASC LIMIT 50");
    if ($get && $get->num_rows > 0) {
        while ($row = $get->fetch_assoc()) {
            $list .= boomTemplate('element/admin_user', $row);
            $last_id = (int) $row['user_id'];
            $loaded++;
        }
        $commands = [
            batchAppend('member_list', $list),
            batchAttr('more_admin', 'data-last', $last_id)
        ];
        if ($loaded < 50) {
            $commands[] = batchHide('more_admin_container');
        }
        echo batch(...$commands);
    } else {
        echo batch(
            batchHide('more_admin_container')
        );
    }
    die();
}

function handleSearchAction() {
    global $lang;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $action = escape($_POST['acs_search_action']);
    $list = '';
    if ($action == 'muted' && canMute()) {
        $list = getActionList('muted');
    } elseif ($action == 'mmuted' && canMute()) {
        $list = getActionList('mmuted');
    } elseif ($action == 'pmuted' && canMute()) {
        $list = getActionList('pmuted');
    } elseif ($action == 'kicked' && canKick()) {
        $list = getActionList('kicked');
    } elseif ($action == 'ghosted' && canGhost()) {
        $list = getActionList('ghosted');
    } elseif ($action == 'banned' && canBan()) {
        $list = getActionList('banned');
    } else {
        $list = emptyZone($lang['empty']);
    }
    echo batch(
        batchContent('action_listing', $list)
    );
    die();
}

function handleSearchUser() {
    global $mysqli, $data, $lang;
    if (!isset($data) || empty($data)) {
        die();
    }
    $username = escape($_POST['query']);
    $type = escape($_POST['type'], true);
    $order = escape($_POST['order'], true);
    $list = '';
    $user_filter = '';

    switch ($type) {
        case 1:
            $search_type = "user_id > 0 AND user_bot = 0";
            break;
        case 2:
            $search_type = "user_sex = 2 AND sshare = 1 AND user_bot = 0";
            break;
        case 3:
            $search_type = "user_sex = 1 AND sshare = 1 AND user_bot = 0";
            break;
        case 4:
            $search_type = "user_rank >= 70 AND user_bot = 0";
            break;
        default:
            $search_type = "user_id > 0 AND user_bot = 0";
    }

    if ($username != '') {
        $user_filter = "AND user_name LIKE '%$username%'";
    }

    $where = "WHERE user_rank >= 0 AND $search_type $user_filter";

    if ($order == 0){
        $id_result = $mysqli->query("SELECT user_id FROM boom_users $where LIMIT 500");
        $ids = array();
        if ($id_result && $id_result->num_rows > 0){
            foreach ($id_result as $r){
                $ids[] = $r['user_id'];
            }
        }
        if (count($ids) < 1){
            echo emptyZone($lang['nothing_found']);
            die();
        }
        shuffle($ids);
        $random = array_slice($ids, 0, 100);
        $id_list = implode(',', $random);
        $result = $mysqli->query("SELECT * FROM boom_users WHERE user_id IN ($id_list)");
    }
    else {
        switch ($order) {
            case 1:
                $order_sql = "ORDER BY user_join DESC";
                break;
            case 2:
                $order_sql = "ORDER BY last_action DESC";
                break;
            case 3:
                $order_sql = "ORDER BY user_name ASC";
                break;
            case 4:
                $order_sql = "ORDER BY user_rank DESC";
                break;
            default:
                $order_sql = '';
        }
        $result = $mysqli->query("SELECT * FROM boom_users $where $order_sql LIMIT 100");
    }
    if ($result && $result->num_rows > 0) {
        foreach ($result as $row) {
            $list .= createUserlist($row, true);
        }
        echo $list;
    } else {
        echo emptyZone($lang['nothing_found']);
    }
    die();
}

if (isset($_POST['acs_search_member'])) {
    handleSearchMember();
    die();
}
if (isset($_POST['acs_search_critera'])) {
    handleSearchCritera();
    die();
}
if (isset($_POST['acs_search_more'])) {
    handleSearchMore();
    die();
}
if (isset($_POST['acs_search_action'])) {
    handleSearchAction();
    die();
}
if (isset($_POST['acu_searh_user'])) {
    handleSearchUser();
    die();
}
die();

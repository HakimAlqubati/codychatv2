<?php
require(__DIR__ . '/../config_session.php');

/** Build a strictly whitelisted member filter for the admin member manager. */
function getAdminMemberCriteriaWhere($criteria) {
    $criteria = (string)$criteria;
    if ($criteria === 'bot') {
        return 'user_bot > 0';
    }
    if ($criteria === 'invisible') {
        return 'user_status = 99 AND user_bot = 0';
    }
    if (ctype_digit($criteria)) {
        $rank = (int)$criteria;
        if ($rank >= 0 && $rank < 100 && $rank !== 69 && $rank !== (int)botRank() && validRank($rank)) {
            return "user_rank = '" . $rank . "' AND user_bot = 0";
        }
    }
    return false;
}

/** Render at most 50 rows and publish the next-page cursor through safe DOM commands. */
function sendAdminMemberRows($result, $append, $mode, $criteria = '', $query = '') {
    global $lang;
    $list = '';
    $count = 0;
    $lastId = 0;
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $count++;
            if ($count <= 50) {
                $list .= boomTemplate('element/admin_user', $row);
                $lastId = (int)$row['user_id'];
            }
        }
    }
    if (!$append && $count === 0) {
        $list = emptyZone($lang['empty']);
    }

    $commands = array();
    if ($append) {
        if ($list !== '') {
            $commands[] = batchAppend('member_list', $list);
        }
    } else {
        $commands[] = batchContent('member_list', $list);
    }

    if ($count > 50 && $lastId > 0) {
        $commands[] = batchAttr('more_admin', 'data-last', (string)$lastId);
        $commands[] = batchAttr('more_admin', 'data-mode', $mode);
        $commands[] = batchAttr('more_admin', 'data-criteria', (string)$criteria);
        $commands[] = batchAttr('more_admin', 'data-query', (string)$query);
        $commands[] = batchShow('more_admin_container');
    } else {
        $commands[] = batchHide('more_admin_container');
    }
    echo batch(...$commands);
    die();
}

function buildAdminMemberSearchWhere($rawTarget) {
    $target = cleanSearch(escape(trim((string)$rawTarget)));
    if ($target === '') {
        return "user_rank != 0 AND user_bot = 0";
    }
    if (filter_var($target, FILTER_VALIDATE_EMAIL)) {
        return "user_email = '$target'";
    }
    if (filter_var($target, FILTER_VALIDATE_IP)) {
        return "user_ip = '$target'";
    }
    return "(user_name LIKE '$target%' OR user_ip LIKE '$target%')";
}

function handleSearchMember() {
    global $mysqli;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $rawTarget = isset($_POST['find']) ? (string)$_POST['find'] : '';
    $where = buildAdminMemberSearchWhere($rawTarget);
    $get = $mysqli->query("SELECT * FROM boom_users WHERE $where ORDER BY user_id DESC LIMIT 51");
    sendAdminMemberRows($get, false, 'search', '', trim($rawTarget));
}

function handleSearchCritera() {
    global $mysqli;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $criteria = isset($_POST['acs_search_critera']) ? (string)$_POST['acs_search_critera'] : '';
    if ($criteria === 'invisible' && !canViewInvisible()) {
        echo boomError('error');
        die();
    }
    $where = getAdminMemberCriteriaWhere($criteria);
    if ($where === false) {
        echo boomError('error');
        die();
    }
    $get = $mysqli->query("SELECT * FROM boom_users WHERE $where ORDER BY user_id DESC LIMIT 51");
    sendAdminMemberRows($get, false, 'criteria', $criteria, '');
}

function handleSearchMore() {
    global $mysqli;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $mode = isset($_POST['mode']) ? (string)$_POST['mode'] : '';
    $lastRaw = isset($_POST['last']) ? (string)$_POST['last'] : '';
    if (!ctype_digit($lastRaw) || (int)$lastRaw < 1) {
        echo boomError('error');
        die();
    }
    $last = (int)$lastRaw;

    if ($mode === 'latest') {
        $where = 'user_rank != 0 AND user_bot = 0';
        $query = '';
        $criteria = '';
    } elseif ($mode === 'search') {
        $query = isset($_POST['query']) ? (string)$_POST['query'] : '';
        $where = buildAdminMemberSearchWhere($query);
        $criteria = '';
    } elseif ($mode === 'criteria') {
        $criteria = isset($_POST['criteria']) ? (string)$_POST['criteria'] : '';
        if ($criteria === 'invisible' && !canViewInvisible()) {
            echo boomError('error');
            die();
        }
        $where = getAdminMemberCriteriaWhere($criteria);
        if ($where === false) {
            echo boomError('error');
            die();
        }
        $query = '';
    } else {
        echo boomError('error');
        die();
    }

    $get = $mysqli->query("SELECT * FROM boom_users WHERE $where AND user_id < '$last' ORDER BY user_id DESC LIMIT 51");
    sendAdminMemberRows($get, true, $mode, $criteria, $query);
}

function handleSearchAction() {
    global $lang;
    if (!canManageUser()) {
        echo boomError('error');
        die();
    }
    $action = isset($_POST['acs_search_action']) ? escape($_POST['acs_search_action']) : '';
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
    echo boomCode(1, array('data' => $list));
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
            $search_type = '';
    }

    if ($username != '') {
        $user_filter = "AND user_name LIKE '%$username%'";
    }

    $where = "WHERE user_rank >= 0 AND $search_type $user_filter";

    if ($order == 0){
        $id_result = $mysqli->query("SELECT user_id FROM boom_users $where LIMIT 500");
        $ids = array();
        if ($id_result->num_rows > 0){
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
    if ($result->num_rows > 0) {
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

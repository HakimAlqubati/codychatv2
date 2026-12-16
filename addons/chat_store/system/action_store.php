<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if (csStoreGetMeta('store_lifecycle','installed') !== 'installed' || csStoreGetMeta('store_enabled','1') !== '1') { http_response_code(403); exit('0'); }



if(isset($_POST['buy_vip_store'])){
	// member VIP details
	$real_price_1 = chooseStoreItemPrice(1);
	$real_rank_1 = chooseStoreItemRank(1);
    $real_level_1 = chooseStoreItemLevel(1);
    $real_time_1 = exChooseStoreItemTime(1);
    $time = premiumNewTime($real_time_1, $data);
	if(!boomAllow(1)){
        echo 4;
        die();
	}
    if($data['user_coins'] < $real_price_1){
        echo 2;
        die();
    }
    if($data['user_rank'] > $real_rank_1){
        echo 3;
        die();
	}
	if($data['user_rank'] == $real_rank_1){
        echo 7;
        die();
    }
    if($data['user_level'] < $real_level_1){
        echo 5;
        die();
	}
	$mysqli->query("UPDATE boom_users SET user_rank = '2', sup_end = '$time', user_coins = user_coins - '$real_price_1' WHERE user_id = '{$data['user_id']}'");
	echo 1;
}
if(isset($_POST['buy_mod_store'])){
	// member MODERATOR details
	$real_price_1 = chooseStoreItemPrice(2);
	$real_rank_1 = chooseStoreItemRank(2);
    $real_level_1 = chooseStoreItemLevel(2);
    $real_time_1 = exChooseStoreItemTime(2);
    $time = premiumNewTime($real_time_1, $data);
	if(!boomAllow(1)){
        echo 4;
        die();
	}
    if($data['user_coins'] < $real_price_1){
        echo 2;
        die();
    }
    if($data['user_rank'] > $real_rank_1){
        echo 3;
        die();
	}
	if($data['user_rank'] == $real_rank_1){
        echo 7;
        die();
    }
    if($data['user_level'] < $real_level_1){
        echo 5;
        die();
	}
	$mysqli->query("UPDATE boom_users SET user_rank = '8', sup_end = '$time', user_coins = user_coins - '$real_price_1' WHERE user_id = '{$data['user_id']}'");
	echo 1;
}
if(isset($_POST['buy_adm_store'])){
	// member ADMIN details
	$real_price_1 = chooseStoreItemPrice(3);
	$real_rank_1 = chooseStoreItemRank(3);
    $real_level_1 = chooseStoreItemLevel(3);
    $real_time_1 = exChooseStoreItemTime(3);
    $time = premiumNewTime($real_time_1, $data);
	if(!boomAllow(1)){
        echo 4;
        die();
	}
    if($data['user_coins'] < $real_price_1){
        echo 2;
        die();
    }
    if($data['user_rank'] > $real_rank_1){
        echo 3;
        die();
	}
	if($data['user_rank'] == $real_rank_1){
        echo 7;
        die();
    }
    if($data['user_level'] < $real_level_1){
        echo 5;
        die();
	}
	$mysqli->query("UPDATE boom_users SET user_rank = '9', sup_end = '$time', user_coins = user_coins - '$real_price_1' WHERE user_id = '{$data['user_id']}'");
	echo 1;
}

// premium buy store

if(isset($_POST['buy_prem7_store'])){
	// premium 7days details
	$real_price_1 = chooseStoreItemPrice(4);
	$real_rank_1 = chooseStoreItemRank(4);
    $real_level_1 = chooseStoreItemLevel(4);
    $time = premiumNewTime(1, $data);
	if(!boomAllow(1)){
        echo 4;
        die();
	}
    if($data['user_coins'] < $real_price_1){
        echo 2;
        die();
    }
	if($data['user_prim'] == 1){
        echo 6;
        die();
    }
    if($data['user_prim'] > 1){
        echo 6;
        die();
    }
    if($data['user_level'] < $real_level_1){
        echo 5;
        die();
	}
	$mysqli->query("UPDATE boom_users SET user_prim = '1', prim_end = '$time', user_coins = user_coins - '$real_price_1' WHERE user_id = '{$data['user_id']}'");
	echo 1;
}

if(isset($_POST['buy_prem15_store'])){
	// premium 7days details
	$real_price_1 = chooseStoreItemPrice(5);
	$real_rank_1 = chooseStoreItemRank(5);
	$real_level_1 = chooseStoreItemLevel(5);
    $time = premiumNewTime(2, $data);
	if(!boomAllow(1)){
        echo 4;
        die();
	}
    if($data['user_coins'] < $real_price_1){
        echo 2;
        die();
    }
	if($data['user_prim'] == 2){
        echo 6;
        die();
    }
    if($data['user_prim'] > 2){
        echo 6;
        die();
    }
    if($data['user_level'] < $real_level_1){
        echo 5;
        die();
	}
	$mysqli->query("UPDATE boom_users SET user_prim = '2', prim_end = '$time', user_coins = user_coins - '$real_price_1' WHERE user_id = '{$data['user_id']}'");
	echo 1;
}

if(isset($_POST['buy_prem30_store'])){
	// premium 7days details
	$real_price_1 = chooseStoreItemPrice(6);
	$real_rank_1 = chooseStoreItemRank(6);
	$real_level_1 = chooseStoreItemLevel(6);
    $time = premiumNewTime(3, $data);
	if(!boomAllow(1)){
        echo 4;
        die();
	}
    if($data['user_coins'] < $real_price_1){
        echo 2;
        die();
    }
	if($data['user_prim'] == 3){
        echo 6;
        die();
    }
    if($data['user_prim'] > 3){
        echo 6;
        die();
    }
    if($data['user_level'] < $real_level_1){
        echo 5;
        die();
	}
	$mysqli->query("UPDATE boom_users SET user_prim = '3', prim_end = '$time', user_coins = user_coins - '$real_price_1' WHERE user_id = '{$data['user_id']}'");
	echo 1;
}
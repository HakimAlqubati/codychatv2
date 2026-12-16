<?php
/*
 * CodyChat Store uninstall hook.
 * Preserve the catalog, configuration, order history and audit tables.
 * Revoke active store effects so a later reinstall cannot silently restore them.
 */
if(boomAllow(11)){
    require_once __DIR__.'/integrated_lib.php';
    csStoreEnsureSchema();
    csStoreEnsureExtensionSchema();
    $now=time();
    // Restore the pre-subscription effects first, then cancel the subscription records.
    csStoreCancelAllSubscriptions('uninstalled');
    // Cancel embedded VIP memberships and restore the previous rank only when the account
    // still carries the exact rank granted by that membership (never overwrite a later admin change).
    require_once __DIR__.'/../modules/vip/system/addons_function.php';
    if(function_exists('vipMembershipEnsureTables') && vipMembershipEnsureTables()){
        $vipRows=$mysqli->query('SELECT user_id,previous_rank,rank_value FROM boom_vip_memberships');
        if($vipRows){while($vip=$vipRows->fetch_assoc()){
            $uid=(int)$vip['user_id'];$userQ=$mysqli->prepare('SELECT * FROM boom_users WHERE user_id=? LIMIT 1');$member=null;
            if($userQ){$userQ->bind_param('i',$uid);$userQ->execute();$uq=$userQ->get_result();$member=$uq?$uq->fetch_assoc():null;$userQ->close();}
            if($member && (int)$member['user_rank']===(int)$vip['rank_value']){
                $previous=(int)$vip['previous_rank'];
                if(!function_exists('validRank') || !validRank($previous) || $previous>=100)$previous=1;
                if(function_exists('userReset'))userReset($member,$previous);
                if(function_exists('boomNotify'))boomNotify('rank_change',array('target'=>$uid,'source'=>'rank_change','rank'=>$previous));
            }
            $delVip=$mysqli->prepare('DELETE FROM boom_vip_memberships WHERE user_id=?');if($delVip){$delVip->bind_param('i',$uid);$delVip->execute();$delVip->close();}
            if(function_exists('redisUpdateUser'))redisUpdateUser($uid);
        }}
    }
    // Preserve every purchase row as history, but revoke its active entitlement.
    $mysqli->query("UPDATE cs_store_orders SET order_status=0, expires_at='{$now}' WHERE order_status=1");
    $mysqli->query("UPDATE cs_store_entitlements SET is_active=0, expires_at='{$now}' WHERE is_active=1");
    // Remove the actual applied store effects; keep the product and order catalog intact.
    $mysqli->query('DELETE FROM cs_store_effects');
    $mysqli->query('DELETE FROM cs_store_room_effects');
    // Clear only frame values that belong to products owned by this store.
    $mysqli->query("UPDATE boom_users u INNER JOIN cs_store_products p ON p.effect_value=u.photo_frame SET u.photo_frame='' WHERE p.category_id IN ('vip_frames','standard_frames') AND u.photo_frame<>''");
    csStoreSetMeta('store_enabled','0');
    csStoreSetMeta('store_lifecycle','uninstalled');
    csStoreLog(0,0,'',0,'store_uninstall','integrated_effects_and_vip_memberships_revoked; catalog_and_history_preserved');
}
?>

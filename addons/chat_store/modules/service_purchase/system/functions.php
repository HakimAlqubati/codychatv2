<?php
if(!defined('BOOM')){ die(); }

function spEnsureSchema(){
    global $mysqli;
    static $ready = null;
    if($ready !== null){ return $ready; }
    $sql1 = "CREATE TABLE IF NOT EXISTS boom_service_purchase_settings (
        id TINYINT UNSIGNED NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        whatsapp_number VARCHAR(32) NOT NULL DEFAULT '',
        currency_label VARCHAR(30) NOT NULL DEFAULT 'ريال سعودي',
        page_title VARCHAR(120) NOT NULL DEFAULT 'خدمة الشراء',
        button_label VARCHAR(80) NOT NULL DEFAULT 'تواصل للشراء',
        footer_title VARCHAR(120) NOT NULL DEFAULT 'تحتاج مساعدة في اختيار الباقة؟',
        footer_note VARCHAR(500) NOT NULL DEFAULT 'اضغط للتواصل معنا وإتمام طلبك عبر واتساب.',
        message_template TEXT NULL,
        updated_by INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $sql2 = "CREATE TABLE IF NOT EXISTS boom_service_purchase_plans (
        plan_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        category VARCHAR(24) NOT NULL,
        title VARCHAR(120) NOT NULL,
        description VARCHAR(500) NOT NULL DEFAULT '',
        quantity BIGINT UNSIGNED NOT NULL DEFAULT 0,
        price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        rank_value SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        anchor_rank SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        placement VARCHAR(8) NOT NULL DEFAULT 'after',
        min_rank SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (plan_id),
        KEY category_enabled_order (category, enabled, sort_order),
        KEY min_rank (min_rank)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    if(!$mysqli->query($sql1) || !$mysqli->query($sql2)){
        $ready = false;
        return false;
    }
    // Older installations may already have these tables without later-added settings/plan fields.
    $migrations = array(
        'boom_service_purchase_settings' => array(
            'enabled'=>"tinyint(1) NOT NULL DEFAULT 1", 'whatsapp_number'=>"varchar(32) NOT NULL DEFAULT ''",
            'currency_label'=>"varchar(30) NOT NULL DEFAULT 'ريال سعودي'", 'page_title'=>"varchar(120) NOT NULL DEFAULT 'خدمة الشراء'",
            'button_label'=>"varchar(80) NOT NULL DEFAULT 'تواصل للشراء'", 'footer_title'=>"varchar(120) NOT NULL DEFAULT 'تحتاج مساعدة في اختيار الباقة؟'",
            'footer_note'=>"varchar(500) NOT NULL DEFAULT 'اضغط للتواصل معنا وإتمام طلبك عبر واتساب.'", 'message_template'=>"text NULL",
            'updated_by'=>"int(10) unsigned NOT NULL DEFAULT 0", 'updated_at'=>"int(10) unsigned NOT NULL DEFAULT 0"
        ),
        'boom_service_purchase_plans' => array(
            'category'=>"varchar(24) NOT NULL DEFAULT 'gold'", 'title'=>"varchar(120) NOT NULL DEFAULT ''",
            'description'=>"varchar(500) NOT NULL DEFAULT ''", 'quantity'=>"bigint(20) unsigned NOT NULL DEFAULT 0",
            'price'=>"decimal(14,2) NOT NULL DEFAULT 0.00", 'rank_value'=>"smallint(5) unsigned NOT NULL DEFAULT 0",
            'anchor_rank'=>"smallint(5) unsigned NOT NULL DEFAULT 0", 'placement'=>"varchar(8) NOT NULL DEFAULT 'after'",
            'min_rank'=>"smallint(5) unsigned NOT NULL DEFAULT 1", 'sort_order'=>"int(11) NOT NULL DEFAULT 0",
            'enabled'=>"tinyint(1) NOT NULL DEFAULT 1", 'created_at'=>"int(10) unsigned NOT NULL DEFAULT 0",
            'updated_at'=>"int(10) unsigned NOT NULL DEFAULT 0"
        )
    );
    foreach($migrations as $table=>$columns){
        foreach($columns as $column=>$definition){
            if(!function_exists('csStoreEnsureColumn') || !csStoreEnsureColumn($table,$column,$definition)){
                $ready=false; return false;
            }
        }
    }
    $defaults = "INSERT IGNORE INTO boom_service_purchase_settings (id,enabled,whatsapp_number,currency_label,page_title,button_label,footer_title,footer_note,message_template) VALUES (1,1,'','ريال سعودي','خدمة الشراء','تواصل للشراء','تحتاج مساعدة في اختيار الباقة؟','اضغط للتواصل معنا وإتمام طلبك عبر واتساب.','السلام عليكم، أرغب بشراء الباقة التالية:\nالباقة: {plan}\nالقسم: {category}\nالسعر: {price} {currency}\nالتفاصيل: {details}\nالعضو: {member} (#{id})')";
    if(!$mysqli->query($defaults)){
        $ready = false;
        return false;
    }
    $ready = true;
    return true;
}

function spSettings(){
    global $mysqli;
    $defaults = array(
        'enabled'=>1, 'whatsapp_number'=>'', 'currency_label'=>'ريال سعودي',
        'page_title'=>'خدمة الشراء', 'button_label'=>'تواصل للشراء',
        'footer_title'=>'تحتاج مساعدة في اختيار الباقة؟',
        'footer_note'=>'اضغط للتواصل معنا وإتمام طلبك عبر واتساب.',
        'message_template'=>'السلام عليكم، أرغب بشراء الباقة التالية:\nالباقة: {plan}\nالقسم: {category}\nالسعر: {price} {currency}\nالتفاصيل: {details}\nالعضو: {member} (#{id})'
    );
    if(!spEnsureSchema()){ return $defaults; }
    $q=$mysqli->query('SELECT * FROM boom_service_purchase_settings WHERE id=1 LIMIT 1');
    if($q && ($row=$q->fetch_assoc())){ return array_merge($defaults,$row); }
    return $defaults;
}

function spCategories(){
    return array(
        'supervisory'=>'الرتب الإشرافية',
        'room_rank'=>'رتب الغرف',
        'level'=>'المستويات',
        'likes'=>'الإعجابات',
        'gold'=>'النقود الذهبية',
        'gems'=>'الجواهر'
    );
}

function spRankChoices($room = false){
    $out=array();
    if($room){
        if(function_exists('roomRankList')){
            foreach(roomRankList() as $r){ $r=(int)$r; if($r>0 && $r<9){ $out[$r]=function_exists('roomRankTitle')?roomRankTitle($r):('رتبة غرفة '.$r); } }
        }
    }
    else if(function_exists('rankList')){
        foreach(rankList() as $r){
            $r=(int)$r;
            if($r>=51 && $r<=100 && $r!==69){ $out[$r]=function_exists('rankTitle')?rankTitle($r):('رتبة '.$r); }
        }
    }
    if($room){
        if(empty($out)){ $out=array(4=>'مشرف غرفة',5=>'مدير غرفة',6=>'مالك غرفة'); }
    }
    else if(empty($out)){ $out=array(70=>'مشرف',80=>'إداري',90=>'إداري أعلى',100=>'مالك'); }
    return $out;
}

function spValidCategory($category){
    $cats=spCategories();
    return isset($cats[$category]);
}

function spPlanIcon($plan){
    $category=(string)($plan['category']??'');
    if($category==='supervisory'){
        $rank=(int)($plan['rank_value']??70);
        $icon=function_exists('rankIconSource')?rankIconSource($rank):'default_images/rank/admin.svg';
        return $icon!==''?$icon:'default_images/rank/mod.svg';
    }
    if($category==='room_rank'){
        $rank=(int)($plan['rank_value']??4);
        $icon=function_exists('roomRankIcon')?roomRankIcon($rank):'room_mod.svg';
        return 'default_images/rank/'.basename((string)$icon);
    }
    if($category==='level'){ return function_exists('levelIcon')?levelIcon():'default_images/icons/level.svg'; }
    if($category==='likes'){ return function_exists('likeIcon')?likeIcon():'default_images/icons/like.svg'; }
    if($category==='gold'){ return function_exists('goldIcon')?goldIcon():'default_images/icons/gold.svg'; }
    if($category==='gems'){ return function_exists('rubyIcon')?rubyIcon():'default_images/icons/ruby.svg'; }
    return 'default_images/icons/gift.svg';
}

function spPlanDetails($plan){
    $category=(string)($plan['category']??'');
    if($category==='supervisory'){
        $rank=(int)$plan['rank_value'];
        $anchor=(int)$plan['anchor_rank'];
        $anchorTitle=function_exists('rankTitle')?rankTitle($anchor):('رتبة '.$anchor);
        $rankTitle=function_exists('rankTitle')?rankTitle($rank):('رتبة '.$rank);
        $relation=((string)$plan['placement']==='above'?'فوق ':'تحت ');
        return 'القوة: '.$rank.' · '.$rankTitle.' · موضع العرض: '.$relation.$anchorTitle;
    }
    if($category==='room_rank'){
        $rank=(int)$plan['rank_value'];
        $anchor=(int)$plan['anchor_rank'];
        $rankTitle=function_exists('roomRankTitle')?roomRankTitle($rank):('رتبة غرفة '.$rank);
        $anchorTitle=function_exists('roomRankTitle')?roomRankTitle($anchor):('رتبة غرفة '.$anchor);
        $relation=((string)$plan['placement']==='above'?'فوق ':'تحت ');
        return $rankTitle.' · موضع العرض: '.$relation.$anchorTitle;
    }
    $unit=array('level'=>'مستوى','likes'=>'إعجاب','gold'=>'ذهب','gems'=>'جوهرة');
    return 'الكمية: '.number_format((float)($plan['quantity']??0)).' '.($unit[$category]??'');
}

function spAllPlans($enabledOnly = false, $memberRank = null){
    global $mysqli;
    $out=array();
    if(!spEnsureSchema()){ return $out; }
    $sql='SELECT * FROM boom_service_purchase_plans';
    if($enabledOnly){ $sql.=' WHERE enabled=1'; }
    if($memberRank !== null){
        $memberRank=(int)$memberRank;
        $sql.=($enabledOnly?' AND ':' WHERE ').'min_rank <= '.(int)$memberRank;
    }
    $sql.=" ORDER BY FIELD(category,'supervisory','room_rank','level','likes','gold','gems'), CASE WHEN category IN ('supervisory','room_rank') THEN rank_value ELSE 0 END DESC, sort_order ASC, plan_id ASC";
    $q=$mysqli->query($sql);
    if($q){ while($row=$q->fetch_assoc()){ $out[]=$row; } }
    return $out;
}

function spNormalizeWhatsApp($number){
    $number=preg_replace('/[^0-9]/','',(string)$number);
    return $number;
}

function spMoneyText($price){
    $n=number_format((float)$price,2,'.',',');
    return rtrim(rtrim($n,'0'),'.');
}
?>

<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!isMember($data) || isBot($data) || isGuest($data)) die();

$uid = (int)$data['user_id'];
$activeServices = array();
$activeFields = array(
    'user_music' => 'موسيقى الملف الشخصي', 'user_profile' => 'خلفية الملف الشخصي',
    'user_photo' => 'صورة الملف الشخصي', 'user_shadow' => 'ظل الملف الشخصي',
    'photo_frame' => 'إطار الصورة', 'user_icon' => 'لون الأيقونات', 'user_badge' => 'شارة الاسم'
);
$activeStmt = $mysqli->prepare('SELECT user_music,user_profile,user_photo,user_shadow,photo_frame,user_icon,user_badge FROM boom_users WHERE user_id=? LIMIT 1');
if ($activeStmt) { $activeStmt->bind_param('i', $uid); if ($activeStmt->execute()) { $activeRs=$activeStmt->get_result(); $activeRow=$activeRs?$activeRs->fetch_assoc():null; if ($activeRow) foreach ($activeFields as $field=>$title) if (trim((string)($activeRow[$field]??''))!=='') $activeServices[] = array('field'=>$field,'title'=>$title); } $activeStmt->close(); }
$stmt = $mysqli->prepare("SELECT product_name, amount, wallet_type, purchased_at FROM aps_store_purchases WHERE user_id = ? ORDER BY purchase_id DESC LIMIT 50");
$rows = array();
if ($stmt) {
    $stmt->bind_param('i', $uid);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
    }
    $stmt->close();
}
?>
<div class="modal_content pad15" dir="rtl">
    <h3 class="label">سجل مشترياتي</h3>
    <button type="button" class="reg_button default_btn" data-aps-clear-history="1"><i class="fa fa-trash"></i> مسح سجل مشترياتي</button>
    <h4 class="label tmargin10">الخدمات النشطة حالياً</h4>
    <?php if (!$activeServices) { ?><div class="sub_text pad10">لا توجد خدمات ملف شخصي مفعّلة حالياً.</div><?php } else { ?>
      <div class="table_box"><table class="table"><thead><tr><th>الخدمة</th><th>الإجراء</th></tr></thead><tbody>
      <?php foreach ($activeServices as $service) { ?><tr><td><?php echo htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8'); ?></td><td><button type="button" class="tiny_button delete_btn" data-aps-cancel-service="<?php echo htmlspecialchars($service['field'], ENT_QUOTES, 'UTF-8'); ?>">إيقاف الخدمة</button></td></tr><?php } ?>
      </tbody></table></div>
    <?php } ?>
    <?php if (empty($rows)) { ?>
        <div class="sub_text centered_element pad15">لا توجد مشتريات مسجلة حتى الآن.</div>
    <?php } else { ?>
        <div class="table_box">
            <table class="table">
                <thead><tr><th>المنتج</th><th>السعر</th><th>العملة</th><th>التاريخ</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$row['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo number_format((int)$row['amount']); ?></td>
                        <td><?php echo htmlspecialchars(walletTitle((int)$row['wallet_type']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(longDate((int)$row['purchased_at']), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<?php
$load_addons = 'aps_store_gold';
require_once('../../../../system/config_addons.php');

$uid = (int)$data['user_id'];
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
    <button type="button" class="reg_button default_btn" onclick="apsClearMyPurchases()"><i class="fa fa-trash"></i> مسح سجل مشترياتي</button>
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


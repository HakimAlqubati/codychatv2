<?php
$load_addons = 'poll';
require(__DIR__ . '/../../../system/config_addons.php');
if(!canManageAddons()){ die(); }
function pollAdminSafe($value){ return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function pollAdminRows(){
    global $mysqli;
    $html = '';
    $sql = "SELECT p.poll_id, p.poll_question, p.poll_status, p.poll_created, p.poll_closed, u.user_name,
            (SELECT COUNT(*) FROM boom_poll_votes v WHERE v.poll_id = p.poll_id) AS votes
            FROM boom_polls p LEFT JOIN boom_users u ON u.user_id = p.poll_creator
            ORDER BY p.poll_created DESC LIMIT 100";
    $result = $mysqli->query($sql);
    if($result){
        while($row = $result->fetch_assoc()){
            $id = (int)$row['poll_id'];
            $open = (int)$row['poll_status'] === 1;
            $status = $open ? '<span class="poll-admin-state is-open">نشط</span>' : '<span class="poll-admin-state">منتهٍ</span>';
            $question = pollAdminSafe($row['poll_question']);
            $creator = pollAdminSafe($row['user_name'] ? $row['user_name'] : 'عضو محذوف');
            $date = date('Y-m-d H:i', (int)$row['poll_created']);
            $html .= '<div class="poll-admin-row">'
                . '<div class="poll-admin-main"><strong>' . $question . '</strong><small>بواسطة ' . $creator . ' · ' . $date . '</small></div>'
                . '<span class="poll-admin-votes">' . (int)$row['votes'] . ' صوت</span>' . $status
                . '<div class="poll-admin-controls">'
                . ($open ? '<button type="button" class="default_btn" data-poll-admin-action="end" data-poll-id="' . $id . '">إنهاء</button>' : '<button type="button" class="default_btn" data-poll-admin-action="reopen" data-poll-id="' . $id . '">إعادة فتح</button>')
                . '<button type="button" class="delete_btn button" data-poll-admin-action="delete" data-poll-id="' . $id . '">حذف</button>'
                . '</div></div>';
        }
        $result->free();
    }
    return $html !== '' ? $html : '<div class="poll-admin-empty">لا توجد تصويتات محفوظة حتى الآن.</div>';
}
$now = time();
$expire = $mysqli->prepare("UPDATE boom_polls SET poll_status=0, poll_closed=? WHERE poll_status=1 AND poll_ends>0 AND poll_ends<=?");
if($expire){ $expire->bind_param('ii', $now, $now); $expire->execute(); $expire->close(); }
$pollTotal = 0; $pollActive = 0; $pollVotes = 0;
$stats = $mysqli->query("SELECT COUNT(*) AS total_polls, SUM(poll_status = 1) AS active_polls FROM boom_polls");
if($stats && $sr = $stats->fetch_assoc()){ $pollTotal = (int)$sr['total_polls']; $pollActive = (int)$sr['active_polls']; }
$voteStats = $mysqli->query("SELECT COUNT(*) AS total_votes FROM boom_poll_votes");
if($voteStats && $vr = $voteStats->fetch_assoc()){ $pollVotes = (int)$vr['total_votes']; }
?>
<?php echo elementTitle('إدارة إضافة التصويت', 'loadLob(\'admin/setting_addons.php\');'); ?>
<div class="page_full poll-admin-page">
    <div class="page_element">
        <div class="poll-admin-tabs reg_menu">
            <ul>
                <li class="reg_menu_item rselected" data-poll-admin-tab="general">الإعدادات العامة</li>
                <li class="reg_menu_item" data-poll-admin-tab="permissions">الصلاحيات</li>
                <li class="reg_menu_item" data-poll-admin-tab="sidebar">القائمة الجانبية</li>
                <li class="reg_menu_item" data-poll-admin-tab="manage">إدارة التصويتات</li>
            </ul>
        </div>

        <section class="poll-admin-tab" data-poll-admin-panel="general">
            <div class="config_section">
                <div class="setting_element"><p class="label">حالة الإضافة</p><select id="poll_custom10"><option value="1" <?php echo selCurrent($addons['custom10'], '1'); ?>>مفعّلة</option><option value="0" <?php echo selCurrent($addons['custom10'], '0'); ?>>متوقفة</option></select></div>
                <div class="setting_element"><p class="label">مدة التصويت الافتراضية</p><select id="poll_custom3">
                    <option value="45" <?php echo selCurrent($addons['custom3'], '45'); ?>>45 ثانية</option>
                    <option value="120" <?php echo selCurrent($addons['custom3'], '120'); ?>>دقيقتان</option>
                    <option value="300" <?php echo selCurrent($addons['custom3'], '300'); ?>>5 دقائق</option>
                    <option value="0" <?php echo selCurrent($addons['custom3'], '0'); ?>>مفتوح حتى الإنهاء اليدوي</option>
                </select></div>
                <div class="setting_element"><p class="label">أقصى عدد خيارات لكل تصويت</p><select id="poll_custom4"><?php for($i=2;$i<=12;$i++){ ?><option value="<?php echo $i; ?>" <?php echo selCurrent($addons['custom4'], (string)$i); ?>><?php echo $i; ?> خيارات</option><?php } ?></select></div>
                <div class="setting_element"><p class="label">أقصى عدد تصويتات نشطة في الوقت نفسه</p><select id="poll_custom5"><?php for($i=1;$i<=30;$i++){ ?><option value="<?php echo $i; ?>" <?php echo selCurrent($addons['custom5'], (string)$i); ?>><?php echo $i; ?></option><?php } ?></select></div>
                <div class="setting_element"><label class="poll-admin-check"><input type="checkbox" id="poll_custom7" value="1" <?php echo ((int)$addons['custom7'] === 1 ? 'checked' : ''); ?>> السماح للعضو بتغيير صوته أو إلغائه قبل انتهاء التصويت</label></div>
                <div class="setting_element"><label class="poll-admin-check"><input type="checkbox" id="poll_custom8" value="1" <?php echo ((int)$addons['custom8'] === 1 ? 'checked' : ''); ?>> عرض التصويتات المنتهية للأعضاء</label></div>
            </div>
        </section>

        <section class="poll-admin-tab" data-poll-admin-panel="permissions" hidden>
            <div class="config_section">
                <div class="setting_element"><p class="label">صلاحية إنشاء التصويت وإدارته</p><div class="sub_text">جميع الرتب الإدارية في نواة الشات مخوّلة تلقائياً: مشرف (70)، مدير (80)، مدير عام (90)، ومالك (100). يمكن لكل منها إنشاء التصويت وإنهاءه وإعادة فتحه. لا يستطيع هذا الإعداد تعطيل صلاحية أي رتبة إدارية، وتبقى مشاهدة الصفحة والتصويت متاحين لجميع الأعضاء المسجلين.</div></div>
                <div class="setting_element"><p class="label">عرض أسماء المصوتين</p><select id="poll_custom6"><option value="1" <?php echo selCurrent($addons['custom6'], '1'); ?>>جميع الأعضاء المسجلين</option><option value="0" <?php echo selCurrent($addons['custom6'], '0'); ?>>الرتب الإدارية فقط</option></select></div>
            </div>
        </section>

        <section class="poll-admin-tab" data-poll-admin-panel="sidebar" hidden>
            <div class="config_section">
                <div class="setting_element"><p class="label">اسم خيار القائمة</p><input id="poll_custom9" class="full_input" maxlength="30" value="<?php echo pollAdminSafe($addons['custom9']); ?>" type="text"></div>
                <div class="setting_element"><p class="label">موضع خيار التصويت في القائمة الجانبية اليسرى</p><select id="poll_custom2">
                    <option value="0" <?php echo selCurrent($addons['custom2'], '0'); ?>>بعد قائمة الغرف</option>
                    <option value="1" <?php echo selCurrent($addons['custom2'], '1'); ?>>بعد حائط الأصدقاء</option>
                    <option value="2" <?php echo selCurrent($addons['custom2'], '2'); ?>>بعد الأخبار</option>
                    <option value="3" <?php echo selCurrent($addons['custom2'], '3'); ?>>آخر خيار أسفل القائمة (الافتراضي)</option>
                </select><p class="sub_text">يتم تطبيق الموضع تلقائياً في وضع القائمة المصغرة ووضع القائمة المنسدلة.</p></div>
            </div>
        </section>

        <section class="poll-admin-tab" data-poll-admin-panel="manage" hidden>
            <div class="poll-admin-stats">
                <div><strong><?php echo $pollTotal; ?></strong><span>إجمالي التصويتات</span></div>
                <div><strong><?php echo $pollActive; ?></strong><span>تصويتات نشطة</span></div>
                <div><strong><?php echo $pollVotes; ?></strong><span>إجمالي الأصوات</span></div>
            </div>
            <div class="poll-admin-list" id="poll-admin-list"><?php echo pollAdminRows(); ?></div>
        </section>

        <div class="config_section">
            <button type="button" id="poll-admin-save" class="reg_button theme_btn"><i class="fa fa-floppy-o"></i> حفظ الإعدادات</button>
            <span id="poll-admin-feedback" class="poll-admin-feedback"></span>
        </div>
    </div>
</div>
<style>
@font-face{font-family:'PollAlmarai';src:url('addons/poll/files/fonts/Almarai-Light.ttf') format('truetype');font-style:normal;font-weight:300;font-display:swap}
@font-face{font-family:'PollAlmarai';src:url('addons/poll/files/fonts/Almarai-Regular.ttf') format('truetype');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'PollAlmarai';src:url('addons/poll/files/fonts/Almarai-Bold.ttf') format('truetype');font-style:normal;font-weight:700;font-display:swap}
.poll-admin-page{font-family:'PollAlmarai',sans-serif;}
.poll-admin-tabs ul{display:flex;flex-wrap:wrap;gap:4px;}
.poll-admin-tabs .reg_menu_item{cursor:pointer;}
.poll-admin-tab{padding-top:10px;}
.poll-admin-check{display:flex;align-items:center;gap:9px;font-weight:700;}
.poll-admin-check input{width:17px;height:17px;}
.poll-admin-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:12px 0;}
.poll-admin-stats>div{padding:14px;border:1px solid rgba(130,100,190,.25);border-radius:12px;display:flex;flex-direction:column;gap:5px;}
.poll-admin-stats strong{font-size:22px;color:var(--theme_color,#8053ce);}
.poll-admin-stats span,.poll-admin-row small{font-size:12px;opacity:.78;}
.poll-admin-row{display:flex;align-items:center;gap:12px;padding:12px 8px;border-bottom:1px solid rgba(130,100,190,.18);flex-wrap:wrap;}
.poll-admin-main{flex:1;min-width:170px;display:flex;flex-direction:column;gap:5px;}
.poll-admin-votes{white-space:nowrap;font-size:12px;}
.poll-admin-state{font-size:11px;padding:4px 9px;border-radius:20px;background:rgba(120,120,120,.15);white-space:nowrap;}
.poll-admin-state.is-open{background:rgba(39,174,96,.14);color:#27ae60;}
.poll-admin-controls{display:flex;gap:6px;}
.poll-admin-controls button{padding:6px 10px;border-radius:7px;}
.poll-admin-empty{padding:24px;text-align:center;opacity:.7;}
.poll-admin-feedback{margin-inline-start:10px;font-size:12px;}
@media(max-width:600px){.poll-admin-stats{grid-template-columns:1fr 1fr 1fr;gap:5px}.poll-admin-stats>div{padding:9px 5px}.poll-admin-row{align-items:flex-start}.poll-admin-votes{margin-inline-start:auto}}
</style>
<script data-cfasync="false">
(function($){
    function pollAdminRequest(data, done, fail){
        data.token = utk;
        $.ajax({url:'addons/poll/system/action.php',type:'POST',dataType:'json',data:data,success:done,error:function(){ $('#poll-admin-feedback').text('تعذر الاتصال بالخادم.'); if(typeof fail === 'function'){ fail(); } }});
    }
    $(document).off('click.pollAdminTabs').on('click.pollAdminTabs','[data-poll-admin-tab]',function(){
        var tab=$(this).attr('data-poll-admin-tab');
        $('[data-poll-admin-tab]').removeClass('rselected'); $(this).addClass('rselected');
        $('[data-poll-admin-panel]').prop('hidden',true); $('[data-poll-admin-panel="'+tab+'"]').prop('hidden',false);
    });
    $('#poll-admin-save').off('click.pollAdmin').on('click.pollAdmin',function(){
        var b=$(this); b.prop('disabled',true);
        pollAdminRequest({action:'save_settings',custom1:70,custom2:$('#poll_custom2').val(),custom3:$('#poll_custom3').val(),custom4:$('#poll_custom4').val(),custom5:$('#poll_custom5').val(),custom6:$('#poll_custom6').val(),custom7:$('#poll_custom7').is(':checked')?1:0,custom8:$('#poll_custom8').is(':checked')?1:0,custom9:$('#poll_custom9').val(),custom10:$('#poll_custom10').val()},function(r){
            b.prop('disabled',false); $('#poll-admin-feedback').text(r.message || (r.code==1?'تم الحفظ.':'تعذر الحفظ.'));
            if(r.code==1){callSuccess(system.saved);}else{callError(system.error);}
        },function(){ b.prop('disabled',false); });
    });
    $(document).off('click.pollAdminActions').on('click.pollAdminActions','[data-poll-admin-action]',function(){
        var b=$(this), action=b.attr('data-poll-admin-action'), id=b.attr('data-poll-id');
        if(action==='delete' && !confirm('سيتم حذف التصويت وجميع أصواته نهائياً. هل تريد المتابعة؟')) return;
        pollAdminRequest({action:'manage_poll',poll_action:action,poll_id:id},function(r){
            if(r.code==1){callSuccess(r.message || system.saved); loadLob('addons/poll/system/config.php');}
            else{callError(r.message || system.error);}
        });
    });
})(jQuery);
</script>

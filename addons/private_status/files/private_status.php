<?php
if(!defined('BOOM') || !isset($data['user_id'])){ die(); }
require_once __DIR__ . '/../system/addons_function.php';
$ps_settings=psGetSettings();
if(!$ps_settings['enabled']) return;
$ps_style=psGetStyle();
$ps_privacy=psGetPrivacy((int)$data['user_id']);
$ps_rank=(int)$data['user_rank'];
$ps_can_privacy=(
    ($ps_settings['privacy_presence'] && $ps_rank >= $ps_settings['privacy_presence_min_rank']) ||
    ($ps_settings['privacy_typing'] && $ps_rank >= $ps_settings['privacy_typing_min_rank']) ||
    ($ps_settings['privacy_receipts'] && $ps_rank >= $ps_settings['privacy_receipts_min_rank'])
);
$ps_config=array(
    'enabled'=>1,
    'typing'=>(int)$ps_settings['typing_enabled'],
    'online'=>(int)$ps_settings['online_enabled'],
    'lastSeen'=>(int)$ps_settings['last_seen_enabled'],
    'receipts'=>(int)$ps_settings['receipts_enabled'],
    'doubleCheck'=>(int)$ps_settings['receipts_enabled'],
    'blueRead'=>(int)$ps_settings['receipts_enabled'],
    'readLabel'=>(int)$ps_settings['read_label_enabled'],
    'canReact'=>psCanUseReactions($ps_rank) ? 1 : 0,
    'canDelete'=>(canDeletePrivate() && psCanDeletePrivate($ps_rank) !== false) ? 1 : 0,
    'multilineEnabled'=>psCanUseMultiline($ps_rank) ? 1 : 0,
    'multilineNewlines'=>max(1,min(5,(int)$ps_settings['multiline_newlines'])),
    'reactionOptions'=>psGetReactionOptions(),
    'scope'=>$ps_settings['presence_scope'],
    'presenceMinRank'=>(int)$ps_settings['presence_min_rank'],
    'canReply'=>(function_exists('psCanUseReply') && psCanUseReply($ps_rank) && function_exists('usePrivateQuote') && usePrivateQuote() && canPrivateQuote()) ? 1 : 0,
    'canCopy'=>($ps_rank >= $ps_settings['copy_min_rank']) ? 1 : 0,
    'canEdit'=>($ps_rank >= $ps_settings['edit_min_rank']) ? 1 : 0,
    'canReport'=>($ps_rank >= $ps_settings['report_min_rank'] && canSendReport()) ? 1 : 0,
    'editMinutes'=>(int)$ps_settings['edit_minutes'],
    'privacyControls'=>$ps_can_privacy ? 1 : 0,
    'privacyPermissions'=>array(
        'presence'=>($ps_settings['privacy_presence'] && $ps_rank >= $ps_settings['privacy_presence_min_rank']) ? 1 : 0,
        'typing'=>($ps_settings['privacy_typing'] && $ps_rank >= $ps_settings['privacy_typing_min_rank']) ? 1 : 0,
        'receipts'=>($ps_settings['privacy_receipts'] && $ps_rank >= $ps_settings['privacy_receipts_min_rank']) ? 1 : 0
    ),
    'privacy'=>$ps_privacy,
    'style'=>$ps_style,
    'language'=>(isset($data['user_language']) && $data['user_language']==='English') ? 'en' : 'ar'
);
?>
<link rel="stylesheet" href="addons/private_status/files/private_status.css?v=4.6.1" />
<script data-cfasync="false">
window.CodyPrivateStatusConfig = <?php echo json_encode($ps_config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
<script data-cfasync="false" src="addons/private_status/files/private_status.js?v=4.6.1"></script>

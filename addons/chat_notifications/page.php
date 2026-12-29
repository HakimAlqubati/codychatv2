<?php
$root = dirname(__DIR__, 2);
require_once $root . '/system/config.php';
require_once __DIR__ . '/system/helpers.php';
if ($chat_install != 1) { http_response_code(503); exit; }
$settings = cnf_settings();
if (empty($settings['enabled']) || empty($settings['page_enabled'])) { http_response_code(404); exit; }
$feed = cnf_load_feed(100, true);
$canSend = cnf_can_send();
$token = cnf_action_token();
$rtl = function_exists('isRtl') && isRtl(BOOM_LANG);
$bbfv = function_exists('boomFileVersion') ? boomFileVersion() : '';
$cnfSiteBase = rtrim((string)($setting['domain'] ?? ''), '/') . '/';
if ($cnfSiteBase === '/') $cnfSiteBase = '../../';
$cnfLogo = getLogo();
if (!preg_match('~^(?:https?:)?//|^/~i', $cnfLogo)) $cnfLogo = $cnfSiteBase . ltrim($cnfLogo, '/');
$cnfTheme = getTheme();
function cnf_page_card($item, $siteBase) {
    $type = $item['feed_type'];
    $id = (int)$item['id'];
    $unread = (int)$item['read_at'] < 1;
    $date = date('Y-m-d H:i', (int)$item['created_at']);
    $body = nl2br(cnf_h($item['body']));
    $image = '';
    if (!empty($item['image_path'])) {
        $imageUrl = $siteBase . 'addons/chat_notifications/system/image.php?type=' . rawurlencode($type) . '&id=' . $id;
        $image = '<img class="cnf-card-image" src="' . cnf_h($imageUrl) . '" loading="lazy" alt="">';
    }
    $actions = '';
    if ($unread) $actions .= '<button type="button" class="cnf-small-button" data-cnf-read="' . cnf_h($type) . '" data-id="' . $id . '">تحديد كمقروء</button>';
    else $actions .= '<span class="cnf-pill">تمت القراءة</span>';
    return '<article class="cnf-card ' . ($unread ? 'cnf-unread' : '') . '">' .
        '<div class="cnf-card-head"><div><h2 class="cnf-card-title">' . cnf_h($item['title']) . '</h2><div class="cnf-card-meta"><span>' . cnf_h($item['sender_name']) . '</span><span>•</span><time>' . cnf_h($date) . '</time>' . ($type === 'private' ? '<span class="cnf-pill">خاص</span>' : '') . '</div></div></div>' .
        '<div class="cnf-card-body">' . $body . '</div>' . $image .
        '<div class="cnf-card-foot"><span></span><div class="cnf-row-actions">' . $actions . '</div></div></article>';
}
?>
<!DOCTYPE html>
<html lang="<?php echo cnf_h(BOOM_LANG); ?>" dir="<?php echo $rtl ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="theme-color" content="#20242b">
    <title>إشعارات الشات</title>
    <link rel="shortcut icon" type="image/png" href="<?php echo cnf_h($cnfSiteBase . 'default_images/icon.png' . $bbfv); ?>">
    <link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'css/awesome/css/all.min.css' . $bbfv); ?>">
    <link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'css/main.css' . $bbfv); ?>">
    <link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'css/colors.css' . $bbfv); ?>">
    <link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'css/themes/' . $cnfTheme . $bbfv); ?>">
    <link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'css/responsive.css' . $bbfv); ?>">
    <?php if ($rtl) { ?><link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'css/rtl.css' . $bbfv); ?>"><?php } ?>
    <link rel="stylesheet" href="<?php echo cnf_h($cnfSiteBase . 'addons/chat_notifications/files/style.css?v=1.0.1'); ?>">
    <?php include __DIR__ . '/files/global.php'; ?>
</head>
<body class="backglob cnf-page <?php echo !empty($cnfGlobalItems) ? 'cnf-has-ticker' : ''; ?>">
    <header id="header_full" class="bhead cnf-topbar">
        <a class="cnf-topbar-logo-wrap" href="<?php echo cnf_h($cnfSiteBase); ?>" aria-label="الرئيسية"><img class="cnf-topbar-logo" src="<?php echo cnf_h($cnfLogo); ?>" alt=""></a>
        <div class="cnf-topbar-title">إشعارات الشات</div>
        <a class="cnf-topbar-home" href="<?php echo cnf_h($cnfSiteBase); ?>" aria-label="الرئيسية"><i class="fa fa-house"></i></a>
    </header>
    <main class="cnf-shell">
        <div class="cnf-feed-wrap">
            <div class="cnf-feed-head">
                <h1 class="cnf-feed-title">الإشعارات</h1>
                <?php if ($canSend) { ?><button type="button" class="cnf-primary-button" id="cnf_open_compose"><i class="fa fa-plus"></i> إرسال إشعار</button><?php } ?>
            </div>
            <section id="cnf_feed" class="cnf-feed" aria-live="polite">
                <?php if (empty($feed)) { ?><div class="cnf-empty">لا توجد إشعارات</div><?php } else { foreach ($feed as $item) echo cnf_page_card($item, $cnfSiteBase); } ?>
            </section>
        </div>
    </main>
    <footer class="cnf-page-footer bfoot"><a href="<?php echo cnf_h($cnfSiteBase); ?>"><i class="fa fa-house"></i><span>الرئيسية</span></a></footer>
    <input type="hidden" id="cnf_page_token" value="<?php echo cnf_h($token); ?>">
    <?php if ($canSend) { $cnfApiPath = 'system/api.php'; require __DIR__ . '/system/composer.php'; } ?>
    <script src="<?php echo cnf_h($cnfSiteBase . 'addons/chat_notifications/files/composer.js?v=1.0.1'); ?>"></script>
    <script src="<?php echo cnf_h($cnfSiteBase . 'addons/chat_notifications/files/page.js?v=1.0.1'); ?>"></script>
</body>
</html>

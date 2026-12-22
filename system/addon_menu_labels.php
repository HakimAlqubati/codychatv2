<?php
if (!function_exists('addonMenuLabelKeyValid')) {
    function addonMenuLabelKeyValid($addon) {
        return is_string($addon) && preg_match('/\\A[A-Za-z0-9_-]{1,64}\\z/D', $addon) === 1;
    }
}
if (!function_exists('addonMenuLabelGet')) {
    function addonMenuLabelGet($addon, $fallback = '') {
        global $mysqli;
        $fallback = (string)$fallback;
        if (!addonMenuLabelKeyValid($addon) || !isset($mysqli) || !($mysqli instanceof mysqli)) return $fallback;
        $stmt = $mysqli->prepare('SELECT display_label FROM boom_addon_menu_labels WHERE addon_key = ? LIMIT 1');
        if (!$stmt) return $fallback;
        $stmt->bind_param('s', $addon);
        if (!$stmt->execute()) { $stmt->close(); return $fallback; }
        $stmt->bind_result($label);
        $found = $stmt->fetch();
        $stmt->close();
        return ($found && trim((string)$label) !== '') ? (string)$label : $fallback;
    }
}
if (!function_exists('addonMenuLabelSettingsBlock')) {
    function addonMenuLabelSettingsBlock($addon, $fallback = '', $hint = '') {
        if (!function_exists('canManageAddons') || !canManageAddons() || !addonMenuLabelKeyValid($addon)) return '';
        $value = addonMenuLabelGet($addon, $fallback);
        $id = 'addon_menu_label_' . $addon;
        $addonJs = json_encode($addon, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $safeValue = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeFallback = htmlspecialchars((string)$fallback, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeHint = htmlspecialchars((string)$hint, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $out = '<div class="config_section addon-menu-label-settings">';
        $out .= '<div class="setting_element"><p class="label">اسم الإضافة الظاهر في القائمة</p>';
        $out .= '<input type="text" class="full_input" id="' . $id . '" maxlength="80" value="' . $safeValue . '" placeholder="' . $safeFallback . '">';
        if ($safeHint !== '') $out .= '<div class="sub_text">' . $safeHint . '</div>';
        $out .= '<button type="button" class="reg_button theme_btn tmargin10" onclick="addonMenuLabelSave(' . htmlspecialchars($addonJs, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ')"><i class="fa fa-save"></i> حفظ الاسم</button>';
        $out .= '</div></div>';
        $out .= '<script data-cfasync="false">if(typeof window.addonMenuLabelSave!=="function"){window.addonMenuLabelSave=function(addon){var el=document.getElementById("addon_menu_label_"+addon);if(!el){return;}$.post("system/action/addon_menu_labels.php",{addon:addon,label:el.value,token:utk},function(r){if(r&&r.code===1){callSuccess(r.message||"تم الحفظ");}else{callError((r&&r.message)||system.error);}},"json").fail(function(){callError(system.error);});};}</script>';
        return $out;
    }
}
?>

<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');
if(!aaFrameAdminAllowed()) die('0');
$frame = aaFrameSafeName($_POST['frame_name'] ?? '');
if($frame === '' || !is_file(aaFrameDirectory() . $frame)) die('0');
$rule = aaFrameRuleFor($frame);
$rankPlaces = $rule['rank_places'];
$placeSizes = $rule['place_sizes'];
$rankOptions = array();
foreach(aaFrameRanks() as $rank){ $rankOptions[] = array('id'=>(int)$rank, 'name'=>(string)rankTitle($rank)); }
?>
<div class="brow"><div class="bcell border_bottom"><div class="modal_top_menu"><div class="bcell_mid hpad15"><p class="label"><i class="fa fa-image"></i> إعدادات الإطار</p></div><div class="cancel_modal cover_text modal_top_item"><i class="fa fa-times"></i></div></div></div></div>
<div class="pad10">
    <div class="aa-admin-panel" style="text-align:center">
        <img src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode($frame); ?>" alt="" style="width:90px;height:90px;object-fit:contain">
        <div class="bold"><?php echo htmlspecialchars($frame, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="aa-admin-panel">
        <p class="label">تخصيص أماكن الظهور لكل رتبة بشكل مستقل</p>
        <p class="aa-muted">اختر رتبة من القائمة ثم اضغط إضافة/تعديل. حدد أماكن ظهور هذا الإطار لهذه الرتبة وحدها. كرر الخطوات لكل رتبة تريد تخصيصها. يمكن ترك أي رتبة دون أماكن أو عدم إضافتها أصلاً.</p>
        <div class="aa-rank-config-add">
            <select id="aa_rank_to_configure" class="select_input">
                <option value="">اختر الرتبة</option>
                <?php foreach($rankOptions as $option){ ?>
                    <option value="<?php echo (int)$option['id']; ?>"><?php echo htmlspecialchars($option['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php } ?>
            </select>
            <button type="button" class="reg_button theme_btn" onclick="aaAddRankPlaceConfig()">إضافة / تعديل الرتبة</button>
        </div>
        <div id="aa_rank_place_configs" class="aa-rank-place-configs"></div>
    </div>
    <div class="aa-admin-panel">
        <p class="label">التحكم المستقل بحجم الإطار حسب مكان ظهوره</p>
        <p class="aa-muted">كل منزلق يتحكم في مكانه فقط. اليوميات والقصص تستخدمان المقاس نفسه، بينما القائمة والدردشة العامة والخاص والملف الشخصي والتصنيفات مستقلة.</p>
        <?php
        $sizeFields = array(
            'list' => 'قائمة المتصلين',
            'chat' => 'الدردشة العامة',
            'private' => 'الدردشة الخاصة',
            'profile' => 'الملف الشخصي',
            'daily_stories' => 'اليوميات والقصص',
            'categories' => 'التصنيفات'
        );
        foreach($sizeFields as $placeKey => $placeLabel){
            $placeSize = (int)($placeSizes[$placeKey] ?? $rule['frame_size']);
        ?>
        <div class="aa-control-line"><label for="aa_frame_size_<?php echo $placeKey; ?>"><?php echo $placeLabel; ?></label><input class="aa-range aa-frame-place-size" id="aa_frame_size_<?php echo $placeKey; ?>" data-place-size="<?php echo $placeKey; ?>" type="range" min="105" max="220" step="1" value="<?php echo $placeSize; ?>"><span id="aa_frame_size_<?php echo $placeKey; ?>_value" class="aa-range-value"><?php echo $placeSize; ?>%</span></div>
        <?php } ?>
        <div class="aa-frame-preview"><span class="aa-preview-avatar" aria-hidden="true"><i class="fa fa-user"></i></span><img id="aa_frame_preview" class="aa-preview-frame" src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode($frame); ?>" alt=""></div>
        <p class="aa-muted">معاينة الإطار تتبع حجم الدردشة العامة.</p>
    </div>
    <button type="button" class="reg_button theme_btn" onclick="saveAaPhotoFrameRule(<?php echo htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa fa-floppy-o"></i> حفظ إعدادات الإطار</button>
    <div class="aa-muted" id="aa_frame_editor_message" style="margin-top:8px"></div>
</div>
<script data-cfasync="false">
(function($){
    var aaRankOptions = <?php echo json_encode($rankOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    var aaInitialRankPlaces = <?php echo json_encode($rankPlaces, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    var aaPlaceOptions = [
        {value:'list', label:'قائمة الأعضاء'},
        {value:'chat', label:'صور الأعضاء بجانب رسائل الشات'},
        {value:'social', label:'الأخبار وحائط الأصدقاء'},
        {value:'daily', label:'اليوميات ومنشورات Room Wall'},
        {value:'stories', label:'دوائر القصص وعارض القصة'},
        {value:'comments', label:'التعليقات والردود'},
        {value:'friends', label:'قوائم الأصدقاء'},
        {value:'categories', label:'قوائم التصنيفات والأعضاء'},
        {value:'leaderboard', label:'قائمة المتصدرين'},
        {value:'private', label:'المحادثات الخاصة'},
        {value:'profile', label:'الملف الشخصي وقائمة العضو المنبثقة'},
        {value:'header', label:'صورة العضو في الشريط العلوي'}
    ];
    var aaRankPlaceState = {};
    $.each(aaInitialRankPlaces || {}, function(rank, places){
        aaRankPlaceState[String(rank)] = $.isArray(places) ? places.slice() : [];
    });
    function aaRankTitle(rank){
        var found = '';
        $.each(aaRankOptions, function(i, item){ if(String(item.id) === String(rank)){ found = item.name; return false; } });
        return found || ('رتبة ' + rank);
    }
    function aaRenderRankPlaceConfigs(){
        var $wrap = $('#aa_rank_place_configs').empty();
        $.each(aaRankPlaceState, function(rank, selected){
            var $card = $('<div class="aa-rank-place-config"></div>').attr('data-rank', rank);
            var $head = $('<div class="aa-rank-place-head"></div>');
            $head.append($('<strong></strong>').text(aaRankTitle(rank)));
            $head.append($('<button type="button" class="clear_button aa-rank-remove"></button>').text('إزالة هذه الرتبة'));
            $card.append($head);
            var $grid = $('<div class="aa-check-grid"></div>');
            $.each(aaPlaceOptions, function(i, place){
                var $label = $('<label class="aa-check-item"></label>');
                var $input = $('<input type="checkbox" class="aa-rank-place-option">').val(place.value);
                if($.inArray(place.value, selected) !== -1) $input.prop('checked', true);
                $label.append($input).append($('<span></span>').text(place.label));
                $grid.append($label);
            });
            $card.append($grid);
            $wrap.append($card);
        });
    }
    window.aaAddRankPlaceConfig = function(){
        var rank = String($('#aa_rank_to_configure').val() || '');
        if(!rank) return;
        if(!Object.prototype.hasOwnProperty.call(aaRankPlaceState, rank)) aaRankPlaceState[rank] = [];
        aaRenderRankPlaceConfigs();
        var target = $('#aa_rank_place_configs .aa-rank-place-config[data-rank="' + rank + '"]').get(0);
        if(target && target.scrollIntoView) target.scrollIntoView({behavior:'smooth', block:'nearest'});
    };
    $('#aa_rank_place_configs').on('change', '.aa-rank-place-option', function(){
        var $card = $(this).closest('.aa-rank-place-config');
        var rank = String($card.attr('data-rank'));
        var places = [];
        $card.find('.aa-rank-place-option:checked').each(function(){ places.push($(this).val()); });
        aaRankPlaceState[rank] = places;
    });
    $('#aa_rank_place_configs').on('click', '.aa-rank-remove', function(){
        var rank = String($(this).closest('.aa-rank-place-config').attr('data-rank'));
        delete aaRankPlaceState[rank];
        aaRenderRankPlaceConfigs();
    });
    window.aaCollectRankPlaces = function(){
        var result = {};
        $.each(aaRankPlaceState, function(rank, places){ if(places && places.length) result[rank] = places; });
        return result;
    };
    window.aaCollectFrameSizes = function(){
        var result = {};
        $('.aa-frame-place-size').each(function(){ result[String($(this).attr('data-place-size'))] = parseInt($(this).val(),10) || 140; });
        return result;
    };
    function previewSize(){
        $('.aa-frame-place-size').each(function(){
            var key = String($(this).attr('data-place-size'));
            $('#aa_frame_size_' + key + '_value').text($(this).val() + '%');
        });
        var v = $('#aa_frame_size_chat').val() || 140;
        $('#aa_frame_preview').css({width:v + '%',height:v + '%'});
    }
    $('.aa-frame-place-size').on('input change', previewSize);
    previewSize();
    aaRenderRankPlaceConfigs();
})(jQuery);
</script>

<?php if (boomAllow($addons['addons_access'])) { ?>
<script data-cfasync="false" type="text/javascript">
(function(window, $){
    var paintMode = 1;
    var paintTarget = 0;

    window.paintIt = function(mode){
        mode = Number(mode) === 2 ? 2 : 1;
        <?php if ((int)$addons['custom1'] !== 1) { ?>
        if (mode === 1) return;
        <?php } ?>
        <?php if ((int)$addons['custom2'] !== 1) { ?>
        if (mode === 2) return;
        <?php } ?>
        paintMode = mode;
        paintTarget = mode === 2 ? ($('#get_private').attr('value') || 0) : 0;
        $.post('addons/paintit/system/paint_template.php', {
            type: paintMode,
            target: paintTarget,
            token: window.utk
        }, function(response){
            if (!response) {
                if (typeof window.callSaved === 'function') window.callSaved(window.system && window.system.error ? window.system.error : 'تعذر فتح صفحة الرسم', 3);
                return;
            }
            window.showModal(response, 600);
            if (window.PaintItEditor && typeof window.PaintItEditor.init === 'function') {
                window.PaintItEditor.init({
                    mode: paintMode,
                    target: paintTarget,
                    userId: <?php echo isset($data['user_id']) ? (int)$data['user_id'] : 0; ?>,
                    token: window.utk,
                    actionUrl: 'addons/paintit/system/action.php'
                });
            }
        }).fail(function(){
            if (typeof window.callSaved === 'function') window.callSaved(window.system && window.system.error ? window.system.error : 'تعذر فتح صفحة الرسم', 3);
        });
    };

    $(document).ready(function(){
        <?php if ((int)$addons['custom1'] === 1) { ?>
        appInputMenu('<?php echo $data['domain']; ?>/addons/paintit/files/paintit.svg', 'paintIt(1);');
        <?php } ?>
        <?php if ((int)$addons['custom2'] === 1) { ?>
        appPrivInputMenu('<?php echo $data['domain']; ?>/addons/paintit/files/paintit.svg', 'paintIt(2);');
        <?php } ?>
        boomAddCss('addons/paintit/files/paintit.css');
    });
})(window, jQuery);
</script>
<script data-cfasync="false" type="text/javascript" src="addons/paintit/files/paintit.js<?php echo boomFileVersion(); ?>"></script>
<?php } ?>

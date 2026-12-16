<?php if (boomAllow((int)$addons['addons_access'])) { ?>
<script data-cfasync="false" type="text/javascript">
(function(){
    if (window.ApsBoxXOLoaded) return;
    window.ApsBoxXOLoaded = true;
    boomAddCss('addons/aps_box_xo/files/style.css');
    appInputMenu('addons/aps_box_xo/files/icon.png', 'boxXO();');
    appPrivInputMenu('addons/aps_box_xo/files/icon.png', 'boxXOPriv();');
    var xoPollTimer=null;
    function clearXoPoll(){if(xoPollTimer){clearInterval(xoPollTimer);xoPollTimer=null;}}
    function loadBoard(id, mode){
        clearXoPoll();
        var board=$('.xo-board[data-xo-id="'+parseInt(id,10)+'"]');
        if(!board.length)return;
        function refresh(){
            $.post('addons/aps_box_xo/system/data_addon.php',{xo:id,token:utk},function(r){
                if(!r||r.error)return;
                $('#xo_my_name').text(r.my||'');$('#xo_other_name').text(r.user||'');
                for(var i=1;i<=9;i++) board.find('[data-cell="A'+i+'"]').text(r['A'+i]||'');
                if(r.win===1)$('#xo_win').text('الفائز: '+(r.win_user||''));else if(r.win===2)$('#xo_win').text('تعادل');else $('#xo_win').text('');
                if(r.uid===0)$('#xo_turns').text('بانتظار انضمام لاعب');else if(r.turn===user_id)$('#xo_turns').text('دورك الآن');else $('#xo_turns').text('انتظار دور اللاعب الآخر');
                board.attr('data-my-mark',r.my_mark);
            },'json');
        }
        board.off('click.xomove').on('click.xomove','.xo-cell',function(){
            var cell=$(this).attr('data-cell');
            if($(this).text()!=='')return;
            $.post('addons/aps_box_xo/system/action.php',{saveMoveXo:1,id:cell,uid:id,token:utk},function(resp){
                if($.trim(String(resp))==='1')refresh();else callSaved('ليس دورك أو أن الخانة مستخدمة',3);
            }).fail(function(){callSaved(system.error,3);});
        });
        refresh();xoPollTimer=setInterval(refresh,1100);
    }
    window.boxXO=function(){
        $.post('addons/aps_box_xo/system/action.php',{startXO:1,token:utk},function(response){
            var id=parseInt($.trim(String(response)),10);if(!id){callSaved('لديك لعبة نشطة بالفعل أو تعذر بدء اللعبة',3);return;}
            $.post('addons/aps_box_xo/system/box.php',{token:utk},function(html){showEmptyModal(html,420);loadBoard(id,'creator');},'html');
        }).fail(function(){callSaved(system.error,3);});
    };
    window.boxXOPriv=function(){
        var target=parseInt($('#get_private').attr('value'),10)||0;if(!target){callSaved('اختر محادثة خاصة أولاً',3);return;}
        $.post('addons/aps_box_xo/system/action.php',{startXOPriv:1,target:target,token:utk},function(response){if($.trim(String(response))==='1')callSaved('تم إرسال دعوة لعبة XO',1);else callSaved('تعذر إرسال الدعوة أو لديك لعبة نشطة',3);}).fail(function(){callSaved(system.error,3);});
    };
    window.userBoxXO=function(id,creator){
        id=parseInt(id,10)||0;creator=parseInt(creator,10)||0;if(!id)return;
        function open(){
            $.post('addons/aps_box_xo/system/box_user.php',{xo:id,token:utk},function(html){
                if(!html){callSaved(system.error,3);return;}showEmptyModal(html,420);loadBoard(id,'player');
            },'html').fail(function(){callSaved(system.error,3);});
        }
        if(creator===parseInt(user_id,10)){ open(); }
        else { $.post('addons/aps_box_xo/system/action.php',{startXoUser:1,id:id,token:utk},function(r){if($.trim(String(r))==='1')open();else callSaved('انتهت الدعوة أو لا تملك صلاحية الانضمام',3);}).fail(function(){callSaved(system.error,3);}); }
    };
    $(document).on('click','.xo-cancel-invite',function(){var id=parseInt($('.xo-board').attr('data-xo-id'),10)||0;$.post('addons/aps_box_xo/system/action.php',{EndXO:1,id:id,token:utk},function(r){if($.trim(String(r))==='1'){clearXoPoll();hideModal();callSaved('تم إلغاء دعوة اللعبة',1);}else callSaved(system.error,3);});});
    $(document).on('click','.xo-leave-game',function(){var id=parseInt($('.xo-board').attr('data-xo-id'),10)||0;$.post('addons/aps_box_xo/system/action.php',{EndUserXO:1,id:id,token:utk},function(r){if($.trim(String(r))==='1'){clearXoPoll();hideModal();callSaved('تم الخروج من اللعبة',1);}else callSaved(system.error,3);});});
    $(document).on('click','.close_modal',function(){clearXoPoll();});
    $(document).on('click','#large_modal',function(e){if(e.target===this)clearXoPoll();});
})();
</script>
<?php } ?>

<?php
require(addonsLang('roll_the_dice'));
if (boomAllow((int)$addons['addons_access'])) { ?>
<script data-cfasync="false">
(function(){
    if (window.rollTheDiceMenuLoaded) return;
    window.rollTheDiceMenuLoaded = true;
    appInputMenu('addons/roll_the_dice/files/icon.png', 'openDiceMiniGame();');
    window.openDiceMiniGame = function(){
        var html = '<div class="pad15" style="text-align:center;direction:rtl">'+
          '<div style="font-size:18px;font-weight:bold;margin-bottom:12px">🎲</div>'+
          '<div style="display:flex;justify-content:space-around;gap:12px;margin:18px 0">'+
          '<div><div>أنت</div><img id="dice_mine" src="addons/roll_the_dice/files/images/dice.png" style="width:64px;height:64px;object-fit:contain"></div>'+
          '<div><div>الكمبيوتر</div><img id="dice_cpu" src="addons/roll_the_dice/files/images/dice.png" style="width:64px;height:64px;object-fit:contain"></div></div>'+
          '<div id="dice_result" class="sub_text" style="min-height:28px;margin:10px 0">اضغط لرمي النرد</div>'+
          '<div style="display:flex;justify-content:center;gap:18px;margin-bottom:14px"><span>أنت: <b id="dice_score_m">0</b></span><span>الكمبيوتر: <b id="dice_score_c">0</b></span></div>'+
          '<button type="button" class="reg_button theme_btn" id="dice_roll_btn">ارمِ النرد</button> <button type="button" class="reg_button default_btn" id="dice_reset_btn">إعادة</button></div>';
        showModal(html, 380);
        var mine=0, cpu=0, rounds=0;
        $('#dice_roll_btn').off('click').on('click', function(){
            if(rounds>=5) return;
            var a=Math.floor(Math.random()*6)+1, b=Math.floor(Math.random()*6)+1; rounds++;
            $('#dice_mine').attr('src','addons/roll_the_dice/files/images/'+a+'.png');
            $('#dice_cpu').attr('src','addons/roll_the_dice/files/images/'+b+'.png');
            if(a>b) mine++; else if(b>a) cpu++;
            $('#dice_score_m').text(mine); $('#dice_score_c').text(cpu);
            $('#dice_result').text(a===b?'تعادل في هذه الجولة':(a>b?'فزت بهذه الجولة':'فاز الكمبيوتر بهذه الجولة'));
            if(rounds===5){ $('#dice_result').text(mine===cpu?'انتهت المباراة بالتعادل':(mine>cpu?'مبروك، فزت بالمباراة!':'فاز الكمبيوتر بالمباراة')); $('#dice_roll_btn').prop('disabled',true); }
        });
        $('#dice_reset_btn').off('click').on('click', function(){ mine=0;cpu=0;rounds=0;$('#dice_score_m,#dice_score_c').text('0');$('#dice_mine,#dice_cpu').attr('src','addons/roll_the_dice/files/images/dice.png');$('#dice_result').text('اضغط لرمي النرد');$('#dice_roll_btn').prop('disabled',false); });
    };
    <?php if ((int)$addons['custom2'] === 1 && (int)$data['user_roomid'] === (int)$addons['custom1']) { ?>
    $(document).ready(function(){
        var diceButton = '<div data="" value="" data-av="" class="avset avitem" style="vertical-align:middle;display:flex;justify-content:center;align-items:center;" onclick="rollTheDice(this);"><img src="addons/roll_the_dice/files/images/dice.png" height="16" width="16"> <?php echo addslashes($lang['roll_the_dice'] ?? 'رمي النرد'); ?></div>';
        $('.avother, .avstaff').append(diceButton);
    });
    <?php } ?>
    window.rollTheDice = function(item){
        var user = parseInt($(item).attr('data'),10)||0;
        if(!user) return;
        $.post('addons/roll_the_dice/system/action.php',{user:user,token:utk},function(response){
            if($.trim(String(response))==='1') callSaved('هذا العضو ليس في غرفتك',3);
            else if($.trim(String(response))==='0') callSaved(system.error,3);
        });
    };
})();
</script>
<?php } ?>

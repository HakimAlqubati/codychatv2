
<?php

if(boomAllow($addons['addons_access'])){
	require_once(BOOM_PATH . '/addons/Room_wall/system/addons_function.php');
	require(addonsLang('Room_wall'));
}
?>
<?php if(boomAllow($addons['addons_access'])){ ?>
	<script>
$(document).ready(function() {
            function rwsFitHubPanel(){
                var panel = $('#chat_left');
                if(!panel.length || !$('#chat_left_data .rws-hub').length || panel.hasClass('left_hide')) return;
                var host = $('#global_chat');
                var width = host.length ? host.innerWidth() : $(window).width();
                if(panel.hasClass('cleft') && $('#left_menu:visible').length){
                    width -= $('#left_menu').outerWidth() || 0;
                }
                if(panel.hasClass('cleft') && $('#chat_right:visible').hasClass('cright')){
                    width -= $('#chat_right').outerWidth() || 0;
                }
                width = Math.max(180, width);
                panel[0].style.width = width + 'px';
                panel[0].style.setProperty('max-width', width + 'px', 'important');
                if(panel.hasClass('cleft2')) panel[0].style.left = '0px';
            }
            $(window).on('resize.rwsHub orientationchange.rwsHub', function(){
                if(window.requestAnimationFrame) requestAnimationFrame(rwsFitHubPanel); else setTimeout(rwsFitHubPanel, 50);
            });
            getSwNews = function(done) {
                $.ajax({
                    url: "addons/Room_wall/system/sw_news.php",
                    type: "post",
                    cache: false,
                    dataType: 'json',
                    data: { token: utk },
                    beforeSend: function() {
                        prepareLeft(380);
                    },
                    success: function(response) {
                        showLeftPanel(response.content, 380, <?php echo json_encode((rwsSettings()['general']['menu_label'] !== '' ? rwsSettings()['general']['menu_label'] : 'القصص واليوميات'), JSON_UNESCAPED_UNICODE); ?>);
                        if(window.requestAnimationFrame) requestAnimationFrame(rwsFitHubPanel); else setTimeout(rwsFitHubPanel, 50);
                        $("#sw1_news_notify, #bottom_news_notify").hide();
                        if(typeof done === 'function') done(true);
                    },
                    error: function() {
                        callError(system.error);
                        if(typeof done === 'function') done(false);
                    }
                });
            }

waitNewsgen = 0;
sendSwNews = function(){
	hidePostEmoticon();
	if(waitNewsgen == 0){
		var myNewsgen = $('#news_data').val();
		var myNewsType = $('#set_news_type').val();
		var news_file = $('#post_file_data').attr('data-key');
		if (/^\s+$/.test(myNewsgen) && news_file == '' || myNewsgen == '' && news_file == ''){
			return false;
		}
		if(myNewsgen.length > 2000){
			return false;
		}
		else{	
			waitNewsgen = 1;
			$.post('addons/Room_wall/system/action.php', {
				add_news: myNewsgen,
				post_file: news_file,
				news_type: myNewsType,
				token: utk
				}, function(response) {
					if(response == 0){
						
						waitNewsgen = 0;
						return false;
					}
					else {
						$("#container_news").prepend(response);
						$('#container_news .empty_zone').remove();
						$('#news_data').val('').css('height', '60px');
						postIcon(2);
						waitNewsgen = 0;
				
					}
			});
		}
	}
	else {
		return false;
	}
}

viewSxLikes = function(t) {
                $.post('addons/Room_wall/system/box/sw_likes.php', {
                    id: t,
                    token: utk
                }, function(response) {
                    if (response == 0) {
                        return false;
                    } else {
                        showModal(response, 400);
                    }
                });
}
swNewsLike = function(id, type) {
                $.ajax({
                    url: "addons/Room_wall/system/action.php",
                    type: "post",
                    cache: false,
                    dataType: 'json',
                    data: {
                        like_news: id,
                        like_type: type,
                        token: utk
                    },
                    success: function(response) {
                        if (response.code == 1) {
                            $('.swNewsLike' + id).html(response.data);
                        } else {
                            return false;
                        }
                    },
                    error: function() {
                        return false;
                    }
                });
            }
var repNews = 0;
sxReply = function(id, item) {
	var content = $(item).val();
	var replyTo = id;
	if (/^\s+$/.test(content) || content == ''){
		return false;
	}
	if(content.length > 1000){
		alert("text is too long");
	}
	else {
		$(item).val('');
		if(repNews == 0){
			repNews = 1;
			$.ajax({
				 url: "addons/Room_wall/system/action.php",
				type: "post",
				cache: false,
				dataType: 'json',
				data: { 
					content: content,
					reply_news: replyTo,
					token: utk
				},
				success: function(response){
					if(response.code == 1) {
						$('.ncmtbox'+replyTo).prepend(response.data);
						nrepcounts(id, response.total);
						repNews = 0;
					}
					else {
						repNews = 0;
						return false;
					}
				},
				error: function(){
					repNews = 0;
					return false;
				}
			});	
		}
		else {
			return false;
		}
	}
}
nrepcounts = function(id, c){
	if(c > 0){
		$('#nrepcounts'+id).text(c);
		$('#nrepcounts'+id).parent().removeClass('hidden');
	}
	else {
		$('#nrepcounts'+id).text(0);
		$('#nrepcounts'+id).parent().addClass('hidden');
	}
}
loadSxComment = function(item, id) {
	if($(item).attr('data') == 1){
		$('.ncmtboxwrap'+id).toggle();
	}	
	else {
		$(item).attr('data', 1);
		$.ajax({
			url: "addons/Room_wall/system/action.php",
			type: "post",
			cache: false,
			dataType: 'json',
			data: { 
				load_news_comment: 1,
				id: id,
				token: utk
			},
			success: function(response){
				var comments = response.reply;
				var more = response.more;
				if(comments == 0){
					return false;
				}
				else {
					$('.ncmtbox'+id).html(comments);
					$('.ncmb'+id).show();
					
					if(more != 0){
						$('.nmorebox'+id).html(more);
					}
				}
			},
			error: function(){
				return false;
			}
		});
	}
}

var wLoadMore = 0;
moreNewsgen = function(button){
    var btn=$(button), lastPost=$('#container_news .rws-diary-post').last();
    var lastNews=parseInt(lastPost.attr('data-rws-diary')||lastPost.attr('data'),10)||0;
    if(wLoadMore || !lastNews) return false;
    wLoadMore=1;
    if(btn.length) btn.prop('disabled',true).addClass('disabled');
    $.ajax({
        url:'addons/Room_wall/system/rws_action.php',
        type:'POST',
        dataType:'json',
        data:{op:'diary_more',before_id:lastNews,token:utk},
        success:function(response){
            if(!response || !response.ok){
                if(btn.length) btn.prop('disabled',false).removeClass('disabled');
                if(typeof callError==='function') callError((response&&response.message)||system.error);
                return;
            }
            var html=response.data&&response.data.html?response.data.html:'';
            if(html) $('#container_news').append(html);
            if(!response.data || !response.data.more || !html){$('.load_more_news').remove();}
            else if(btn.length) btn.prop('disabled',false).removeClass('disabled');
        },
        error:function(){
            if(btn.length) btn.prop('disabled',false).removeClass('disabled');
            if(typeof callError==='function') callError(system.error);
        },
        complete:function(){wLoadMore=0;}
    });
    return false;
}
moreSxComment = function(t, id) {
                var offset = $('.ncmtbox' + id).children().last().attr('data');
                $.post('addons/Room_wall/system/action.php', {
                    load_news_reply: 1,
                    current: offset,
                    id: id,
                    token: utk
                }, function(response) {
                    if (response == 99) {
                        return false;
                    } else if (response == 0) {
                        $('.nmorebox' + id).html('');
                    } else {
                        $('.ncmtbox' + id).append(response);
                        if ($(response).filter(".reply_item").length < 10) {
                            $('.nmorebox' + id).html('');
                        }
                    }
                });
            }
$(document).on('submit', '.sx_reply_form', function(event) {
                event.preventDefault();
                var item = $(this).find('textarea.rws-root-comment-field, input.add_comment').first();
                var id = $(this).attr('data-id');
                sxReply(id, item);
            });    
deleteSwReply = function(t) {
                $.ajax({
                    url: "addons/Room_wall/system/action.php",
                    type: "post",
                    cache: false,
                    dataType: 'json',
                    data: {
                        delete_news_reply: t,
                        token: utk
                    },
                    success: function(response) {
                        if (response.code == 1) {
                            hideOver();
                            $('#swnreply' + response.reply).remove();
                            nrepcounts(response.gen, response.total);
                        } else {
                            hideOver();
                            return false;
                        }
                    },
                    error: function() {
                        hideOver();
                        return false;
                    }
                });
            }
 openDeleteSwPost = function(t,i) {
                $.post('addons/Room_wall/system/box/delete_sw.php', {
                    id: i,
                    type: t,
                    token: utk
                }, function(response) {
                    if (response == 1) {
                        return false;
                    } else {
                        overModal(response);
                    }
                });
}
			
deleteSw = function(gen) {
                $.post('addons/Room_wall/system/action.php', {
                    remove_news: gen,
                    token: utk
                }, function(response) {
                    if (response == 1) {
                        hideOver();
                    } else {
                        $('#' + response).remove();
                        hideOver();
                    }
                });
}
			openPostOptionssw = function(item){
	$(item).children('.post_menu').toggle();
}
            reportSwLog = function(id) {
                return false;
            }
		makeStaticNewsw = function(d,p){
	$.post('addons/Room_wall/system/action.php', { 
	    mstatic: d,
	    pin: p,
		token: utk
		}, function(response) {
			getSwNews();
			callSaved(system.saved, 1);
	});
}

<?php $rwsMenu = rwsSettings()['general']; if (!empty($rwsMenu['menu_enabled']) && (rwsFeatureEnabled('stories_enabled') || rwsFeatureEnabled('diaries_enabled'))) { ?>
var rwsMenuItem = $('<div id="rws_side_menu" class="fmenu_item bhover lmenu_item"><div class="fmenu_icon"><svg class="menui rws-menu-svg" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"></rect><circle cx="8" cy="10" r="2.1"></circle><path d="M5.4 16c.7-1.8 4.5-1.8 5.2 0M13.5 9h4M13.5 13h4M13.5 17h3"></path></svg></div><div class="fmenu_text"></div><div class="fmenu_notify"><div id="sw1_news_notify" class="fnotify bnotify"></div></div></div>');
rwsMenuItem.find('.fmenu_text').text(<?php echo json_encode((rwsSettings()['general']['menu_label'] !== '' ? rwsSettings()['general']['menu_label'] : 'القصص واليوميات'), JSON_UNESCAPED_UNICODE); ?>);
rwsMenuItem.on('click', getSwNews);
if($('#room_menu').length){ rwsMenuItem.insertAfter('#room_menu'); } else { $('#left_main_content').prepend(rwsMenuItem); }
<?php } ?>
swNotify = function() {
            $.ajax({
                url: "addons/Room_wall/system/sw_notify.php",
                type: "post",
                cache: false,
                dataType: 'json',
                data: {
                    token: utk
                },
             success: function(response) {
                    var newnotify = parseInt(response && response.notify, 10) || 0;
                    var badge = $("#sw1_news_notify");
                    if (newnotify > 0) {
                        badge.text(newnotify > 99 ? '99+' : newnotify).css('display', 'inline');
                    } else {
                        badge.text('').css('display', 'none');
                    }
                },
                error: function() {
                    return false;
                }
            });
        }
        $(document).ready(function() {
            myNotify = setInterval(swNotify, 30000);
            swNotify();
			
        });
        });
    </script>










    <link rel="stylesheet" href="addons/Room_wall/files/rws.css?v=7"/>
    <script src="addons/Room_wall/files/rws.js?v=7"></script>
    <style>
                        .info_ak {
  border-radius: 5px;
  background: #ffc6c6;
  color: #420000;
  border: 1px solid red;
  font-weight: bold;
  text-align: center;
}

   
        .xleft_item_text {
            display: table-cell;
            /* overflow: hidden; */
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }

        .post_type p {
            background: blueviolet;
            display: initial;
            padding: 5px 10px;
            border-radius: 15px 0;
            font-family: 'Grenze Gotisch';
            font-size: 20px;
            text-align: center;
            color: white;
        }

        .post_type {
            text-align: center;
            padding: 6px;
        }

        .main_post_control {
            padding: 10px;
            border-radius: 3px 3px 25px 25px;
        }

        #sw_news_file {
            -webkit-appearance: none;
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
            padding: 0px !important;
        }
    </style>
<?php } ?>
openCall = function(id){ 
	$.post('system/box/call_box.php', { 
		target: id 
	}, function(response) {
		if(response){
			overModal(response);
		}
	});
}
initCall = function(t){
	hideAllModal();
	hideCallRequest();
	hideCall();
	hidePanel();
	$('#wrap_call').html(t.data);
	$('.callwidth').css('width', t.w+'px');
	$('.callheight').css('height', t.h+'px');
	showCall();
	window.callUpdate = setInterval(updateCall, 3000);
}
inCall = function(){
	return $('#call_pending:visible, #call_request:visible, #container_call:visible').length ? 1 : 0;
}
acceptCall = function(){
	var id = $('#callid').val();
	if(!id){
		return;
	}
	$.post('system/action/action_call.php', { 
		acu_accept_call: 1, 
		id: id
	});
}
declineCall = function(id){
	if(!id){
		id = $('#callid').val();
	}
	if(!id){
		return;
	}
	$.post('system/action/action_call.php', { 
		acu_decline_call: 1, 
		id: id
	});
	hideCallRequest();
}
showCallRequest = function(d){
	$('#call_request_avatar').attr('src', d.avatar);
	$('#call_request_name').text(d.user_name);
	$('#call_request_type').text(d.type);
	$('#callid').val(d.id);
	$('#call_request [name="acu_accept_call"]').attr('data-id', d.id);
	$('#call_request').removeClass('fhide');
	
	if(window.callRingSound) window.callRingSound.pause();
	window.callRingSound = new Audio('sounds/call_in.mp3' + (typeof bbfv !== 'undefined' ? bbfv : ''));
	window.callRingSound.loop = true;
	window.callRingSound.play().catch(e => console.log('Autoplay blocked:', e));
}
updateIncomingCall = function(type){
	if($('#call_request:visible').length){
		$.post('system/action/action_call.php', { 
			acu_update_incall: 1,
			id: $('#callid').val()
		}, function(response) {
			if(response && response.code == 99){
				hideCallRequest();
			}
		}, 'json');	
	}
}
hideCallRequest = function(){
	$('#call_request').addClass('fhide');
	
	if(window.callRingSound){ window.callRingSound.pause(); window.callRingSound = null; }
}
hideCall = function(){
	$('#wrap_call').html('');
	$('#container_call').hide();
	$('#mstream_call').addClass('streamhide');
	if(window._callerRing){ window._callerRing.pause(); window._callerRing = null; }
	if(window.callUpgrade){ clearInterval(window.callUpgrade); window.callUpgrade = null; }
	if(window.callUpdate){ clearInterval(window.callUpdate); window.callUpdate = null; }
	if(window.callIncoming){ clearInterval(window.callIncoming); window.callIncoming = null; }
}
showCall = function(){
	$("#container_call").removeClass('streamout').fadeIn(300);
}
toggleCall = function(type){
	if(type == 1){
		$("#container_call").addClass('streamout');
		$('#mstream_call').removeClass('streamhide');
	}
	if(type == 2){
		$("#container_call").removeClass('streamout');
		$('#mstream_call').addClass('streamhide');
	}
}
checkCall = function(ncall){
	if(ncall > uCall){
		uCall = ncall;
		$.post('system/action/action_call.php', { 
			acu_check_call: 1,
			state: inCall(),
		}, function(response) {
			if(response && response.code == 1 && response.data){
				showCallRequest(response.data);
			}
		}, 'json');	
	}	
}
updateCall = function(type){
	if($('#call_pending:visible').length){
		$.post('system/action/action_call.php', { 
				acu_up_call: 1,
				id: $('#call_pending').attr('data'),
			}, function(response) {
				if(response && response.code == 1){
					initCall(response);
				}
				else if(response && response.code == 2){
					hideCall();
					callendPlay();
					if(response.reason){
						showCallError(response.reason);
					}
				}
		}, 'json');	
	}
}
showCallError = function(id){ 
	$.post('system/box/call_error.php', { 
		id: id 
	}, function(response) {
		if(response){
			overModal(response);
		}
	});
}

$(document).ready(function(){
	
	window.callUpdate = setInterval(updateCall, 3000);
	window.callIncoming = setInterval(updateIncomingCall, 3000);
	updateCall();
	updateIncomingCall();
	
	$(document).on('click', '.opencall', function(){
		var calluser = $(this).attr('data');
		openCall(calluser);
	});

	$(document).on('click', '.hide_call', function(){
		hideCall();
	});

	$(window).on("message", function(event) {
		const e = event.originalEvent;
		if (e.origin !== window.location.origin) {
			return;
		}
		const data = e.data;
		if (data.type === 'endCall') {
			hideCall();
			hideCallRequest();
			callendPlay();
			if(data.code == 99){
				
			}
			else {
				showCallError(data.code);
			}
		}
	});
	
});

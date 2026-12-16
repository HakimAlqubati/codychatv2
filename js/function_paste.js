var waitPaste = 0;

getClipboardImage = function(pasteEvent, callback){
	if(pasteEvent.clipboardData == false){
		if(typeof(callback) == "function"){
			callback(undefined);
		}
	};
	var items = pasteEvent.clipboardData.items;
	if(items == undefined){
		if(typeof(callback) == "function"){
			callback(undefined);
		}
	};
	for (var i = 0; i < items.length; i++) {
		if (items[i].type.indexOf("image") == -1) continue;
		var blob = items[i].getAsFile();
		if(typeof(callback) == "function"){
			callback(blob);
		}
	}
}
boomUploadBlob = function(file, url, flag, triggerId, isPrivate){
	if(!file || !url){
		waitPaste = 0;
		return;
	}
	const trigger = triggerId ? $('#' + triggerId) : $();
	let oldHtml = '';
	let oldWidth = '';
	if(trigger.length){
		if(trigger.hasClass('busy')){
			waitPaste = 0;
			return;
		}
		oldHtml = trigger.html();
		oldWidth = trigger.outerWidth();
		trigger.css('width', oldWidth + 'px');
		trigger.html('<i class="fa fa-spinner fa-spin"></i>');
		trigger.addClass('busy');
	}
	const formData = new FormData();
	formData.append('file', file);
	if(flag){
		formData.append(flag, 1);
	}
	if(isPrivate){
		if(typeof currentPrivate !== 'undefined' && currentPrivate){
			formData.append('target', currentPrivate);
		}
	}
	if(typeof utk !== 'undefined'){
		formData.append('token', utk);
	}
	if(typeof curPage !== 'undefined'){
		formData.append('cp', curPage);
	}
	setTimeout(function(){
		$.ajax({
			url: url,
			type: 'post',
			data: formData,
			contentType: false,
			processData: false,
			cache: false
		}).always(function(){
			if(trigger.length){
				trigger.html(oldHtml);
				trigger.removeClass('busy');
				trigger.css('width', '');
			}
			waitPaste = 0;
		});
	}, 300);
}
pasteZone = function(){
	if ($('#content').is(":focus") && $('#content').attr('data-paste') == 1) {
		return 1;
	}
	else if ($('#message_content').is(":focus") && $('#message_content').attr('data-paste') == 1) {
		return 2;
	}
	else {
		return 0;
	}
}		

$(document).ready(function(){
	
	window.addEventListener("paste", function(e){
		getClipboardImage(e, function(imageBlob){
			if(!imageBlob){
				return;
			}
			const zone = pasteZone();
			if(zone == 2){
				boomUploadBlob(
					imageBlob,
					'system/action/file_private.php',
					'acu_private_upload',
					'private_file_icon',
					true
				);
			}
			else if(zone == 1){
				boomUploadBlob(
					imageBlob,
					'system/action/file_chat.php',
					'acu_chat_upload',
					'chat_file_icon',
					false
				);
			}
		});
	}, false);

});
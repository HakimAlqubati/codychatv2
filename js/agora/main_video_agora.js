if (typeof AgoraRTC === 'undefined') { window.location.href = 'call_end.php?end=1&id=' + (typeof appcall !== 'undefined' ? appcall : 0); }
else {
let client = AgoraRTC.createClient({mode:'rtc', codec:"vp8"})

let localTracks = {
    audioTrack:null,
    videoTrack:null
}

let localTrackState = {
    audioTrackMuted:false,
    videoTrackMuted:false
}

let remoteTracks = {}

let closeCall = async (e) => {
	var callId = appcall;
	
	await $.post('system/action/action_call.php', {
		acu_close_call: 1,
		id: callId,
		reason: e
	});
	for (let trackName in localTracks) {
		let track = localTracks[trackName]
		if (track) {
			track.stop()
			track.close()
			localTracks[trackName] = null
		}
	}
	try { await client.leave(); } catch(e) {}
	$('#vcall_streams').html('');
	closeIframe(e);
	window.location.href = 'call_end.php?end=' + e + '&id=' + callId;
	
}

let joinRetries = 0;

let joinStreams = async () => {
    try {
        let response = await $.post("system/action/action_call.php", { acu_open_call: 1, id: appcall });
        let result = JSON.parse(response);
        if (result.code !== 1 || !result.data) {
            if (result.code === 0 && joinRetries < 10) {
                joinRetries++;
                return new Promise(resolve => setTimeout(() => resolve(joinStreams()), 1000));
            }
            throw new Error("Invalid response from server");
        }
        let { appid, approom, apptoken, appurl } = result.data;
        client.on("user-published", handleUserJoined);
        client.on("user-left", handleUserLeft);
        client.enableAudioVolumeIndicator();
        client.on("volume-indicator", function(evt){
            for (let i = 0; evt.length > i; i++){
                let speaker = evt[i].uid;
                let volume = evt[i].level;
                if(volume > 0){
                    $(`#volume-${speaker}`).attr('src', 'default_images/call/volume-on.svg');
                } else {
                    $(`#volume-${speaker}`).attr('src', 'default_images/call/volume-off.svg');
                }
            }
        });

        let [joinResult, audioTrack] = await Promise.all([
            client.join(appid, approom, apptoken || null, appuser || null),
            AgoraRTC.createMicrophoneAudioTrack()
        ]);
        appuser = joinResult;

        let videoTrack = null;
        try {
            videoTrack = await AgoraRTC.createCameraVideoTrack({
                encoderConfig: { resolution: "480p" }
            });
        } catch (e) {
            console.warn("No camera available, continuing with audio only:", e);
        }

        localTracks.audioTrack = audioTrack;
        localTracks.videoTrack = videoTrack;

        let player = selfPlayer(appuser);
        $('#vcall_self').append(player).removeClass('vcallhide');
        
        if (videoTrack) {
            videoTrack.play(`stream-${appuser}`);
        } else {
            $(`#stream-${appuser}`).html('<div class="no-camera-placeholder"><i class="fa fa-video-camera-slash"></i> No Camera</div>');
        }
        
        const tracksToPublish = [audioTrack];
        if (videoTrack) tracksToPublish.push(videoTrack);
        await client.publish(tracksToPublish);

    } catch (error) {
        console.error("Error fetching call details:", error);
        closeCall(1);
    }
};

let handleUserJoined = async (user, mediaType) => {
    remoteTracks[user.uid] = user
    await client.subscribe(user, mediaType)
    
    let player = $(`#video-wrapper-${user.uid}`);
    
    if (mediaType === 'video'){
        if (!player.length) {
            player = joinPlayer(user.uid);
            $('#vcall_streams').append(player);
        } else {
            $(`#stream-${user.uid}`).empty();
        }
        user.videoTrack.play(`stream-${user.uid}`)
        handleUserName(user.uid);
    }
    
    if (mediaType === 'audio') {
        user.audioTrack.play();
        if (!player.length) {
            player = joinPlayer(user.uid);
            $('#vcall_streams').append(player);
            $(`#stream-${user.uid}`).html('<div class="no-camera-placeholder"><i class="fa fa-video-camera-slash"></i> No Camera</div>');
            handleUserName(user.uid);
        }
    }
}

let closeIframe = (reason) => {
	window.parent.postMessage({
		type: 'endCall',
		code: reason,
	}, window.location.origin);
}

let handleUserName = (id) => {
    $.post('system/action/action_call.php', {
        acu_call_user: 1,
        id: id,
    }, function(response) {
        if (response && response.code == 1) {
            $('#vcall_u' + id)
                .text(response.user_name)
                .addClass(response.user_color);

            $('#vcall_avatar' + id).attr('src', myAvatar(response.user_tumb));
        }
    }, 'json');
}

let handleUserLeft = (user) => {
    delete remoteTracks[user.uid]
    $(`#video-wrapper-${user.uid}`).replaceWith("");
}

let selfPlayer = (id) => {
    return `<div class="vcall_container" id="video-wrapper-${id}">
                <div class="vcall_player player" id="stream-${id}">
				</div>
            </div>`;
}
let joinPlayer = (id) => {
	return `<div class="vcall_container" id="video-wrapper-${id}">
				<p class="vcall_user"><img class="vcall_vol" id="volume-${id}" src="default_images/call/volume-on.svg" /><span id="vcall_u${id}"></span></p>
				<div  class="vcall_player videosize player" id="stream-${id}">
				</div>
			</div>`;
}

let startStream = async () => {
    await joinStreams();
}

let upgradeCall = () => {
	$.post('system/action/action_call.php', { 
			acu_upg_call: 1,
			id: appcall,
		}, function(response) {
			if(response && (response.code == 2 || response.code == 4)){
				closeCall(response.code);
			}
	}, 'json');
};

$('#vcall_self').on('click', function() {
    if ($(this).hasClass('vcall_self')) {
        $(this).removeClass('vcall_self');
    } else {
        $(this).addClass('vcall_self');
    }
});

$('#vcall_mic').on('click', async () => {
    if (!localTracks.audioTrack) return;
    if(!localTrackState.audioTrackMuted){
        await localTracks.audioTrack.setMuted(true);
        localTrackState.audioTrackMuted = true
        $('#vcall_mic').addClass('vcall_off');
    }else{
        await localTracks.audioTrack.setMuted(false)
        localTrackState.audioTrackMuted = false
        $('#vcall_mic').removeClass('vcall_off');
    }
})

$('#vcall_cam').on('click', async () => {
    if (!localTracks.videoTrack) return;
    if(!localTrackState.videoTrackMuted){
        await localTracks.videoTrack.setMuted(true);
        localTracks.videoTrack.stop();
        localTrackState.videoTrackMuted = true
		$('#vcall_cam').addClass('vcall_off');
    }else{
        await localTracks.videoTrack.setMuted(false)
        localTracks.videoTrack.play(`stream-${appuser}`);
        localTrackState.videoTrackMuted = false
        $('#vcall_cam').removeClass('vcall_off');
    }
})

$('#vcall_leave').on('click', async () => {
    await closeCall(99);
})

$(document).ready(function(){
	
	$.ajaxSetup({
		data: { token: utk, cp: curPage }
	});
	
	startStream();
	callUpgrade = setInterval(upgradeCall, 10000);
	upgradeCall();
});
}

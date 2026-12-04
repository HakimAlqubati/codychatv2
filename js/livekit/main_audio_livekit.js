var liveRoom = null;
var localTracks = [];
var joinRetries = 0;

closeCall = async function(e) {
	var callId = $('#call_pending').attr('data') || appcall;
	await $.post('system/action/action_call.php', {
		acu_close_call: 1,
		id: callId,
		reason: e
	});
	if(liveRoom){
		liveRoom.disconnect();
		liveRoom = null;
	}
    localTracks.forEach(function (track) {
        track.stop();
    });
    localTracks = [];
    $('#vcall_streams').html('');
	closeIframe(e);
    window.location.href = 'call_end.php?end=' + e + '&id=' + callId;
}

handleUserJoined = function(participant, track) {
    if (track.kind === 'audio') {
        let player = $(`#audio-wrapper-${participant.identity}`);
        if (player.length) {
            player.replaceWith("");
        }

        player = joinAudioPlayer(participant.identity);
        $('#vcall_streams').append(player);

        const mediaElement = track.attach();
        $(`#stream-${participant.identity}`).append(mediaElement);

        handleUserName(participant.identity);
    }
}

joinStreams = async function() {
    try {
        let response = await $.post("system/action/action_call.php", { acu_open_call: 1, id: appcall });
        let result = JSON.parse(response);
        if (result.code !== 1 || !result.data) {
            if (result.code === 0 && joinRetries < 10) {
                joinRetries++;
                return new Promise(resolve => setTimeout(() => resolve(joinStreams()), 1000));
            }
            console.error("Invalid response from server:", result);
            return;
        }
		
        let { appid, approom, apptoken, appurl } = result.data;

        liveRoom = new LivekitClient.Room({
            adaptiveStream: true,
            autoSubscribe: true,
        });

        liveRoom.prepareConnection(appurl, apptoken).then(function() {
            liveRoom.connect(appurl, apptoken).then(function() {
                liveRoom.remoteParticipants.forEach(participant => {

                    participant.trackPublications.forEach(publication => {
                        if (publication.track && publication.track.kind === 'audio') {
                            handleUserJoined(participant, publication.track);
                        }
                    });

                    participant.on(LivekitClient.ParticipantEvent.IsSpeakingChanged, (speaking) => {
                        let volumeIcon = speaking ? 'volume-on.svg' : 'volume-off.svg';
                        $(`#volume-${participant.identity}`).attr('src', `default_images/call/${volumeIcon}`);
                    });

                });

                liveRoom.on(LivekitClient.RoomEvent.TrackSubscribed, (track, publication, participant) => {
                    if (track.kind === 'audio') {
                        handleUserJoined(participant, track);
						
						track.on('volumeChanged', (volume) => {
							let isSpeaking = volume > 0.01;
							let volumeIcon = isSpeaking ? 'volume-on.svg' : 'volume-off.svg';
							$(`#volume-${participant.identity}`).attr('src', `default_images/call/${volumeIcon}`);
						});
                    }
                });

                LivekitClient.createLocalTracks({
                    audio: true, video: false
                }).then(function(tracks) {
                    localTracks = tracks;

                    let player = selfAudioPlayer(appuser);
                    $('#vcall_self').append(player).removeClass('vcallhide');

                    tracks.forEach(function(track) {
                        liveRoom.localParticipant.publishTrack(track);
                    });

                    liveRoom.on('participantDisconnected', function(disconnectedParticipant) {
                        handleUserLeft(disconnectedParticipant.identity);
                    });

                }).catch(function(error) {
                    console.error('Error:', error);
					closeCall(1);
                });
            }).catch(function(error) {
                console.error('Error:', error);
                closeCall(1);
            });
        }).catch(function(error) {
            console.error('Error:', error);
			closeCall(1);
        });

    } catch (error) {
        console.error("Error:", error);
        closeCall(1);
    }
};

let selfAudioPlayer = (id) => {
    return `<div class="vcall_container" id="audio-wrapper-${id}">
                <div class="vcall_player player" id="stream-${id}">
                </div>
            </div>`;
}

let joinAudioPlayer = (id) => {
    return `<div class="vcall_container" id="audio-wrapper-${id}">
                <p class="vcall_user"><img class="vcall_vol" id="volume-${id}" src="default_images/call/volume-off.svg" /><span id="vcall_u${id}"></span></p>
                <div class="vcall_player player vcall_player_join" id="stream-${id}">
                </div>
            </div>`;
}

let startStream = async () => {
    await joinStreams();
}

let closeIframe = (reason) => {
    window.parent.postMessage({
        type: "endCall",
        code: reason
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

let handleUserLeft = (u) => {
    $(`#audio-wrapper-${u}`).replaceWith("");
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

$('#vcall_mic').on('click', async () => {
    localTracks.forEach(function(track) {
        if (track.kind === 'audio') {
            if (track.isMuted) {
                track.unmute();
                liveRoom.localParticipant.setMicrophoneEnabled(true);
                $('#vcall_mic').removeClass('vcall_off');
            } else {
                track.mute();
                liveRoom.localParticipant.setMicrophoneEnabled(false);
                $('#vcall_mic').addClass('vcall_off');
            }
        }
    });
})

$('#vcall_leave').on('click', async () => {
    await closeCall(99);
})

$(document).ready(function() {
    $.ajaxSetup({
        data: { token: utk, cp: curPage }
    });

    startStream();
    callUpgrade = setInterval(upgradeCall, 10000);
    upgradeCall();
});
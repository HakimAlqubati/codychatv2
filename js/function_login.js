bridgeLogin = function(path){
	$.post('../boom_bridge.php', {
		path: path,
		special_login: 1,
		}, function(response) {
			if (response == 1){
				location.reload();
			}
			else {
				callError(system.site_connect);
			}
	});
}
bcCookie = function(){
	var checkCookie = navigator.cookieEnabled;
	if(checkCookie == false){
		alert("you need to enable cookie for the site to be able to log in");
	}
}
readyCaptcha = function(){
	return false;
};

$(document).ready(function(){

	selectIt();
	bcCookie();
	
	$(document).keypress(function(e) {
		if(e.which == 13) {
			if($('#login_form_box:visible').length){
				boomClick('trigger_login');
			}
			else if($('#registration_form_box:visible').length){
				boomClick('trigger_registration');
			}
			else if($('#guest_form_box:visible').length){
				boomClick('trigger_guest_login');
			}
			return false;
		}
	});

});
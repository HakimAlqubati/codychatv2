reloadContact = function(){
	$.post('system/action/action_contacts.php', { acs_load_contact: 1 });	
}

$(document).ready(function(){
	reloadContact();
	contactReload = setInterval(reloadContact, 15000);
});
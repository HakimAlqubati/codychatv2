<?php

/**
 * Codytalk
 * @package Codytalk
 * @author www.codytalk.com
 * @copyright 2022
 * @terms any use of this script without a legal license is prohibited
 * all the content of CodyTalk is the propriety of Mr.Logger and Cannot be 
 * used for another project.
 */

if (boomAllow($addons['addons_access'])) { ?>
	<script data-cfasync="false">
		$(document).ready(function() {

			getLocationOfUser = function(item) {
				var target = $(item).attr('data');
				var content = "<div class='pad25 centered_element'><p class='text_ultra success'><i class='fa fa-spinner fa-spin'></i></p> Please wait </div>";
				showEmptyModal('<div class="pad10">'+content+'<div class="clear"></div></div>');
				$.post('addons/location/system/action.php', {
					fetch_user_location: 1,
					target: target,
					token: utk,
				}, function(response) {
					$.post('addons/location/system/location_info.php', {
						location_data: response,
						token: utk,
					}, function(response) {
						if(response.length != 0)
							showEmptyModal(response, 500);
						else{
							hideModal();
						}
					});
				});
			}

			showLocationBox = function(location_data) {
				$.post('addons/location/system/location_info.php', {
					location_data: location_data,
					token: utk,
				}, function(response) {
					showEmptyModal(response);
				});
			}

			appAvMenu('other', 'map-marker gifts_icon', 'Location', 'getLocationOfUser(this);');
			appAvMenu('staff', 'map-marker gifts_icon', 'Location', 'getLocationOfUser(this);');
		});
	</script>
<?php } ?>
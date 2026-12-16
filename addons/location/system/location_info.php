<?php
$load_addons = 'location';
require('../../../system/config_addons.php');

if (!isset($_POST['location_data'])) {
    die();
}
$location_data = json_decode($_POST['location_data'], 1); 

if(is_obj_empty($location_data)){
    die();
}

function is_obj_empty($obj){
    if( is_null($obj) ){
       return true;
    }
    foreach( $obj as $key => $val ){
       return false;
    }
    return true;
 }

?>

<div class="top_mod">
    <div class="top_mod_empty pad10">
        <div class="reg_menu">
            <ul>
                <li class="reg_menu_item" data="location_tab" data-z="location_results"><i class="fa fa-map-marker"></i> Location info</li>
            </ul>
        </div>
    </div>
    <div class="top_mod_option close_modal">
        <i class="fa fa-times"></i>
    </div>
</div>

<div id="location_tab" class="pad10">
    <div class="location_results reg_zone" id="location_results">
        <?php

        if ($location_data["result"] == 'success') { ?>
            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/ip.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['ip_addr']; ?></div>
                    <div class="listing_text"><?php echo $location_data['ip_addr']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/city.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['city']; ?></div>
                    <div class="listing_text"><?php echo $location_data['city']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/countries.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['country']; ?></div>
                    <div class="listing_text"><?php echo $location_data['country']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/map.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['region']; ?></div>
                    <div class="listing_text"><?php echo $location_data['region']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/postal.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['postal']; ?></div>
                    <div class="listing_text"><?php echo $location_data['postal']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/timezone.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['timezone']; ?></div>
                    <div class="listing_text"><?php echo $location_data['timezone']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_item pad10">
                    <iframe width="100%" height="170" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" src="https://maps.google.com/maps?q=<?php echo $location_data['latitude']; ?>,<?php echo $location_data['longitude']; ?>&hl=en&z=14&amp;output=embed">
                    </iframe>
                </div>
            </div>

        <?php } else { ?>
            <div class="centered_element bpad15">
                <img class="large_icon" src="<?php echo $data['domain']; ?>/addons/location/images/error.png" />
            </div>
            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/ip.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['ip_addr']; ?></div>
                    <div class="listing_text"><?php echo $location_data['ip_addr']; ?></div>
                </div>
            </div>

            <div class="sub_list_item">
                <div class="sub_list_icon"><img class="sub_list_icon" style="margin-left: -10px" src="addons/location/images/info.png"> </div>
                <div class="sub_list_content ">
                    <div class="listing_title"><?php echo $lang['reason']; ?></div>
                    <div class="listing_text"><?php echo $location_data['reason']; ?></div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
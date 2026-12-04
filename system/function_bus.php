<?php
 

function batch(...$commands){
	return boomJson($commands);
}

 

function boomCode($code, $custom = array()){
	$res = array_merge(array('code' => $code), $custom);
	return boomJson($res);
}

 

function boomReload(){
	$res = array('etype' => 'reload');
	return boomJson($res);
}
function batchReload(){
	return array('etype' => 'reload');
}

 

function boomSuccess($content, $custom = array()){
	return boomJson(buildNoticeData(1, 'success', $content, $custom));
}
function boomError($content, $custom = array()){
	return boomJson(buildNoticeData(0, 'error', $content, $custom));
}
function batchSuccess($content, $custom = array()){
	return buildNoticeData(null, 'success', $content, $custom);
}
function batchError($content, $custom = array()){
	return buildNoticeData(null, 'error', $content, $custom);
}
function buildNoticeData($code, $type, $content, $custom = array()){
	global $elang;
	if(isset($elang[$content])){
		$content = $elang[$content];
	}
	$res = array(
		'etype'    => $type,
		'econtent' => $content
	);
	if($code !== null){
		$res['code'] = $code;
	}
	return array_merge($res, $custom);
}

 

function boomModalSuccess($content, $btn = false){
	return boomJson(buildModalAlertData('success', $content, $btn));
}
function boomModalError($content, $btn = false){
	return boomJson(buildModalAlertData('error', $content, $btn));
}
function boomModalWarning($content, $btn = false){
	return boomJson(buildModalAlertData('warning', $content, $btn));
}
function batchModalSuccess($content, $btn = false){
	return buildModalAlertData('success', $content, $btn);
}
function batchModalError($content, $btn = false){
	return buildModalAlertData('error', $content, $btn);
}
function batchModalWarning($content, $btn = false){
	return buildModalAlertData('warning', $content, $btn);
}
function buildModalAlertData($mod, $content, $btn){
	global $lang, $elang;
	
	if(empty($content)){
		$content = $elang['error'];
	}
	else if(isset($elang[$content])){
		$content = $elang[$content];
	}
	$res = [
		'type' => $mod,
		'content'=> $content,
		'button'=> $btn
	];
	$temp = boomTemplate('box/modal_alert', $res);
	return array(
		'etype'    => 'modal_alert',
		'econtent' => $temp,
		'esize'    => 360
	);
}

 

function boomRequest($file, $args = array()){
	return boomJson(buildRequestData($file, $args));
}
function batchRequest($file, $args = array()){
	return buildRequestData($file, $args);
}
function buildRequestData($file, $args = array()){
	return array(
		'etype' => 'request',
		'efile' => $file,
		'edata' => (object)$args
	);
}

 

function boomAddList($list, $value){
	return boomJson(buildListData('list_add', $list, $value));
}
function boomRemoveList($list, $value){
	return boomJson(buildListData('list_remove', $list, $value));
}
function batchAddList($list, $value){
	return buildListData('list_add', $list, $value);
}
function batchRemoveList($list, $value){
	return buildListData('list_remove', $list, $value);
}
function buildListData($type, $list, $value){
	return array(
		'etype' => $type,
		'elist' => $list,
		'evalue' => (int) $value
	);
}

 

function boomCaptcha(){
	return boomJson(buildCaptchaData('captcha_load'));
}
function boomResetCaptcha(){
	return boomJson(buildCaptchaData('captcha_reset'));
}
function batchCaptcha(){
	return buildCaptchaData('captcha_load');
}
function batchResetCaptcha(){
	return buildCaptchaData('captcha_reset');
}
function buildCaptchaData($type){
	return [
		'etype' => $type
	];
}

 

function boomPage($content){
	return boomJson(buildPageData($content));
}
function batchPage($content){
	return buildPageData($content);
}
function buildPageData($content){
	return array(
		'etype' => 'page',
		'econtent'  => $content
	);
}

 

function boomAction($func, $data = array()){
	return boomJson(buildActionData($func, $data));
}
function batchAction($func, $data = array()){
	return buildActionData($func, $data);
}
function buildActionData($func, $data = array()){
	return array(
		'etype' => 'action',
		'efunc' => $func,
		'edata' => $data
	);
}


 

function boomActionArgs($func, $args = array()){
	return boomJson(buildActionArgsData($func, $args));
}
function batchActionArgs($func, $args = array()){
	return buildActionArgsData($func, $args);
}
function buildActionArgsData($func, $args = array()){
	if(!is_array($args)){
		$args = array($args);
	}
	return array(
		'etype' => 'action',
		'efunc' => $func,
		'edata' => array_values($args)
	);
}


 

function boomVar($name, $value){
	return boomJson(buildVarData($name, $value));
}

function batchVar($name, $value){
	return buildVarData($name, $value);
}

function buildVarData($name, $value){
	return array(
		'etype' => 'variable',
		'ename' => $name,
		'evalue' => $value
	);
}

 

function boomRemoveEmptyZone($id){
	return boomJson(buildEmptyData($id));
}
function batchRemoveEmptyZone($id){
	return buildEmptyData($id);
}
function buildEmptyData($id){
	return array(
		'etype'  => 'clear_empty_zone',
		'eitem'  => $id,
	);
}

 

function boomAddClass($id, $class){
	return boomJson(buildClassData('add_class', $id, $class));
}
function boomAddClassClass($id, $class){
	return boomJson(buildClassData('add_class_class', $id, $class));
}
function boomRemoveClass($id, $class){
	return boomJson(buildClassData('remove_class', $id, $class));
}
function boomRemoveClassClass($id, $class){
	return boomJson(buildClassData('remove_class_class', $id, $class));
}
function boomDeleteClassFromId($id, $class){
	return boomJson(buildClassData('delete_id_class', $id, $class));
}
function batchDeleteClassFromId($id, $class){
	return buildClassData('delete_id_class', $id, $class);
}
function batchAddClass($id, $class){
	return buildClassData('add_class', $id, $class);
}
function batchAddClassClass($id, $class){
	return buildClassData('add_class_class', $id, $class);
}
function batchRemoveClass($id, $class){
	return buildClassData('remove_class', $id, $class);
}
function batchRemoveClassClass($id, $class){
	return buildClassData('remove_class_class', $id, $class);
}
function buildClassData($mod, $id, $class){
	return array(
		'etype'  => $mod,
		'eitem'  => $id,
		'eclass' => $class
	);
}

function boomToggleClass($id, $class){
	return boomJson(buildToggleClassData('toggle_class', $id, $class));
}
function boomToggleClassClass($id, $class){
	return boomJson(buildToggleClassData('toggle_class_class', $id, $class));
}
function batchToggleClass($id, $class){
	return buildToggleClassData('toggle_class', $id, $class);
}
function batchToggleClassClass($id, $class){
	return buildToggleClassData('toggle_class_class', $id, $class);
}
function buildToggleClassData($type, $id, $class){
	return array(
		'etype'  => $type,
		'eitem'  => $id,
		'eclass' => $class
	);
}

 

function boomAttr($id, $attr, $value){
	return boomJson(buildAttrData('attr', $id, $attr, $value));
}
function boomClassAttr($id, $attr, $value){
	return boomJson(buildAttrData('class_attr', $id, $attr, $value));
}
function batchAttr($id, $attr, $value){
	return buildAttrData('attr', $id, $attr, $value);
}
function batchClassAttr($id, $attr, $value){
	return buildAttrData('class_attr', $id, $attr, $value);
}
function buildAttrData($mod, $id, $attr, $value){
	return array(
		'etype'  => $mod,
		'eitem'  => $id,
		'eattr'	 => $attr,
		'evalue' => $value
	);
}

 

function boomCss($id, $css, $value){
	return boomJson(buildCssData('css', $id, $css, $value));
}
function boomClassCss($id, $css, $value){
	return boomJson(buildCssData('class_css', $id, $css, $value));
}
function batchCss($id, $css, $value){
	return buildCssData('css', $id, $css, $value);
}
function batchClassCss($id, $css, $value){
	return buildCssData('class_css', $id, $css, $value);
}
function buildCssData($mod, $id, $css, $value){
	return array(
		'etype'  => $mod,
		'eitem'  => $id,
		'ecss'   => $css,
		'evalue' => $value
	);
}

 

function boomDelete($id){
	return boomJson(buildDomData('delete_id', $id));
}
function boomDeleteClass($id){
	return boomJson(buildDomData('delete_class', $id));
}
function boomReset($id){
	return boomJson(buildDomData('reset', $id));
}
function boomResetForm($id){
	return boomJson(buildDomData('form_reset', $id));
}
function boomHide($id){
	return boomJson(buildDomData('hide', $id));
}
function boomShow($id){
	return boomJson(buildDomData('show', $id));
}
function boomPrepend($id, $content){
	return boomJson(buildDomData('prepend', $id, $content));
}
function boomAppend($id, $content){
	return boomJson(buildDomData('append', $id, $content));
}
function boomReplace($id, $content){
	return boomJson(buildDomData('replace', $id, $content));
}
function boomClear($id){
	return boomJson(buildDomData('clear', $id));
}
function boomContent($id, $content){
	return boomJson(buildDomData('load_content', $id, $content));
}
function boomText($id, $content){
	return boomJson(buildDomData('text', $id, $content));
}
function boomClassText($id, $content){
	return boomJson(buildDomData('class_text', $id, $content));
}
function boomClick($id){
	return boomJson(buildDomData('click', $id));
}
function batchDelete($id){
	return buildDomData('delete_id', $id);
}
function batchDeleteClass($id){
	return buildDomData('delete_class', $id);
}
function batchReset($id){
	return buildDomData('reset', $id);
}
function batchResetForm($id){
	return buildDomData('form_reset', $id);
}
function batchHide($id){
	return buildDomData('hide', $id);
}
function batchShow($id){
	return buildDomData('show', $id);
}
function batchPrepend($id, $content){
	return buildDomData('prepend', $id, $content);
}
function batchAppend($id, $content){
	return buildDomData('append', $id, $content);
}
function batchReplace($id, $content){
	return buildDomData('replace', $id, $content);
}
function batchClear($id){
	return buildDomData('clear', $id);
}
function batchContent($id, $content){
	return buildDomData('load_content', $id, $content);
}
function batchText($id, $content){
	return buildDomData('text', $id, $content);
}
function batchClassText($id, $content){
	return buildDomData('class_text', $id, $content);
}
function batchClick($id){
	return buildDomData('click', $id);
}
function buildDomData($mod, $id, $content = ''){
	return array(
		'etype'    => $mod,
		'eitem'    => $id,
		'econtent' => $content
	);
}

 

function boomHideModal(){
	return boomJson(buildHideModalData('hide_modal'));
}
function boomHideAllModal(){
	return boomJson(buildHideModalData('hide_all_modal'));
}
function batchHideModal(){
	return buildHideModalData('hide_modal');
}
function batchHideAllModal(){
	return buildHideModalData('hide_all_modal');
}
function buildHideModalData($mod){
	return array(
		'etype'    => $mod,
	);
}

 

function boomCheckMenu($id){
	return boomJson(buildCheckData('menu_check', $id));
}
function boomCheckModal($id){
	return boomJson(buildCheckData('modal_check', $id));
}
function batchCheckMenu($id){
	return buildCheckData('menu_check', $id);
}
function batchCheckModal($id){
	return buildCheckData('modal_check', $id);
}
function buildCheckData($type, $id){
	return array(
		'etype' => $type,
		'eitem' => $id,
	);
}

 

function boomHideMenu(){
	return boomJson(buildMenuData('menu_hide'));
}
function batchHideMenu(){
	return buildMenuData('menu_hide');
}
function buildMenuData($type){
	return array(
		'etype' => $type,
	);
}

 

function boomSound($sound){
	return boomJson(buildSoundData('sound', $sound));
}
function batchSound($sound){
	return buildSoundData('sound', $sound);
}
function buildSoundData($type, $sound){
	return array(
		'etype' => $type,
		'esound' => $sound,
	);
}

 

function boomLoadMenu($menu, $target, $content){
	return boomJson(buildLoadMenuData($menu, $target, $content));
}
function batchLoadMenu($menu, $target, $content){
	return buildLoadMenuData($menu, $target, $content);
}
function buildLoadMenuData($menu, $target, $content){
	return array(
		'etype' => 'load_menu',
		'eitem' => $menu,
		'etarget' => $target,
		'econtent' => $content
	);
}

 

function boomModal($content, $size = 400){
	return boomJson(buildModalData('modal', $content, $size));
}
function boomOverModal($content, $size = 400){
	return boomJson(buildModalData('over', $content, $size));
}
function boomOverEmptyModal($content, $size = 400){
	return boomJson(buildModalData('over_empty', $content, $size));
}
function boomEmptyModal($content, $size = 400){
	return boomJson(buildModalData('empty', $content, $size));
}
function boomTopModal($content, $size = 400){
	return boomJson(buildModalData('top', $content, $size));
}
function batchModal($content, $size = 400){
	return buildModalData('modal', $content, $size);
}
function batchOverModal($content, $size = 400){
	return buildModalData('over', $content, $size);
}
function batchOverEmptyModal($content, $size = 400){
	return buildModalData('over_empty', $content, $size);
}
function batchEmptyModal($content, $size = 400){
	return buildModalData('empty', $content, $size);
}
function batchTopModal($content, $size = 400){
	return buildModalData('top', $content, $size);
}
function buildModalData($mod, $content, $size){
	if(!$size){
		$size = 400;
	}
	return array(
		'etype'    => 'modal',
		'emod'     => $mod,
		'econtent' => $content,
		'esize'    => $size
	);
}

 

function boomPendingModal($content, $size = 400){
	return boomJson(buildPendingModalData('modal', $content, $size));
}
function boomPendingOverModal($content, $size = 400){
	return boomJson(buildPendingModalData('over', $content, $size));
}
function boomPendingOverEmptyModal($content, $size = 400){
	return boomJson(buildPendingModalData('over_empty', $content, $size));
}
function boomPendingEmptyModal($content, $size = 400){
	return boomJson(buildPendingModalData('empty', $content, $size));
}
function boomPendingTopModal($content, $size = 400){
	return boomJson(buildPendingModalData('top', $content, $size));
}
function batchPendingModal($content, $size = 400){
	return buildPendingModalData('modal', $content, $size);
}
function batchPendingOverModal($content, $size = 400){
	return buildPendingModalData('over', $content, $size);
}
function batchPendingOverEmptyModal($content, $size = 400){
	return buildPendingModalData('over_empty', $content, $size);
}
function batchPendingEmptyModal($content, $size = 400){
	return buildPendingModalData('empty', $content, $size);
}
function batchPendingTopModal($content, $size = 400){
	return buildPendingModalData('top', $content, $size);
}
function buildPendingModalData($mod, $content, $size = 400){
	return array(
		'etype'   => 'pending_modal',
		'emod'    => $mod,
		'econtent'=> $content,
		'esize'   => $size
	);
}

 

function boomLeftPanel($content, $title = '', $size = 380){
	if(!$size){ $size = 380; }
	return boomJson(buildLeftPanelData($content, $title, $size));
}
function batchLeftPanel($content, $title = '', $size = 380){
	if(!$size){ $size = 380; }
	return buildLeftPanelData($content, $title, $size);
}
function buildLeftPanelData($content, $title, $size){
	return array(
		'etype'    => 'left_panel',
		'econtent' => $content,
		'etitle'   => $title,
		'esize'    => $size
	);
}
function boomRightPanel($tab, $content, $size = 280){
	if(!$size){ $size = 280; }
	return boomJson(buildRightPanelData($tab, $content, $size));
}
function batchRightPanel($tab, $content, $size = 280){
	if(!$size){ $size = 280; }
	return buildRightPanelData($tab, $content, $size);
}
function buildRightPanelData($tab, $content, $size){
	return array(
		'etype'    => 'right_panel',
		'etab'	   => $tab,
		'econtent' => $content,
		'esize'    => $size
	);
}

function boomRightPanelLoad($target, $content, $size = 280){
	if(!$size){ $size = 280; }
	return boomJson(buildRightPanelLoadData($target, $content, $size));
}
function batchRightPanelLoad($target, $content, $size = 280){
	if(!$size){ $size = 280; }
	return buildRightPanelLoadData($target, $content, $size);
}

function buildRightPanelLoadData($target, $content, $size){
	return array(
		'etype'    => 'right_panel_load',
		'econtent' => $content,
		'etarget'  => $target,
		'esize'    => $size
	);
}

function start(){
	ob_start();
}
function clean(){
	return ob_get_clean();
}
?>
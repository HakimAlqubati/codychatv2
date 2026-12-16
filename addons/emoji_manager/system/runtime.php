<?php
if(!defined('EMOJI_MANAGER_RUNTIME')){
 define('EMOJI_MANAGER_RUNTIME', 1);
 function emojiManagerReadJson($name, $fallback=array()){
  $allowed = array('categories', 'items');
  if(!in_array($name, $allowed, true)){ return $fallback; }
  $file = BOOM_PATH . '/addons/emoji_manager/data/' . $name . '.json';
  if(!is_file($file)){ return $fallback; }
  $raw = @file_get_contents($file);
  $data = json_decode((string)$raw, true);
  return is_array($data) ? $data : $fallback;
 }
 function emojiManagerCategoryMeta($slug){
  $all = emojiManagerReadJson('categories', array());
  return isset($all[$slug]) && is_array($all[$slug])
   ? $all[$slug]
   : array('label'=>$slug, 'rank'=>0, 'sort_order'=>999999, 'managed_by_addon'=>false);
 }
 function emojiManagerOrderedFolders(){
  $base = BOOM_PATH . '/emoticon';
  $meta = emojiManagerReadJson('categories', array());
  $folders = glob($base . '/*', GLOB_ONLYDIR) ?: array();
  $slugs = array();
  foreach($folders as $dir){
   $slug = basename($dir);
   if(!preg_match('/^[A-Za-z0-9_-]{1,48}$/', $slug)){ continue; }
   if(is_link($dir) || !is_dir($dir)){ continue; }
   $slugs[] = $slug;
  }
  usort($slugs, function($a, $b) use ($meta){
   $ao = isset($meta[$a]['sort_order']) ? (int)$meta[$a]['sort_order'] : 999999;
   $bo = isset($meta[$b]['sort_order']) ? (int)$meta[$b]['sort_order'] : 999999;
   if($ao === $bo){ return strcasecmp($a, $b); }
   return $ao <=> $bo;
  });
  return $slugs;
 }
 function emojiManagerCategoryAllowed($slug){
  if($slug === '' || $slug === 'base_emo'){ return true; }
  $meta = emojiManagerCategoryMeta($slug);
  $rank = isset($meta['rank']) ? (int)$meta['rank'] : 0;
  return $rank <= 0 || (function_exists('boomAllow') && boomAllow($rank));
 }
 function emojiManagerCategoryLabel($slug){
  $m = emojiManagerCategoryMeta($slug);
  return isset($m['label']) && $m['label'] !== '' ? $m['label'] : $slug;
 }
 function emojiManagerItemLabel($folder, $file){
  $items = emojiManagerReadJson('items', array());
  $key = ($folder === '' ? '' : $folder . '/') . $file;
  return isset($items[$key]['label']) && $items[$key]['label'] !== ''
   ? $items[$key]['label'] : pathinfo($file, PATHINFO_FILENAME);
 }
}
?>

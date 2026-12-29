<?php
defined('ABSPATH')||exit;
function khaghani_get_current_header(){
$header=is_singular()?get_post_meta(get_queried_object_id(),'_khaghani_header',true):'';
return in_array($header,['header-1'],true)?$header:'header-1';
}
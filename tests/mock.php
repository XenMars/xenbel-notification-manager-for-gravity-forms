<?php
use Xenbel\Notifications as X;
define('ABSPATH', __DIR__);
function get_current_user_id(){return 1;}
function __($text){return $text;}
function esc_html__($text){return htmlspecialchars($text);}
function is_email($value){return filter_var($value,FILTER_VALIDATE_EMAIL);}
function wp_json_encode($value){return json_encode($value);}
function wp_kses_post($value){return strip_tags($value,'<b>');}
function current_user_can(){return true;}
function apply_filters($hook,$default){return $default;}
function get_option($key,$fallback){return $fallback;}
class GFAPI{
	public static function get_form($id){
		return array('id'=>$id,'title'=>'Lab','is_active'=>1,'notifications'=>array(
			'a'=>array('id'=>'a','name'=>'Team','to'=>'a@example.org','subject'=>'{tag:a@example.org}','service'=>'wordpress','vendor'=>true),
			'b'=>array('id'=>'b','name'=>'Field','toType'=>'field','to'=>'9'),
		));
	}
}
foreach(array('model','screen','actions') as $file) require __DIR__."/../includes/$file.php";
function verify($condition){
	if(!$condition) throw new RuntimeException('Failed at '.debug_backtrace()[0]['line']);
}
verify(X\substitute('a@example.org, b@sub.example.org, c@otherexample.org','example.org','example.test',true,false)==='a@example.test, b@sub.example.org, c@otherexample.org');
verify(X\substitute('<b>a@example.org</b> {tag:a@example.org}','a@example.org','new@example.org',false,true)==='<b>new@example.org</b> {tag:a@example.org}');
verify(!X\email("a@example.org\r\nBcc:a@example.org"));
verify(!X\simple('to','{admin_email}'));
verify(X\safe_cell(' +1')==="' +1");
verify(X\safe_cell('normal')==='normal');
verify(!X\simple('subject','<script>alert(1)</script>'));
$f=X\form(1);
verify(count(X\audit($f,X\directory()))===1);
unset($f['notifications']['b']);
verify(!X\audit($f,X\directory()));
$plan=X\plan(array('op'=>'replace','forms'=>array('1'),'fields'=>array('to','subject'),'mode'=>'domain','old'=>'example.org','new'=>'example.test'));
verify(count($plan['rows'])===1&&$plan['rows'][0][3]==='a@example.test');
try{
	X\plan(array('op'=>'edit','key'=>'1/b','field'=>'to','value'=>'a@example.test'));
	throw new LogicException('Dynamic edit accepted');
}catch(RuntimeException $e){}
echo "Mock checks passed\n";

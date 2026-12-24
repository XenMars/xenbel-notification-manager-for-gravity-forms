<?php
// Run via wp eval-file only on a disposable local site with Gravity Forms active.
use Xenbel\Notifications as X;
if ( ! defined('WP_CLI') || 'local' !== wp_get_environment_type() || getenv('XENBEL_DISPOSABLE') !== 'yes' ) {
	throw new RuntimeException('Disposable site required');
}
foreach (array('model','actions','screen','views') as $file) {
	require_once WP_PLUGIN_DIR.'/notification-manager-for-gravity-forms/includes/'.$file.'.php';
}
function xenbel_assert($ok,$label) {
	if (!$ok) throw new RuntimeException($label);
	echo "PASS $label\n";
}
function xenbel_run($p) {
	return X\apply_plan($p,X\plan($p));
}
xenbel_assert(X\allowed(),'administrator');
wp_set_current_user(0);
xenbel_assert(!X\allowed(),'anonymous denied');
wp_set_current_user(1);
delete_option('xenbel_nm_directory');
X\snapshot(array());
$addr='ops@example.test';
$n=array('id'=>'primary','subject'=>'Welcome {form_title}','message'=>'<b>Hello</b> {Name:1} ops@example.test','toType'=>'email','to'=>$addr,'event'=>'form_submission','name'=>'Operations','bcc'=>'copy@example.test','cc'=>'team@example.test','from'=>'robot@example.test','attachments'=>array('ignored'),'vendor'=>array('retain'=>42),'conditionalLogic'=>array('actionType'=>'show','rules'=>array()));
$set=array('primary'=>$n);
foreach(array('literal','routing','field','merge','multi') as $id){
	$set[$id]=array_merge($n,array('id'=>$id,'name'=>ucfirst($id),'isActive'=>false));
}
$set['routing']['toType']='routing';
$set['routing']['routing']=array(array('fieldId'=>'1','operator'=>'is','value'=>'A','email'=>$addr));
$set['field']['toType']='field';
$set['field']['to']='99';
$set['merge']['to']='{admin_email}';
$set['multi']['to']='a@sub.example.test,b@otherexample.test,c@example.test';
$ids=array();
foreach(array('Help desk','Partnerships') as $title){
	$id=GFAPI::add_form(array('title'=>$title.' '.wp_rand(100,999),'fields'=>array(array('type'=>'email','id'=>1,'label'=>'Email')),'notifications'=>$set));
	xenbel_assert(is_int($id),'create form');
	$ids[]=$id;
}
list($a,$b)=$ids;
$p=array('op'=>'person','name'=>'Operations','slug'=>'ops','person'=>'','email'=>$addr);
xenbel_run($p);
$person=array_key_first(X\directory()['people']);
foreach($ids as $id) xenbel_run(array('op'=>'bind','person'=>$person,'key'=>"$id/primary"));
$p['person']=$person;
$p['email']='new@example.test';
$restrict=fn($ok,$id)=>(int)$id!==$b;
add_filter('xenbel_nm_can_manage_form',$restrict,10,2);
try{
	X\plan($p);
	throw new LogicException('restricted edit allowed');
}catch(RuntimeException $e){echo "PASS restricted edit denied\n";}
remove_filter('xenbel_nm_can_manage_form',$restrict,10);
xenbel_run($p);
foreach($ids as $id){
	$data=X\form($id)['notifications'];
	xenbel_assert($data['primary']['to']===$p['email']&&$data['literal']['to']===$addr,'explicit recipient only');
}
$base=X\form($a)['notifications'];
$batch=array('op'=>'replace','mode'=>'domain','old'=>'example.test','new'=>'example.org','forms'=>array_map('strval',$ids),'fields'=>array('to','routing'));
$plan=X\plan($batch);
xenbel_assert(count($plan['rows'])===6,'managed and dynamic excluded');
$subset=array_values(array_filter($plan['rows'],fn($row)=>str_starts_with($row[0],"$a/")));
list($ok)=X\commit_rows($subset);
$expect=$base;
$expect['literal']['to']='ops@example.org';
$expect['routing']['routing'][0]['email']='ops@example.org';
$expect['multi']['to']='a@sub.example.test,b@otherexample.test,c@example.org';
xenbel_assert($ok&&X\form($a)['notifications']===$expect,'routing, lookalikes and unknown metadata');
list($ok)=X\commit_rows($subset);
xenbel_assert(!$ok,'stale apply denied');
$expect['literal']['to']='later@example.test';
GFFormsModel::save_form_notifications($a,$expect);
list($ok)=X\commit_rows(get_option('xenbel_nm_undo')['items'],true);
$base['literal']['to']='later@example.test';
xenbel_assert(!$ok&&X\form($a)['notifications']===$base,'undo preserves later edit');
$fail=fn($meta,$id,$key)=>((int)$id===$b&&'notifications'===$key)?$data:$meta;
add_filter('gform_form_update_meta',$fail,10,3);
list($ok)=X\commit_rows(X\plan($batch)['rows']);
remove_filter('gform_form_update_meta',$fail,10);
xenbel_assert(!$ok,'partial failure reported');
X\commit_rows(get_option('xenbel_nm_undo')['items'],true);
xenbel_assert(X\form($a)['notifications']===$base,'recover partial write');
$mail=array();
add_filter('pre_wp_mail',function($result,$args) use(&$mail){$mail[]=$args;return true;},PHP_INT_MAX,2);
$nested = static function($result,$args) {
 if ($args['to']==='capture@example.test') {
  $other=apply_filters('wp_mail',array('to'=>'other@example.test'));
  xenbel_assert($other['to']==='other@example.test','unrelated mail remains independent');
 }
 return $result;
};
add_filter('pre_wp_mail',$nested,99,2);
xenbel_run(array('op'=>'test','key'=>"$a/primary",'email'=>'capture@example.test'));
xenbel_assert(count($mail)===1&&$mail[0]['to']==='capture@example.test'&&!$mail[0]['headers']&&!$mail[0]['attachments']&&str_starts_with($mail[0]['subject'],'[TEST]'),'isolated mail');
$findings=X\audit(X\form($a),X\directory());
xenbel_assert(count($findings)>0&&X\form($a)['notifications']===$base,'read-only audit and mail');
xenbel_assert(!X\email("a@example.test\r\nBcc:x@example.test")&&X\safe_cell(' =1')==="' =1",'headers and CSV');
X\snapshot(array());
echo "Fixture IDs $a $b\n";

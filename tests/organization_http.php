<?php
if(PHP_SAPI!=='cli')exit;
$f=json_decode(file_get_contents(__DIR__.'/organization-test-fixture.json'),true);$base='http://127.0.0.1:8085/UiAttend/';$cookie=tempnam(__DIR__,'http-cookie-');$checks=0;
function httpCheck($ok,$message){global$checks;if(!$ok)throw new RuntimeException('FAILED: '.$message);echo 'PASS '.$message.PHP_EOL;$checks++;}
function request($url,$fields=null,$headers=[]){global$cookie;$c=curl_init($url);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>$headers]);if($fields!==null){curl_setopt($c,CURLOPT_POST,true);curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($fields));}$body=curl_exec($c);if($body===false)throw new RuntimeException(curl_error($c));$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);return [$status,$body];}
try{
[$code,$login]=request($base.'views/login.php');httpCheck($code===200,'Existing login page renders');preg_match('/name="csrf" value="([a-f0-9]+)"/',$login,$m);$csrf=$m[1]??'';httpCheck(strlen($csrf)===64,'Legacy login receives CSRF token');
[$code]=request($base.'views/login.php',['username'=>$f['admin_username'],'password'=>'TestingPass!2026']);httpCheck($code===403,'Missing CSRF rejected on login');
[$code]=request($base.'views/login.php',['username'=>$f['admin_username'],'password'=>'TestingPass!2026','csrf'=>$csrf]);httpCheck($code===302,'Existing login authenticates Organization Admin');
[$code,$page]=request($base.'views/organization_portal.php?view=dashboard');httpCheck($code===200&&str_contains($page,'Organization Admin'),'Organization Admin dashboard renders');
preg_match('/meta name="csrf-token" content="([a-f0-9]+)"/',$page,$m);$csrf=$m[1]??'';
[$code]=request($base.'views/Admin/Users_management.php');httpCheck($code===403,'Campus-wide legacy account directory denied');
[$code]=request($base.'views/SuperAdmin/Users_management.php');httpCheck(in_array($code,[302,403],true),'Super Admin direct URL denied');
[$code]=request($base.'views/Admin/RegistrationApproval.php',['action'=>'approve','csrf'=>$csrf,'user_id'=>1]);httpCheck($code===403,'Legacy approval POST bypass denied');
[$code,$page]=request($base.'views/organization_portal.php?view=events&edit_event='.$f['other_event_id']);httpCheck($code===200&&str_contains($page,'Event unavailable.'),'Altered event URL shows no unauthorized event');
[$code,$csv]=request($base.'views/organization_portal.php?view=reports&export=csv&event_id='.$f['other_event_id']);httpCheck($code===200&&count(array_filter(explode("
",trim($csv))))===1,'Altered export ID returns no foreign records');
[$code,$json]=request($base.'server/live_attendance_api.php?action=recent');$j=json_decode($json,true);httpCheck($code===200&&$j['ok']&&count($j['recent'])===4,'Live attendance API returns scoped records');
[$code]=request($base.'server/organization_document.php?request_id=1');httpCheck($code===403,'Supporting documents restricted to authorized review');
[$code,$body]=request($base.'server/notifications.php');httpCheck($code===401,'Legacy campus notification endpoint denied');
[$code,$body]=request($base.'server/device_attendance.php', ['action'=>'poll'],['X-Device-Token: invalid']);httpCheck((json_decode($body,true)['error']??'')==='unauthorized','Invalid device credential rejected');
[$code,$body]=request($base.'server/device_attendance.php',['action'=>'poll'],['X-Device-Token: uiattend-rfid-2026']);$j=json_decode($body,true);httpCheck($j&&array_diff(['event','session','type','window','window_status','next_event','next_window','ends_in','ok','error','registered','status','name','user_id','uid','time','message','server_time'],array_keys($j))===[],'Existing device response contract preserved');
[$code,$body]=request($base.'views/organization_portal.php',['action'=>'record_scan','schedule_id'=>1,'code'=>'invalid']);httpCheck($code===403,'Missing CSRF rejected on protected mutations');
[$code,$body]=request($base.'views/organization_admin_register.php');httpCheck($code===200&&str_contains($body,'data-application-wizard'),'Six-step application page renders for existing users');
[$code]=request($base.'server/logout.php');httpCheck($code===302,'Existing logout completes');[$code]=request($base.'views/organization_portal.php');httpCheck(in_array($code,[302,401,503],true),'Logged-out portal access denied');
echo "Completed ".$checks." HTTP assertions.
";
}finally{if(is_file($cookie))unlink($cookie);}

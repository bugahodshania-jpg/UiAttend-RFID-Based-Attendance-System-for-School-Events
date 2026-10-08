<?php
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../server/organization_access.php';
$db=new mysqli('127.0.0.1','root','','uiattend_org_test_20261008',3308);$fixture=json_decode(file_get_contents(__DIR__.'/organization-test-fixture.json'),true);
orgQuery($db,"UPDATE users SET password_hash=?,is_active=1,is_blocked=0,is_superadmin_active=1,approval_status='Approved',setup_required=0,must_change_password=0,email_verified=1,verified_email=email WHERE id=?",[password_hash('TestingPass!2026',PASSWORD_DEFAULT),(int)$fixture['super_id']]);
orgQuery($db,'UPDATE user_sessions SET is_active=0,session_token=NULL,expires_at=NOW()');
orgQuery($db,'UPDATE superadmin_active_session SET user_id=NULL,session_token=NULL,expires_at=NULL WHERE lock_id=1');
$a=orgOne($db,'SELECT password_hash FROM users WHERE username=?',[$fixture['admin_username']]);echo 'Admin test hash verification: '.(password_verify('TestingPass!2026',$a['password_hash'])?'pass':'fail').'; length='.strlen($a['password_hash']).PHP_EOL;echo json_encode(orgOne($db,'SHOW COLUMNS FROM users LIKE "password_hash"')).PHP_EOL;
$u=orgOne($db,'SELECT username FROM users WHERE id=?',[(int)$fixture['super_id']]);$fixture['super_username']=$u['username'];$fixture['guest_username']=orgOne($db,"SELECT username FROM users WHERE last_name='guest' AND username LIKE 'orgtest_%' ORDER BY id DESC LIMIT 1")['username'];file_put_contents(__DIR__.'/organization-test-fixture.json',json_encode($fixture,JSON_PRETTY_PRINT));echo "Browser fixture ready.
";

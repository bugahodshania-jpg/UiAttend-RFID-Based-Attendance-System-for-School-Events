<?php
if(PHP_SAPI!=='cli')exit;
date_default_timezone_set('Asia/Manila');require_once __DIR__.'/../server/organization_service.php';require_once __DIR__.'/../server/live_attendance.php';
$db=new mysqli('127.0.0.1','root','','uiattend_org_test_20261008',3308);$db->set_charset('utf8mb4');$db->query("SET time_zone='+08:00'");
$_SESSION=['auth_user_id'=>(int)$argv[1]];$s=orgOne($db,'SELECT * FROM attendance_events WHERE id=?',[(int)$argv[2]]);$u=liveAttendanceFindStudent($db,$argv[3],true);echo json_encode(orgRecordScan($db,$u,$s,date('Y-m-d H:i:s')));

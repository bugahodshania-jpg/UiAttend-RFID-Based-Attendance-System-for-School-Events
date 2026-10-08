<?php
require_once __DIR__.'/organization_service.php';
function orgReaderForToken($db,$token) {if(!orgReady($db)||!$token)return null;return orgOne($db,"SELECT * FROM rfid_readers WHERE token_hash=? AND status='Active'",[hash('sha256',$token)]);}
function orgReaderSchedules($db,$reader) {
 if(!$reader)return [];
 return orgQuery($db,"SELECT s.* FROM rfid_reader_assignments a JOIN events e ON e.id=a.parent_event_id JOIN organizations o ON o.id=e.organization_id JOIN academic_years y ON y.id=e.academic_year_id JOIN organization_academic_years oy ON oy.organization_id=o.id AND oy.academic_year_id=y.id JOIN attendance_events s ON s.parent_event_id=e.id AND BINARY s.session=BINARY a.session WHERE a.reader_id=? AND ( ? IS NULL OR e.organization_id=?) AND s.is_enabled=1 AND e.status='Published' AND e.approval_status='Approved' AND s.status='Approved' AND o.status='Active' AND oy.available=1 AND y.status='Active' AND CURDATE() BETWEEN y.starts_on AND y.ends_on AND s.event_date=CURDATE() ORDER BY s.time_start",[(int)$reader['id'],$reader['organization_id'],$reader['organization_id']]);
}
function orgReaderCurrentSchedule($db,$reader) {
 $active=[];foreach(orgReaderSchedules($db,$reader)as$s){$start=strtotime($s['event_date'].' '.$s['time_start']);$close=strtotime($s['event_date'].' '.$s['time_absent'])+3600;if(time()>=$start&&time()<=$close)$active[]=$s;}
 return count($active)===1?$active[0]:null;
}
function orgDiagnosticScan($db,$reader,$schedule,$uid,$result){orgQuery($db,'INSERT INTO rfid_scan_attempts(reader_id,parent_event_id,uid,result) VALUES(?,?,?,?)',[$reader['id']??null,$schedule['parent_event_id']??null,$uid,$result]);}

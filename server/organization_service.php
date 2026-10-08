<?php
require_once __DIR__.'/organization_access.php';
function orgDesignationOptions($category) {
 if($category==='University Offices and Student Services') return ['Office Personnel','Authorized Representative'];
 if($category==='Scholarship Groups') return ['Scholarship Coordinator','Faculty Adviser','Authorized Representative'];
 if($category==='National Service Training Program') return ['NSTP Coordinator','Faculty Adviser','Authorized Representative'];
 return ['Organization President','Organization Officer','Faculty Adviser','Authorized Representative'];
}
function orgOrganization($db,$id) { $o=orgOne($db,'SELECT o.*,c.name category_name FROM organizations o JOIN organization_categories c ON c.id=o.category_id WHERE o.id=?',[(int)$id]);if(!$o)throw new DomainException('Organization not found.');return $o; }
function orgAssignAdmin($db,array $input) {
 $actor=orgRequireSuper($db);$oid=(int)$input['organization_id'];$uid=(int)$input['user_id'];$year=(int)$input['academic_year_id'];$primary=!empty($input['is_primary']);$o=orgOrganization($db,$oid);
 if(!in_array($input['designation']??'',orgDesignationOptions($o['category_name']),true))throw new DomainException('Select a designation appropriate to this organization.');
 $u=orgOne($db,'SELECT * FROM users WHERE id=?',[$uid]); if(!$u || $u['role']!=='Admin' || $u['approval_status']!=='Approved' || !$u['is_active'] || $u['is_blocked'])throw new DomainException('Choose an approved, enabled Organization Admin.');
 if(!orgOne($db,'SELECT organization_id FROM organization_academic_years WHERE organization_id=? AND academic_year_id=? AND available=1',[$oid,$year]))throw new DomainException('Organization is unavailable for that academic year.');
 return orgTransaction($db,function()use($db,$actor,$oid,$uid,$year,$primary,$input){
  orgOne($db,'SELECT id FROM organizations WHERE id=? FOR UPDATE',[$oid]);
  $previous=orgOne($db,"SELECT * FROM organization_admin_assignments WHERE organization_id=? AND academic_year_id=? AND is_primary=1 AND status='Active' FOR UPDATE",[$oid,$year]);
  if($primary && $previous && (int)$previous['user_id']!==$uid){if(empty($input['transfer_primary']))throw new DomainException('Confirm the Primary Admin transfer.');orgQuery($db,"UPDATE organization_admin_assignments SET status='Revoked',revoked_at=NOW() WHERE id=?",[(int)$previous['id']]);}
  $existing=orgOne($db,"SELECT id,is_primary FROM organization_admin_assignments WHERE organization_id=? AND academic_year_id=? AND user_id=? AND status='Active'",[$oid,$year,$uid]);
  if($existing){if($existing['is_primary']&&!$primary)throw new DomainException('Transfer the Primary Admin designation before removing it.');orgQuery($db,'UPDATE organization_admin_assignments SET designation=?,is_primary=? WHERE id=?',[$input['designation'],(int)$primary,(int)$existing['id']]);}
  else orgQuery($db,'INSERT INTO organization_admin_assignments(organization_id,user_id,designation,is_primary,academic_year_id,assigned_by) VALUES(?,?,?,?,?,?)',[$oid,$uid,$input['designation'],(int)$primary,$year,(int)$actor['id']]);
  orgAudit($db,'Administrator assigned',['user_id'=>$uid,'academic_year_id'=>$year,'primary'=>$primary],$oid);return true;
 });
}
function orgRevokeAssignment($db,$id) {orgRequireSuper($db);$a=orgOne($db,'SELECT * FROM organization_admin_assignments WHERE id=?',[(int)$id]);if(!$a)throw new DomainException('Assignment not found.');orgQuery($db,"UPDATE organization_admin_assignments SET status='Revoked',revoked_at=NOW() WHERE id=?",[(int)$id]);orgAudit($db,'Assignment revoked',['assignment_id'=>(int)$id],(int)$a['organization_id']);}
function orgSaveOrganization($db,array $p) {
 orgRequireSuper($db);$id=(int)($p['id']??0);$name=trim($p['name']??'');if($name===''||mb_strlen($name)>255)throw new DomainException('Organization name must contain 1–255 characters.');
 if(!in_array($p['status']??'', ['Active','Inactive','Archived'],true)||!in_array($p['accreditation_status']??'', ['Unverified','Verified','Accredited'],true))throw new DomainException('Invalid organization status.');
 $values=[$name,trim($p['acronym']??''),(int)$p['category_id'],!empty($p['college_id'])?(int)$p['college_id']:null,$p['status'],$p['accreditation_status'],(int)!empty($p['document_required']),trim($p['default_audience_label']??'')];
 orgTransaction($db,function()use($db,$id,$values,$p){
 if($id){orgOrganization($db,$id);orgQuery($db,'UPDATE organizations SET name=?,acronym=?,category_id=?,college_id=?,status=?,accreditation_status=?,document_required=?,default_audience_label=? WHERE id=?',array_merge($values,[$id]));}
 else{orgQuery($db,'INSERT INTO organizations(name,acronym,category_id,college_id,status,accreditation_status,document_required,default_audience_label) VALUES(?,?,?,?,?,?,?,?)',$values);$id=$db->insert_id;}
 if(!empty($p['academic_year_id']))orgQuery($db,'INSERT INTO organization_academic_years(organization_id,academic_year_id,available) VALUES(?,?,?) ON DUPLICATE KEY UPDATE available=VALUES(available)',[$id,(int)$p['academic_year_id'],(int)!empty($p['available'])]);
 $targets=orgValidateTargets($db,$p['targets']??[],true);if($targets){orgQuery($db,'DELETE FROM organization_default_audiences WHERE organization_id=?',[$id]);foreach($targets as $t)orgQuery($db,'INSERT INTO organization_default_audiences(organization_id,group_number,audience_type,reference_value) VALUES(?,?,?,?)',[$id,$t['group_number'],$t['audience_type'],$t['reference_value']]);}
 orgAudit($db,'Organization saved',['name'=>$values[0],'status'=>$values[4]],$id);
 });
}
function orgValidateTargets($db,$targets,$allowEmpty=false) {
 if(!is_array($targets) || count($targets)>100)throw new DomainException('Invalid audience filters.');$result=[];
 foreach($targets as $t){$type=$t['audience_type']??'';$ref=trim((string)($t['reference_value']??''));$group=max(1,(int)($t['group_number']??1));if(!$type)continue;
 if(!in_array($type,['all','college','program','year','section','membership','scholarship','nstp','student'],true))throw new DomainException('Invalid audience type.');
 if($type!=='all'&&$ref==='')throw new DomainException('Choose a reference for every audience filter.');
 if($type==='year'&&!in_array($ref,['1st Year','2nd Year','3rd Year','4th Year','5th Year'],true))throw new DomainException('Invalid year level.');
 $table=['college'=>'colleges','program'=>'programs','section'=>'sections','membership'=>'organizations','scholarship'=>'organizations','nstp'=>'organizations','student'=>'users'][$type]??null;
 if($table){if($type==='student'&&!ctype_digit($ref)){$u=orgOne($db,'SELECT id FROM users WHERE user_id=?',[$ref]);$ref=(string)($u['id']??'');}if(!ctype_digit($ref)||!orgOne($db,'SELECT id FROM '.$table.' WHERE id=?',[(int)$ref]))throw new DomainException('Audience reference not found.');}
 if(in_array($type,['scholarship','nstp'],true)){$o=orgOrganization($db,(int)$ref);if($o['category_name']!==($type==='nstp'?'National Service Training Program':'Scholarship Groups'))throw new DomainException('Audience category does not match the selected type.');}
 $result[]=['group_number'=>$group,'audience_type'=>$type,'reference_value'=>$type==='all'?'':$ref];
 }if(!$result&&!$allowEmpty)throw new DomainException('Choose an expected-student audience.');return $result;
}
function orgAudienceMatches(array $student,array $targets,array $memberships) {
 $groups=[];foreach($targets as $t)$groups[$t['group_number']][]=$t;
 foreach($groups as $filters){$match=true;foreach($filters as $f){$r=(string)$f['reference_value'];switch($f['audience_type']){
 case 'all':$ok=true;break;
 case 'college':$ok=(string)($student['college_id']??'')===$r;break;
 case 'program':$ok=(string)($student['program_id']??'')===$r;break;
 case 'year':$ok=(string)($student['year_level']??'')===$r;break;
 case 'section':$ok=(string)($student['section_id']??'')===$r;break;
 case 'student':$ok=(string)$student['id']===$r;break;
 case 'nstp':$ok=(string)($student['nstp_organization_id']??'')===$r || (!empty($student['nstp_organization_id'])&&!empty($f['is_nstp_parent']));break;
 default:$ok=in_array($r,array_map('strval',$memberships),true);
 }if(!$ok){$match=false;break;}}if($match)return true;}return false;
}
function orgEligibleIds($db,$year,$targets) {
 foreach($targets as &$t)if($t['audience_type']==='nstp')$t['is_nstp_parent']=(orgOrganization($db,(int)$t['reference_value'])['acronym']==='NSTP');unset($t);
 $members=[];foreach(orgQuery($db,"SELECT m.user_id,m.organization_id FROM organization_memberships m JOIN organizations o ON o.id=m.organization_id JOIN organization_categories c ON c.id=o.category_id LEFT JOIN organization_membership_consents co ON co.organization_id=m.organization_id AND co.user_id=m.user_id AND co.academic_year_id=m.academic_year_id WHERE m.academic_year_id=? AND m.status='Verified' AND (c.name<>'Religious Organizations' OR co.user_id IS NOT NULL)",[(int)$year]) as $m)$members[$m['user_id']][]=$m['organization_id'];
 $ids=[];foreach(orgQuery($db,"SELECT u.id,se.college_id,se.program_id,se.year_level,se.section_id,se.nstp_organization_id FROM users u JOIN user_school_info s ON s.user_id=u.id LEFT JOIN student_enrollments se ON se.user_id=u.id AND se.academic_year_id=? WHERE u.role IN('User','Admin') AND u.is_active=1 AND u.is_blocked=0 AND u.approval_status='Approved'",[(int)$year]) as $s)if(orgAudienceMatches($s,$targets,$members[$s['id']]??[]))$ids[]=(int)$s['id'];return array_values(array_unique($ids));
}
function orgEventLocked($db,$e) {
 if(orgOne($db,'SELECT id FROM attendance_records WHERE parent_event_id=? LIMIT 1',[(int)$e['id']]))return true;
 return !empty($e['approved_at'])&&(bool)orgOne($db,"SELECT id FROM attendance_events WHERE parent_event_id=? AND is_enabled=1 AND DATE_ADD(TIMESTAMP(event_date,time_absent),INTERVAL 1 HOUR)<NOW() LIMIT 1",[(int)$e['id']]);
}
function orgSaveEvent($db,array $p) {
 $actor=orgRequireActor($db);$id=(int)($p['id']??0);$oid=(int)$p['organization_id'];$year=(int)$p['academic_year_id'];
 if(!orgCanManage($db,$oid,$year,true))throw new DomainException('An active assignment and Primary Admin are required.');
 $o=orgOrganization($db,$oid);if($o['status']!=='Active'||!orgOne($db,'SELECT organization_id FROM organization_academic_years WHERE organization_id=? AND academic_year_id=? AND available=1',[$oid,$year]))throw new DomainException('Enable the organization for this academic year first.');
 $old=$id?orgEvent($db,$id):null;if($old && orgEventLocked($db,$old))throw new DomainException('Attendance has started. This event and roster are locked.');
 if($old&&$old['organization_id']!=$oid)throw new DomainException('An existing event cannot be moved to another organization.');
 $title=trim($p['title']??'');$date=$p['event_date']??'';$dt=DateTime::createFromFormat('!Y-m-d',$date);if(!$dt||$dt->format('Y-m-d')!==$date||$title===''||mb_strlen($title)>150)throw new DomainException('Provide a valid title and event date.');
 $ay=orgOne($db,"SELECT * FROM academic_years WHERE id=? AND status='Active'",[$year]);if(!$ay||$date<$ay['starts_on']||$date>$ay['ends_on'])throw new DomainException('Event date must be within the selected academic year.');
 $start=$p['start_time']??'';$end=$p['end_time']??'';foreach([$start,$end]as$t)if(!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/',$t))throw new DomainException('Enter valid start and end times.');if($start>=$end)throw new DomainException('End time must follow start time.');
 $registration=(int)!empty($p['registration_required']);$deadline=$registration?str_replace('T',' ',($p['registration_deadline']??'')?:$date.' '.$start):null;if($deadline&&(!strtotime($deadline)||strtotime($deadline)>strtotime($date.' '.$start)))throw new DomainException('Registration must close by event start.');
 $targets=orgValidateTargets($db,$p['targets']??[]);$schedules=array_values(array_filter($p['schedules']??[],fn($s)=>!empty($s['session'])));if(!$schedules)throw new DomainException('Add at least one attendance session.');$seen=[];
 foreach($schedules as $s){$key=($s['session']??'').':'.($s['attendance_type']??'');if(isset($seen[$key]))throw new DomainException('Duplicate session/action.');$seen[$key]=true;
 $check=validateAttendanceEventFields(array_merge($s,['event_name'=>$title,'organization_name'=>$o['name'],'event_date'=>$date,'status'=>'Pending']));if(empty($check['ok']))throw new DomainException('Check session names and Start < Late < Absent times.');if($s['time_start']<$start||$s['time_absent']>$end)throw new DomainException('Attendance windows must be within event times.');}
 return orgTransaction($db,function()use($db,$p,$actor,$id,$oid,$year,$title,$date,$start,$end,$registration,$deadline,$targets,$schedules,$o){
 $v=[$oid,$year,$title,trim($p['description']??''),trim($p['venue']??''),trim($p['category']??''),$date,$start,$end,$registration,$deadline,(int)!empty($p['allow_guests'])];
 if($id){orgOne($db,'SELECT id FROM events WHERE id=? FOR UPDATE',[$id]);if(orgOne($db,'SELECT id FROM attendance_records WHERE parent_event_id=? LIMIT 1',[$id]))throw new DomainException('Attendance has started.');orgQuery($db,"UPDATE events SET organization_id=?,academic_year_id=?,title=?,description=?,venue=?,category=?,event_date=?,start_time=?,end_time=?,registration_required=?,registration_deadline=?,allow_guests=?,approval_status='Pending',status='Draft',approved_at=NULL,roster_finalized_at=NULL WHERE id=?",array_merge($v,[$id]));orgQuery($db,'DELETE FROM event_eligible_students WHERE event_id=?',[$id]);orgQuery($db,'DELETE FROM event_expected_students WHERE event_id=?',[$id]);orgQuery($db,'DELETE FROM event_registrations WHERE event_id=?',[$id]);}
 else{orgQuery($db,'INSERT INTO events(organization_id,academic_year_id,title,description,venue,category,event_date,start_time,end_time,registration_required,registration_deadline,allow_guests,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',array_merge($v,[(int)$actor['id']]));$id=(int)$db->insert_id;}
 orgQuery($db,'DELETE FROM event_target_audiences WHERE event_id=?',[$id]);foreach($targets as $t)orgQuery($db,'INSERT INTO event_target_audiences(event_id,group_number,audience_type,reference_value) VALUES(?,?,?,?)',[$id,$t['group_number'],$t['audience_type'],$t['reference_value']]);
 $existing=orgQuery($db,'SELECT id,session,attendance_type FROM attendance_events WHERE parent_event_id=?',[$id]);$keep=[];
 foreach($schedules as $s){$current=null;foreach($existing as $x)if($x['session']===$s['session']&&$x['attendance_type']===$s['attendance_type'])$current=$x;
 $key=attendanceEventScheduleKey($title,$o['name'],$date,$s['session'],$s['attendance_type']);$sv=[$title,$o['name'],$date,$s['session'],$s['attendance_type'],$s['time_start'],$s['time_late'],$s['time_absent'],$key,$id];
 if($current){orgQuery($db,"UPDATE attendance_events SET event_name=?,organization_name=?,event_date=?,session=?,attendance_type=?,time_start=?,time_late=?,time_absent=?,schedule_key=?,parent_event_id=?,status='Pending',is_enabled=1 WHERE id=?",array_merge($sv,[(int)$current['id']]));$keep[]=(int)$current['id'];}
 else{orgQuery($db,"INSERT INTO attendance_events(event_name,organization_name,event_date,session,attendance_type,time_start,time_late,time_absent,schedule_key,parent_event_id,configured_by,configured_by_user_id,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'Pending')",array_merge($sv,[(int)$actor['id'],$actor['user_id']]));$keep[]=(int)$db->insert_id;}
 }
 foreach($existing as $x)if(!in_array((int)$x['id'],$keep,true))orgQuery($db,"UPDATE attendance_events SET status='Pending',is_enabled=0 WHERE id=?",[(int)$x['id']]);
 orgAudit($db,'Event submitted for approval',['event_id'=>$id,'eligible_count'=>count(orgEligibleIds($db,$year,$targets))],$oid);return $id;
 });
}
function orgApproveEvent($db,$id) {
 $a=orgRequireSuper($db);return orgTransaction($db,function()use($db,$id,$a){$e=orgOne($db,'SELECT * FROM events WHERE id=? FOR UPDATE',[(int)$id]);if(!$e)throw new DomainException('Event unavailable.');if(!$e['organization_id']||!$e['academic_year_id'])throw new DomainException('Map organization and academic year before approval.');if(orgEventLocked($db,$e))throw new DomainException('Attendance has started or a session is complete. The event cannot be republished.');
 $o=orgOrganization($db,$e['organization_id']);if($o['status']!=='Active'||!orgOne($db,'SELECT organization_id FROM organization_academic_years WHERE organization_id=? AND academic_year_id=? AND available=1',[(int)$e['organization_id'],(int)$e['academic_year_id']]))throw new DomainException('Organization unavailable for this academic year.');
 $targets=orgQuery($db,'SELECT * FROM event_target_audiences WHERE event_id=?',[(int)$id]);if(!$targets)throw new DomainException('Configure an audience before approval.');
 orgQuery($db,'DELETE FROM event_eligible_students WHERE event_id=?',[(int)$id]);orgQuery($db,'DELETE FROM event_expected_students WHERE event_id=?',[(int)$id]);$ids=orgEligibleIds($db,$e['academic_year_id'],$targets);foreach($ids as $uid){orgQuery($db,'INSERT INTO event_eligible_students VALUES(?,?)',[(int)$id,$uid]);if(!$e['registration_required'])orgQuery($db,'INSERT INTO event_expected_students VALUES(?,?)',[(int)$id,$uid]);}
 orgQuery($db,"UPDATE events SET approval_status='Approved',status='Published',approved_by=?,approved_at=NOW(),roster_finalized_at=IF(registration_required=0,NOW(),NULL) WHERE id=?",[(int)$a['id'],(int)$id]);orgQuery($db,"UPDATE attendance_events SET status='Approved' WHERE is_enabled=1 AND parent_event_id=?",[(int)$id]);orgAudit($db,'Event approved',['event_id'=>(int)$id,'eligible_count'=>count($ids)],(int)$e['organization_id']);return count($ids);});
}
function orgFinalizeRoster($db,$e) {return orgTransaction($db,function()use($db,$e){$e=orgOne($db,'SELECT * FROM events WHERE id=? FOR UPDATE',[(int)$e['id']]);if(!$e['registration_required']||$e['roster_finalized_at']||strtotime($e['registration_deadline'])>time())return;orgQuery($db,"INSERT IGNORE INTO event_expected_students(event_id,user_id) SELECT r.event_id,r.user_id FROM event_registrations r JOIN event_eligible_students es ON es.event_id=r.event_id AND es.user_id=r.user_id WHERE r.event_id=? AND r.status='Confirmed'",[(int)$e['id']]);orgQuery($db,'UPDATE events SET roster_finalized_at=NOW() WHERE id=? AND roster_finalized_at IS NULL',[(int)$e['id']]);});}
function orgRegisterEvent($db,$id,$cancel=false) {$a=orgRequireActor($db);orgTransaction($db,function()use($db,$id,$a,$cancel){$e=orgOne($db,'SELECT * FROM events WHERE id=? FOR UPDATE',[(int)$id]);if(!$e||$e['approval_status']!=='Approved'||$e['status']!=='Published'||!$e['registration_required']||strtotime($e['registration_deadline'])<=time())throw new DomainException('Registration is closed.');if(!orgOne($db,'SELECT user_id FROM event_eligible_students WHERE event_id=? AND user_id=?',[(int)$id,(int)$a['id']]))throw new DomainException('You are not eligible for this event.');orgQuery($db,'INSERT INTO event_registrations(event_id,user_id,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)',[(int)$id,(int)$a['id'],$cancel?'Cancelled':'Confirmed']);orgAudit($db,$cancel?'Event registration cancelled':'Student registered',['event_id'=>(int)$id],(int)$e['organization_id']);});}
function orgRecordScan($db,array $student,array $schedule,$punchAt,$device=false) {
 $id=(int)($schedule['parent_event_id']??0);if(!$id)return ['ok'=>false,'error'=>'event_mapping_required'];
 try{return orgTransaction($db,function()use($db,$student,$schedule,$punchAt,$device,$id){$e=orgOne($db,'SELECT * FROM events WHERE id=? FOR UPDATE',[$id]);$schedule=orgOne($db,'SELECT * FROM attendance_events WHERE id=? AND parent_event_id=? AND is_enabled=1',[(int)$schedule['id'],$id]);if(!$schedule)return ['ok'=>false,'error'=>'event_not_approved'];
 if(!$e||(!$device&&!orgCanManage($db,$e['organization_id'],$e['academic_year_id'])))throw new DomainException('Unauthorized event.');
 $o=orgOrganization($db,$e['organization_id']);$ay=orgOne($db,'SELECT * FROM academic_years WHERE id=?',[(int)$e['academic_year_id']]);if($o['status']!=='Active'||!$ay||$ay['status']!=='Active'||date('Y-m-d')<$ay['starts_on']||date('Y-m-d')>$ay['ends_on']||!orgOne($db,'SELECT organization_id FROM organization_academic_years WHERE organization_id=? AND academic_year_id=? AND available=1',[(int)$e['organization_id'],(int)$e['academic_year_id']]))return ['ok'=>false,'error'=>'organization_inactive'];
 if($e['approval_status']!=='Approved'||$e['status']!=='Published'||$schedule['status']!=='Approved')return ['ok'=>false,'error'=>'event_not_approved'];
 $now=strtotime($punchAt);$start=strtotime($schedule['event_date'].' '.$schedule['time_start']);$close=strtotime($schedule['event_date'].' '.$schedule['time_absent'])+3600;if($now<$start||$now>$close)return ['ok'=>false,'error'=>'outside_window'];
 $fresh=orgOne($db,'SELECT * FROM users WHERE id=?',[(int)$student['id']]);if(!$fresh||!$fresh['is_active']||$fresh['is_blocked']||$fresh['approval_status']!=='Approved'||!in_array($fresh['role'],['User','Admin'],true)||!orgOne($db,'SELECT user_id FROM user_school_info WHERE user_id=?',[(int)$student['id']]))return ['ok'=>false,'error'=>'student_inactive'];
 orgFinalizeRoster($db,$e);$expected=orgOne($db,'SELECT user_id FROM event_expected_students WHERE event_id=? AND user_id=?',[$id,(int)$student['id']]);$eligible=orgOne($db,'SELECT user_id FROM event_eligible_students WHERE event_id=? AND user_id=?',[$id,(int)$student['id']]);
 if($e['registration_required']&&$eligible&&!$expected)return ['ok'=>false,'error'=>'registration_required'];if(!$expected&&!$e['allow_guests'])return ['ok'=>false,'error'=>'not_eligible'];
 $result=saveAttendanceRecordPunchLegacy($db,$student,$schedule,$punchAt,attendanceEventPunchStatus($schedule,$punchAt));
 if(!empty($result['ok'])){orgQuery($db,'UPDATE attendance_records SET parent_event_id=?,is_guest=? WHERE id=?',[$id,(int)!$expected,(int)$result['record']['id']]);orgAudit($db,'Attendance recorded',['event_id'=>$id,'student_id'=>(int)$student['id'],'action'=>$schedule['attendance_type'],'guest'=>!$expected],(int)$e['organization_id'],$device?null:(int)($_SESSION['auth_user_id']??0));}return $result;
 });}catch(DomainException $ex){return ['ok'=>false,'error'=>'forbidden'];}
}
function orgEventStatistics($db,$e) {
 orgFinalizeRoster($db,$e);$expected=(int)orgOne($db,$e['registration_required']&&!$e['roster_finalized_at']?"SELECT COUNT(*) c FROM event_registrations WHERE event_id=? AND status='Confirmed'":'SELECT COUNT(*) c FROM event_expected_students WHERE event_id=?',[(int)$e['id']])['c'];
 $stats=['expected'=>0,'present'=>0,'absent'=>0,'percentage'=>0];$sessions=orgQuery($db,"SELECT session,time_absent FROM attendance_events WHERE parent_event_id=? AND is_enabled=1 AND attendance_type='IN'",[(int)$e['id']]);foreach($sessions as$s){$present=(int)orgOne($db,"SELECT COUNT(*) c FROM attendance_records r JOIN event_expected_students x ON x.event_id=r.parent_event_id AND x.user_id=r.user_id WHERE r.parent_event_id=? AND r.session=? AND r.is_guest=0 AND r.sign_in_status IN('On Time','Late')",[(int)$e['id'],$s['session']])['c'];$stats['expected']+=$expected;$stats['present']+=$present;if(time()>strtotime($e['event_date'].' '.$s['time_absent'])+3600)$stats['absent']+=max(0,$expected-$present);}$stats['percentage']=$stats['expected']?round(100*$stats['present']/$stats['expected'],1):0;return $stats;
}

function orgReportRows($db,$where,array $values=[]) {
 foreach(orgQuery($db,'SELECT * FROM events WHERE '.orgSqlScope($db,'id'))as$e)orgFinalizeRoster($db,$e);
 $expectedWhere=str_replace(['r.parent_event_id','r.event_date'],['e.id','e.event_date'],$where);
 $rows=orgQuery($db,"SELECT e.title event_name,o.name organization_name,e.event_date,u.user_id public_user_id,u.first_name,u.last_name,s.session,r.sign_in_at,r.sign_in_status,r.sign_out_at,r.sign_out_status,0 is_guest,s.time_absent,1 is_expected FROM event_expected_students ex JOIN events e ON e.id=ex.event_id JOIN organizations o ON o.id=e.organization_id JOIN users u ON u.id=ex.user_id JOIN attendance_events s ON s.parent_event_id=e.id AND s.is_enabled=1 AND s.attendance_type='IN' LEFT JOIN attendance_records r ON r.parent_event_id=e.id AND r.user_id=ex.user_id AND BINARY r.session=BINARY s.session WHERE ".$expectedWhere." ORDER BY e.event_date DESC,u.last_name",$values);
 foreach($rows as&$r)if(!$r['sign_in_status'])$r['sign_in_status']=time()>strtotime($r['event_date'].' '.$r['time_absent'])+3600?'Absent':'Pending';unset($r);
 $extra=orgQuery($db,"SELECT r.*,u.first_name,u.last_name,0 is_expected FROM attendance_records r LEFT JOIN users u ON u.id=r.user_id WHERE ".$where." AND (r.is_guest=1 OR NOT EXISTS(SELECT 1 FROM event_expected_students ex JOIN attendance_events s ON s.parent_event_id=ex.event_id AND s.is_enabled=1 AND s.attendance_type='IN' AND BINARY s.session=BINARY r.session WHERE ex.event_id=r.parent_event_id AND ex.user_id=r.user_id)) ORDER BY r.event_date DESC,r.id DESC",$values);
 return array_merge($rows,$extra);
}

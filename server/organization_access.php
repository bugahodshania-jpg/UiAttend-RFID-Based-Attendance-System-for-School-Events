<?php
// No schema changes or implicit grants are performed by this service.
function orgQuery($db, $sql, array $values = []) {
    if (!$db) throw new RuntimeException('Database unavailable.');
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('Database query failed: ' . $db->error);
    if ($values) { $types = ''; foreach ($values as $v) $types .= is_int($v) ? 'i' : 's'; $stmt->bind_param($types, ...$values); }
    if (!$stmt->execute()) { $error=$stmt->error; $stmt->close(); throw new RuntimeException('Database operation failed: '.$error); }
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close(); return $rows;
}
function orgOne($db,$sql,array $values=[]) { return orgQuery($db,$sql,$values)[0] ?? null; }
function orgReady($db) {
    if (!($db instanceof mysqli)) return false;
    try {
        $r = $db->query("SHOW TABLES LIKE 'organization_schema_versions'");
    } catch (Throwable $e) {
        return false;
    }
    if (!$r || !$r->num_rows) return false;
    return (bool)orgOne($db, "SELECT version FROM organization_schema_versions WHERE version='001_organization_management'");
}
function orgEsc($v) { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function orgCsrf() { if (empty($_SESSION['organization_csrf'])) $_SESSION['organization_csrf']=bin2hex(random_bytes(32)); return $_SESSION['organization_csrf']; }
function orgCheckCsrf() { if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST' || !hash_equals(orgCsrf(),(string)($_POST['csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??''))) throw new DomainException('The form expired. Reload the page and try again.'); }
function orgEmailVerified(array $u){return !empty($u['email_verified'])&&strtolower($u['verified_email']??'')===strtolower($u['email']??'');}
function orgActor($db) {
    $id=(int)($_SESSION['auth_user_id']??0); if (!$id) return null;
 if(PHP_SAPI!=='cli') {
    $max=function_exists('portalSessionMaxSeconds')?portalSessionMaxSeconds((string)($_SESSION['auth_role']??'')):0;
    $sql='SELECT user_id FROM user_sessions WHERE user_id=? AND is_active=1 AND session_token=? AND expires_at>NOW()';
    $args=[$id,(string)($_SESSION['auth_session_token']??'')];
    if($max>0){$sql.=' AND created_at>DATE_SUB(NOW(), INTERVAL ? SECOND)';$args[]=$max;}
    if(!orgOne($db,$sql,$args))return null;
 }
    $u=orgOne($db,'SELECT * FROM users WHERE id=?',[$id]);
    if (!$u || trim($u['first_name']??'')===''||trim($u['last_name']??'')===''||!$u['is_active'] || $u['is_blocked'] || $u['approval_status']!=='Approved') return null;
    if (in_array($u['role'],['Admin','SuperAdmin','User'],true) && (!orgEmailVerified($u) || $u['setup_required'] || $u['must_change_password'])) return null;
    if ($u['role']==='SuperAdmin' && !$u['is_superadmin_active']) return null;
    // Existing session roles cannot override a current database role. The one exception is
    // admin mode: a student (User) acting as the admin of an organization they are assigned to
    // (see attendanceEffectiveRole in attendance_admin_scope.php).
    $_SESSION['auth_role']=function_exists('attendanceEffectiveRole')?attendanceEffectiveRole($db,(int)$u['id'],$u['role']):$u['role']; return $u;
}
function orgRequireActor($db) { $u=orgActor($db); if (!$u) throw new DomainException('Please sign in with an active, approved account.'); return $u; }
function orgRequireSuper($db) { $u=orgRequireActor($db); if ($u['role']!=='SuperAdmin') throw new DomainException('Super Admin access required.'); return $u; }
function orgAssignments($db,$userId) {
    if (!orgReady($db)) return [];
    return orgQuery($db,"SELECT a.*,o.name,o.acronym FROM organization_admin_assignments a JOIN organizations o ON o.id=a.organization_id JOIN academic_years y ON y.id=a.academic_year_id JOIN organization_academic_years oy ON oy.organization_id=o.id AND oy.academic_year_id=y.id WHERE a.user_id=? AND a.status='Active' AND o.status='Active' AND oy.available=1 AND y.status='Active' AND CURDATE() BETWEEN y.starts_on AND y.ends_on ORDER BY o.name",[(int)$userId]);
}
function orgCanManage($db,$organizationId,$yearId,$requirePrimary=false) {
    $u=orgActor($db); if (!$u || !orgReady($db)) return false;
    if ($u['role']==='SuperAdmin') return true;
    if ($u['role']!=='Admin') return false;
    foreach (orgAssignments($db,(int)$u['id']) as $a) if ((int)$a['organization_id']===(int)$organizationId && (int)$a['academic_year_id']===(int)$yearId) {
        if (!$requirePrimary) return true;
        return (bool)orgOne($db,"SELECT a.id FROM organization_admin_assignments a JOIN users u ON u.id=a.user_id WHERE a.organization_id=? AND a.academic_year_id=? AND a.is_primary=1 AND a.status='Active' AND u.role='Admin' AND u.approval_status='Approved' AND u.is_active=1 AND u.is_blocked=0 AND u.email_verified=1 AND BINARY LOWER(u.verified_email)=BINARY LOWER(u.email) AND u.setup_required=0 AND u.must_change_password=0",[(int)$organizationId,(int)$yearId]);
    }
    return false;
}
function orgEvent($db,$id,$manage=true) {
    $e=orgOne($db,'SELECT e.*,o.name AS organization_name FROM events e LEFT JOIN organizations o ON o.id=e.organization_id WHERE e.id=?',[(int)$id]);
    if (!$e || ($manage && !orgCanManage($db,$e['organization_id'],$e['academic_year_id']))) throw new DomainException('Event unavailable or access denied.'); return $e;
}
function orgVisibleEventIds($db) {
    $u=orgActor($db); if (!$u || !orgReady($db)) return [];
    if ($u['role']==='SuperAdmin') return array_column(orgQuery($db,'SELECT id FROM events'),'id');
    $ids=[]; foreach(orgQuery($db,'SELECT id,organization_id,academic_year_id FROM events') as $e) if(orgCanManage($db,$e['organization_id'],$e['academic_year_id'])) $ids[]=(int)$e['id']; return $ids;
}
function orgSqlScope($db,$column='parent_event_id') { $ids=orgVisibleEventIds($db); return $column.' IN ('.($ids ? implode(',',array_map('intval',$ids)) : '0').')'; }
function orgAudit($db,$action,array $details=[],$organizationId=null,$actorId=null) {
    $actorId=$actorId??(int)($_SESSION['auth_user_id']??0);
    orgQuery($db,'INSERT INTO organization_audit_logs(actor_user_id,organization_id,action,details_json) VALUES(NULLIF(?,0),?,?,?)',[(int)$actorId,$organizationId,$action,json_encode($details,JSON_UNESCAPED_UNICODE)]);
}
function orgTransaction($db,callable $fn) {
 static $depth=[]; $key=spl_object_id($db);$n=$depth[$key]??0;
 if($n===0)$db->begin_transaction();else $db->query('SAVEPOINT org_level_'.$n);
 $depth[$key]=$n+1;
 try{$v=$fn();if($n===0)$db->commit();else $db->query('RELEASE SAVEPOINT org_level_'.$n);return $v;}
 catch(Throwable $e){if($n===0)$db->rollback();else $db->query('ROLLBACK TO SAVEPOINT org_level_'.$n);throw $e;}
 finally{$depth[$key]=$n;}
}
function orgSetting($db,$key) { return orgOne($db,'SELECT setting_value FROM organization_settings WHERE setting_key=?',[$key])['setting_value']??''; }
function orgInstitutionalEmail($db,$email) { $domains=json_decode(orgSetting($db,'institutional_email_domains'),true)?:[]; $domain=strtolower(substr(strrchr($email,'@')?:'',1)); return filter_var($email,FILTER_VALIDATE_EMAIL) && in_array($domain,$domains,true); }
function orgRateLimit($db,$key,$limit,$seconds) {
    $bucket=hash('sha256',$key);
    orgTransaction($db,function() use($db,$bucket,$limit,$seconds) {
        orgQuery($db,'INSERT IGNORE INTO organization_rate_limits(bucket_hash,attempts,window_started) VALUES(?,0,NOW())',[$bucket]);
        $row=orgOne($db,'SELECT * FROM organization_rate_limits WHERE bucket_hash=? FOR UPDATE',[$bucket]);
        if (strtotime($row['window_started'])<=time()-$seconds) orgQuery($db,'UPDATE organization_rate_limits SET attempts=1,window_started=NOW() WHERE bucket_hash=?',[$bucket]);
        elseif ((int)$row['attempts'] >= $limit) throw new DomainException('Too many attempts. Please try again later.');
        else orgQuery($db,'UPDATE organization_rate_limits SET attempts=attempts+1 WHERE bucket_hash=?',[$bucket]);
    });
}
function orgRequireReady($db) { if(!orgReady($db)) throw new DomainException('Organization management requires the explicit database migration. See database/migrations/README.md.'); }
function orgRecordAllowed($db,$recordId) { $r=orgOne($db,'SELECT parent_event_id FROM attendance_records WHERE id=?',[(int)$recordId]); if(!$r) return false; try {orgEvent($db,$r['parent_event_id']); return true;}catch(Throwable $e){return false;} }

function orgStudentVisible($db,$uid) {
 $a=orgActor($db);if(!$a)return false;if($a['role']==='SuperAdmin'||(int)$a['id']===(int)$uid)return true;
 if($a['role']!=='Admin')return false;
 return (bool)orgOne($db,'SELECT es.user_id FROM event_eligible_students es WHERE es.user_id=? AND '.orgSqlScope($db,'es.event_id').' LIMIT 1',[(int)$uid]);
}
function orgRecordVisible($db,$id) {
 $a=orgActor($db);if(!$a)return false;
 $r=orgOne($db,'SELECT user_id,parent_event_id FROM attendance_records WHERE id=?',[(int)$id]);
 return $r && ((int)$r['user_id']===(int)$a['id']||orgRecordAllowed($db,$id));
}
function orgLegacyGuard($db) {
 if(PHP_SAPI==='cli'||!orgReady($db))return;
 $script=str_replace('\\','/',$_SERVER['SCRIPT_NAME']??'');
 $page=basename($script);
 if($page==='device_attendance.php')return;
 if(session_status()===PHP_SESSION_NONE){if(function_exists('configureAuthSessionCookie'))configureAuthSessionCookie();session_start();}
 if($page==='first_login_otp.php'&&(isset($_GET['restart'])||isset($_GET['resend']))&&!hash_equals(orgCsrf(),(string)($_GET['csrf']??''))){http_response_code(403);exit('Reload the activation page and use its controls.');}
 // Setup links are authenticated only for the existing activation wizard.
 $wizard=['setup_password.php','first_login_otp.php','first_login_change_password.php','complete_account_info.php','account_security_questions.php','account_setup_prompt.php','security_setup_prompt.php','set_security_questions.php','check_password.php','logout.php'];
 if(!empty($_SESSION['auth_user_id'])&&!in_array($page,$wizard,true)&&$page!=='login.php'){
  $actor=orgActor($db);
  if(!$actor){
    $expiredUserId=(int)($_SESSION['auth_user_id']??0);
    $expiredUsername=(string)($_SESSION['auth_username']??'');
    $expiredRole=(string)($_SESSION['auth_role']??'');
    $expiredToken=(string)($_SESSION['auth_session_token']??'');
    $sessionRow=$expiredUserId>0?orgOne($db,'SELECT expires_at FROM user_sessions WHERE user_id=? AND session_token=? LIMIT 1',[$expiredUserId,$expiredToken]):null;
    $sessionExpired=$sessionRow&&strtotime((string)$sessionRow['expires_at'])<=time();
    if($expiredRole==='SuperAdmin'&&!empty($_SESSION['sa_session_token'])&&function_exists('releaseSuperAdminSession'))releaseSuperAdminSession($db,$expiredUserId,(string)$_SESSION['sa_session_token'],'access-changed');
    unset($_SESSION['auth_user_id'],$_SESSION['auth_username'],$_SESSION['auth_role'],$_SESSION['auth_session_token'],$_SESSION['auth_started_at'],$_SESSION['sa_session_token']);
    if(strpos($script,'/views/')!==false&&($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
      if($sessionExpired&&function_exists('logSystem'))logSystem($db,$expiredUserId,$expiredUsername,$expiredRole,'Session','Login session expired and the user was returned to the sign-in page.','Success');
      header('Location: /UiAttend_system/views/login.php?error=session_expired');exit;
    }
    http_response_code(401);exit('Your session expired or account access changed. Please sign in again.');
   }
  if(strpos($script,'/views/SuperAdmin/')!==false&&$actor['role']!=='SuperAdmin'){http_response_code(403);exit('Super Admin access required.');}
  if(strpos($script,'/views/Admin/')!==false&&!in_array($_SESSION['auth_role']??'',['Admin','SuperAdmin'],true)){
    // e.g. a student whose admin mode just ended: send page loads to their own dashboard.
    if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'){header('Location: /UiAttend/views/login.php');exit;}
    http_response_code(403);exit('Admin access required.');
  }
 }
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){try{orgCheckCsrf();}catch(DomainException $e){http_response_code(403);exit($e->getMessage());}}
 // Add tokens to existing forms without changing their visual design.
 ob_start(function($html){
  if(stripos($html,'</head>')===false)return $html;
  $html=str_replace('first_login_otp.php?restart=1','first_login_otp.php?restart=1&amp;csrf='.orgEsc(orgCsrf()),$html);
  $hidden='<input type="hidden" name="csrf" value="'.orgEsc(orgCsrf()).'">';
  $html=preg_replace('/(<form\b[^>]*method=["\']?post["\']?[^>]*>)/i','$1'.$hidden,$html);
  $asset='<meta name="csrf-token" content="'.orgEsc(orgCsrf()).'"><script src="/UiAttend/javascript/shared/organization_csrf.js"></script>';
  return str_ireplace('</head>',$asset.'</head>',$html);
 });
}

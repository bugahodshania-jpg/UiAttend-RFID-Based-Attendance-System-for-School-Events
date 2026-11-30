<?php
require_once __DIR__.'/organization_service.php';
function orgIssueOtp($db,$uid,$purpose) {
 orgRateLimit($db,'otp-send:'.$uid.':'.$purpose,1,120);$u=orgOne($db,'SELECT email, username, role FROM users WHERE id=?',[(int)$uid]);if(!$u)throw new DomainException('Account unavailable.');
 $otp=(string)random_int(100000,999999);require_once __DIR__.'/send_otp_mail.php';
 $sent=send_first_login_otp_email($u['email'],$otp);
 if(function_exists('logSystemEmail'))logSystemEmail($db,(int)$uid,(string)($u['username']??''),(string)($u['role']??''),$purpose==='activation'?'First-login code':'Organization email code',(string)$u['email'],(bool)$sent);
 if(!$sent)throw new DomainException('Email could not be sent. Please retry later.');
 orgQuery($db,'UPDATE organization_otp_challenges SET consumed_at=NOW() WHERE user_id=? AND purpose=? AND consumed_at IS NULL',[(int)$uid,$purpose]);
 orgQuery($db,'INSERT INTO organization_otp_challenges(user_id,purpose,otp_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 10 MINUTE))',[(int)$uid,$purpose,password_hash($otp,PASSWORD_DEFAULT)]);return (int)$db->insert_id;
}
function orgVerifyOtp($db,$uid,$purpose,$entered) {
 orgRateLimit($db,'otp-check:'.$uid.':'.$purpose.':'.($_SERVER['REMOTE_ADDR']??'local'),5,600);
 $verified = orgTransaction($db,function()use($db,$uid,$purpose,$entered){$c=orgOne($db,'SELECT * FROM organization_otp_challenges WHERE user_id=? AND purpose=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[(int)$uid,$purpose]);
 if(!$c||$c['consumed_at']||strtotime($c['expires_at'])<time()||$c['attempts']>=5){if($c&&empty($c['consumed_at'])&&strtotime((string)$c['expires_at'])<time()&&function_exists('logSystemOnce'))logSystemOnce($db,'org-otp-'.(int)$c['id'],(int)$uid,'','','OTP',($purpose==='activation'?'First-login email code expired after 10 minutes.':'Organization email code expired after 10 minutes.'),'Success');return false;}
 orgQuery($db,'UPDATE organization_otp_challenges SET attempts=attempts+1 WHERE id=?',[(int)$c['id']]);if(!password_verify($entered,$c['otp_hash']))return false;
 orgQuery($db,'UPDATE organization_otp_challenges SET consumed_at=NOW() WHERE id=?',[(int)$c['id']]);orgQuery($db,'UPDATE users SET email_verified=1,verified_email=email WHERE id=?',[(int)$uid]);orgAudit($db,'Email verified',['purpose'=>$purpose],null,(int)$uid);return true;});
 if(function_exists('logSystem'))logSystem($db,(int)$uid,'','', 'OTP',($purpose==='activation'?'First-login email code':'Organization email code').($verified?' verified.':' verification failed.'),$verified?'Success':'Failed');
 return $verified;
}
function orgValidateAccount($db,$p,$exclude=0) {
 foreach(['first_name','last_name','institutional_id','contact_number','username','email']as$f)if(trim($p[$f]??'')==='')throw new DomainException('Complete all required personal and account fields.');
 if(!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/',$p['username']))throw new DomainException('Username must contain 3–30 letters, numbers, dots, dashes or underscores.');
 if(!orgInstitutionalEmail($db,$p['email']))throw new DomainException('Use an allowed institutional email address. Super Admin must configure email domains first.');
 foreach(['email','username','institutional_id']as$col)if(orgOne($db,'SELECT id FROM users WHERE '.$col.'=? AND id<>?',[trim($p[$col]),(int)$exclude]))throw new DomainException('Email, username or institutional ID is already associated with an account. Existing users must sign in and apply using that account.');
 foreach(['first_name'=>50,'middle_name'=>50,'last_name'=>50,'extension_name'=>10,'email'=>100,'institutional_id'=>50,'contact_number'=>30]as$f=>$max)if(mb_strlen($p[$f]??'')>$max)throw new DomainException('A personal information field is too long.');
}
function orgCreateIdentity($db,$p,$invite) {
 orgValidateAccount($db,$p);if(!$invite&&(!isStrongAccountPassword($p['password']??'')||($p['password']??'')!==($p['confirm_password']??'')))throw new DomainException('Use 8–50 characters including uppercase, lowercase, number and symbol; passwords must match.');
 $hash=$invite?placeholderPasswordHash():hashPasswordForStorage($p['password']);
 $result=insertUserRowWithUniqueId($db,'INSERT INTO users(user_id,first_name,middle_name,last_name,extension_name,username,email,password_hash,role,approval_status,is_active,is_blocked,setup_required,must_change_password,email_verified,institutional_id,contact_number) VALUES(?,?,?,?,?,?,?,?,?,?,1,?,?,?,0,?,?)','ssssssssssiiiss',[$p['first_name'],$p['middle_name']??'',$p['last_name'],$p['extension_name']??'',$p['username'],strtolower(trim($p['email'])),$hash,$invite?'Admin':'User',$invite?'Approved':'Pending',$invite?0:1,$invite?1:0,$invite?1:0,trim($p['institutional_id']),trim($p['contact_number'])]);
 if(empty($result['ok']))throw new DomainException('Account could not be created. Check for duplicate account information.');return (int)$result['insert_id'];
}
function orgInviteAdmin($db,$p) {
 orgRequireSuper($db);$existing=(int)($p['existing_user_id']??0);
 $uid=orgTransaction($db,function()use($db,$p,$existing){if($existing){$u=orgOne($db,'SELECT * FROM users WHERE id=? FOR UPDATE',[$existing]);if(!$u||$u['role']==='SuperAdmin'||!orgInstitutionalEmail($db,$u['email']))throw new DomainException('Select an existing account with an institutional email.');orgQuery($db,"UPDATE users SET role='Admin',approval_status='Approved',is_active=1,is_blocked=0 WHERE id=?",[$existing]);$uid=$existing;}else $uid=orgCreateIdentity($db,$p,true);
 orgAssignAdmin($db,array_merge($p,['user_id'=>$uid]));orgAudit($db,'Organization Admin account created',['user_id'=>$uid],(int)$p['organization_id']);return $uid;});
 $u=orgOne($db,'SELECT setup_required,email_verified FROM users WHERE id=?',[$uid]);if($u['setup_required']||!$u['email_verified']){if(empty(sendAccountSetupInvite($db,$uid,false)['ok']))throw new DomainException('Account saved, but activation email could not be sent. Use Resend activation.');}return $uid;
}
function orgSupportingDocument($file) {
 if(empty($file['name']))return [null,null];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||$file['size']>5*1024*1024)throw new DomainException('Upload a PDF, JPEG or PNG document no larger than 5 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;if(!$ext)throw new DomainException('Unsupported supporting document.');
 $dir=dirname(__DIR__).'/uploads/admin_authorization';if(!is_dir($dir))mkdir($dir,0700,true);file_put_contents($dir.'/.htaccess',"Require all denied\n");$name=bin2hex(random_bytes(24)).'.'.$ext;if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name))throw new DomainException('Document could not be stored.');return [$name,$mime];
}
function orgApplyAdmin($db,$p,$file) {
 orgRateLimit($db,'admin-apply:'.($_SERVER['REMOTE_ADDR']??'local'),5,3600);$oid=(int)$p['organization_id'];$year=(int)$p['academic_year_id'];$o=orgOrganization($db,$oid);
 if($o['status']!=='Active'||!orgOne($db,"SELECT oy.organization_id FROM organization_academic_years oy JOIN academic_years y ON y.id=oy.academic_year_id WHERE oy.organization_id=? AND oy.academic_year_id=? AND oy.available=1 AND y.status='Active'",[$oid,$year]))throw new DomainException('Organization not available for the selected academic year.');
 if(!in_array($p['designation']??'',orgDesignationOptions($o['category_name']),true))throw new DomainException('Select an appropriate designation.');
 $uid=0;$actor=orgActor($db);if($actor && $actor['role']==='SuperAdmin')throw new DomainException('Super Admin already has university-wide access.');
 if($actor){$uid=(int)$actor['id'];orgValidateAccount($db,array_merge($p,['username'=>$actor['username'],'email'=>$actor['email'],'first_name'=>$actor['first_name'],'last_name'=>$actor['last_name']]),$uid);}else orgValidateAccount($db,$p);
 [$document,$mime]=orgSupportingDocument($file);if($o['document_required']&&!$document)throw new DomainException('An authorization document is required.');
 $uid=orgTransaction($db,function()use($db,$actor,$uid,$p,$oid,$year,$document,$mime){if(!$actor)$uid=orgCreateIdentity($db,$p,false);else orgQuery($db,'UPDATE users SET institutional_id=?,contact_number=? WHERE id=?',[trim($p['institutional_id']),trim($p['contact_number']),$uid]);
 orgQuery($db,'INSERT INTO organization_admin_requests(user_id,organization_id,academic_year_id,designation,supporting_document,document_mime,verification_status) VALUES(?,?,?,?,?,?,?)',[$uid,$oid,$year,$p['designation'],$document,$mime,'Unverified']);orgAudit($db,'Administrator application submitted',['user_id'=>$uid],$oid,$uid);return $uid;});
 $_SESSION['organization_application_user_id']=$uid;return $uid;
}
function orgReviewRequest($db,$p) {
 $actor=orgRequireSuper($db);$id=(int)$p['request_id'];$decision=$p['decision'];if(!in_array($decision,['Approved','Rejected','Additional Verification'],true))throw new DomainException('Invalid review decision.');
 orgTransaction($db,function()use($db,$actor,$id,$decision,$p){$r=orgOne($db,'SELECT * FROM organization_admin_requests WHERE id=? FOR UPDATE',[$id]);if(!$r||in_array($r['approval_status'],['Approved','Rejected'],true))throw new DomainException('This application has already been reviewed.');
 if($decision==='Approved'){
 $u=orgOne($db,'SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$r['user_id']]);if($r['verification_status']!=='Verified'||!orgEmailVerified($u)||!orgInstitutionalEmail($db,$u['email']))throw new DomainException('Verified institutional email required before approval.');
 orgQuery($db,"UPDATE users SET role='Admin',approval_status='Approved',is_blocked=0,is_active=1 WHERE id=?",[(int)$r['user_id']]);
 orgAssignAdmin($db,['organization_id'=>$r['organization_id'],'user_id'=>$r['user_id'],'academic_year_id'=>$r['academic_year_id'],'designation'=>$r['designation'],'is_primary'=>$p['is_primary']??0,'transfer_primary'=>$p['transfer_primary']??0]);
 }
 orgQuery($db,'UPDATE organization_admin_requests SET approval_status=?,review_note=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?',[$decision,trim($p['review_note']??''),(int)$actor['id'],$id]);orgAudit($db,'Administrator application reviewed',['request_id'=>$id,'decision'=>$decision],(int)$r['organization_id']);});
}
function orgSaveMembership($db,$p) {$actor=orgRequireSuper($db);$oid=(int)$p['organization_id'];$year=(int)$p['academic_year_id'];$u=orgOne($db,'SELECT u.id FROM users u JOIN user_school_info s ON s.user_id=u.id WHERE u.user_id=? OR u.id=?',[$p['student_id'],ctype_digit((string)$p['student_id'])?(int)$p['student_id']:0]);if(!$u)throw new DomainException('Registered student not found.');$o=orgOrganization($db,$oid);if($o['category_name']==='Religious Organizations'&&!orgOne($db,'SELECT user_id FROM organization_membership_consents WHERE organization_id=? AND user_id=? AND academic_year_id=?',[$oid,(int)$u['id'],$year]))throw new DomainException('Student consent is required before verifying religious membership.');$status=$p['status']??'Verified';if(!in_array($status,['Verified','Revoked'],true))throw new DomainException('Invalid membership status.');orgQuery($db,'INSERT INTO organization_memberships(organization_id,user_id,academic_year_id,position,status,verified_by) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE position=VALUES(position),status=VALUES(status),verified_by=VALUES(verified_by)',[$oid,(int)$u['id'],$year,$p['position']??'Member',$status,(int)$actor['id']]);orgAudit($db,'Membership verified or revoked',['student_id'=>(int)$u['id'],'status'=>$status],$oid);}
function orgSaveEnrollment($db,$p) {$actor=orgRequireSuper($db);$u=orgOne($db,'SELECT u.id FROM users u JOIN user_school_info s ON s.user_id=u.id WHERE u.user_id=?',[$p['student_id']]);if(!$u)throw new DomainException('Registered student not found.');$college=(int)$p['college_id'];$program=(int)$p['program_id'];$section=!empty($p['section_id'])?(int)$p['section_id']:null;$nstp=!empty($p['nstp_organization_id'])?(int)$p['nstp_organization_id']:null;
 if(!orgOne($db,'SELECT id FROM programs WHERE id=? AND college_id=?',[$program,$college]))throw new DomainException('Program does not belong to this college.');if(!in_array($p['year_level'],attendanceSchoolYearLevels(),true))throw new DomainException('Invalid year level.');if($section&&!orgOne($db,'SELECT id FROM sections WHERE id=? AND program_id=? AND academic_year_id=?',[$section,$program,(int)$p['academic_year_id']]))throw new DomainException('Section does not match program and academic year.');if($nstp&&orgOrganization($db,$nstp)['category_name']!=='National Service Training Program')throw new DomainException('Invalid NSTP enrollment component.');
 orgQuery($db,'INSERT INTO student_enrollments(user_id,academic_year_id,college_id,program_id,year_level,section_id,nstp_organization_id,verified_by) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE college_id=VALUES(college_id),program_id=VALUES(program_id),year_level=VALUES(year_level),section_id=VALUES(section_id),nstp_organization_id=VALUES(nstp_organization_id),verified_by=VALUES(verified_by)',[(int)$u['id'],(int)$p['academic_year_id'],$college,$program,$p['year_level'],$section,$nstp,(int)$actor['id']]);orgAudit($db,'Student enrollment verified',['student_id'=>(int)$u['id'],'academic_year_id'=>(int)$p['academic_year_id']]);}

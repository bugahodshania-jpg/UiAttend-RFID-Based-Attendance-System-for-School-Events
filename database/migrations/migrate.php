<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../server/organization_access.php';
date_default_timezone_set('Asia/Manila');
$options=getopt('',['database:','apply','backup','report:']);
$name=$options['database']??'uiattend_event_db';
if(!preg_match('/^[a-zA-Z0-9_]+$/',$name)) throw new RuntimeException('Invalid database name.');
if(isset($options['apply'])&&$name==='uiattend_event_db'){
 $lockPath=__DIR__.'/../../server/.organization_migration_lock';
 $lock=fopen($lockPath,'x');if(!$lock)throw new RuntimeException('Another production migration is running. Inspect the migration lock before retrying.');
 fwrite($lock,$name);fclose($lock);
 register_shutdown_function(static function()use($lockPath){if(is_file($lockPath))unlink($lockPath);});
}
$db=new mysqli(getenv('UIATTEND_DB_HOST')?:'127.0.0.1',getenv('UIATTEND_DB_USER')?:'root',getenv('UIATTEND_DB_PASSWORD')?:'',$name,(int)(getenv('UIATTEND_DB_PORT')?:3308));
$db->set_charset('utf8mb4'); $db->query("SET time_zone='+08:00'");
foreach(['users','user_school_info','attendance_events','attendance_records'] as $t) if(!orgOne($db,'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?',[$name,$t])) throw new RuntimeException('Missing required table: '.$t);
$fingerprint=function($db){$r=[];foreach(['users'=>['id','user_id','username','email','role','password_hash','created_at','updated_at'],'attendance_events'=>['id','event_name','organization_name','event_date','session','attendance_type','time_start','time_late','time_absent','configured_by','created_at','updated_at'],'attendance_records'=>['id','user_id','public_user_id','rfid_uid','event_name','organization_name','event_date','session','sign_in_event_id','sign_out_event_id','sign_in_at','sign_out_at','sign_in_status','sign_out_status','created_at','updated_at']]as$t=>$cols)$r[$t]=hash('sha256',json_encode(orgQuery($db,'SELECT '.implode(',',$cols).' FROM '.$t.' ORDER BY id')));return $r;};
$orphanAuthors=orgQuery($db,'SELECT DISTINCT s.configured_by FROM attendance_events s LEFT JOIN users u ON u.id=s.configured_by WHERE u.id IS NULL');
if($orphanAuthors)throw new RuntimeException('Preflight: historical schedule authors are missing. Restore their identities before migration; no authorization will be inferred.');
$beforeHashes=$fingerprint($db);
$before=[]; foreach(['users','attendance_events','attendance_records'] as $t) $before[$t]=orgOne($db,'SELECT COUNT(*) c FROM '.$t)['c'];
echo json_encode(['database'=>$name,'preflight_counts'=>$before],JSON_PRETTY_PRINT).PHP_EOL;
if(!isset($options['apply'])){echo 'Preflight only. Use --apply --backup to migrate.'.PHP_EOL;exit;}
if(isset($options['backup'])){
 $dir=__DIR__.'/../backups'; if(!is_dir($dir))mkdir($dir,0700,true); file_put_contents($dir.'/.htaccess',"Require all denied\n");
 $backup=$dir.'/'.$name.'-'.date('Ymd-His').'.sql';
 $command=['C:/xampp/mysql/bin/mysqldump.exe','--host='.(getenv('UIATTEND_DB_HOST')?:'127.0.0.1'),'--port='.(getenv('UIATTEND_DB_PORT')?:3308),'--user='.(getenv('UIATTEND_DB_USER')?:'root'),'--single-transaction','--routines','--triggers',$name];
 $backupEnv=getenv();$backupEnv['MYSQL_PWD']=getenv('UIATTEND_DB_PASSWORD')?:'';
 $process=proc_open($command,[0=>['pipe','r'],1=>['file',$backup,'w'],2=>['pipe','w']],$pipes,null,$backupEnv);
 if(!is_resource($process)) throw new RuntimeException('Backup process could not start.'); fclose($pipes[0]); $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
 if(proc_close($process)!==0)throw new RuntimeException('Backup failed: '.$error); echo 'Backup: '.$backup.PHP_EOL;
}elseif($name==='uiattend_event_db')throw new RuntimeException('Production migration requires --backup.');
$sql=file_get_contents(__DIR__.'/001_organization_management.sql');
if(!$db->multi_query($sql))throw new RuntimeException($db->error);
do{if($r=$db->store_result())$r->free();if(!$db->more_results())break;if(!$db->next_result())throw new RuntimeException($db->error);}while(true);
$already=orgReady($db);
if(!$already){
 orgTransaction($db,function()use($db){
 orgQuery($db,'UPDATE users SET verified_email=email,updated_at=updated_at WHERE email_verified=1 AND verified_email IS NULL');
 foreach(['CEIT','CITTE','CTHM','CBA'] as $code)orgQuery($db,'INSERT IGNORE INTO colleges(code,name) VALUES(?,?)',[$code,$code]);
 foreach([['CEIT','BSEE','BS Electrical Engineering'],['CEIT','BSCpE','BS Computer Engineering'],['CEIT','BSIT','BS Information Technology'],['CTHM','BSTM','BS Tourism Management']] as $p){$c=orgOne($db,'SELECT id FROM colleges WHERE code=?',[$p[0]]);orgQuery($db,'INSERT IGNORE INTO programs(college_id,code,name) VALUES(?,?,?)',[(int)$c['id'],$p[1],$p[2]]);}
 foreach(require __DIR__.'/organization_seed.php' as $i=>$seed){[$category,$label,$acronym,$type,$audience,$code]=$seed;orgQuery($db,'INSERT IGNORE INTO organization_categories(name) VALUES(?)',[$category]);$cat=orgOne($db,'SELECT id FROM organization_categories WHERE name=?',[$category]);$college=$type==='college'?orgOne($db,'SELECT id FROM colleges WHERE code=?',[$code]):($type==='program'?orgOne($db,'SELECT c.id FROM colleges c JOIN programs p ON p.college_id=c.id WHERE p.code=?',[$code]):null);
 orgQuery($db,'INSERT IGNORE INTO organizations(seed_key,name,acronym,category_id,college_id,default_audience_type,default_audience_label) VALUES(?,?,?,?,?,?,?)',['master-'.($i+1),$label,$acronym,(int)$cat['id'],$college?(int)$college['id']:null,$type,$audience]);
 $o=orgOne($db,'SELECT id FROM organizations WHERE seed_key=?',['master-'.($i+1)]);$ref=$type==='college'?($college['id']??''):($type==='program'?(orgOne($db,'SELECT id FROM programs WHERE code=?',[$code])['id']??''):($type==='all'?'':$o['id']));
 orgQuery($db,'INSERT INTO organization_default_audiences(organization_id,audience_type,reference_value) VALUES(?,?,?)',[(int)$o['id'],$type,(string)$ref]);
 }
 foreach(orgQuery($db,'SELECT event_name,organization_name,event_date,MIN(time_start) start_time,MAX(time_absent) end_time,MIN(configured_by) creator,MIN(created_at) created_at FROM attendance_events GROUP BY event_name,organization_name,event_date') as $s){
 $o=orgOne($db,'SELECT id FROM organizations WHERE LOWER(name)=LOWER(?) OR LOWER(acronym)=LOWER(?)',[$s['organization_name'],$s['organization_name']]);
 $key=hash('sha256',json_encode([$s['event_name'],$s['organization_name'],$s['event_date']]));
 orgQuery($db,"INSERT IGNORE INTO events(organization_id,created_by,title,event_date,start_time,end_time,legacy_organization_name,legacy_key,created_at,status,approval_status) VALUES(?,?,?,?,?,?,?,?,?,'Draft','Pending')",[$o?(int)$o['id']:null,(int)$s['creator'],$s['event_name'],$s['event_date'],$s['start_time'],$s['end_time'],$s['organization_name'],$key,$s['created_at']]);
 $e=orgOne($db,'SELECT id FROM events WHERE legacy_key=?',[$key]);
 orgQuery($db,'UPDATE attendance_events SET parent_event_id=?,updated_at=updated_at WHERE event_name=? AND organization_name=? AND event_date=?',[(int)$e['id'],$s['event_name'],$s['organization_name'],$s['event_date']]);
 orgQuery($db,'UPDATE attendance_records SET parent_event_id=?,updated_at=updated_at WHERE event_name=? AND organization_name=? AND event_date=?',[(int)$e['id'],$s['event_name'],$s['organization_name'],$s['event_date']]);
 }
 foreach(orgQuery($db,'SELECT event_name,organization_name,event_date,MIN(created_at) created_at FROM attendance_records WHERE parent_event_id IS NULL GROUP BY event_name,organization_name,event_date')as$r){
  $key=hash('sha256',json_encode([$r['event_name'],$r['organization_name'],$r['event_date']]));
  $o=orgOne($db,'SELECT id FROM organizations WHERE LOWER(name)=LOWER(?) OR LOWER(acronym)=LOWER(?)',[$r['organization_name'],$r['organization_name']]);
  orgQuery($db,"INSERT IGNORE INTO events(organization_id,created_by,title,event_date,start_time,end_time,legacy_organization_name,legacy_key,created_at) VALUES(?,NULL,?,?,'00:00:00','23:59:59',?,?,?)",[$o?(int)$o['id']:null,$r['event_name'],$r['event_date'],$r['organization_name'],$key,$r['created_at']]);
  $e=orgOne($db,'SELECT id FROM events WHERE legacy_key=?',[$key]);orgQuery($db,'UPDATE attendance_records SET parent_event_id=?,updated_at=updated_at WHERE parent_event_id IS NULL AND event_name=? AND organization_name=? AND event_date=?',[(int)$e['id'],$r['event_name'],$r['organization_name'],$r['event_date']]);
 }
 orgQuery($db,"INSERT IGNORE INTO rfid_readers(name,token_hash) VALUES('Existing RFID reader',?)",[hash('sha256','uiattend-rfid-2026')]);
 orgQuery($db,"INSERT IGNORE INTO organization_schema_versions(version) VALUES('001_organization_management')");
 orgAudit($db,'Migration applied',['version'=>'001_organization_management']);
 });
}
$after=[];foreach(array_keys($before) as $t)$after[$t]=orgOne($db,'SELECT COUNT(*) c FROM '.$t)['c'];if($before!==$after||$beforeHashes!==$fingerprint($db))throw new RuntimeException('Preservation check failed. Restore the backup.');
$report=['preserved_counts'=>$after,'preserved_fingerprints'=>$beforeHashes,'unmapped_events'=>orgQuery($db,'SELECT id,title,legacy_organization_name FROM events WHERE organization_id IS NULL OR academic_year_id IS NULL'),'unmapped_school_values'=>orgQuery($db,'SELECT DISTINCT college,program FROM user_school_info WHERE college_id IS NULL OR program_id IS NULL'),'admins_requiring_assignment'=>orgQuery($db,"SELECT id,user_id FROM users WHERE role='Admin' AND id NOT IN(SELECT user_id FROM organization_admin_assignments WHERE status='Active')")];
$reportPath=$options['report']??(__DIR__.'/../backups/'.$name.'-mapping-report.json');if(!is_dir(dirname($reportPath)))mkdir(dirname($reportPath),0700,true);file_put_contents(dirname($reportPath).'/.htaccess',"Require all denied\n");file_put_contents($reportPath,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo 'Migration complete; mapping report: '.$reportPath.PHP_EOL;

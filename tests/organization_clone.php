<?php
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../server/organization_access.php';
$db=new mysqli('127.0.0.1','root','','uiattend_event_db',3308);$db->set_charset('utf8mb4');
$name=$argv[1]??'uiattend_org_test_20261008';if(!preg_match('/^uiattend_org_test_[a-z0-9_]+$/',$name))throw new RuntimeException('Only isolated test database names are allowed.');
if(orgOne($db,'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?',[$name])){}
$db->query("CREATE DATABASE IF NOT EXISTS ".$name." CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->query('SET FOREIGN_KEY_CHECKS=0');$q=chr(96);
foreach(orgQuery($db,"SHOW FULL TABLES WHERE Table_type='BASE TABLE'")as$r){$t=array_values($r)[0];if(orgOne($db,'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?',[$name,$t]))continue;$create=orgQuery($db,'SHOW CREATE TABLE '.$q.$t.$q)[0];$ddl=array_values($create)[1];$ddl=str_replace('CREATE TABLE '.$q.$t.$q,'CREATE TABLE '.$q.$name.$q.'.'.$q.$t.$q,$ddl);$db->query($ddl);$db->query('INSERT INTO '.$q.$name.$q.'.'.$q.$t.$q.' SELECT * FROM '.$q.'uiattend_event_db'.$q.'.'.$q.$t.$q);}
$db->query('SET FOREIGN_KEY_CHECKS=1');echo "Created isolated copy: ".$name."
";

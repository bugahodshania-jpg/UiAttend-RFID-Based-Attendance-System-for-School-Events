<?php
require_once __DIR__.'/superadmin_session.php';
function orgStartSession(){if(session_status()===PHP_SESSION_NONE){configureAuthSessionCookie();session_start();}}

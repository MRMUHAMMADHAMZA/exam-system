<?php
define('APP_NAME',    'ExamPro');
define('APP_URL',     'http://localhost/exam-system');
define('APP_VERSION', '1.0.0');
define('SESSION_NAME',    'exampro_sess');
define('SESSION_LIFETIME', 7200);
define('CSRF_TOKEN_NAME', 'csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900);
define('RESET_TOKEN_EXPIRY', 3600);
define('PASS_MARK_PERCENT', 40);
define('MAIL_FROM',      'noreply@exampro.com');
define('MAIL_FROM_NAME', 'ExamPro');
define('DEBUG_MODE', true);
date_default_timezone_set('UTC');
if (DEBUG_MODE) { error_reporting(E_ALL); ini_set('display_errors',1); }
else { error_reporting(0); ini_set('display_errors',0); }

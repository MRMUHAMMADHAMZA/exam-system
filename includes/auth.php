<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/db.php';

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','secure'=>isset($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Strict']);
        session_start();
        if (!isset($_SESSION['_init'])) { session_regenerate_id(true); $_SESSION['_init']=true; }
    }
}

function generateCsrfToken(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    return $_SESSION[CSRF_TOKEN_NAME];
}
function verifyCsrfToken(string $t): bool { return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME],$t); }
function csrfField(): string { return '<input type="hidden" name="'.CSRF_TOKEN_NAME.'" value="'.generateCsrfToken().'">'; }

function getClientIp(): string {
    foreach(['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $k)
        if (!empty($_SERVER[$k])) { $ip=trim(explode(',',$_SERVER[$k])[0]); if(filter_var($ip,FILTER_VALIDATE_IP)) return $ip; }
    return '0.0.0.0';
}
function isRateLimited(): bool {
    $pdo=getDB(); $ip=getClientIp(); $cut=date('Y-m-d H:i:s',time()-LOCKOUT_TIME);
    $s=$pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address=? AND attempted_at>?");
    $s->execute([$ip,$cut]); return (int)$s->fetchColumn()>=MAX_LOGIN_ATTEMPTS;
}
function recordLoginAttempt(string $email=''): void {
    $pdo=getDB();
    $pdo->prepare("INSERT INTO login_attempts (ip_address,email) VALUES (?,?)")->execute([getClientIp(),$email?:null]);
    $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(),INTERVAL 24 HOUR)");
}
function clearLoginAttempts(string $email): void {
    $pdo=getDB(); $pdo->prepare("DELETE FROM login_attempts WHERE ip_address=? OR email=?")->execute([getClientIp(),$email]);
}

function login(string $email, string $password): array {
    if (isRateLimited()) return ['success'=>false,'message'=>'Too many attempts. Wait 15 minutes.'];
    $pdo=getDB();
    $s=$pdo->prepare("SELECT * FROM users WHERE email=? AND is_active=1 LIMIT 1");
    $s->execute([strtolower(trim($email))]);
    $user=$s->fetch();
    if (!$user || !password_verify($password,$user['password'])) {
        recordLoginAttempt($email); return ['success'=>false,'message'=>'Invalid email or password.'];
    }
    if (password_needs_rehash($user['password'],PASSWORD_BCRYPT,['cost'=>12]))
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($password,PASSWORD_BCRYPT,['cost'=>12]),$user['id']]);
    clearLoginAttempts($email);
    session_regenerate_id(true);
    $_SESSION['user_id']=$user['id']; $_SESSION['user_name']=$user['name'];
    $_SESSION['user_role']=$user['role']; $_SESSION['user_email']=$user['email'];
    $_SESSION['logged_in']=true; $_SESSION['login_time']=time();
    logActivity($user['id'],'login','Logged in');
    return ['success'=>true,'role'=>$user['role']];
}
function logout(): void {
    startSecureSession(); logActivity($_SESSION['user_id']??null,'logout','Logged out');
    $_SESSION=[]; session_destroy();
    setcookie(SESSION_NAME,'',time()-3600,'/','',isset($_SERVER['HTTPS']),true);
    header('Location:'.APP_URL.'/index.php'); exit;
}
function isLoggedIn(): bool {
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']) && (time()-($_SESSION['login_time']??0))<SESSION_LIFETIME;
}
function requireLogin(): void {
    if (!isLoggedIn()) { header('Location:'.APP_URL.'/index.php?redirect='.urlencode($_SERVER['REQUEST_URI'])); exit; }
}
function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'],$roles,true)) { header('Location:'.APP_URL.'/dashboard.php'); exit; }
}

function register(array $d): array {
    $pdo=getDB(); $email=strtolower(trim($d['email'])); $name=trim($d['name']); $pass=$d['password'];
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) return ['success'=>false,'message'=>'Invalid email.'];
    if (strlen($name)<2||strlen($name)>100) return ['success'=>false,'message'=>'Name must be 2-100 chars.'];
    if (strlen($pass)<8) return ['success'=>false,'message'=>'Password min 8 characters.'];
    if (!preg_match('/[A-Z]/',$pass)||!preg_match('/[0-9]/',$pass)) return ['success'=>false,'message'=>'Password needs 1 uppercase and 1 number.'];
    $c=$pdo->prepare("SELECT id FROM users WHERE email=?"); $c->execute([$email]);
    if ($c->fetch()) return ['success'=>false,'message'=>'Email already registered.'];
    $hash=password_hash($pass,PASSWORD_BCRYPT,['cost'=>12]);
    $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'student')")->execute([$name,$email,$hash]);
    logActivity((int)$pdo->lastInsertId(),'register','New student registered');
    return ['success'=>true];
}

function createPasswordReset(string $email): array {
    $pdo=getDB(); $email=strtolower(trim($email));
    $s=$pdo->prepare("SELECT id FROM users WHERE email=? AND is_active=1"); $s->execute([$email]);
    if (!$s->fetch()) return ['success'=>true,'message'=>'If that email exists, a reset link was sent.'];
    $pdo->prepare("UPDATE password_resets SET used=1 WHERE email=?")->execute([$email]);
    $token=bin2hex(random_bytes(32)); $exp=date('Y-m-d H:i:s',time()+RESET_TOKEN_EXPIRY);
    $pdo->prepare("INSERT INTO password_resets (email,token,expires_at) VALUES (?,?,?)")->execute([$email,$token,$exp]);
    $url=APP_URL.'/reset_password.php?token='.$token;
    @mail($email,APP_NAME.' — Password Reset',"Reset your password:\n\n$url\n\nExpires in 1 hour.","From: ".MAIL_FROM_NAME." <".MAIL_FROM.">");
    return ['success'=>true,'message'=>'Reset link sent!','token'=>$token];
}
function resetPassword(string $token, string $newPw): array {
    if (strlen($newPw)<8||!preg_match('/[A-Z]/',$newPw)||!preg_match('/[0-9]/',$newPw))
        return ['success'=>false,'message'=>'Password needs 8+ chars, 1 uppercase, 1 number.'];
    $pdo=getDB(); $s=$pdo->prepare("SELECT * FROM password_resets WHERE token=? AND used=0 AND expires_at>NOW() LIMIT 1");
    $s->execute([$token]); $r=$s->fetch();
    if (!$r) return ['success'=>false,'message'=>'Invalid or expired link.'];
    $pdo->prepare("UPDATE users SET password=? WHERE email=?")->execute([password_hash($newPw,PASSWORD_BCRYPT,['cost'=>12]),$r['email']]);
    $pdo->prepare("UPDATE password_resets SET used=1 WHERE token=?")->execute([$token]);
    return ['success'=>true,'message'=>'Password reset! Please sign in.'];
}

function logActivity(?int $uid, string $action, string $details=''): void {
    try { getDB()->prepare("INSERT INTO activity_logs (user_id,action,details,ip_address) VALUES (?,?,?,?)")->execute([$uid,$action,$details,getClientIp()]); }
    catch(Exception $e){ error_log($e->getMessage()); }
}
function h(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_HTML5,'UTF-8'); }
function sanitize(string $s): string { return trim(strip_tags($s)); }

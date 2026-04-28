<?php
// reset_password.php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/functions.php';
startSecureSession();
if(isLoggedIn()){header('Location:'.APP_URL.'/dashboard.php');exit;}
$token=sanitize($_GET['token']??'');
$error=$success=''; $valid=false;
if($token){ $s=getDB()->prepare("SELECT email FROM password_resets WHERE token=? AND used=0 AND expires_at>NOW()"); $s->execute([$token]); $valid=(bool)$s->fetch(); }
if(!$token||!$valid) $error='Invalid or expired link. <a href="'.APP_URL.'/forgot_password.php">Request new one</a>.';
if($_SERVER['REQUEST_METHOD']==='POST'&&$valid){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ $error='Invalid request.'; }
    elseif(($_POST['password']??'')!==($_POST['confirm_password']??'')){ $error='Passwords do not match.'; }
    else{ $r=resetPassword($token,$_POST['password']??''); if($r['success']){setFlash('success',$r['message']);header('Location:'.APP_URL.'/index.php');exit;} else $error=$r['message']; }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Reset Password — <?= APP_NAME ?></title><link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css"></head><body>
<div class="auth-layout">
<div class="auth-brand"><div class="brand-logo"><div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div><span><?= APP_NAME ?></span></div>
<div class="brand-tagline"><h2>New Password</h2><p>Choose a strong password you don't use elsewhere.</p></div></div>
<div class="auth-form-side"><div class="auth-form-card fade-in">
  <div class="form-header"><h1>Reset Password</h1></div>
  <?php if($error): ?><div class="alert alert--error"><span class="alert__icon">✕</span><span><?= $error ?></span></div><?php endif; ?>
  <?php if($valid): ?>
  <form method="POST" novalidate><?= csrfField() ?>
    <div class="form-group"><label>New Password</label><input type="password" name="password" id="pw" placeholder="Min 8 chars, 1 uppercase, 1 number" required></div>
    <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" id="cpw" placeholder="Repeat" required>
      <div class="form-error" id="me" style="display:none">Passwords do not match</div></div>
    <button type="submit" class="btn btn--primary btn--full btn--lg">Set New Password</button>
  </form>
  <script>document.getElementById('cpw').addEventListener('input',function(){document.getElementById('me').style.display=this.value&&this.value!==document.getElementById('pw').value?'block':'none'});</script>
  <?php endif; ?>
  <p class="text-center mt-24" style="font-size:.83rem;color:var(--text3)"><a href="<?= APP_URL ?>/index.php">← Sign In</a></p>
</div></div></div></body></html>

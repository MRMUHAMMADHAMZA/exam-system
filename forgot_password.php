<?php
// forgot_password.php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/functions.php';
startSecureSession();
if(isLoggedIn()){header('Location:'.APP_URL.'/dashboard.php');exit;}
$error=$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ $error='Invalid request.'; }
    else{ $r=createPasswordReset(sanitize($_POST['email']??'')); $success=$r['message'];
    if(defined('DEBUG_MODE')&&DEBUG_MODE&&isset($r['token'])) $success.=' <a style="color:var(--accent)" href="'.APP_URL.'/reset_password.php?token='.$r['token'].'">DEV: Reset Link</a>'; }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Forgot Password — <?= APP_NAME ?></title><link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css"></head><body>
<div class="auth-layout">
<div class="auth-brand"><div class="brand-logo"><div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div><span><?= APP_NAME ?></span></div>
<div class="brand-tagline"><h2>Reset Password</h2><p>Enter your email and we'll send you a secure reset link.</p></div></div>
<div class="auth-form-side"><div class="auth-form-card fade-in">
  <div class="form-header"><h1>Forgot Password</h1><p>We'll send a reset link to your email</p></div>
  <?php if($error): ?><div class="alert alert--error"><span class="alert__icon">✕</span><span><?= $error ?></span></div><?php endif; ?>
  <?php if($success): ?><div class="alert alert--success"><span class="alert__icon">✓</span><span><?= $success ?></span></div><?php endif; ?>
  <?php if(!$success): ?>
  <form method="POST" novalidate><?= csrfField() ?>
    <div class="form-group"><label>Email Address</label>
      <div class="input-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 8l10 7 10-7"/></svg>
      <input type="email" name="email" placeholder="your@email.com" required></div></div>
    <button type="submit" class="btn btn--primary btn--full btn--lg">Send Reset Link</button>
  </form><?php endif; ?>
  <p class="text-center mt-24" style="font-size:.83rem;color:var(--text3)"><a href="<?= APP_URL ?>/index.php">← Back to Sign In</a></p>
</div></div></div></body></html>

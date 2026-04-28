<?php
// register.php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/functions.php';
startSecureSession();
if(isLoggedIn()){header('Location:'.APP_URL.'/dashboard.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ $error='Invalid request.'; }
    elseif(($_POST['password']??'')!==($_POST['confirm_password']??'')){ $error='Passwords do not match.'; }
    else{
        $r=register(['name'=>sanitize($_POST['name']??''),'email'=>sanitize($_POST['email']??''),'password'=>$_POST['password']??'']);
        if($r['success']){setFlash('success','Account created! Sign in to continue.');header('Location:'.APP_URL.'/index.php');exit;}
        else $error=$r['message'];
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Register — <?= APP_NAME ?></title><link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css"></head><body>
<div class="auth-layout">
<div class="auth-brand">
  <div class="brand-logo"><div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div><span><?= APP_NAME ?></span></div>
  <div class="brand-tagline"><h2>Join ExamPro</h2><p>Register as a student and start taking exams assigned by your teachers.</p></div>
</div>
<div class="auth-form-side"><div class="auth-form-card fade-in">
  <div class="auth-mobile-logo"><div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div><span><?= APP_NAME ?></span></div>
  <div class="form-header"><h1>Create Account</h1><p>Register as a student</p></div>
  <?php if($error): ?><div class="alert alert--error"><span class="alert__icon">✕</span><span><?= h($error) ?></span></div><?php endif; ?>
  <form method="POST" novalidate>
    <?= csrfField() ?>
    <div class="form-group"><label>Full Name</label><input type="text" name="name" placeholder="John Doe" value="<?= h($_POST['name']??'') ?>" required></div>
    <div class="form-group"><label>Email</label>
      <div class="input-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 8l10 7 10-7"/></svg>
      <input type="email" name="email" placeholder="you@example.com" value="<?= h($_POST['email']??'') ?>" required></div></div>
    <div class="form-group"><label>Password</label>
      <input type="password" name="password" id="pw" placeholder="Min 8 chars, 1 uppercase, 1 number" required oninput="chkStr(this.value)">
      <div class="pw-strength-bar"><div class="pw-strength-fill" id="sf"></div></div>
      <div class="pw-strength-text" id="st"></div></div>
    <div class="form-group"><label>Confirm Password</label>
      <input type="password" name="confirm_password" id="cpw" placeholder="Repeat password" required>
      <div class="form-error" id="me" style="display:none">Passwords do not match</div></div>
    <button type="submit" class="btn btn--primary btn--full btn--lg" style="margin-top:4px">Create Account</button>
  </form>
  <p class="text-center mt-24" style="font-size:.83rem;color:var(--text3)">Already have an account? <a href="<?= APP_URL ?>/index.php">Sign in</a></p>
</div></div></div>
<script>
function chkStr(pw){let s=0;if(pw.length>=8)s++;if(/[A-Z]/.test(pw))s++;if(/[0-9]/.test(pw))s++;if(/[^A-Za-z0-9]/.test(pw))s++;
const c=['#ef4444','#f59e0b','#22c55e','#22c55e'],l=['Weak','Fair','Good','Strong'];
document.getElementById('sf').style.cssText=`width:${s*25}%;background:${c[s-1]||'#333'}`;
document.getElementById('st').style.cssText=`color:${c[s-1]||'var(--text3)'}`;
document.getElementById('st').textContent=pw.length?(l[s-1]||''):''}
document.getElementById('cpw').addEventListener('input',function(){document.getElementById('me').style.display=this.value&&this.value!==document.getElementById('pw').value?'block':'none'});
</script>
</body></html>

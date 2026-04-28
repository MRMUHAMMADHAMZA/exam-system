<?php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/functions.php';
startSecureSession();
if(isLoggedIn()){header('Location:'.APP_URL.'/dashboard.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ $error='Invalid request.'; }
    else{
        $r=login(sanitize($_POST['email']??''),$_POST['password']??'');
        if($r['success']){ header('Location:'.APP_URL.'/dashboard.php'); exit; }
        else $error=$r['message'];
    }
}
$flash=getFlash();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Sign In — <?= APP_NAME ?></title><link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css"></head><body>
<div class="auth-layout">
<div class="auth-brand">
  <div class="brand-logo"><div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div><span><?= APP_NAME ?></span></div>
  <div class="brand-tagline"><h2>Test. Learn. Excel.</h2><p>The complete online examination platform for students, teachers and institutions.</p></div>
  <div class="brand-features">
    <div class="brand-feat"><div class="feat-icon">📝</div><span>MCQ, True/False & Essay questions</span></div>
    <div class="brand-feat"><div class="feat-icon">⏱</div><span>Live countdown timer with auto-submit</span></div>
    <div class="brand-feat"><div class="feat-icon">🏆</div><span>Leaderboard & certificates on pass</span></div>
    <div class="brand-feat"><div class="feat-icon">📊</div><span>Detailed results & analytics</span></div>
  </div>
</div>
<div class="auth-form-side">
  <div class="auth-form-card fade-in">
    <div class="auth-mobile-logo"><div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div><span><?= APP_NAME ?></span></div>
    <div class="form-header"><h1>Welcome Back</h1><p>Sign in to continue to <?= APP_NAME ?></p></div>
    <?php if($error): ?><div class="alert alert--error"><span class="alert__icon">✕</span><span><?= h($error) ?></span></div><?php endif; ?>
    <?php if($flash): ?><div class="alert alert--<?= h($flash['type']) ?>"><span class="alert__icon">✓</span><span><?= h($flash['message']) ?></span></div><?php endif; ?>
    <form method="POST" novalidate>
      <?= csrfField() ?>
      <div class="form-group"><label>Email Address</label>
        <div class="input-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 8l10 7 10-7"/></svg>
        <input type="email" name="email" placeholder="you@example.com" value="<?= h($_POST['email']??'') ?>" required autocomplete="email"></div></div>
      <div class="form-group"><label>Password</label>
        <div class="input-icon" style="position:relative"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <input type="password" id="pw" name="password" placeholder="Your password" required autocomplete="current-password">
        <svg class="toggle-pw" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" onclick="togglePw()"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div></div>
      <div style="display:flex;justify-content:flex-end;margin-bottom:18px">
        <a href="<?= APP_URL ?>/forgot_password.php" style="font-size:.8rem;color:var(--text3)">Forgot password?</a></div>
      <button type="submit" class="btn btn--primary btn--full btn--lg">Sign In</button>
    </form>
    <p class="text-center mt-24" style="font-size:.83rem;color:var(--text3)">No account? <a href="<?= APP_URL ?>/register.php">Register as student</a></p>
    <div class="divider">default credentials</div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px">
      <?php foreach([['Admin','admin@exam.com'],['Teacher','teacher@exam.com'],['Student','student@exam.com']] as [$r,$e]): ?>
      <button onclick="document.querySelector('[name=email]').value='<?= $e ?>';document.getElementById('pw').value='Admin@1234'" style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:8px;cursor:pointer;font-size:.72rem;color:var(--text2);transition:all .15s" onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'"><?= $r ?></button>
      <?php endforeach; ?>
    </div>
  </div>
</div></div>
<script>function togglePw(){const i=document.getElementById('pw');i.type=i.type==='password'?'text':'password';}</script>
</body></html>

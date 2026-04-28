<?php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/functions.php';
startSecureSession(); requireLogin();
$pdo=getDB(); $uid=(int)$_SESSION['user_id']; $pageTitle='My Profile';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid request.'); header('Location:profile.php'); exit; }
    $action=$_POST['action']??'';
    if($action==='update'){
        $name=sanitize($_POST['name']??'');
        if(strlen($name)<2){ setFlash('error','Name too short.'); header('Location:profile.php'); exit; }
        $pdo->prepare("UPDATE users SET name=? WHERE id=?")->execute([$name,$uid]);
        $_SESSION['user_name']=$name;
        setFlash('success','Profile updated.');
    } elseif($action==='password'){
        $cur=$_POST['current_password']??'';
        $new=$_POST['new_password']??'';
        $con=$_POST['confirm_password']??'';
        $u=$pdo->prepare("SELECT password FROM users WHERE id=?"); $u->execute([$uid]); $u=$u->fetch();
        if(!password_verify($cur,$u['password'])){ setFlash('error','Current password incorrect.'); }
        elseif($new!==$con){ setFlash('error','Passwords do not match.'); }
        elseif(strlen($new)<8||!preg_match('/[A-Z]/',$new)||!preg_match('/[0-9]/',$new)){ setFlash('error','Password needs 8+ chars, 1 uppercase, 1 number.'); }
        else{
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_BCRYPT,['cost'=>12]),$uid]);
            setFlash('success','Password changed successfully.');
        }
    }
    header('Location:profile.php'); exit;
}

$user=$pdo->prepare("SELECT * FROM users WHERE id=?"); $user->execute([$uid]); $user=$user->fetch();
$stats=[];
if($user['role']==='student'){
    $stats['attempts']=(int)$pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE student_id=$uid AND status IN ('submitted','graded')")->fetchColumn();
    $stats['certs']=(int)$pdo->query("SELECT COUNT(*) FROM certificates c JOIN exam_attempts ea ON ea.id=c.attempt_id WHERE ea.student_id=$uid")->fetchColumn();
    $stats['avg']=round((float)$pdo->query("SELECT AVG(percentage) FROM exam_attempts WHERE student_id=$uid AND status='graded'")->fetchColumn(),1);
} elseif($user['role']==='teacher'){
    $stats['exams']=(int)$pdo->query("SELECT COUNT(*) FROM exams WHERE created_by=$uid")->fetchColumn();
    $stats['published']=(int)$pdo->query("SELECT COUNT(*) FROM exams WHERE created_by=$uid AND status='published'")->fetchColumn();
}

include __DIR__.'/includes/layout.php';
?>

<!-- Profile Header -->
<div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;display:flex;align-items:center;gap:20px;margin-bottom:24px;flex-wrap:wrap" class="fade-in">
  <div class="avatar" style="width:70px;height:70px;font-size:1.5rem;font-family:'Syne',sans-serif"><?= h(getAvatarInitials($user['name'])) ?></div>
  <div style="flex:1">
    <h2 style="font-size:1.6rem;margin-bottom:3px"><?= h($user['name']) ?></h2>
    <div style="font-size:.85rem;color:var(--text3);margin-bottom:10px"><?= h($user['email']) ?></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <span class="badge badge--info"><?= ucfirst(h($user['role'])) ?></span>
      <span class="badge <?= $user['is_active']?'badge--success':'badge--danger' ?>"><?= $user['is_active']?'Active':'Inactive' ?></span>
      <span style="font-size:.78rem;color:var(--text3)">Joined <?= formatDate($user['created_at']) ?></span>
    </div>
  </div>
  <?php if(!empty($stats)): ?>
  <div style="display:flex;gap:20px;flex-wrap:wrap">
    <?php if($user['role']==='student'): ?>
      <div style="text-align:center"><div style="font-size:1.6rem;font-weight:700;color:var(--accent);font-family:'Syne',sans-serif"><?= $stats['attempts'] ?></div><div style="font-size:.72rem;color:var(--text3)">Attempts</div></div>
      <div style="text-align:center"><div style="font-size:1.6rem;font-weight:700;color:var(--accent);font-family:'Syne',sans-serif"><?= $stats['avg'] ?>%</div><div style="font-size:.72rem;color:var(--text3)">Avg Score</div></div>
      <div style="text-align:center"><div style="font-size:1.6rem;font-weight:700;color:var(--accent);font-family:'Syne',sans-serif"><?= $stats['certs'] ?></div><div style="font-size:.72rem;color:var(--text3)">Certificates</div></div>
    <?php elseif($user['role']==='teacher'): ?>
      <div style="text-align:center"><div style="font-size:1.6rem;font-weight:700;color:var(--accent);font-family:'Syne',sans-serif"><?= $stats['exams'] ?></div><div style="font-size:.72rem;color:var(--text3)">Exams</div></div>
      <div style="text-align:center"><div style="font-size:1.6rem;font-weight:700;color:var(--accent);font-family:'Syne',sans-serif"><?= $stats['published'] ?></div><div style="font-size:.72rem;color:var(--text3)">Published</div></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<div class="grid-2 fade-in">
  <!-- Update Profile -->
  <div class="card">
    <div class="card-header"><h3>Update Profile</h3></div>
    <div class="card-body">
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" value="<?= h($user['name']) ?>" required>
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" value="<?= h($user['email']) ?>" disabled style="opacity:.5;cursor:not-allowed">
          <div class="form-hint">Email cannot be changed. Contact admin.</div>
        </div>
        <div class="form-group">
          <label>Role</label>
          <input type="text" value="<?= ucfirst(h($user['role'])) ?>" disabled style="opacity:.5;cursor:not-allowed">
        </div>
        <button type="submit" class="btn btn--primary">Save Changes</button>
      </form>
    </div>
  </div>

  <!-- Change Password -->
  <div class="card">
    <div class="card-header"><h3>Change Password</h3></div>
    <div class="card-body">
      <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="password">
        <div class="form-group">
          <label>Current Password</label>
          <div class="input-icon" style="position:relative">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="cpw" name="current_password" required>
            <svg class="toggle-pw" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" onclick="tp('cpw')"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </div>
        </div>
        <div class="form-group">
          <label>New Password</label>
          <div class="input-icon" style="position:relative">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="npw" name="new_password" required minlength="8" oninput="chk(this.value)">
            <svg class="toggle-pw" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" onclick="tp('npw')"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </div>
          <div class="pw-strength-bar"><div class="pw-strength-fill" id="sf"></div></div>
          <div class="pw-strength-text" id="st">Min 8 chars, 1 uppercase, 1 number</div>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <div class="input-icon" style="position:relative">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="conpw" name="confirm_password" required>
            <svg class="toggle-pw" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" onclick="tp('conpw')"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </div>
          <div class="form-error" id="me" style="display:none">Passwords do not match</div>
        </div>
        <button type="submit" class="btn btn--primary">Change Password</button>
      </form>
    </div>
  </div>
</div>

<script>
function tp(id){ const i=document.getElementById(id); i.type=i.type==='password'?'text':'password'; }
function chk(pw){
  let s=0;if(pw.length>=8)s++;if(/[A-Z]/.test(pw))s++;if(/[0-9]/.test(pw))s++;if(/[^A-Za-z0-9]/.test(pw))s++;
  const c=['#ef4444','#f59e0b','#22c55e','#22c55e'],l=['Weak','Fair','Good','Strong'];
  document.getElementById('sf').style.cssText=`width:${s*25}%;background:${c[s-1]||'#333'}`;
  document.getElementById('st').style.color=c[s-1]||'var(--text3)';
  document.getElementById('st').textContent=pw.length?(l[s-1]||''):'Min 8 chars, 1 uppercase, 1 number';
}
document.getElementById('conpw').addEventListener('input',function(){ document.getElementById('me').style.display=this.value&&this.value!==document.getElementById('npw').value?'block':'none'; });
</script>

<?php include __DIR__.'/includes/layout_end.php'; ?>

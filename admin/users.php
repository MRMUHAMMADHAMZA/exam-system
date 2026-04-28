<?php
// admin/users.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin');
$pdo=getDB(); $pageTitle='Users';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid request.'); header('Location:users.php'); exit; }
    $action=$_POST['action']??''; $id=(int)($_POST['user_id']??0);
    if($action==='toggle'&&$id) { $pdo->prepare("UPDATE users SET is_active=1-is_active WHERE id=?")->execute([$id]); setFlash('success','User status updated.'); }
    elseif($action==='delete'&&$id) { $pdo->prepare("DELETE FROM users WHERE id=? AND role!='admin'")->execute([$id]); setFlash('success','User deleted.'); }
    elseif($action==='add'){
        $email=strtolower(sanitize($_POST['email']??''));
        $c=$pdo->prepare("SELECT id FROM users WHERE email=?"); $c->execute([$email]);
        if($c->fetch()){ setFlash('error','Email already registered.'); }
        else{
            $hash=password_hash($_POST['password']??'Exam@1234',PASSWORD_BCRYPT,['cost'=>12]);
            $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)")->execute([sanitize($_POST['name']),$email,$hash,$_POST['role']??'student']);
            setFlash('success','User added.');
        }
    }
    header('Location:users.php'); exit;
}

$role=sanitize($_GET['role']??'');
$users=getAllUsers($role);
include __DIR__.'/../includes/layout.php';
?>
<div class="section-header mb-20">
  <div style="display:flex;gap:6px;flex-wrap:wrap">
    <?php foreach([''=>'All','student'=>'Students','teacher'=>'Teachers','admin'=>'Admins'] as $r=>$l): ?>
      <a href="?role=<?= $r ?>" class="btn btn--sm <?= $role===$r?'btn--primary':'btn--outline' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
  <button class="btn btn--primary" onclick="document.getElementById('addModal').style.display='flex'">+ Add User</button>
</div>
<div class="card fade-in">
<div class="table-wrap"><table class="data-table">
  <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach($users as $u): ?>
  <tr>
    <td><div style="display:flex;align-items:center;gap:9px"><div class="avatar" style="width:28px;height:28px;font-size:.65rem"><?= h(getAvatarInitials($u['name'])) ?></div><div><div class="td-name"><?= h($u['name']) ?></div><div style="font-size:.72rem;color:var(--text3)"><?= h($u['email']) ?></div></div></div></td>
    <td><span class="badge badge--info"><?= h($u['role']) ?></span></td>
    <td><?= $u['is_active']?'<span class="badge badge--success">Active</span>':'<span class="badge badge--danger">Inactive</span>' ?></td>
    <td style="font-size:.78rem;color:var(--text3)"><?= formatDate($u['created_at']) ?></td>
    <td><div style="display:flex;gap:5px">
      <form method="POST" style="margin:0"><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><?= csrfField() ?><button class="btn btn--outline btn--sm"><?= $u['is_active']?'Deactivate':'Activate' ?></button></form>
      <?php if($u['role']!=='admin'): ?><form method="POST" style="margin:0"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><?= csrfField() ?><button class="btn btn--danger btn--sm" onclick="return confirm('Delete user?')">Del</button></form><?php endif; ?>
    </div></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>

<div id="addModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:200;align-items:center;justify-content:center;padding:20px">
  <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius-lg);width:100%;max-width:440px;padding:28px">
    <h3 style="margin-bottom:20px">Add User</h3>
    <form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="add">
      <div class="form-group"><label>Name</label><input type="text" name="name" required></div>
      <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
      <div class="form-group"><label>Role</label><select name="role"><option value="student">Student</option><option value="teacher">Teacher</option><option value="admin">Admin</option></select></div>
      <div class="form-group"><label>Password</label><input type="text" name="password" placeholder="Exam@1234"></div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn--primary btn--full">Add User</button>
        <button type="button" class="btn btn--outline" onclick="document.getElementById('addModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

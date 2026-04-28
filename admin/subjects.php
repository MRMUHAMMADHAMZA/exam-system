<?php
// admin/subjects.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin');
$pdo=getDB(); $pageTitle='Subjects';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid.'); header('Location:subjects.php'); exit; }
    $a=$_POST['action']??'';
    if($a==='add') $pdo->prepare("INSERT INTO subjects (name,code,created_by) VALUES (?,?,?)")->execute([sanitize($_POST['name']),sanitize($_POST['code']??''),(int)$_SESSION['user_id']]);
    elseif($a==='delete') $pdo->prepare("DELETE FROM subjects WHERE id=?")->execute([(int)$_POST['subject_id']]);
    setFlash('success','Saved.');
    header('Location:subjects.php'); exit;
}
$subjects=$pdo->query("SELECT s.*,u.name AS creator,(SELECT COUNT(*) FROM exams WHERE subject_id=s.id) AS exam_count FROM subjects s LEFT JOIN users u ON u.id=s.created_by ORDER BY s.name")->fetchAll();
include __DIR__.'/../includes/layout.php';
?>
<div class="section-header mb-20"><div></div>
<button class="btn btn--primary" onclick="document.getElementById('am').style.display='flex'">+ Add Subject</button></div>
<div class="card fade-in"><div class="table-wrap"><table class="data-table">
  <thead><tr><th>Name</th><th>Code</th><th>Exams</th><th>Created By</th><th>Action</th></tr></thead>
  <tbody>
  <?php foreach($subjects as $s): ?><tr>
    <td class="td-name"><?= h($s['name']) ?></td>
    <td><code><?= h($s['code']??'—') ?></code></td>
    <td><?= $s['exam_count'] ?></td>
    <td style="font-size:.82rem;color:var(--text2)"><?= h($s['creator']??'—') ?></td>
    <td><form method="POST" style="margin:0"><input type="hidden" name="action" value="delete"><input type="hidden" name="subject_id" value="<?= $s['id'] ?>"><?= csrfField() ?><button class="btn btn--danger btn--sm" onclick="return confirm('Delete?')">Delete</button></form></td>
  </tr><?php endforeach; ?>
  </tbody>
</table></div></div>
<div id="am" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:200;align-items:center;justify-content:center;padding:20px">
  <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius-lg);width:100%;max-width:380px;padding:28px">
    <h3 style="margin-bottom:18px">Add Subject</h3>
    <form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="add">
      <div class="form-group"><label>Subject Name</label><input type="text" name="name" required></div>
      <div class="form-group"><label>Code</label><input type="text" name="code" placeholder="e.g. MATH101"></div>
      <div style="display:flex;gap:10px;margin-top:8px"><button type="submit" class="btn btn--primary btn--full">Add</button><button type="button" class="btn btn--outline" onclick="document.getElementById('am').style.display='none'">Cancel</button></div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

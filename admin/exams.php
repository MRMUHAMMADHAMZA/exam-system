<?php
// admin/exams.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin');
$pdo=getDB(); $pageTitle='All Exams';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid.'); header('Location:exams.php'); exit; }
    $id=(int)($_POST['exam_id']??0); $a=$_POST['action']??'';
    if($a==='delete') $pdo->prepare("DELETE FROM exams WHERE id=?")->execute([$id]);
    elseif($a==='publish') $pdo->prepare("UPDATE exams SET status='published' WHERE id=?")->execute([$id]);
    elseif($a==='close') $pdo->prepare("UPDATE exams SET status='closed' WHERE id=?")->execute([$id]);
    setFlash('success','Done.'); header('Location:exams.php'); exit;
}
$exams=getAllExams();
include __DIR__.'/../includes/layout.php';
?>
<div class="section-header mb-20"><div></div><a href="<?= APP_URL ?>/teacher/create_exam.php" class="btn btn--primary">+ Create Exam</a></div>
<div class="card fade-in"><div class="table-wrap"><table class="data-table">
  <thead><tr><th>Title</th><th>Teacher</th><th>Subject</th><th>Questions</th><th>Attempts</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach($exams as $e): ?><tr>
    <td class="td-name"><?= h($e['title']) ?></td>
    <td style="font-size:.82rem;color:var(--text2)"><?= h($e['teacher_name']) ?></td>
    <td style="font-size:.82rem;color:var(--text2)"><?= h($e['subject_name']??'—') ?></td>
    <td><?= $e['q_count'] ?></td><td><?= $e['attempt_count'] ?></td>
    <td><?= statusBadge($e['status']) ?></td>
    <td><div style="display:flex;gap:5px;flex-wrap:wrap">
      <a href="<?= APP_URL ?>/teacher/view_results.php?exam_id=<?= $e['id'] ?>" class="btn btn--outline btn--sm">Results</a>
      <?php if($e['status']==='draft'): ?><form method="POST" style="margin:0"><input type="hidden" name="action" value="publish"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><?= csrfField() ?><button class="btn btn--success btn--sm">Publish</button></form>
      <?php elseif($e['status']==='published'): ?><form method="POST" style="margin:0"><input type="hidden" name="action" value="close"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><?= csrfField() ?><button class="btn btn--danger btn--sm">Close</button></form><?php endif; ?>
      <form method="POST" style="margin:0"><input type="hidden" name="action" value="delete"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><?= csrfField() ?><button class="btn btn--ghost btn--sm" onclick="return confirm('Delete?')" style="color:var(--danger)">Del</button></form>
    </div></td>
  </tr><?php endforeach; ?>
  </tbody>
</table></div></div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

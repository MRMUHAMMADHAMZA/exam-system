<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin','teacher');
$pageTitle='My Exams'; $uid=(int)$_SESSION['user_id']; $role=$_SESSION['user_role'];
$pdo=getDB();

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid request.'); }
    else{
        $id=(int)($_POST['exam_id']??0); $action=$_POST['action']??'';
        if($action==='delete') { $pdo->prepare("DELETE FROM exams WHERE id=".($role==='admin'?"?":"? AND created_by=$uid"))->execute([$id]); setFlash('success','Exam deleted.'); }
        elseif($action==='publish') { $pdo->prepare("UPDATE exams SET status='published' WHERE id=?")->execute([$id]); setFlash('success','Exam published.'); }
        elseif($action==='close') { $pdo->prepare("UPDATE exams SET status='closed' WHERE id=?")->execute([$id]); setFlash('success','Exam closed.'); }
    }
    header('Location:exams.php'); exit;
}

$exams=getAllExams($role==='teacher'?$uid:0);
include __DIR__.'/../includes/layout.php';
?>
<div class="section-header mb-20">
  <div></div>
  <a href="<?= APP_URL ?>/teacher/create_exam.php" class="btn btn--primary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Create Exam
  </a>
</div>
<div class="card fade-in">
<div class="table-wrap"><table class="data-table">
  <thead><tr><th>Title</th><th>Subject</th><th>Duration</th><th>Questions</th><th>Attempts</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php if(empty($exams)): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3)">No exams yet. Create your first one!</td></tr>
  <?php else: foreach($exams as $e): ?>
  <tr>
    <td><div class="td-name"><?= h($e['title']) ?></div><div style="font-size:.72rem;color:var(--text3)">by <?= h($e['teacher_name']) ?></div></td>
    <td style="font-size:.82rem;color:var(--text2)"><?= h($e['subject_name']??'—') ?></td>
    <td style="font-size:.82rem;color:var(--text3)"><?= $e['duration_min'] ?> min</td>
    <td style="font-size:.82rem"><?= $e['q_count'] ?></td>
    <td style="font-size:.82rem"><?= $e['attempt_count'] ?></td>
    <td><?= statusBadge($e['status']) ?></td>
    <td>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        <a href="<?= APP_URL ?>/teacher/view_results.php?exam_id=<?= $e['id'] ?>" class="btn btn--outline btn--sm">Results</a>
        <?php if($e['status']==='draft'): ?>
          <form method="POST" style="margin:0"><input type="hidden" name="action" value="publish"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><?= csrfField() ?><button class="btn btn--success btn--sm">Publish</button></form>
        <?php elseif($e['status']==='published'): ?>
          <form method="POST" style="margin:0"><input type="hidden" name="action" value="close"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><?= csrfField() ?><button class="btn btn--danger btn--sm">Close</button></form>
        <?php endif; ?>
        <form method="POST" style="margin:0"><input type="hidden" name="action" value="delete"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><?= csrfField() ?><button class="btn btn--ghost btn--sm" onclick="return confirm('Delete exam?')" style="color:var(--danger)">Del</button></form>
      </div>
    </td>
  </tr>
  <?php endforeach; endif; ?>
  </tbody>
</table></div></div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

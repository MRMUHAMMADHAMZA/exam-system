<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin','teacher');
$pdo=getDB(); $examId=(int)($_GET['exam_id']??0);
$exam=getExam($examId); if(!$exam){ setFlash('error','Exam not found.'); header('Location:exams.php'); exit; }
$pageTitle='Results — '.h($exam['title']);
$results=$pdo->prepare("SELECT ea.*,u.name AS student_name,u.email FROM exam_attempts ea JOIN users u ON u.id=ea.student_id WHERE ea.exam_id=? AND ea.status IN ('submitted','graded') ORDER BY ea.percentage DESC");
$results->execute([$examId]); $results=$results->fetchAll();
$avg=count($results)?round(array_sum(array_column($results,'percentage'))/count($results),1):0;
include __DIR__.'/../includes/layout.php';
?>
<div class="section-header mb-20">
  <div style="font-size:.85rem;color:var(--text3)"><?= count($results) ?> submissions · Avg: <strong style="color:var(--accent)"><?= $avg ?>%</strong></div>
  <a href="exams.php" class="btn btn--outline btn--sm">← Back</a>
</div>
<div class="card fade-in"><div class="table-wrap"><table class="data-table">
  <thead><tr><th>#</th><th>Student</th><th>Score</th><th>%</th><th>Grade</th><th>Time</th><th>Status</th><th>View</th></tr></thead>
  <tbody>
  <?php foreach($results as $i=>$r):
    $passed=$r['percentage']>=$exam['pass_marks']/$exam['total_marks']*100;
    list($g,$gc)=gradeLabel((float)$r['percentage']);
  ?>
  <tr>
    <td style="color:var(--text3)"><?= $i+1 ?></td>
    <td><div class="td-name"><?= h($r['student_name']) ?></div><div style="font-size:.72rem;color:var(--text3)"><?= h($r['email']) ?></div></td>
    <td style="font-weight:600"><?= $r['score'] ?>/<?= $exam['total_marks'] ?></td>
    <td style="font-weight:700;color:<?= $passed?'var(--success)':'var(--danger)' ?>"><?= round($r['percentage'],1) ?>%</td>
    <td><span class="badge <?= $gc ?>"><?= $g ?></span></td>
    <td style="font-size:.78rem;color:var(--text3)"><?= $r['time_taken']?formatTime((int)$r['time_taken']):'—' ?></td>
    <td><?= statusBadge($r['status']) ?></td>
    <td><a href="<?= APP_URL ?>/teacher/attempt_detail.php?id=<?= $r['id'] ?>" class="btn btn--outline btn--sm">Detail</a></td>
  </tr>
  <?php endforeach; ?>
  <?php if(empty($results)): ?><tr><td colspan="8" style="text-align:center;padding:36px;color:var(--text3)">No submissions yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

<?php
// student/results.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('student');
$uid=(int)$_SESSION['user_id']; $pdo=getDB(); $pageTitle='My Results';
$results=$pdo->prepare("SELECT ea.*,e.title AS exam_title,e.total_marks,e.pass_marks,s.name AS subject_name FROM exam_attempts ea JOIN exams e ON e.id=ea.exam_id LEFT JOIN subjects s ON s.id=e.subject_id WHERE ea.student_id=? AND ea.status IN ('submitted','graded') ORDER BY ea.submitted_at DESC");
$results->execute([$uid]); $results=$results->fetchAll();
include __DIR__.'/../includes/layout.php';
?>
<div class="card fade-in">
<div class="table-wrap"><table class="data-table">
  <thead><tr><th>Exam</th><th>Subject</th><th>Score</th><th>%</th><th>Grade</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
  <tbody>
  <?php if(empty($results)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text3)">No results yet.</td></tr>
  <?php else: foreach($results as $r):
    $passed=$r['percentage']>=$r['pass_marks']/$r['total_marks']*100;
    list($g,$gc)=gradeLabel((float)$r['percentage']);
  ?>
  <tr>
    <td class="td-name"><?= h($r['exam_title']) ?></td>
    <td style="font-size:.82rem;color:var(--text2)"><?= h($r['subject_name']??'—') ?></td>
    <td style="font-weight:600;color:var(--accent)"><?= $r['score'] ?>/<?= $r['total_marks'] ?></td>
    <td style="font-weight:600;color:<?= $passed?'var(--success)':'var(--danger)' ?>"><?= round($r['percentage'],1) ?>%</td>
    <td><span class="badge <?= $gc ?>"><?= $g ?></span></td>
    <td><?= statusBadge($r['status']) ?></td>
    <td style="font-size:.78rem;color:var(--text3)"><?= $r['submitted_at']?formatDate($r['submitted_at']):'—' ?></td>
    <td><a href="<?= APP_URL ?>/student/result.php?attempt_id=<?= $r['id'] ?>" class="btn btn--outline btn--sm">View</a></td>
  </tr>
  <?php endforeach; endif; ?>
  </tbody>
</table></div></div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

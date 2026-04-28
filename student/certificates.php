<?php
// student/certificates.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('student');
$uid=(int)$_SESSION['user_id']; $pdo=getDB(); $pageTitle='My Certificates';
$certs=$pdo->prepare("SELECT c.*,ea.score,ea.percentage,ea.submitted_at,e.title AS exam_title,e.total_marks,s.name AS subject_name FROM certificates c JOIN exam_attempts ea ON ea.id=c.attempt_id JOIN exams e ON e.id=ea.exam_id LEFT JOIN subjects s ON s.id=e.subject_id WHERE ea.student_id=? ORDER BY c.issued_at DESC");
$certs->execute([$uid]); $certs=$certs->fetchAll();
include __DIR__.'/../includes/layout.php';
?>
<div class="grid-3 fade-in">
<?php if(empty($certs)): ?><div class="empty-state" style="grid-column:1/-1"><p>No certificates yet. Pass an exam to earn one!</p></div>
<?php else: foreach($certs as $c): list($g,$gc)=gradeLabel((float)$c['percentage']); ?>
<div class="card">
  <div class="card-body" style="text-align:center">
    <div style="font-size:2.4rem;margin-bottom:10px">🏆</div>
    <div style="font-size:1rem;font-weight:600;color:var(--text);margin-bottom:4px"><?= h($c['exam_title']) ?></div>
    <div style="font-size:.8rem;color:var(--text3);margin-bottom:12px"><?= h($c['subject_name']??'—') ?></div>
    <div style="display:flex;justify-content:center;gap:8px;margin-bottom:12px">
      <span class="badge badge--success"><?= round($c['percentage'],1) ?>%</span>
      <span class="badge <?= $gc ?>"><?= $g ?></span>
    </div>
    <div style="font-family:'JetBrains Mono',monospace;font-size:.72rem;color:var(--text3);margin-bottom:12px"><?= h($c['cert_number']) ?></div>
    <div style="font-size:.75rem;color:var(--text3);margin-bottom:14px">Issued <?= formatDate($c['issued_at']) ?></div>
    <a href="<?= APP_URL ?>/student/result.php?attempt_id=<?= $c['attempt_id'] ?>" class="btn btn--outline btn--full btn--sm">View Certificate</a>
  </div>
</div>
<?php endforeach; endif; ?>
</div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

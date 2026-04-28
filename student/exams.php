<?php
// student/exams.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('student');
$uid=(int)$_SESSION['user_id']; $pageTitle='My Exams';
$exams=getStudentExams($uid);
include __DIR__.'/../includes/layout.php';
?>
<div class="grid-3 fade-in">
<?php foreach($exams as $e):
  $canTake=$e['my_attempts']<$e['attempts_allowed']&&$e['attempt_status']!=='in_progress';
  $inProg=$e['attempt_status']==='in_progress';
  list($g,$gc)=$e['last_pct']!==null?gradeLabel((float)$e['last_pct']):['',''];
?>
<div class="exam-card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px">
    <div class="exam-title"><?= h($e['title']) ?></div>
    <?php if($g): echo "<span class=\"badge $gc\">$g</span>"; endif; ?>
  </div>
  <div class="exam-meta">
    <span><?= $e['duration_min'] ?> min</span>
    <span><?= $e['q_count'] ?> questions</span>
    <span><?= h($e['subject_name']??'—') ?></span>
    <span><?= h($e['teacher_name']??'—') ?></span>
  </div>
  <div style="display:flex;justify-content:space-between;font-size:.78rem;color:var(--text3);margin-bottom:12px">
    <span>Pass: <?= $e['pass_marks'] ?>/<?= $e['total_marks'] ?></span>
    <span><?= $e['my_attempts'] ?>/<?= $e['attempts_allowed'] ?> attempts</span>
  </div>
  <?php if($e['last_pct']!==null): ?>
    <div style="margin-bottom:10px"><div class="progress"><div class="progress-fill" style="width:<?= round($e['last_pct']) ?>%"></div></div><div style="font-size:.72rem;color:var(--text3);margin-top:3px"><?= round($e['last_pct'],1) ?>% scored</div></div>
  <?php endif; ?>
  <?php if($inProg): ?><a href="<?= APP_URL ?>/student/take_exam.php?exam_id=<?= $e['id'] ?>" class="btn btn--warning btn--full btn--sm">Resume →</a>
  <?php elseif($canTake): ?><a href="<?= APP_URL ?>/student/take_exam.php?exam_id=<?= $e['id'] ?>" class="btn btn--primary btn--full btn--sm">Start Exam →</a>
  <?php else: ?><button class="btn btn--outline btn--full btn--sm" disabled>Max attempts reached</button><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if(empty($exams)): ?><div class="empty-state" style="grid-column:1/-1"><p>No exams enrolled yet. Ask your teacher to enroll you.</p></div><?php endif; ?>
</div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

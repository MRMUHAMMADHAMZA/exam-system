<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('student');
$uid=(int)$_SESSION['user_id'];
$attemptId=(int)($_GET['attempt_id']??0);
$attempt=getAttemptDetails($attemptId);
if(!$attempt||$attempt['student_id']!=(string)$uid){ setFlash('error','Result not found.'); header('Location:'.APP_URL.'/dashboard.php'); exit; }
$cert=getCertificate($attemptId);
$passed=$attempt['percentage']>=$attempt['pass_marks']/$attempt['total_marks']*100;
list($grade,$gradeCls)=gradeLabel((float)$attempt['percentage']);
$pageTitle='Exam Result';
include __DIR__.'/../includes/layout.php';
?>
<div class="exam-layout">
<div class="result-hero fade-in">
  <div style="font-size:.9rem;color:var(--text3);margin-bottom:8px"><?= h($attempt['exam_title']) ?></div>
  <div class="result-score <?= $passed?'pass':'fail' ?>"><?= round($attempt['percentage'],1) ?>%</div>
  <div style="margin:12px 0">
    <span class="badge <?= $gradeCls ?>" style="font-size:.9rem;padding:5px 14px"><?= $grade ?></span>
    <span class="badge <?= $passed?'badge--success':'badge--danger' ?>" style="font-size:.9rem;padding:5px 14px;margin-left:8px"><?= $passed?'PASSED':'FAILED' ?></span>
  </div>
  <div style="display:flex;justify-content:center;gap:24px;margin-top:16px;flex-wrap:wrap">
    <div><div style="font-size:1.4rem;font-weight:700;color:var(--text);font-family:'Syne',sans-serif"><?= $attempt['score'] ?>/<?= $attempt['total_marks'] ?></div><div style="font-size:.75rem;color:var(--text3)">Score</div></div>
    <div><div style="font-size:1.4rem;font-weight:700;color:var(--text);font-family:'Syne',sans-serif"><?= $attempt['pass_marks'] ?></div><div style="font-size:.75rem;color:var(--text3)">Pass Mark</div></div>
    <div><div style="font-size:1.4rem;font-weight:700;color:var(--text);font-family:'Syne',sans-serif"><?= $attempt['time_taken']?formatTime((int)$attempt['time_taken']):'—' ?></div><div style="font-size:.75rem;color:var(--text3)">Time Taken</div></div>
    <div><div style="font-size:1.4rem;font-weight:700;color:var(--text);font-family:'Syne',sans-serif"><?= $attempt['submitted_at']?formatDate($attempt['submitted_at']):'—' ?></div><div style="font-size:.75rem;color:var(--text3)">Submitted</div></div>
  </div>
</div>

<?php if($cert): ?>
<div class="certificate-box fade-in" style="margin-bottom:24px">
  <div style="font-size:1.8rem;margin-bottom:8px">🏆</div>
  <div class="cert-title">Certificate of Achievement</div>
  <div class="cert-subtitle">This is to certify that</div>
  <div class="cert-name"><?= h($_SESSION['user_name']) ?></div>
  <p style="color:var(--text2);margin-bottom:8px">has successfully completed</p>
  <p style="font-size:1.1rem;font-weight:600;color:var(--text)"><?= h($attempt['exam_title']) ?></p>
  <p style="color:var(--text3);font-size:.85rem;margin-top:6px">with a score of <strong style="color:var(--accent)"><?= round($attempt['percentage'],1) ?>%</strong> · Grade <strong><?= $grade ?></strong></p>
  <p style="color:var(--text3);font-size:.85rem">Issued on <?= formatDate($cert['issued_at']) ?></p>
  <div class="cert-number">Certificate No: <?= h($cert['cert_number']) ?></div>
</div>
<?php endif; ?>

<?php if($attempt['status']==='submitted'): ?>
<div class="alert alert--info"><span class="alert__icon">ℹ</span><span>Your essay answers are pending review by the teacher. Final result will be updated after grading.</span></div>
<?php endif; ?>

<!-- Answer Review -->
<?php $auto=array_filter($attempt['answers'],fn($a)=>in_array(getDB()->query("SELECT type FROM questions WHERE id=".$a['question_id'])->fetchColumn(),['mcq','true_false'])); ?>
<?php if(!empty($attempt['answers'])): ?>
<div class="card fade-in">
  <div class="card-header"><h3>Answer Review</h3></div>
  <div class="card-body" style="padding:0">
  <?php foreach($attempt['answers'] as $i=>$ans):
    $pdo=getDB();
    $q=$pdo->prepare("SELECT * FROM questions WHERE id=?"); $q->execute([$ans['question_id']]); $q=$q->fetch();
    $opts=$pdo->prepare("SELECT * FROM question_options WHERE question_id=? ORDER BY order_no"); $opts->execute([$ans['question_id']]); $opts=$opts->fetchAll();
    $correctOpt=array_filter($opts,fn($o)=>$o['is_correct']);
    $correctOpt=reset($correctOpt);
  ?>
  <div style="padding:18px 20px;border-bottom:1px solid var(--border)">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px">
      <div style="display:flex;align-items:center;gap:8px">
        <span style="font-size:.78rem;font-weight:600;color:var(--accent)">Q<?= $i+1 ?></span>
        <span class="qtype qtype-<?= $q['type'] ?>"><?= str_replace('_',' ',$q['type']) ?></span>
      </div>
      <div style="display:flex;align-items:center;gap:6px">
        <?php if($q['type']!=='essay'): ?>
          <span style="font-size:.8rem;color:<?= $ans['is_correct']?'var(--success)':'var(--danger)' ?>;font-weight:600"><?= $ans['is_correct']?'✓ Correct':'✗ Wrong' ?></span>
        <?php endif; ?>
        <span style="font-size:.75rem;color:var(--text3)"><?= $ans['marks_awarded']!==null?$ans['marks_awarded'].'/'.$q['marks'].' marks':'Pending' ?></span>
      </div>
    </div>
    <div style="font-size:.88rem;color:var(--text);margin-bottom:10px"><?= h($q['question']) ?></div>
    <?php if($q['type']==='essay'): ?>
      <div style="background:var(--bg3);border-radius:var(--radius);padding:12px;font-size:.85rem;color:var(--text2)"><?= $ans['essay_answer']?h($ans['essay_answer']):'<em style="color:var(--text3)">No answer provided</em>' ?></div>
    <?php else: ?>
      <?php foreach($opts as $opt): $isSel=$opt['id']==(int)$ans['selected_option']; $isCor=$opt['is_correct']; ?>
        <div class="option-label <?= $isCor?'correct':($isSel&&!$isCor?'wrong':'') ?>" style="cursor:default">
          <?= $isCor?'✓':($isSel&&!$isCor?'✗':'○') ?> <?= h($opt['option_text']) ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap">
  <a href="<?= APP_URL ?>/student/exams.php" class="btn btn--outline">← Back to Exams</a>
  <a href="<?= APP_URL ?>/student/leaderboard.php" class="btn btn--ghost">Leaderboard</a>
</div>
</div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

<?php
// teacher/attempt_detail.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin','teacher');
$id=(int)($_GET['id']??0);
$att=getAttemptDetails($id); if(!$att){ setFlash('error','Not found.'); header('Location:exams.php'); exit; }
$passed=$att['percentage']>=$att['pass_marks']/$att['total_marks']*100;
list($g,$gc)=gradeLabel((float)$att['percentage']);
$pageTitle='Attempt — '.h($att['student_name']);
include __DIR__.'/../includes/layout.php';
?>
<div class="card mb-24 fade-in">
  <div class="card-body">
    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:center">
      <div class="avatar avatar-lg"><?= h(getAvatarInitials($att['student_name'])) ?></div>
      <div>
        <div style="font-size:1.3rem;font-weight:600;color:var(--text)"><?= h($att['student_name']) ?></div>
        <div style="font-size:.85rem;color:var(--text3)"><?= h($att['exam_title']) ?></div>
      </div>
      <div style="margin-left:auto;text-align:right">
        <div style="font-size:2rem;font-weight:700;color:<?= $passed?'var(--success)':'var(--danger)' ?>;font-family:'Syne',sans-serif"><?= round($att['percentage'],1) ?>%</div>
        <span class="badge <?= $gc ?>"><?= $g ?></span>
        <span class="badge <?= $passed?'badge--success':'badge--danger' ?>" style="margin-left:4px"><?= $passed?'Pass':'Fail' ?></span>
      </div>
    </div>
    <div style="display:flex;gap:20px;margin-top:16px;flex-wrap:wrap">
      <div><div style="font-size:.72rem;color:var(--text3)">Score</div><div style="font-weight:600;color:var(--text)"><?= $att['score'] ?>/<?= $att['total_marks'] ?></div></div>
      <div><div style="font-size:.72rem;color:var(--text3)">Time</div><div style="font-weight:600;color:var(--text)"><?= $att['time_taken']?formatTime((int)$att['time_taken']):'—' ?></div></div>
      <div><div style="font-size:.72rem;color:var(--text3)">Submitted</div><div style="font-weight:600;color:var(--text)"><?= $att['submitted_at']?formatDateTime($att['submitted_at']):'—' ?></div></div>
    </div>
  </div>
</div>
<?php $pdo=getDB(); foreach($att['answers'] as $i=>$ans):
  $q=$pdo->prepare("SELECT * FROM questions WHERE id=?"); $q->execute([$ans['question_id']]); $q=$q->fetch();
  $opts=$pdo->prepare("SELECT * FROM question_options WHERE question_id=? ORDER BY order_no"); $opts->execute([$ans['question_id']]); $opts=$opts->fetchAll();
?>
<div class="card mb-12 fade-in">
  <div class="card-body">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px">
      <div style="display:flex;align-items:center;gap:8px"><span style="font-size:.78rem;font-weight:600;color:var(--accent)">Q<?= $i+1 ?></span><span class="qtype qtype-<?= $q['type'] ?>"><?= str_replace('_',' ',$q['type']) ?></span></div>
      <span style="font-size:.78rem;color:var(--text3)"><?= $ans['marks_awarded']!==null?$ans['marks_awarded'].'/'.$q['marks'].' marks':'Not graded' ?></span>
    </div>
    <div style="font-size:.9rem;font-weight:500;color:var(--text);margin-bottom:10px"><?= h($q['question']) ?></div>
    <?php if($q['type']==='essay'): ?>
      <div style="background:var(--bg3);border-radius:var(--radius);padding:12px;font-size:.85rem;color:var(--text2);line-height:1.6"><?= $ans['essay_answer']?h($ans['essay_answer']):'<em style="color:var(--text3)">No answer</em>' ?></div>
    <?php else: foreach($opts as $opt): $isSel=$opt['id']==(int)$ans['selected_option']; $isCor=$opt['is_correct']; ?>
      <div class="option-label <?= $isCor?'correct':($isSel&&!$isCor?'wrong':'') ?>" style="cursor:default"><?= $isCor?'✓':($isSel&&!$isCor?'✗':'○') ?> <?= h($opt['option_text']) ?></div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php endforeach; ?>
<a href="javascript:history.back()" class="btn btn--outline" style="margin-top:8px">← Back</a>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('student');
$uid=(int)$_SESSION['user_id'];
$examId=(int)($_GET['exam_id']??0);
$exam=getExam($examId);
if(!$exam||$exam['status']!=='published'){ setFlash('error','Exam not available.'); header('Location:'.APP_URL.'/student/exams.php'); exit; }

// Check enrollment
$pdo=getDB();
$enr=$pdo->prepare("SELECT id FROM enrollments WHERE exam_id=? AND student_id=?"); $enr->execute([$examId,$uid]);
if(!$enr->fetch()){ setFlash('error','You are not enrolled in this exam.'); header('Location:'.APP_URL.'/dashboard.php'); exit; }

// Handle submission
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid request.'); header('Location:'.APP_URL.'/dashboard.php'); exit; }
    $attemptId=(int)($_POST['attempt_id']??0);
    // Verify attempt belongs to student
    $va=$pdo->prepare("SELECT id FROM exam_attempts WHERE id=? AND student_id=? AND status='in_progress'"); $va->execute([$attemptId,$uid]);
    if(!$va->fetch()){ setFlash('error','Invalid attempt.'); header('Location:'.APP_URL.'/dashboard.php'); exit; }
    $answers=$_POST['answers']??[];
    $result=submitAttempt($attemptId,$answers);
    if($result['success']){ header('Location:'.APP_URL.'/student/result.php?attempt_id='.$result['attempt_id']); exit; }
    setFlash('error','Submission failed.'); header('Location:'.APP_URL.'/dashboard.php'); exit;
}

$attemptId=startAttempt($examId,$uid);
if(!$attemptId){ setFlash('error','You have reached the maximum attempts for this exam.'); header('Location:'.APP_URL.'/dashboard.php'); exit; }

// Get attempt start time for timer
$at=$pdo->prepare("SELECT started_at FROM exam_attempts WHERE id=?"); $at->execute([$attemptId]);
$startedAt=$at->fetchColumn();
$elapsed=(int)(time()-strtotime($startedAt));
$remaining=max(0,$exam['duration_min']*60-$elapsed);

if($remaining<=0){
    // Auto-expire
    $pdo->prepare("UPDATE exam_attempts SET status='expired',submitted_at=NOW() WHERE id=?")->execute([$attemptId]);
    setFlash('warning','Time expired. Exam auto-submitted.');
    header('Location:'.APP_URL.'/student/result.php?attempt_id='.$attemptId); exit;
}

$questions=getExamQuestions($examId,(bool)$exam['shuffle_questions']);
$pageTitle=h($exam['title']);
include __DIR__.'/../includes/layout.php';
?>
<div class="sticky-bar">
  <div style="font-size:.9rem;font-weight:500;color:var(--text)"><?= h($exam['title']) ?></div>
  <div style="display:flex;align-items:center;gap:16px">
    <div style="font-size:.82rem;color:var(--text3)"><?= count($questions) ?> questions · <?= $exam['total_marks'] ?> marks</div>
    <div class="exam-timer" id="timer">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
      <span id="timerDisplay"><?= gmdate('H:i:s',$remaining) ?></span>
    </div>
  </div>
</div>

<form method="POST" id="examForm" class="exam-layout">
  <?= csrfField() ?>
  <input type="hidden" name="attempt_id" value="<?= $attemptId ?>">

  <?php foreach($questions as $idx=>$q): ?>
  <div class="question-card fade-in" id="qcard<?= $q['id'] ?>">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px">
      <div style="display:flex;align-items:center;gap:8px">
        <span style="font-size:.78rem;font-weight:600;color:var(--accent)">Q<?= $idx+1 ?></span>
        <span class="qtype qtype-<?= $q['type'] ?>"><?= str_replace('_',' ',$q['type']) ?></span>
      </div>
      <span style="font-size:.78rem;color:var(--text3)"><?= $q['marks'] ?> mark<?= $q['marks']>1?'s':'' ?></span>
    </div>
    <div class="q-text"><?= h($q['question']) ?></div>

    <?php if($q['type']==='mcq'||$q['type']==='true_false'): ?>
      <?php foreach($q['options'] as $opt): ?>
        <label class="option-label" id="opt<?= $opt['id'] ?>">
          <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $opt['id'] ?>" onchange="markAnswered(<?= $q['id'] ?>)" style="flex-shrink:0">
          <?= h($opt['option_text']) ?>
        </label>
      <?php endforeach; ?>
    <?php else: ?>
      <textarea name="answers[<?= $q['id'] ?>]" rows="5" placeholder="Write your answer here..." style="width:100%;background:var(--bg3);border:1px solid var(--border2);color:var(--text);border-radius:var(--radius);padding:12px;font-family:inherit;font-size:.9rem;resize:vertical" oninput="markAnswered(<?= $q['id'] ?>)"></textarea>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;margin-top:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
    <div>
      <div style="font-size:.85rem;color:var(--text2)">Answered: <strong id="answeredCount" style="color:var(--accent)">0</strong> / <?= count($questions) ?></div>
      <div style="font-size:.75rem;color:var(--text3);margin-top:2px">Make sure to answer all questions before submitting.</div>
    </div>
    <button type="button" class="btn btn--primary btn--lg" onclick="confirmSubmit()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" width="15" height="15"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      Submit Exam
    </button>
  </div>
</form>

<script>
let remaining=<?= $remaining ?>;
let answered=new Set();
const totalQ=<?= count($questions) ?>;

function tick(){
  if(remaining<=0){ document.getElementById('examForm').submit(); return; }
  remaining--;
  const h=Math.floor(remaining/3600), m=Math.floor((remaining%3600)/60), s=remaining%60;
  document.getElementById('timerDisplay').textContent=(h>0?String(h).padStart(2,'0')+':':'')+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
  const timer=document.getElementById('timer');
  if(remaining<=60){ timer.className='exam-timer danger'; }
  else if(remaining<=300){ timer.className='exam-timer warning'; }
}
setInterval(tick,1000);

function markAnswered(qid){
  answered.add(qid);
  document.getElementById('answeredCount').textContent=answered.size;
}

function confirmSubmit(){
  const unanswered=totalQ-answered.size;
  const msg=unanswered>0?`You have ${unanswered} unanswered question(s). Submit anyway?`:'Submit exam? You cannot change your answers after submission.';
  if(confirm(msg)) document.getElementById('examForm').submit();
}

// Warn on page leave
window.addEventListener('beforeunload',function(e){ e.preventDefault(); e.returnValue=''; });
</script>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

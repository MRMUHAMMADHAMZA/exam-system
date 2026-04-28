<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin','teacher');
$pageTitle='Create Exam'; $pdo=getDB(); $uid=(int)$_SESSION['user_id'];
$error=''; $subjects=getSubjects(); $students=getAllStudents();

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ $error='Invalid request.'; }
    else{
        $pdo->beginTransaction();
        try{
            $pdo->prepare("INSERT INTO exams (title,description,subject_id,created_by,duration_min,total_marks,pass_marks,attempts_allowed,shuffle_questions,show_result,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([sanitize($_POST['title']),sanitize($_POST['description']??''),$_POST['subject_id']?:null,$uid,(int)$_POST['duration_min'],(int)$_POST['total_marks'],(int)$_POST['pass_marks'],(int)$_POST['attempts_allowed'],isset($_POST['shuffle'])?1:0,$_POST['show_result'],$_POST['status']]);
            $examId=(int)$pdo->lastInsertId();
            // Save questions
            $qtypes=$_POST['q_type']??[];
            $qtexts=$_POST['q_text']??[];
            $qmarks=$_POST['q_marks']??[];
            foreach($qtexts as $i=>$qt){
                if(!trim($qt)) continue;
                $pdo->prepare("INSERT INTO questions (exam_id,type,question,marks,order_no) VALUES (?,?,?,?,?)")
                    ->execute([$examId,$qtypes[$i]??'mcq',sanitize($qt),(int)($qmarks[$i]??1),$i+1]);
                $qid=(int)$pdo->lastInsertId();
                // Options
                $opts=$_POST['opts'][$i]??[];
                $correct=(int)($_POST['correct'][$i]??-1);
                foreach($opts as $j=>$opt){
                    if(!trim($opt)) continue;
                    $pdo->prepare("INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES (?,?,?,?)")
                        ->execute([$qid,sanitize($opt),$j===$correct?1:0,$j+1]);
                }
            }
            // Enroll students
            if(!empty($_POST['students'])) enrollStudents($examId,$_POST['students']);
            $pdo->commit();
            setFlash('success','Exam created successfully!');
            header('Location:'.APP_URL.'/'.$_SESSION['user_role'].'/exams.php'); exit;
        }catch(Exception $e){ $pdo->rollBack(); $error='Failed: '.$e->getMessage(); }
    }
}
include __DIR__.'/../includes/layout.php';
?>
<?php if($error): ?><div class="alert alert--error"><span class="alert__icon">✕</span><span><?= h($error) ?></span></div><?php endif; ?>
<form method="POST" id="examForm">
<?= csrfField() ?>
<div class="grid-2 mb-24">
<div>
<div class="card mb-16 fade-in">
  <div class="card-header"><h3>Exam Details</h3></div>
  <div class="card-body">
    <div class="form-group"><label>Exam Title *</label><input type="text" name="title" placeholder="e.g. Midterm Mathematics" required></div>
    <div class="form-group"><label>Description</label><textarea name="description" placeholder="Optional description..." rows="3"></textarea></div>
    <div class="form-row">
      <div class="form-group"><label>Subject</label>
        <select name="subject_id"><option value="">— Select —</option><?php foreach($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= h($s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Status</label>
        <select name="status"><option value="draft">Draft</option><option value="published">Published</option></select></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Duration (min)</label><input type="number" name="duration_min" value="30" min="1" required></div>
      <div class="form-group"><label>Attempts Allowed</label><input type="number" name="attempts_allowed" value="1" min="1" max="10"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Total Marks</label><input type="number" name="total_marks" value="100" min="1" id="totalMarks"></div>
      <div class="form-group"><label>Pass Marks</label><input type="number" name="pass_marks" value="40" min="1"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Show Result</label>
        <select name="show_result"><option value="immediately">Immediately</option><option value="after_end">After exam ends</option><option value="manual">Manual</option></select></div>
      <div class="form-group" style="justify-content:flex-end;display:flex;flex-direction:column">
        <div class="checkbox-group"><input type="checkbox" name="shuffle" id="shuffle"><label for="shuffle">Shuffle questions</label></div></div>
    </div>
  </div>
</div>
<div class="card fade-in">
  <div class="card-header"><h3>Enroll Students</h3></div>
  <div class="card-body" style="max-height:220px;overflow-y:auto">
    <?php foreach($students as $s): ?>
    <div class="checkbox-group" style="margin-bottom:8px">
      <input type="checkbox" name="students[]" value="<?= $s['id'] ?>" id="st<?= $s['id'] ?>">
      <label for="st<?= $s['id'] ?>"><?= h($s['name']) ?> <span style="color:var(--text3)">(<?= h($s['email']) ?>)</span></label>
    </div>
    <?php endforeach; ?>
    <?php if(empty($students)): ?><p style="font-size:.83rem;color:var(--text3)">No students registered yet.</p><?php endif; ?>
  </div>
</div>
</div>

<div>
<div class="card fade-in">
  <div class="card-header"><h3>Questions <span id="qCount" style="color:var(--text3);font-weight:400;font-size:.85rem">(0)</span></h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button type="button" class="btn btn--sm btn--outline" onclick="addQ('mcq')">+ MCQ</button>
      <button type="button" class="btn btn--sm btn--outline" onclick="addQ('true_false')">+ T/F</button>
      <button type="button" class="btn btn--sm btn--outline" onclick="addQ('essay')">+ Essay</button>
    </div>
  </div>
  <div class="card-body">
    <div id="qList"><div class="empty-state"><p>Click a button above to add questions.</p></div></div>
  </div>
</div>
</div>
</div>

<div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap">
  <a href="<?= APP_URL ?>/<?= $_SESSION['user_role'] ?>/exams.php" class="btn btn--outline">Cancel</a>
  <button type="submit" class="btn btn--primary btn--lg">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" width="15" height="15"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
    Save Exam
  </button>
</div>
</form>

<script>
let qIdx=0;
function addQ(type){
  const empty=document.querySelector('#qList .empty-state');
  if(empty) empty.remove();
  const i=qIdx++;
  const typeLabel={'mcq':'Multiple Choice','true_false':'True / False','essay':'Essay'}[type];
  const typeClass={'mcq':'qtype-mcq','true_false':'qtype-true_false','essay':'qtype-essay'}[type];
  let opts='';
  if(type==='mcq'){
    for(let o=0;o<4;o++) opts+=`<div class="option-row"><input type="radio" name="correct[${i}]" value="${o}"><input type="text" name="opts[${i}][]" placeholder="Option ${o+1}"></div>`;
  } else if(type==='true_false'){
    opts=`<div class="option-row"><input type="radio" name="correct[${i}]" value="0" checked><input type="text" name="opts[${i}][]" value="True" readonly></div>
    <div class="option-row"><input type="radio" name="correct[${i}]" value="1"><input type="text" name="opts[${i}][]" value="False" readonly></div>`;
  } else {
    opts=`<div style="font-size:.8rem;color:var(--text3);padding:8px 0">Students will write a free-text answer. You will grade this manually.</div>`;
  }
  const block=document.createElement('div');
  block.className='question-block';
  block.id='qb'+i;
  block.innerHTML=`<input type="hidden" name="q_type[]" value="${type}">
    <div class="q-header">
      <span class="q-num">Q${i+1} <span class="qtype ${typeClass}">${typeLabel}</span></span>
      <button type="button" class="btn btn--danger btn--sm" onclick="removeQ(${i})">Remove</button>
    </div>
    <div class="form-group"><label>Question Text *</label><textarea name="q_text[]" rows="2" placeholder="Enter question..." required></textarea></div>
    <div class="form-group" style="max-width:120px"><label>Marks</label><input type="number" name="q_marks[]" value="1" min="1"></div>
    ${opts?`<div style="margin-top:8px"><label style="font-size:.72rem;color:var(--text2);text-transform:uppercase;letter-spacing:.06em;font-weight:500">${type==='essay'?'':'Select correct answer'}</label><div style="margin-top:8px">${opts}</div></div>`:''}`;
  document.getElementById('qList').appendChild(block);
  updateCount();
}
function removeQ(i){const b=document.getElementById('qb'+i);if(b)b.remove();updateCount();}
function updateCount(){document.getElementById('qCount').textContent='('+document.querySelectorAll('.question-block').length+')';}
</script>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

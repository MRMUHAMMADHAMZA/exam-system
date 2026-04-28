<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin','teacher');
$pdo=getDB(); $uid=(int)$_SESSION['user_id']; $role=$_SESSION['user_role'];
$pageTitle='Grade Essays';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrfToken($_POST[CSRF_TOKEN_NAME]??'')){ setFlash('error','Invalid request.'); }
    else{
        foreach($_POST['marks']??[] as $answerId=>$marks){
            $maxQ=$pdo->prepare("SELECT q.marks FROM answers a JOIN questions q ON q.id=a.question_id WHERE a.id=?"); $maxQ->execute([$answerId]); $max=(float)$maxQ->fetchColumn();
            $m=min((float)$marks,$max);
            gradeEssay((int)$answerId,$m);
        }
        setFlash('success','Essays graded successfully!');
    }
    header('Location:grade_essays.php'); exit;
}

$where=$role==='teacher'?"AND e.created_by=$uid":'';
$essays=$pdo->query("SELECT a.id AS answer_id,a.essay_answer,a.marks_awarded,q.question,q.marks AS max_marks,q.id AS q_id,ea.id AS attempt_id,u.name AS student_name,e.title AS exam_title FROM answers a JOIN questions q ON q.id=a.question_id JOIN exam_attempts ea ON ea.id=a.attempt_id JOIN exams e ON e.id=ea.exam_id JOIN users u ON u.id=ea.student_id WHERE q.type='essay' AND a.marks_awarded IS NULL $where ORDER BY e.title,u.name LIMIT 50")->fetchAll();

include __DIR__.'/../includes/layout.php';
?>
<?php if(empty($essays)): ?>
<div class="empty-state fade-in"><p style="font-size:1rem">🎉 No pending essay submissions to grade!</p></div>
<?php else: ?>
<div class="alert alert--info"><span class="alert__icon">ℹ</span><span><?= count($essays) ?> essay answer(s) pending grading.</span></div>
<form method="POST">
<?= csrfField() ?>
<?php foreach($essays as $e): ?>
<div class="card mb-16 fade-in">
  <div class="card-header">
    <div>
      <div style="font-weight:600;color:var(--text)"><?= h($e['student_name']) ?></div>
      <div style="font-size:.78rem;color:var(--text3)"><?= h($e['exam_title']) ?></div>
    </div>
    <span style="font-size:.82rem;color:var(--text3)">Max: <?= $e['max_marks'] ?> marks</span>
  </div>
  <div class="card-body">
    <div style="font-size:.9rem;font-weight:500;color:var(--text);margin-bottom:10px">Q: <?= h($e['question']) ?></div>
    <div style="background:var(--bg3);border-radius:var(--radius);padding:14px;font-size:.88rem;color:var(--text2);line-height:1.6;margin-bottom:14px;min-height:60px"><?= $e['essay_answer']?h($e['essay_answer']):'<em style="color:var(--text3)">No answer provided</em>' ?></div>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
      <label style="font-size:.82rem;color:var(--text2)">Marks awarded:</label>
      <input type="number" name="marks[<?= $e['answer_id'] ?>]" min="0" max="<?= $e['max_marks'] ?>" step="0.5" placeholder="0" style="width:80px;background:var(--bg2);border:1px solid var(--border2);color:var(--text);padding:7px 10px;border-radius:var(--radius);font-size:.9rem">
      <span style="font-size:.8rem;color:var(--text3)">out of <?= $e['max_marks'] ?></span>
    </div>
  </div>
</div>
<?php endforeach; ?>
<div style="display:flex;justify-content:flex-end;margin-top:8px">
  <button type="submit" class="btn btn--primary btn--lg">Save All Grades</button>
</div>
</form>
<?php endif; ?>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

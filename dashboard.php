<?php
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/functions.php';
startSecureSession(); requireLogin();
$role=$_SESSION['user_role']; $uid=(int)$_SESSION['user_id'];
$pageTitle='Dashboard';
if($role==='admin'){$stats=getAdminStats();$exams=getAllExams();$lb=getLeaderboard(0,5);}
elseif($role==='teacher'){$stats=getTeacherStats($uid);$exams=getAllExams($uid);$lb=getLeaderboard(0,5);}
else{$stats=getStudentStats($uid);$exams=getStudentExams($uid);$lb=getLeaderboard(0,5);}
include __DIR__.'/includes/layout.php';
?>

<?php if($role==='admin'||$role==='teacher'): ?>
<div class="stats-grid fade-in">
  <?php if($role==='admin'): ?>
  <div class="stat-card accent"><div class="stat-label">Total Students</div><div class="stat-value"><?= $stats['total_students'] ?></div><div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div></div>
  <div class="stat-card"><div class="stat-label">Teachers</div><div class="stat-value"><?= $stats['total_teachers'] ?></div></div>
  <?php else: ?>
  <div class="stat-card accent"><div class="stat-label">My Exams</div><div class="stat-value"><?= $stats['my_exams'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Published</div><div class="stat-value"><?= $stats['published'] ?></div></div>
  <?php endif; ?>
  <div class="stat-card"><div class="stat-label">Total Exams</div><div class="stat-value"><?= $role==='admin'?$stats['total_exams']:$stats['my_exams'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Attempts</div><div class="stat-value"><?= $stats['total_attempts'] ?></div></div>
  <div class="stat-card <?= $stats['pending_essays']>0?'accent':'' ?>"><div class="stat-label">Pending Essays</div><div class="stat-value"><?= $stats['pending_essays'] ?></div><div class="stat-sub">needs grading</div></div>
</div>

<div class="grid-2">
<div class="card fade-in">
  <div class="card-header"><h3>Recent Exams</h3><a href="<?= APP_URL ?>/<?= $role ?>/exams.php" class="btn btn--ghost btn--sm">View all →</a></div>
  <div class="table-wrap"><table class="data-table">
    <thead><tr><th>Title</th><th>Questions</th><th>Attempts</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach(array_slice($exams,0,6) as $e): ?>
    <tr>
      <td><div class="td-name"><?= h($e['title']) ?></div><div style="font-size:.72rem;color:var(--text3)"><?= h($e['subject_name']??'—') ?></div></td>
      <td style="font-size:.82rem"><?= $e['q_count'] ?></td>
      <td style="font-size:.82rem"><?= $e['attempt_count'] ?></td>
      <td><?= statusBadge($e['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if(empty($exams)): ?><tr><td colspan="4" style="text-align:center;padding:28px;color:var(--text3)">No exams yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="card fade-in">
  <div class="card-header"><h3>Top Leaderboard</h3></div>
  <div class="card-body">
    <?php foreach($lb as $i=>$row): $rank=$i+1; ?>
    <div class="lb-row">
      <div class="lb-rank <?= $rank===1?'gold':($rank===2?'silver':($rank===3?'bronze':'')) ?>"><?= $rank ?></div>
      <div class="avatar" style="width:28px;height:28px;font-size:.65rem"><?= h(getAvatarInitials($row['name'])) ?></div>
      <div style="flex:1"><div style="font-size:.85rem;font-weight:500;color:var(--text)"><?= h($row['name']) ?></div><div style="font-size:.73rem;color:var(--text3)"><?= h($row['exam_title']) ?></div></div>
      <div style="text-align:right"><div style="font-size:.88rem;font-weight:600;color:var(--accent)"><?= round($row['percentage'],1) ?>%</div><div style="font-size:.7rem;color:var(--text3)"><?= formatTime((int)$row['time_taken']) ?></div></div>
    </div>
    <?php endforeach; ?>
    <?php if(empty($lb)): ?><div class="empty-state"><p>No results yet.</p></div><?php endif; ?>
  </div>
</div>
</div>

<?php else: // student ?>
<div class="stats-grid fade-in">
  <div class="stat-card accent"><div class="stat-label">Available Exams</div><div class="stat-value"><?= $stats['available'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Attempted</div><div class="stat-value"><?= $stats['attempted'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Avg Score</div><div class="stat-value"><?= $stats['avg_score'] ?>%</div></div>
  <div class="stat-card"><div class="stat-label">Certificates</div><div class="stat-value"><?= $stats['certificates'] ?></div></div>
</div>
<div class="section-header mb-16"><h2>My Exams</h2></div>
<div class="grid-3 fade-in">
<?php foreach($exams as $e):
  $canTake=$e['my_attempts']<$e['attempts_allowed']&&$e['attempt_status']!=='in_progress';
  $inProg=$e['attempt_status']==='in_progress';
?>
<div class="exam-card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px">
    <div class="exam-title"><?= h($e['title']) ?></div>
    <?php if($e['last_pct']!==null): list($g,$gc)=gradeLabel((float)$e['last_pct']); echo "<span class=\"badge $gc\">$g</span>"; endif; ?>
  </div>
  <div class="exam-meta">
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg><?= $e['duration_min'] ?> min</span>
    <span><?= $e['q_count'] ?> questions</span>
    <span><?= h($e['subject_name']??'—') ?></span>
  </div>
  <?php if($e['last_pct']!==null): ?>
    <div style="font-size:.8rem;color:var(--text2);margin-bottom:10px">Last score: <strong style="color:var(--accent)"><?= round($e['last_pct'],1) ?>%</strong> (<?= $e['my_attempts'] ?>/<?= $e['attempts_allowed'] ?> attempts)</div>
  <?php endif; ?>
  <?php if($inProg): ?>
    <a href="<?= APP_URL ?>/student/take_exam.php?exam_id=<?= $e['id'] ?>" class="btn btn--warning btn--full btn--sm">Resume Exam →</a>
  <?php elseif($canTake): ?>
    <a href="<?= APP_URL ?>/student/take_exam.php?exam_id=<?= $e['id'] ?>" class="btn btn--primary btn--full btn--sm">Start Exam →</a>
  <?php else: ?>
    <button class="btn btn--outline btn--full btn--sm" disabled>Max attempts reached</button>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if(empty($exams)): ?><div class="empty-state" style="grid-column:1/-1"><p>No exams enrolled yet. Contact your teacher.</p></div><?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__.'/includes/layout_end.php'; ?>

<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin','teacher');
$pdo=getDB(); $uid=(int)$_SESSION['user_id']; $role=$_SESSION['user_role'];
$pageTitle='Results Overview';
$where=$role==='teacher'?"WHERE e.created_by=$uid":'';

$results=$pdo->query("
    SELECT ea.*,u.name AS student_name,e.title AS exam_title,
           e.total_marks,e.pass_marks,s.name AS subject_name
    FROM exam_attempts ea
    JOIN exams e ON e.id=ea.exam_id
    JOIN users u ON u.id=ea.student_id
    LEFT JOIN subjects s ON s.id=e.subject_id
    $where
    ORDER BY ea.submitted_at DESC
    LIMIT 100
")->fetchAll();

$pending=$pdo->query("SELECT COUNT(*) FROM exam_attempts ea JOIN exams e ON e.id=ea.exam_id $where AND ea.status='in_progress'")->fetchColumn();

include __DIR__.'/../includes/layout.php';
?>
<div class="stats-grid mb-24 fade-in">
  <div class="stat-card accent">
    <div class="stat-label">Total Submissions</div>
    <div class="stat-value"><?= count($results) ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pass Rate</div>
    <div class="stat-value">
      <?php
        $graded=array_filter($results,fn($r)=>$r['status']==='graded');
        $passed=array_filter($graded,fn($r)=>$r['percentage']>=$r['pass_marks']/$r['total_marks']*100);
        echo count($graded)?round(count($passed)/count($graded)*100,1).'%':'—';
      ?>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Avg Score</div>
    <div class="stat-value">
      <?php
        $pcts=array_filter(array_column(array_filter($results,fn($r)=>$r['status']==='graded'),'percentage'));
        echo count($pcts)?round(array_sum($pcts)/count($pcts),1).'%':'—';
      ?>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-label">In Progress</div>
    <div class="stat-value"><?= $pending ?></div>
    <div class="stat-sub">currently taking</div>
  </div>
</div>

<div class="card fade-in">
  <div class="card-header"><h3>All Submissions</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Student</th><th>Exam</th><th>Subject</th><th>Score</th><th>%</th><th>Grade</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
      <?php if(empty($results)): ?>
        <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text3)">No submissions yet.</td></tr>
      <?php else: foreach($results as $r):
        if($r['status'] === 'in_progress') continue;
        $passed=(float)$r['percentage']>=(float)$r['pass_marks']/(float)$r['total_marks']*100;
        list($g,$gc)=gradeLabel((float)$r['percentage']);
      ?>
      <tr>
        <td class="td-name"><?= h($r['student_name']) ?></td>
        <td style="font-size:.82rem;color:var(--text2);max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($r['exam_title']) ?></td>
        <td style="font-size:.78rem;color:var(--text3)"><?= h($r['subject_name']??'—') ?></td>
        <td style="font-weight:600;color:var(--accent)"><?= $r['score'] ?>/<?= $r['total_marks'] ?></td>
        <td style="font-weight:700;color:<?= $passed?'var(--success)':'var(--danger)' ?>"><?= round($r['percentage'],1) ?>%</td>
        <td><span class="badge <?= $gc ?>"><?= $g ?></span></td>
        <td><?= statusBadge($r['status']) ?></td>
        <td style="font-size:.75rem;color:var(--text3)"><?= $r['submitted_at']?formatDate($r['submitted_at']):'—' ?></td>
        <td><a href="<?= APP_URL ?>/teacher/attempt_detail.php?id=<?= $r['id'] ?>" class="btn btn--outline btn--sm">View</a></td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__.'/../includes/layout_end.php'; ?>

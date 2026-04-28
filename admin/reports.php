<?php
// admin/reports.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireRole('admin');
$pdo=getDB(); $pageTitle='Reports';
$passRate=$pdo->query("SELECT ROUND(SUM(CASE WHEN percentage>=pass_marks/total_marks*100 THEN 1 ELSE 0 END)*100/NULLIF(COUNT(*),0),1) FROM exam_attempts ea JOIN exams e ON e.id=ea.exam_id WHERE ea.status='graded'")->fetchColumn();
$avgScore=$pdo->query("SELECT ROUND(AVG(percentage),1) FROM exam_attempts WHERE status='graded'")->fetchColumn();
$topExams=$pdo->query("SELECT e.title,(SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.id) AS attempts,ROUND(AVG(ea.percentage),1) AS avg_pct FROM exams e JOIN exam_attempts ea ON ea.exam_id=e.id WHERE ea.status='graded' GROUP BY e.id ORDER BY attempts DESC LIMIT 5")->fetchAll();
$monthly=$pdo->query("SELECT DATE_FORMAT(submitted_at,'%b %Y') AS m,COUNT(*) AS cnt,ROUND(AVG(percentage),1) AS avg_pct FROM exam_attempts WHERE status='graded' AND submitted_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY YEAR(submitted_at),MONTH(submitted_at) ORDER BY submitted_at ASC")->fetchAll();
$gradeDistrib=$pdo->query("SELECT CASE WHEN percentage>=90 THEN 'A+' WHEN percentage>=80 THEN 'A' WHEN percentage>=70 THEN 'B' WHEN percentage>=60 THEN 'C' WHEN percentage>=50 THEN 'D' ELSE 'F' END AS grade,COUNT(*) AS cnt FROM exam_attempts WHERE status='graded' GROUP BY grade ORDER BY grade")->fetchAll();
$labels=json_encode(array_column($monthly,'m'));
$counts=json_encode(array_column($monthly,'cnt'));
$avgs=json_encode(array_column($monthly,'avg_pct'));
$gLabels=json_encode(array_column($gradeDistrib,'grade'));
$gCounts=json_encode(array_column($gradeDistrib,'cnt'));
include __DIR__.'/../includes/layout.php';
?>
<div class="stats-grid mb-24 fade-in">
  <div class="stat-card accent"><div class="stat-label">Pass Rate</div><div class="stat-value"><?= $passRate??0 ?>%</div></div>
  <div class="stat-card"><div class="stat-label">Avg Score</div><div class="stat-value"><?= $avgScore??0 ?>%</div></div>
  <div class="stat-card"><div class="stat-label">Total Attempts</div><div class="stat-value"><?= $pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE status='graded'")->fetchColumn() ?></div></div>
  <div class="stat-card"><div class="stat-label">Certificates Issued</div><div class="stat-value"><?= $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn() ?></div></div>
</div>
<div class="grid-2 mb-24">
  <div class="card fade-in"><div class="card-header"><h3>Monthly Attempts</h3></div><div class="card-body"><canvas id="c1" height="200"></canvas></div></div>
  <div class="card fade-in"><div class="card-header"><h3>Grade Distribution</h3></div><div class="card-body"><canvas id="c2" height="200"></canvas></div></div>
</div>
<div class="card fade-in"><div class="card-header"><h3>Top Exams by Attempts</h3></div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Exam</th><th>Attempts</th><th>Avg Score</th></tr></thead>
<tbody><?php foreach($topExams as $e): ?><tr><td class="td-name"><?= h($e['title']) ?></td><td><?= $e['attempts'] ?></td><td style="font-weight:600;color:var(--accent)"><?= $e['avg_pct'] ?>%</td></tr><?php endforeach; ?></tbody>
</table></div></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const a='#6c63ff'; Chart.defaults.color='#555';
new Chart(document.getElementById('c1'),{type:'bar',data:{labels:<?= $labels ?>,datasets:[{label:'Attempts',data:<?= $counts ?>,backgroundColor:'rgba(108,99,255,.7)',borderRadius:4}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{x:{grid:{display:false}}}}});
new Chart(document.getElementById('c2'),{type:'doughnut',data:{labels:<?= $gLabels ?>,datasets:[{data:<?= $gCounts ?>,backgroundColor:['#22c55e','#4ade80','#3b82f6','#60a5fa','#f59e0b','#ef4444'],borderWidth:0}]},options:{responsive:true,cutout:'65%'}});
</script>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

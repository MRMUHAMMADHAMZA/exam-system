<?php
// student/leaderboard.php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
startSecureSession(); requireLogin();
$pdo=getDB(); $pageTitle='Leaderboard';
$exams=$pdo->query("SELECT id,title FROM exams WHERE status IN ('published','closed') ORDER BY title")->fetchAll();
$examId=(int)($_GET['exam_id']??0);
$lb=getLeaderboard($examId,20);
include __DIR__.'/../includes/layout.php';
?>
<div class="section-header mb-20">
  <form method="GET" style="display:flex;gap:8px;align-items:center">
    <select name="exam_id" onchange="this.form.submit()" style="background:var(--bg2);border:1px solid var(--border2);color:var(--text2);padding:9px 12px;border-radius:var(--radius);font-size:.85rem">
      <option value="">All Exams</option>
      <?php foreach($exams as $e): ?><option value="<?= $e['id'] ?>" <?= $examId===$e['id']?'selected':'' ?>><?= h($e['title']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>
<div class="card fade-in">
  <div class="card-header"><h3>Top <?= count($lb) ?> Results <?= $examId?'— '.h(($exams[array_search($examId,array_column($exams,'id'))]??[])['title']??''):'' ?></h3></div>
  <div class="card-body" style="padding:8px 0">
    <?php foreach($lb as $i=>$row): $rank=$i+1;
      $rankClass=$rank===1?'gold':($rank===2?'silver':($rank===3?'bronze':''));
      list($g,$gc)=gradeLabel((float)$row['percentage']);
    ?>
    <div class="lb-row">
      <div class="lb-rank <?= $rankClass ?>"><?= $rank<=3?['🥇','🥈','🥉'][$rank-1]:$rank ?></div>
      <div class="avatar" style="width:32px;height:32px;font-size:.7rem"><?= h(getAvatarInitials($row['name'])) ?></div>
      <div style="flex:1;min-width:0">
        <div style="font-size:.88rem;font-weight:500;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($row['name']) ?></div>
        <div style="font-size:.72rem;color:var(--text3)"><?= h($row['exam_title']) ?> · <?= formatDate($row['submitted_at']) ?></div>
      </div>
      <div style="text-align:right;flex-shrink:0">
        <div style="font-weight:700;color:var(--accent);font-family:'Syne',sans-serif"><?= round($row['percentage'],1) ?>%</div>
        <div style="display:flex;gap:4px;justify-content:flex-end;align-items:center;margin-top:2px">
          <span class="badge <?= $gc ?>"><?= $g ?></span>
          <span style="font-size:.7rem;color:var(--text3)"><?= formatTime((int)$row['time_taken']) ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if(empty($lb)): ?><div class="empty-state"><p>No results yet.</p></div><?php endif; ?>
  </div>
</div>
<?php include __DIR__.'/../includes/layout_end.php'; ?>

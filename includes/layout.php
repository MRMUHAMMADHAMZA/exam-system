<?php
$cur  = basename($_SERVER['PHP_SELF'],'.php');
$role = $_SESSION['user_role']??'';
$uname= $_SESSION['user_name']??'';
$init = getAvatarInitials($uname);

$iD='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>';
$iE='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
$iQ='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/></svg>';
$iU='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
$iR='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>';
$iC='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>';
$iL='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>';
$iP='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
$iS='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>';

function ni(string $href,string $icon,string $label,string $page,string $cur,?int $badge=null):void{
    $a=($cur===$page)?' active':'';
    echo "<a href=\"$href\" class=\"nav-item$a\">$icon<span>$label</span>";
    if($badge) echo "<span class=\"nc\">$badge</span>";
    echo '</a>';
}

// Pending essays badge
$pendingEssays=0;
if($role==='admin'||$role==='teacher'){
    $uid=(int)($_SESSION['user_id']??0);
    $sql=$role==='admin'?"SELECT COUNT(DISTINCT a.attempt_id) FROM answers a JOIN questions q ON q.id=a.question_id WHERE q.type='essay' AND a.marks_awarded IS NULL":"SELECT COUNT(DISTINCT a.attempt_id) FROM answers a JOIN questions q ON q.id=a.question_id JOIN exam_attempts ea ON ea.id=a.attempt_id JOIN exams e ON e.id=ea.exam_id WHERE q.type='essay' AND a.marks_awarded IS NULL AND e.created_by=$uid";
    $pendingEssays=(int)getDB()->query($sql)->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= h($pageTitle??'Dashboard') ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div id="overlay" class="overlay" onclick="toggleSidebar()"></div>
<div class="wrapper">
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon"><svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="white"/></svg></div>
    <span><?= APP_NAME ?></span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">
      <div class="nav-label">Main</div>
      <?= ni(APP_URL.'/dashboard.php',$iD,'Dashboard','dashboard',$cur) ?>
      <?php if($role==='admin'): ?>
        <?= ni(APP_URL.'/admin/exams.php',$iE,'All Exams','exams',$cur) ?>
        <?= ni(APP_URL.'/admin/users.php',$iU,'Users','users',$cur) ?>
        <?= ni(APP_URL.'/admin/subjects.php',$iS,'Subjects','subjects',$cur) ?>
        <?= ni(APP_URL.'/admin/reports.php',$iR,'Reports','reports',$cur) ?>
        <?= ni(APP_URL.'/admin/grade_essays.php',$iQ,'Grade Essays','grade_essays',$cur,$pendingEssays?:null) ?>
      <?php elseif($role==='teacher'): ?>
        <?= ni(APP_URL.'/teacher/exams.php',$iE,'My Exams','exams',$cur) ?>
        <?= ni(APP_URL.'/teacher/create_exam.php',$iQ,'Create Exam','create_exam',$cur) ?>
        <?= ni(APP_URL.'/teacher/grade_essays.php',$iQ,'Grade Essays','grade_essays',$cur,$pendingEssays?:null) ?>
        <?= ni(APP_URL.'/teacher/results.php',$iR,'Results','results',$cur) ?>
      <?php elseif($role==='student'): ?>
        <?= ni(APP_URL.'/student/exams.php',$iE,'My Exams','exams',$cur) ?>
        <?= ni(APP_URL.'/student/results.php',$iR,'My Results','results',$cur) ?>
        <?= ni(APP_URL.'/student/certificates.php',$iC,'Certificates','certificates',$cur) ?>
        <?= ni(APP_URL.'/student/leaderboard.php',$iU,'Leaderboard','leaderboard',$cur) ?>
      <?php endif; ?>
    </div>
    <div class="nav-section">
      <div class="nav-label">Account</div>
      <?= ni(APP_URL.'/profile.php',$iP,'Profile','profile',$cur) ?>
    </div>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="avatar"><?= h($init) ?></div>
      <div class="sidebar-user-info"><strong><?= h($uname) ?></strong><span><?= h($role) ?></span></div>
      <a href="<?= APP_URL ?>/logout.php" title="Logout"><?= $iL ?></a>
    </div>
  </div>
</aside>
<div class="main">
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="hamburger" onclick="toggleSidebar()"><span></span><span></span><span></span></button>
      <div class="topbar-title"><?= h($pageTitle??'Dashboard') ?></div>
    </div>
    <div class="topbar-right">
      <span style="font-size:.78rem;color:var(--text3)"><?= date('D, d M Y') ?></span>
      <a href="<?= APP_URL ?>/logout.php" class="btn btn--ghost btn--sm" style="color:var(--text3)"><?= $iL ?></a>
    </div>
  </header>
  <div class="page-content">
    <?php renderFlash(); ?>

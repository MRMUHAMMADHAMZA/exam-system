<?php
require_once __DIR__.'/../config/db.php';

function setFlash(string $type, string $msg): void { $_SESSION['flash']=['type'=>$type,'message'=>$msg]; }
function getFlash(): ?array { if(isset($_SESSION['flash'])){ $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; } return null; }
function renderFlash(): void {
    $f=getFlash(); if(!$f) return;
    $icons=['success'=>'✓','error'=>'✕','warning'=>'⚠','info'=>'ℹ'];
    echo '<div class="alert alert--'.h($f['type']).'"><span class="alert__icon">'.($icons[$f['type']]??'ℹ').'</span><span>'.h($f['message']).'</span></div>';
}
function formatDate(string $d): string { return date('M d, Y',strtotime($d)); }
function formatDateTime(string $d): string { return date('M d, Y g:i A',strtotime($d)); }
function formatTime(int $secs): string {
    $m=floor($secs/60); $s=$secs%60; return sprintf('%02d:%02d',$m,$s);
}
function getAvatarInitials(string $name): string {
    $p=explode(' ',trim($name)); $i=strtoupper(substr($p[0],0,1));
    if(isset($p[1])) $i.=strtoupper(substr($p[1],0,1)); return $i;
}
function statusBadge(string $status): string {
    $map=['draft'=>'badge--warning','published'=>'badge--success','closed'=>'badge--danger',
          'in_progress'=>'badge--info','submitted'=>'badge--warning','graded'=>'badge--success',
          'expired'=>'badge--danger','active'=>'badge--success','inactive'=>'badge--danger'];
    $cls=$map[strtolower($status)]??'badge--info';
    return '<span class="badge '.$cls.'">'.ucfirst(h(str_replace('_',' ',$status))).'</span>';
}
function gradeLabel(float $pct): array {
    if($pct>=90) return ['A+','badge--success'];
    if($pct>=80) return ['A','badge--success'];
    if($pct>=70) return ['B','badge--info'];
    if($pct>=60) return ['C','badge--info'];
    if($pct>=50) return ['D','badge--warning'];
    return ['F','badge--danger'];
}

// ── DASHBOARD STATS ──────────────────────────────────────────
function getAdminStats(): array {
    $pdo=getDB();
    return [
        'total_students' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
        'total_teachers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn(),
        'total_exams'    => (int)$pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn(),
        'active_exams'   => (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE status='published'")->fetchColumn(),
        'total_attempts' => (int)$pdo->query("SELECT COUNT(*) FROM exam_attempts")->fetchColumn(),
        'pending_essays' => (int)$pdo->query("SELECT COUNT(DISTINCT a.attempt_id) FROM answers a JOIN questions q ON q.id=a.question_id WHERE q.type='essay' AND a.marks_awarded IS NULL")->fetchColumn(),
    ];
}
function getTeacherStats(int $uid): array {
    $pdo=getDB();
    return [
        'my_exams'       => (int)$pdo->prepare("SELECT COUNT(*) FROM exams WHERE created_by=?")->execute([$uid]) ? $pdo->query("SELECT COUNT(*) FROM exams WHERE created_by=$uid")->fetchColumn() : 0,
        'published'      => (int)$pdo->query("SELECT COUNT(*) FROM exams WHERE created_by=$uid AND status='published'")->fetchColumn(),
        'total_attempts' => (int)$pdo->query("SELECT COUNT(*) FROM exam_attempts ea JOIN exams e ON e.id=ea.exam_id WHERE e.created_by=$uid")->fetchColumn(),
        'pending_essays' => (int)$pdo->query("SELECT COUNT(DISTINCT a.attempt_id) FROM answers a JOIN questions q ON q.id=a.question_id JOIN exam_attempts ea ON ea.id=a.attempt_id JOIN exams e ON e.id=ea.exam_id WHERE q.type='essay' AND a.marks_awarded IS NULL AND e.created_by=$uid")->fetchColumn(),
    ];
}
function getStudentStats(int $uid): array {
    $pdo=getDB();
    return [
        'available'   => (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE student_id=$uid")->fetchColumn(),
        'attempted'   => (int)$pdo->query("SELECT COUNT(*) FROM exam_attempts WHERE student_id=$uid AND status IN ('submitted','graded')")->fetchColumn(),
        'avg_score'   => round((float)$pdo->query("SELECT AVG(percentage) FROM exam_attempts WHERE student_id=$uid AND status='graded'")->fetchColumn(),1),
        'certificates'=> (int)$pdo->query("SELECT COUNT(*) FROM certificates c JOIN exam_attempts ea ON ea.id=c.attempt_id WHERE ea.student_id=$uid")->fetchColumn(),
    ];
}

// ── EXAMS ───────────────────────────────────────────────────
function getAllExams(int $createdBy=0): array {
    $pdo=getDB();
    $sql="SELECT e.*,u.name AS teacher_name,s.name AS subject_name,
          (SELECT COUNT(*) FROM questions WHERE exam_id=e.id) AS q_count,
          (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.id) AS attempt_count
          FROM exams e JOIN users u ON u.id=e.created_by LEFT JOIN subjects s ON s.id=e.subject_id";
    if($createdBy) { $sql.=" WHERE e.created_by=$createdBy"; }
    $sql.=" ORDER BY e.created_at DESC";
    return $pdo->query($sql)->fetchAll();
}
function getExam(int $id): ?array {
    $pdo=getDB();
    $s=$pdo->prepare("SELECT e.*,u.name AS teacher_name,s.name AS subject_name FROM exams e JOIN users u ON u.id=e.created_by LEFT JOIN subjects s ON s.id=e.subject_id WHERE e.id=?");
    $s->execute([$id]); return $s->fetch()?:null;
}
function getExamQuestions(int $examId, bool $shuffle=false): array {
    $pdo=getDB();
    $qs=$pdo->prepare("SELECT * FROM questions WHERE exam_id=? ORDER BY order_no ASC"); $qs->execute([$examId]);
    $questions=$qs->fetchAll();
    if($shuffle) shuffle($questions);
    foreach($questions as &$q) {
        $os=$pdo->prepare("SELECT * FROM question_options WHERE question_id=? ORDER BY order_no ASC"); $os->execute([$q['id']]);
        $q['options']=$os->fetchAll();
    }
    return $questions;
}
function getStudentExams(int $studentId): array {
    $pdo=getDB();
    $s=$pdo->prepare("SELECT e.*,s.name AS subject_name,u.name AS teacher_name,
        (SELECT COUNT(*) FROM questions WHERE exam_id=e.id) AS q_count,
        (SELECT COUNT(*) FROM exam_attempts WHERE exam_id=e.id AND student_id=?) AS my_attempts,
        (SELECT score FROM exam_attempts WHERE exam_id=e.id AND student_id=? AND status IN ('submitted','graded') ORDER BY id DESC LIMIT 1) AS last_score,
        (SELECT percentage FROM exam_attempts WHERE exam_id=e.id AND student_id=? AND status IN ('submitted','graded') ORDER BY id DESC LIMIT 1) AS last_pct,
        (SELECT status FROM exam_attempts WHERE exam_id=e.id AND student_id=? ORDER BY id DESC LIMIT 1) AS attempt_status
        FROM exams e LEFT JOIN subjects s ON s.id=e.subject_id LEFT JOIN users u ON u.id=e.created_by
        WHERE e.id IN (SELECT exam_id FROM enrollments WHERE student_id=?) AND e.status='published'
        ORDER BY e.created_at DESC");
    $s->execute([$studentId,$studentId,$studentId,$studentId,$studentId]);
    return $s->fetchAll();
}
function getSubjects(): array { return getDB()->query("SELECT * FROM subjects ORDER BY name")->fetchAll(); }
function getAllStudents(): array {
    return getDB()->query("SELECT * FROM users WHERE role='student' AND is_active=1 ORDER BY name")->fetchAll();
}
function getAllUsers(string $role=''): array {
    $pdo=getDB();
    if($role) { $s=$pdo->prepare("SELECT * FROM users WHERE role=? ORDER BY name"); $s->execute([$role]); return $s->fetchAll(); }
    return $pdo->query("SELECT * FROM users ORDER BY role,name")->fetchAll();
}

// ── ATTEMPTS ────────────────────────────────────────────────
function startAttempt(int $examId, int $studentId): ?int {
    $pdo=getDB();
    $exam=getExam($examId); if(!$exam) return null;
    // Check attempts
    $cnt=$pdo->prepare("SELECT COUNT(*) FROM exam_attempts WHERE exam_id=? AND student_id=? AND status IN ('submitted','graded')");
    $cnt->execute([$examId,$studentId]);
    if((int)$cnt->fetchColumn()>=$exam['attempts_allowed']) return null;
    // Check in-progress
    $ip=$pdo->prepare("SELECT id FROM exam_attempts WHERE exam_id=? AND student_id=? AND status='in_progress' LIMIT 1");
    $ip->execute([$examId,$studentId]); $existing=$ip->fetch();
    if($existing) return (int)$existing['id'];
    $pdo->prepare("INSERT INTO exam_attempts (exam_id,student_id,ip_address) VALUES (?,?,?)")->execute([$examId,$studentId,getClientIp()]);
    return (int)$pdo->lastInsertId();
}
function submitAttempt(int $attemptId, array $answers): array {
    $pdo=getDB();
    $attempt=$pdo->prepare("SELECT * FROM exam_attempts WHERE id=?"); $attempt->execute([$attemptId]);
    $attempt=$attempt->fetch(); if(!$attempt) return ['success'=>false,'message'=>'Attempt not found.'];
    $exam=getExam($attempt['exam_id']);
    $timeTaken=(int)(time()-strtotime($attempt['started_at']));
    // Score auto-gradeable questions
    $totalScore=0; $maxAuto=0;
    $questions=getExamQuestions($attempt['exam_id']);
    foreach($questions as $q) {
        $ans=$answers[$q['id']]??null;
        if($q['type']==='essay') {
            $pdo->prepare("INSERT INTO answers (attempt_id,question_id,essay_answer) VALUES (?,?,?) ON DUPLICATE KEY UPDATE essay_answer=VALUES(essay_answer)")
                ->execute([$attemptId,$q['id'],$ans]);
        } else {
            $maxAuto+=$q['marks'];
            $correct=null; $isCorrect=0; $marksAwarded=0;
            if($ans) {
                $opt=$pdo->prepare("SELECT * FROM question_options WHERE id=? AND question_id=?"); $opt->execute([$ans,$q['id']]);
                $opt=$opt->fetch();
                if($opt && $opt['is_correct']) { $isCorrect=1; $marksAwarded=$q['marks']; $totalScore+=$q['marks']; }
            }
            $pdo->prepare("INSERT INTO answers (attempt_id,question_id,selected_option,is_correct,marks_awarded) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE selected_option=VALUES(selected_option),is_correct=VALUES(is_correct),marks_awarded=VALUES(marks_awarded)")
                ->execute([$attemptId,$q['id'],$ans?:null,$isCorrect,$marksAwarded]);
        }
    }
    $hasEssay=count(array_filter($questions,fn($q)=>$q['type']==='essay'))>0;
    $status=$hasEssay?'submitted':'graded';
    $pct=$exam['total_marks']>0?round($totalScore/$exam['total_marks']*100,2):0;
    $pdo->prepare("UPDATE exam_attempts SET status=?,score=?,percentage=?,submitted_at=NOW(),time_taken=? WHERE id=?")
        ->execute([$status,$totalScore,$pct,$timeTaken,$attemptId]);
    // Issue certificate if passed and fully graded
    if($status==='graded' && $pct>=$exam['pass_marks']/$exam['total_marks']*100) {
        issueCertificate($attemptId);
    }
    logActivity($attempt['student_id'],'exam_submitted',"Attempt #$attemptId submitted");
    return ['success'=>true,'attempt_id'=>$attemptId,'score'=>$totalScore,'percentage'=>$pct,'status'=>$status];
}
function gradeEssay(int $answerId, float $marks): void {
    $pdo=getDB();
    $pdo->prepare("UPDATE answers SET marks_awarded=?,is_correct=1 WHERE id=?")->execute([$marks,$answerId]);
    // Recalculate attempt score
    $a=$pdo->prepare("SELECT attempt_id FROM answers WHERE id=?"); $a->execute([$answerId]);
    $attemptId=(int)$a->fetchColumn();
    $total=$pdo->prepare("SELECT SUM(marks_awarded) FROM answers WHERE attempt_id=? AND marks_awarded IS NOT NULL");
    $total->execute([$attemptId]); $score=(float)$total->fetchColumn();
    $attempt=$pdo->prepare("SELECT ea.*,e.total_marks,e.pass_marks FROM exam_attempts ea JOIN exams e ON e.id=ea.exam_id WHERE ea.id=?");
    $attempt->execute([$attemptId]); $att=$attempt->fetch();
    // Check if all essays graded
    $ungraded=$pdo->prepare("SELECT COUNT(*) FROM answers a JOIN questions q ON q.id=a.question_id WHERE a.attempt_id=? AND q.type='essay' AND a.marks_awarded IS NULL");
    $ungraded->execute([$attemptId]); $pending=(int)$ungraded->fetchColumn();
    if($pending===0) {
        $pct=$att['total_marks']>0?round($score/$att['total_marks']*100,2):0;
        $pdo->prepare("UPDATE exam_attempts SET status='graded',score=?,percentage=? WHERE id=?")->execute([$score,$pct,$attemptId]);
        if($pct>=$att['pass_marks']/$att['total_marks']*100) issueCertificate($attemptId);
    }
}
function getAttemptDetails(int $attemptId): ?array {
    $pdo=getDB();
    $s=$pdo->prepare("SELECT ea.*,e.title AS exam_title,e.total_marks,e.pass_marks,e.duration_min,u.name AS student_name FROM exam_attempts ea JOIN exams e ON e.id=ea.exam_id JOIN users u ON u.id=ea.student_id WHERE ea.id=?");
    $s->execute([$attemptId]); $att=$s->fetch(); if(!$att) return null;
    $ans=$pdo->prepare("SELECT a.*,q.question,q.type,q.marks,o.option_text AS selected_text FROM answers a JOIN questions q ON q.id=a.question_id LEFT JOIN question_options o ON o.id=a.selected_option WHERE a.attempt_id=? ORDER BY q.order_no");
    $ans->execute([$attemptId]); $att['answers']=$ans->fetchAll();
    return $att;
}

// ── LEADERBOARD ──────────────────────────────────────────────
function getLeaderboard(int $examId=0, int $limit=10): array {
    $pdo=getDB();
    $where=$examId?"WHERE ea.exam_id=$examId AND":"WHERE";
    return $pdo->query("SELECT u.name,u.id AS student_id,ea.score,ea.percentage,ea.time_taken,ea.submitted_at,e.title AS exam_title FROM exam_attempts ea JOIN users u ON u.id=ea.student_id JOIN exams e ON e.id=ea.exam_id $where ea.status='graded' ORDER BY ea.percentage DESC,ea.time_taken ASC LIMIT $limit")->fetchAll();
}

// ── CERTIFICATES ─────────────────────────────────────────────
function issueCertificate(int $attemptId): void {
    $pdo=getDB();
    $e=$pdo->prepare("SELECT id FROM certificates WHERE attempt_id=?"); $e->execute([$attemptId]);
    if($e->fetch()) return;
    $num='CERT-'.strtoupper(substr(md5($attemptId.time()),0,8));
    $pdo->prepare("INSERT INTO certificates (attempt_id,cert_number) VALUES (?,?)")->execute([$attemptId,$num]);
}
function getCertificate(int $attemptId): ?array {
    $pdo=getDB();
    $s=$pdo->prepare("SELECT c.*,ea.score,ea.percentage,ea.submitted_at,e.title AS exam_title,e.total_marks,e.pass_marks,u.name AS student_name,s.name AS subject_name FROM certificates c JOIN exam_attempts ea ON ea.id=c.attempt_id JOIN exams e ON e.id=ea.exam_id JOIN users u ON u.id=ea.student_id LEFT JOIN subjects s ON s.id=e.subject_id WHERE c.attempt_id=?");
    $s->execute([$attemptId]); return $s->fetch()?:null;
}
function enrollStudents(int $examId, array $studentIds): void {
    $pdo=getDB();
    foreach($studentIds as $sid) {
        try { $pdo->prepare("INSERT IGNORE INTO enrollments (exam_id,student_id) VALUES (?,?)")->execute([$examId,$sid]); }
        catch(Exception $e){ error_log($e->getMessage()); }
    }
}

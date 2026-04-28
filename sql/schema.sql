-- ============================================================
-- ONLINE EXAM SYSTEM — DATABASE SCHEMA
-- ============================================================
CREATE DATABASE IF NOT EXISTS exam_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE exam_db;

-- Users (admin, teacher, student)
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(180) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    role          ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
    avatar        VARCHAR(255) DEFAULT NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Password resets
CREATE TABLE password_resets (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(180) NOT NULL,
    token      VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used       TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Login attempts (rate limiting)
CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45) NOT NULL,
    email        VARCHAR(180) DEFAULT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip (ip_address),
    INDEX idx_time (attempted_at)
) ENGINE=InnoDB;

-- Subjects / Categories
CREATE TABLE subjects (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    code       VARCHAR(20) DEFAULT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Exams
CREATE TABLE exams (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    description     TEXT DEFAULT NULL,
    subject_id      INT UNSIGNED DEFAULT NULL,
    created_by      INT UNSIGNED NOT NULL,
    duration_min    INT NOT NULL DEFAULT 30,
    total_marks     INT NOT NULL DEFAULT 100,
    pass_marks      INT NOT NULL DEFAULT 40,
    start_time      DATETIME DEFAULT NULL,
    end_time        DATETIME DEFAULT NULL,
    shuffle_questions TINYINT(1) NOT NULL DEFAULT 0,
    show_result     ENUM('immediately','after_end','manual') NOT NULL DEFAULT 'immediately',
    attempts_allowed INT NOT NULL DEFAULT 1,
    status          ENUM('draft','published','closed') NOT NULL DEFAULT 'draft',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Questions
CREATE TABLE questions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id     INT UNSIGNED NOT NULL,
    type        ENUM('mcq','true_false','essay') NOT NULL DEFAULT 'mcq',
    question    TEXT NOT NULL,
    marks       INT NOT NULL DEFAULT 1,
    order_no    INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Options (for MCQ and True/False)
CREATE TABLE question_options (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    option_text TEXT NOT NULL,
    is_correct  TINYINT(1) NOT NULL DEFAULT 0,
    order_no    INT NOT NULL DEFAULT 0,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Exam Attempts
CREATE TABLE exam_attempts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id     INT UNSIGNED NOT NULL,
    student_id  INT UNSIGNED NOT NULL,
    started_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME DEFAULT NULL,
    time_taken  INT DEFAULT NULL COMMENT 'seconds',
    score       DECIMAL(6,2) DEFAULT NULL,
    percentage  DECIMAL(5,2) DEFAULT NULL,
    status      ENUM('in_progress','submitted','graded','expired') NOT NULL DEFAULT 'in_progress',
    ip_address  VARCHAR(45) DEFAULT NULL,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Answers
CREATE TABLE answers (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id    INT UNSIGNED NOT NULL,
    question_id   INT UNSIGNED NOT NULL,
    selected_option INT UNSIGNED DEFAULT NULL COMMENT 'For MCQ/TF',
    essay_answer  TEXT DEFAULT NULL COMMENT 'For essay',
    is_correct    TINYINT(1) DEFAULT NULL,
    marks_awarded DECIMAL(5,2) DEFAULT NULL,
    FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    FOREIGN KEY (selected_option) REFERENCES question_options(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Exam Enrollments (which students can take which exams)
CREATE TABLE enrollments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id    INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (exam_id, student_id),
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Certificates
CREATE TABLE certificates (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id  INT UNSIGNED NOT NULL UNIQUE,
    cert_number VARCHAR(30) NOT NULL UNIQUE,
    issued_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Activity log
CREATE TABLE activity_logs (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED DEFAULT NULL,
    action     VARCHAR(200) NOT NULL,
    details    TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================
-- Admin: admin@exam.com / Admin@1234
INSERT INTO users (name,email,password,role,is_active) VALUES
('Admin User','admin@exam.com','$2b$12$lEB47ZdTEXx2OKJVl6dSdO3l8fT0ajxI7z5pNtvYGGfBNOhmQ4GSq','admin',1);

-- Teacher: teacher@exam.com / Admin@1234
INSERT INTO users (name,email,password,role,is_active) VALUES
('John Teacher','teacher@exam.com','$2b$12$mfir9ML14bRQd/w9djhiJeF5KbIU6zfjnDHfhuERXtq9L7e9Yge.y','teacher',1);

-- Student: student@exam.com / Admin@1234
INSERT INTO users (name,email,password,role,is_active) VALUES
('Jane Student','student@exam.com','$2b$12$lEB47ZdTEXx2OKJVl6dSdO3l8fT0ajxI7z5pNtvYGGfBNOhmQ4GSq','student',1);

-- Subjects
INSERT INTO subjects (name,code,created_by) VALUES
('Mathematics','MATH',2),
('English Language','ENG',2),
('Computer Science','CS',2),
('General Knowledge','GK',2);

-- Sample exam
INSERT INTO exams (title,description,subject_id,created_by,duration_min,total_marks,pass_marks,status,show_result,attempts_allowed) VALUES
('Basic Computer Science Quiz','Test your knowledge of fundamental CS concepts.',3,2,20,30,12,'published','immediately',2);

-- Questions for sample exam
INSERT INTO questions (exam_id,type,question,marks,order_no) VALUES
(1,'mcq','What does CPU stand for?',2,1),
(1,'mcq','Which of the following is an operating system?',2,2),
(1,'true_false','HTML is a programming language.',2,3),
(1,'mcq','What is the binary representation of decimal 5?',2,4),
(1,'true_false','RAM is a type of permanent storage.',2,5),
(1,'essay','Explain the difference between RAM and ROM in your own words.',10,6),
(1,'mcq','Which language is used for web styling?',2,7),
(1,'mcq','What does HTTP stand for?',2,8),
(1,'true_false','Python is a compiled language.',2,9),
(1,'mcq','Which data structure works on LIFO principle?',4,10);

-- Options for Q1
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(1,'Central Processing Unit',1,1),(1,'Computer Personal Unit',0,2),(1,'Central Process Utility',0,3),(1,'Core Processing Unit',0,4);
-- Options for Q2
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(2,'Microsoft Word',0,1),(2,'Windows 11',1,2),(2,'Google Chrome',0,3),(2,'Adobe Photoshop',0,4);
-- Options for Q3 (True/False)
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(3,'True',0,1),(3,'False',1,2);
-- Options for Q4
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(4,'101',1,1),(4,'110',0,2),(4,'011',0,3),(4,'100',0,4);
-- Options for Q5 (True/False)
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(5,'True',0,1),(5,'False',1,2);
-- Options for Q7
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(7,'JavaScript',0,1),(7,'Python',0,2),(7,'CSS',1,3),(7,'PHP',0,4);
-- Options for Q8
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(8,'HyperText Transfer Protocol',1,1),(8,'High Tech Transfer Process',0,2),(8,'Hyper Transfer Text Protocol',0,3),(8,'Home Tool Transfer Protocol',0,4);
-- Options for Q9 (True/False)
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(9,'True',0,1),(9,'False',1,2);
-- Options for Q10
INSERT INTO question_options (question_id,option_text,is_correct,order_no) VALUES
(10,'Queue',0,1),(10,'Stack',1,2),(10,'Array',0,3),(10,'Tree',0,4);

-- Enroll sample student in sample exam
INSERT INTO enrollments (exam_id,student_id) VALUES (1,3);

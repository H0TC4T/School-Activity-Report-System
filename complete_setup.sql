-- 完整的学校活动报告系统数据库设置
-- 这个SQL文件包含创建数据库、表结构和用户账号的所有必要代码

-- 创建数据库
CREATE DATABASE IF NOT EXISTS school_activity_system;
USE school_activity_system;

-- 创建表结构

-- 学生表
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    class VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 教师表
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 活动表
CREATE TABLE IF NOT EXISTS activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    activity_type VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    teacher_id INT,
    is_public BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
);

-- 活动参与者表（学生参与活动）
CREATE TABLE IF NOT EXISTS activity_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_id INT NOT NULL,
    student_id INT NOT NULL,
    remarks TEXT,
    participation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE(activity_id, student_id)
);

-- 教师组表
CREATE TABLE IF NOT EXISTS teacher_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 组成员表（教师组成员）
CREATE TABLE IF NOT EXISTS group_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    teacher_id INT NOT NULL,
    FOREIGN KEY (group_id) REFERENCES teacher_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE(group_id, teacher_id)
);

-- 报告表
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    created_by INT NOT NULL,
    is_public BOOLEAN DEFAULT FALSE,
    report_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES teachers(id) ON DELETE CASCADE
);

-- 创建用户账号

-- 创建管理员账号 (密码: admin123)
INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) 
VALUES ('ADMIN001', '管理员', '用户', 'admin@example.com', '$2y$10$T0VUPmGpAaUbsUoyTvhSvecbYKcU7oW3/xNZSxtPYt8gplEVMu9SC', 1);

-- 创建普通教师账号 (密码: teacher123)
INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) 
VALUES ('T001', '张', '老师', 'teacher@example.com', '$2y$10$vC7rvlzMeZ6KTeKjAUWQCe.Cw2mVzCJVC0jyJQI3XS3ZmJg.UW3ce', 0);

-- 创建示例数据（可选）

-- 添加一些学生
INSERT INTO students (student_id, first_name, last_name, class) VALUES
('S001', '李', '明', '高一(1)班'),
('S002', '王', '华', '高一(1)班'),
('S003', '张', '军', '高一(2)班'),
('S004', '刘', '芳', '高一(2)班'),
('S005', '陈', '红', '高二(1)班');

-- 添加一些活动
INSERT INTO activities (title, description, activity_type, start_date, end_date, teacher_id) VALUES
('科学竞赛', '年度科学知识竞赛', 'academic', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1),
('篮球比赛', '校内篮球联赛', 'sports', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 2),
('艺术展览', '学生艺术作品展示', 'arts', DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 1);

-- 添加学生参与活动
INSERT INTO activity_participants (activity_id, student_id, remarks) VALUES
(1, 1, '表现优秀'),
(1, 2, '积极参与'),
(2, 3, '担任队长'),
(2, 4, '替补队员'),
(3, 5, '展出三幅画作');

-- 登录信息:
-- 管理员: admin@example.com / admin123
-- 教师: teacher@example.com / teacher123 
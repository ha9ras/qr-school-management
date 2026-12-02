CREATE TABLE Subjects (
    subject_id VARCHAR(50) PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL
);

CREATE TABLE Teachers (
    teacher_id VARCHAR(50) PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    qr_code VARCHAR(255)
);

CREATE TABLE Students (
    student_id VARCHAR(50) PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    final_grade DECIMAL(5,2) DEFAULT NULL,
    qr_code VARCHAR(255)
);

CREATE TABLE Classes (
    class_id VARCHAR(50) PRIMARY KEY,
    semester VARCHAR(20),
    subject_id VARCHAR(50),
    teacher_id VARCHAR(50),
    FOREIGN KEY (subject_id) REFERENCES Subjects(subject_id),
    FOREIGN KEY (teacher_id) REFERENCES Teachers(teacher_id)
);

CREATE TABLE Enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50),
    class_id VARCHAR(50),
    FOREIGN KEY (student_id) REFERENCES Students(student_id),
    FOREIGN KEY (class_id) REFERENCES Classes(class_id)
);

CREATE TABLE Exams (
    exam_id VARCHAR(50) PRIMARY KEY,
    exam_name VARCHAR(100),
    exam_date DATE,
    class_id VARCHAR(50),
    FOREIGN KEY (class_id) REFERENCES Classes(class_id)
);

CREATE TABLE Attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    date DATETIME,
    status VARCHAR(20),
    student_id VARCHAR(50),
    class_id VARCHAR(50),
    FOREIGN KEY (student_id) REFERENCES Students(student_id),
    FOREIGN KEY (class_id) REFERENCES Classes(class_id)
);

CREATE TABLE Grades (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    score DECIMAL(5,2),
    student_id VARCHAR(50),
    exam_id VARCHAR(50),
    FOREIGN KEY (student_id) REFERENCES Students(student_id),
    FOREIGN KEY (exam_id) REFERENCES Exams(exam_id)
);

-- ==========================================
-- SAMPLE SEED DATA
-- ==========================================

INSERT INTO Subjects (subject_id, subject_name) VALUES 
('SUB01', 'Mathematics'),
('SUB02', 'Science'),
('SUB03', 'History'),
('SUB04', 'English');

INSERT INTO Teachers (teacher_id, first_name, last_name, qr_code) VALUES 
('TCH001', 'John', 'Doe', 'TCH001_QR'),
('TCH002', 'Jane', 'Smith', 'TCH002_QR');

INSERT INTO Students (student_id, first_name, last_name, final_grade, qr_code) VALUES 
('STU001', 'Alice', 'Johnson', NULL, 'STU001_QR'),
('STU002', 'Bob', 'Williams', NULL, 'STU002_QR'),
('STU003', 'Charlie', 'Brown', NULL, 'STU003_QR'),
('STU004', 'David', 'Davis', NULL, 'STU004_QR'),
('STU005', 'Eve', 'Miller', NULL, 'STU005_QR');

INSERT INTO Classes (class_id, semester, subject_id, teacher_id) VALUES 
('CLS01', 'Fall 2026', 'SUB01', 'TCH001'),
('CLS02', 'Fall 2026', 'SUB02', 'TCH002'),
('CLS03', 'Fall 2026', 'SUB03', 'TCH001');

INSERT INTO Enrollments (student_id, class_id) VALUES 
('STU001', 'CLS01'), ('STU001', 'CLS02'),
('STU002', 'CLS01'), ('STU002', 'CLS03'),
('STU003', 'CLS02'), ('STU003', 'CLS03'),
('STU004', 'CLS01'), ('STU004', 'CLS02'),
('STU005', 'CLS03'), ('STU005', 'CLS01');

INSERT INTO Exams (exam_id, exam_name, exam_date, class_id) VALUES 
('EXM01', 'Math Midterm', '2026-10-15', 'CLS01'),
('EXM02', 'Science Midterm', '2026-10-16', 'CLS02'),
('EXM03', 'History Midterm', '2026-10-17', 'CLS03');

INSERT INTO Attendance (date, status, student_id, class_id) VALUES 
('2026-09-01', 'Present', 'STU001', 'CLS01'),
('2026-09-01', 'Present', 'STU002', 'CLS01'),
('2026-09-01', 'Absent', 'STU004', 'CLS01'),
('2026-09-01', 'Present', 'STU005', 'CLS01'),
('2026-09-02', 'Present', 'STU001', 'CLS02'),
('2026-09-02', 'Late', 'STU003', 'CLS02');

INSERT INTO Grades (score, student_id, exam_id) VALUES 
(85.50, 'STU001', 'EXM01'),
(92.00, 'STU002', 'EXM01'),
(78.00, 'STU004', 'EXM01'),
(88.50, 'STU005', 'EXM01'),
(95.00, 'STU001', 'EXM02'),
(89.00, 'STU003', 'EXM02');

-- ==========================================
-- ANALYTICAL VIEWS
-- ==========================================

CREATE VIEW vw_StudentPerformance AS
SELECT 
    s.first_name, s.last_name, 
    sub.subject_name, 
    AVG(g.score) AS average_score
FROM Students s
JOIN Grades g ON s.student_id = g.student_id
JOIN Exams e ON g.exam_id = e.exam_id
JOIN Classes c ON e.class_id = c.class_id
JOIN Subjects sub ON c.subject_id = sub.subject_id
GROUP BY s.student_id, s.first_name, s.last_name, sub.subject_name;

CREATE VIEW vw_AttendanceAlert AS
SELECT 
    s.first_name, s.last_name, 
    COUNT(a.status) AS total_absences
FROM Students s
JOIN Attendance a ON s.student_id = a.student_id
WHERE a.status = 'Absent'
GROUP BY s.student_id, s.first_name, s.last_name
HAVING COUNT(a.status) > 3;

CREATE VIEW vw_TeacherDashboard AS
SELECT 
    t.first_name AS teacher_name, 
    c.class_id, 
    c.semester,
    sub.subject_name
FROM Teachers t
JOIN Classes c ON t.teacher_id = c.teacher_id
JOIN Subjects sub ON c.subject_id = sub.subject_id;
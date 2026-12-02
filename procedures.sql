DELIMITER //

-- ==========================================
-- 1. The Scanner Procedure (sp_ProcessScan)
-- ==========================================
CREATE PROCEDURE sp_ProcessScan(IN scanned_qr VARCHAR(255))
BEGIN
    DECLARE found_id VARCHAR(50);
    DECLARE user_role VARCHAR(20);
    
    -- First, check if the QR belongs to a Teacher
    SELECT teacher_id INTO found_id 
    FROM Teachers 
    WHERE qr_code = scanned_qr LIMIT 1;
    
    IF found_id IS NOT NULL THEN
        SET user_role = 'Teacher';
        SELECT found_id AS UserID, user_role AS Role;
    ELSE
        -- If not a teacher, check if it's a Student
        SELECT student_id INTO found_id 
        FROM Students 
        WHERE qr_code = scanned_qr LIMIT 1;
        
        IF found_id IS NOT NULL THEN
            SET user_role = 'Student';
            
            -- Student found! Automatically log their attendance for today.
            -- Since the Attendance table requires a class_id, we will log them 
            -- as present for the first class they are enrolled in.
            INSERT INTO Attendance (date, status, student_id, class_id)
            SELECT CURDATE(), 'Present', found_id, class_id
            FROM Enrollments
            WHERE student_id = found_id
            LIMIT 1;
            
            SELECT found_id AS UserID, user_role AS Role;
        ELSE
            -- Invalid QR code (Not found in either table)
            SELECT NULL AS UserID, 'Invalid' AS Role;
        END IF;
    END IF;
END //

-- ==========================================
-- 2. The Grade Entry Procedure (sp_EnterGrade)
-- ==========================================
CREATE PROCEDURE sp_EnterGrade(
    IN p_score DECIMAL(5,2), 
    IN p_student_id VARCHAR(50), 
    IN p_exam_id VARCHAR(50)
)
BEGIN
    -- Securely insert the grade into the Grades table
    INSERT INTO Grades (score, student_id, exam_id)
    VALUES (p_score, p_student_id, p_exam_id);
END //

-- ==========================================
-- 3. The Final Grade Trigger (trg_CalcFinalGrade)
-- ==========================================
CREATE TRIGGER trg_CalcFinalGrade
AFTER INSERT ON Grades
FOR EACH ROW
BEGIN
    DECLARE new_avg DECIMAL(5,2);
    
    -- Calculate the new average score for the student who just received a grade
    SELECT AVG(score) INTO new_avg
    FROM Grades
    WHERE student_id = NEW.student_id;
    
    -- Update the final_grade column in the Students table automatically!
    UPDATE Students
    SET final_grade = new_avg
    WHERE student_id = NEW.student_id;
END //

DELIMITER ;

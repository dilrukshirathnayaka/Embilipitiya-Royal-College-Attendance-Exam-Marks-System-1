<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getConnection();
    echo "Connected successfully to MySQL server.<br>";

    // Read and execute schema
    $schemaPath = __DIR__ . '/database/schema.sql';
    if (!file_exists($schemaPath)) {
        die("schema.sql not found at $schemaPath");
    }
    $schemaSql = file_get_contents($schemaPath);
    // Execute raw SQL commands
    $db->exec($schemaSql);
    echo "Database schema created successfully.<br>";

    // Read and execute seed
    $seedPath = __DIR__ . '/database/seed.sql';
    if (!file_exists($seedPath)) {
        die("seed.sql not found at $seedPath");
    }
    $seedSql = file_get_contents($seedPath);
    $db->exec($seedSql);
    echo "Standard seed data inserted successfully.<br>";

    // Insert Default Accounts if not exists
    // 1. Admin
    $adminUserQuery = $db->query("SELECT id FROM users WHERE username = 'admin'");
    if (!$adminUserQuery->fetch()) {
        $adminPassword = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (username, password, role, email) VALUES (?, ?, 'admin', ?)");
        $stmt->execute(['admin', $adminPassword, 'admin@embilipitiyaroyal.lk']);
        echo "Default admin user created (Username: admin, Password: admin123)<br>";
    }

    // 2. Teacher
    $teacherUserQuery = $db->query("SELECT id FROM users WHERE username = 'teacher'");
    $teacherUserId = null;
    if (!$row = $teacherUserQuery->fetch()) {
        $teacherPassword = password_hash('teacher123', PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (username, password, role, email) VALUES (?, ?, 'teacher', ?)");
        $stmt->execute(['teacher', $teacherPassword, 'teacher@embilipitiyaroyal.lk']);
        $teacherUserId = $db->lastInsertId();
        echo "Default teacher user created (Username: teacher, Password: teacher123)<br>";
    } else {
        $teacherUserId = $row['id'];
    }

    // 3. Teacher Profile
    $teacherProfileQuery = $db->query("SELECT id FROM teachers WHERE user_id = $teacherUserId");
    $teacherId = null;
    if (!$row = $teacherProfileQuery->fetch()) {
        $stmt = $db->prepare("INSERT INTO teachers (user_id, teacher_number, full_name, email, contact_number, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $stmt->execute([
            $teacherUserId, 
            'T-2026-001', 
            'Mr. Kalinga Bandara', 
            'kalinga@embilipitiyaroyal.lk', 
            '0712345678'
        ]);
        $teacherId = $db->lastInsertId();
        echo "Teacher profile created for Mr. Kalinga Bandara.<br>";
    } else {
        $teacherId = $row['id'];
    }

    // Additional Teachers for dummy data
    $teacherCount = $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
    if ($teacherCount < 3) {
        $teachersData = [
            ['T-2026-002', 'Mrs. Sunethra Perera', 'sunethra@embilipitiyaroyal.lk', '0777123456'],
            ['T-2026-003', 'Mr. Ruwan Kumara', 'ruwan@embilipitiyaroyal.lk', '0729876543']
        ];
        
        foreach ($teachersData as $t) {
            // Create user
            $username = strtolower(explode(' ', $t[1])[1]);
            $pwd = password_hash('teacher123', PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO users (username, password, role, email) VALUES (?, ?, 'teacher', ?)");
            $stmt->execute([$username, $pwd, $t[2]]);
            $uId = $db->lastInsertId();

            $stmt = $db->prepare("INSERT INTO teachers (user_id, teacher_number, full_name, email, contact_number, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$uId, $t[0], $t[1], $t[2], $t[3]]);
        }
        echo "Additional teacher records seeded.<br>";
    }

    // Get active academic year
    $yearId = $db->query("SELECT id FROM academic_years WHERE is_active = 1 LIMIT 1")->fetchColumn();
    // Get grades and sections
    $grades = $db->query("SELECT id, name FROM grades")->fetchAll();
    $sections = $db->query("SELECT id, name FROM sections")->fetchAll();

    // Map grades and sections to classes and assign teacher
    $classCount = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
    if ($classCount == 0) {
        $allTeachers = $db->query("SELECT id FROM teachers")->fetchAll(PDO::FETCH_COLUMN);
        $i = 0;
        foreach ($grades as $g) {
            foreach ($sections as $s) {
                // Assign teachers round-robin
                $tId = $allTeachers[$i % count($allTeachers)];
                $stmt = $db->prepare("INSERT INTO classes (grade_id, section_id, teacher_id, academic_year_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$g['id'], $s['id'], $tId, $yearId]);
                $i++;
            }
        }
        echo "Classes for all Grades (1-11) and Sections (A, B, C) created and assigned class teachers.<br>";
    }

    // Seed Dummy Students & Class assignments
    $studentCount = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
    if ($studentCount == 0) {
        $dummyStudents = [
            // Admission No, Full Name, DOB, Gender, Address, Parent Name, Contact, Parent Email, Grade Name, Section Name
            ['S-2026-001', 'Sachin Ranasinghe', '2019-05-10', 'Male', '12, Royal Road, Embilipitiya', 'K. R. Ranasinghe', '0771234567', 'sachin.parent@example.com', 'Grade 1', 'A'],
            ['S-2026-002', 'Amaya De Silva', '2019-08-14', 'Female', '45, Lake View Road, Embilipitiya', 'D. De Silva', '0717654321', 'amaya.parent@example.com', 'Grade 1', 'A'],
            
            ['S-2026-003', 'Roshan Gunawardena', '2017-02-18', 'Male', '89, Temple Road, Embilipitiya', 'A. Gunawardena', '0721234567', 'roshan.parent@example.com', 'Grade 3', 'B'],
            ['S-2026-004', 'Nipuni Fernando', '2017-09-05', 'Female', '102, New Town, Embilipitiya', 'M. Fernando', '0781234567', 'nipuni.parent@example.com', 'Grade 3', 'B'],

            ['S-2026-005', 'Kasun Jayasinghe', '2014-04-20', 'Male', '34, Hospital Road, Embilipitiya', 'W. Jayasinghe', '0751234567', 'kasun.parent@example.com', 'Grade 6', 'A'],
            ['S-2026-006', 'Minoli Perera', '2014-11-12', 'Female', '67, High School Lane, Embilipitiya', 'J. Perera', '0761234567', 'minoli.parent@example.com', 'Grade 6', 'A'],

            ['S-2026-007', 'Dinuka Wijesinghe', '2010-03-15', 'Male', '15A, Circular Road, Embilipitiya', 'P. Wijesinghe', '0711122334', 'dinuka.parent@example.com', 'Grade 10', 'C'],
            ['S-2026-008', 'Sanduni Alwis', '2010-06-25', 'Female', '56, Forest Drive, Embilipitiya', 'K. Alwis', '0779988776', 'sanduni.parent@example.com', 'Grade 10', 'C']
        ];

        foreach ($dummyStudents as $s) {
            // Insert Student
            $stmt = $db->prepare("INSERT INTO students (admission_number, full_name, date_of_birth, gender, address, parent_name, parent_contact, parent_email, admission_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '2026-01-02', 'active')");
            $stmt->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7]]);
            $studentId = $db->lastInsertId();

            // Find class ID
            $classQuery = $db->prepare("
                SELECT c.id FROM classes c 
                JOIN grades g ON c.grade_id = g.id 
                JOIN sections sec ON c.section_id = sec.id 
                WHERE g.name = ? AND sec.name = ? AND c.academic_year_id = ?
            ");
            $classQuery->execute([$s[8], $s[9], $yearId]);
            $classId = $classQuery->fetchColumn();

            if ($classId) {
                // Enroll student
                $stmt = $db->prepare("INSERT INTO student_class (student_id, class_id, academic_year_id) VALUES (?, ?, ?)");
                $stmt->execute([$studentId, $classId, $yearId]);
            }
        }
        echo "Dummy students seeded and enrolled in classes.<br>";
    }

    // Allocate Subjects to teachers and assign electives for Grade 10 students
    // Let's assign aesthetic and elective choices to Grade 10 students
    $grade10Students = $db->query("
        SELECT s.id FROM students s
        JOIN student_class sc ON s.id = sc.student_id
        JOIN classes c ON sc.class_id = c.id
        JOIN grades g ON c.grade_id = g.id
        WHERE g.name = 'Grade 10'
    ")->fetchAll(PDO::FETCH_COLUMN);

    if (count($grade10Students) > 0) {
        // Find subject IDs for electives
        // Group 1: Geography (let's assign this to both)
        $subGeo = $db->query("SELECT id FROM subjects WHERE name = 'Geography' AND grade_range = '10-11'")->fetchColumn();
        // Group 2: Art (to first), Music (to second)
        $subArt = $db->query("SELECT id FROM subjects WHERE name = 'Art' AND grade_range = '10-11'")->fetchColumn();
        $subMusic = $db->query("SELECT id FROM subjects WHERE name = 'Music' AND grade_range = '10-11'")->fetchColumn();
        // Group 3: ICT (to first), Agriculture (to second)
        $subIct = $db->query("SELECT id FROM subjects WHERE name = 'ICT' AND grade_range = '10-11'")->fetchColumn();
        $subAgri = $db->query("SELECT id FROM subjects WHERE name = 'Agriculture' AND grade_range = '10-11'")->fetchColumn();

        if ($subGeo && $subArt && $subIct) {
            // Assign to Student 1 (Dinuka)
            $stmt = $db->prepare("INSERT IGNORE INTO student_subject_assignments (student_id, subject_id, academic_year_id) VALUES (?, ?, ?)");
            $stmt->execute([$grade10Students[0], $subGeo, $yearId]);
            $stmt->execute([$grade10Students[0], $subArt, $yearId]);
            $stmt->execute([$grade10Students[0], $subIct, $yearId]);
        }
        if ($subGeo && $subMusic && $subAgri) {
            // Assign to Student 2 (Sanduni)
            $stmt = $db->prepare("INSERT IGNORE INTO student_subject_assignments (student_id, subject_id, academic_year_id) VALUES (?, ?, ?)");
            $stmt->execute([$grade10Students[1], $subGeo, $yearId]);
            $stmt->execute([$grade10Students[1], $subMusic, $yearId]);
            $stmt->execute([$grade10Students[1], $subAgri, $yearId]);
        }
        echo "Elective subject assignments seeded for Grade 10 students.<br>";
    }

    // Allocate default teacher assignments for classes
    $classSubjectCount = $db->query("SELECT COUNT(*) FROM class_subjects")->fetchColumn();
    if ($classSubjectCount == 0) {
        $classes = $db->query("SELECT id, grade_id FROM classes")->fetchAll();
        $allTeachers = $db->query("SELECT id FROM teachers")->fetchAll(PDO::FETCH_COLUMN);
        
        $tIdx = 0;
        foreach ($classes as $cl) {
            $gradeId = $cl['grade_id'];
            $gradeName = $db->query("SELECT name FROM grades WHERE id = $gradeId")->fetchColumn();
            
            // Determine grade range
            $gradeRange = '';
            if ($gradeName == 'Grade 1' || $gradeName == 'Grade 2') {
                $gradeRange = '1-2';
            } elseif ($gradeName == 'Grade 3' || $gradeName == 'Grade 4' || $gradeName == 'Grade 5') {
                $gradeRange = '3-5';
            } elseif ($gradeName == 'Grade 6' || $gradeName == 'Grade 7' || $gradeName == 'Grade 8' || $gradeName == 'Grade 9') {
                $gradeRange = '6-9';
            } else {
                $gradeRange = '10-11';
            }

            // Get subjects for this grade range
            $stmt = $db->prepare("SELECT id FROM subjects WHERE grade_range = ?");
            $stmt->execute([$gradeRange]);
            $subs = $stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($subs as $subId) {
                // Assign subject teacher
                $teacherId = $allTeachers[$tIdx % count($allTeachers)];
                $stmtIns = $db->prepare("INSERT IGNORE INTO class_subjects (class_id, subject_id, teacher_id) VALUES (?, ?, ?)");
                $stmtIns->execute([$cl['id'], $subId, $teacherId]);
                $tIdx++;
            }
        }
        echo "Subjects mapped to classes and teachers assigned.<br>";
    }

    // Seed Practical evaluations for Grade 1 students (Sachin & Amaya)
    $grade1Students = $db->query("
        SELECT s.id, sc.class_id FROM students s
        JOIN student_class sc ON s.id = sc.student_id
        JOIN classes c ON sc.class_id = c.id
        JOIN grades g ON c.grade_id = g.id
        WHERE g.name = 'Grade 1'
    ")->fetchAll();

    $practicals = $db->query("SELECT id FROM practical_activities")->fetchAll(PDO::FETCH_COLUMN);
    $terms = $db->query("SELECT id FROM terms")->fetchAll(PDO::FETCH_COLUMN);

    $evalCount = $db->query("SELECT COUNT(*) FROM practical_evaluations")->fetchColumn();
    if ($evalCount == 0 && count($grade1Students) > 0) {
        foreach ($grade1Students as $stu) {
            foreach ($terms as $termId) {
                foreach ($practicals as $pId) {
                    $score = rand(7, 10);
                    $stmt = $db->prepare("INSERT INTO practical_evaluations (student_id, class_id, practical_activity_id, term_id, score, comments, entered_by) VALUES (?, ?, ?, ?, ?, 'Good progress in general classroom work.', 1)");
                    $stmt->execute([$stu['id'], $stu['class_id'], $pId, $termId, $score]);
                }
            }
        }
        echo "Practical evaluations seeded for Grade 1 students.<br>";
    }

    // Seed Mark entries for Grade 3 & Grade 10 students
    $gradedStudents = $db->query("
        SELECT s.id, sc.class_id, g.name as grade_name FROM students s
        JOIN student_class sc ON s.id = sc.student_id
        JOIN classes c ON sc.class_id = c.id
        JOIN grades g ON c.grade_id = g.id
        WHERE g.name IN ('Grade 3', 'Grade 10')
    ")->fetchAll();

    $marksCount = $db->query("SELECT COUNT(*) FROM marks")->fetchColumn();
    if ($marksCount == 0 && count($gradedStudents) > 0) {
        foreach ($gradedStudents as $stu) {
            $gradeName = $stu['grade_name'];
            $gradeRange = ($gradeName == 'Grade 3') ? '3-5' : '10-11';
            
            // Get all subjects
            if ($gradeRange == '3-5') {
                $stmt = $db->prepare("SELECT id, is_group_subject FROM subjects WHERE grade_range = '3-5'");
                $stmt->execute();
                $subjectsToMark = $stmt->fetchAll();
            } else {
                // For Grade 10, include core subjects + assigned group subjects
                $stmt = $db->prepare("
                    SELECT id, is_group_subject FROM subjects 
                    WHERE grade_range = '10-11' AND is_group_subject = 0
                    UNION
                    SELECT s.id, s.is_group_subject FROM subjects s
                    JOIN student_subject_assignments ssa ON s.id = ssa.subject_id
                    WHERE ssa.student_id = ? AND ssa.academic_year_id = ?
                ");
                $stmt->execute([$stu['id'], $yearId]);
                $subjectsToMark = $stmt->fetchAll();
            }

            foreach ($terms as $termId) {
                foreach ($subjectsToMark as $sub) {
                    // Enter dummy marks
                    // Sachin: 80-95, other students variable
                    $baseMark = ($stu['id'] % 2 == 0) ? 65 : 82;
                    $markVal = rand($baseMark - 10, min(100, $baseMark + 15));
                    
                    $stmtIns = $db->prepare("INSERT INTO marks (student_id, class_id, subject_id, term_id, mark, entered_by) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmtIns->execute([$stu['id'], $stu['class_id'], $sub['id'], $termId, $markVal]);
                }
            }
        }
        echo "Exam marks seeded for Grade 3 & Grade 10 students.<br>";
    }

    // Seed Attendance records for the last 30 days
    $allEnrolledStudents = $db->query("SELECT student_id, class_id FROM student_class")->fetchAll();
    $attCount = $db->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
    if ($attCount == 0 && count($allEnrolledStudents) > 0) {
        $today = new DateTime();
        $statuses = ['Present', 'Present', 'Present', 'Present', 'Present', 'Present', 'Present', 'Absent', 'Leave', 'Present']; // 80% present rate

        for ($d = 0; $d < 30; $d++) {
            $dateStr = $today->format('Y-m-d');
            // Skip weekends
            $dayOfWeek = $today->format('N');
            if ($dayOfWeek < 6) {
                foreach ($allEnrolledStudents as $stu) {
                    $status = $statuses[rand(0, count($statuses) - 1)];
                    $stmt = $db->prepare("INSERT IGNORE INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, 1)");
                    $stmt->execute([$stu['student_id'], $stu['class_id'], $dateStr, $status]);
                }
            }
            $today->modify('-1 day');
        }
        echo "30 days of attendance logs seeded for all students.<br>";
    }

    echo "<br><b>Database setup and seeding completed successfully!</b>";
} catch (Exception $e) {
    die("<br><b>Error occurred during database setup:</b> " . $e->getMessage());
}

<?php
require_once __DIR__ . '/../../config/database.php';

class ReportModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // --- RANKINGS ENGINE ---

    public function generateRankings($classId, $termId) {
        $this->db->beginTransaction();
        try {
            // Get class details
            $stmtClass = $this->db->prepare("SELECT grade_id, academic_year_id FROM classes WHERE id = ?");
            $stmtClass->execute([$classId]);
            $classInfo = $stmtClass->fetch();
            if (!$classInfo) {
                throw new Exception("Class not found");
            }
            $gradeId = $classInfo['grade_id'];
            $yearId = $classInfo['academic_year_id'];

            // Get all active students enrolled in this class
            $stmtStudents = $this->db->prepare("
                SELECT s.id 
                FROM students s
                JOIN student_class sc ON s.id = sc.student_id
                WHERE sc.class_id = ? AND s.status = 'active'
            ");
            $stmtStudents->execute([$classId]);
            $students = $stmtStudents->fetchAll(PDO::FETCH_COLUMN);

            if (empty($students)) {
                $this->db->commit();
                return true;
            }

            // Calculate term totals & averages for each student
            $studentResults = [];
            foreach ($students as $stuId) {
                // Get marks sum and average
                $stmtMarks = $this->db->prepare("
                    SELECT SUM(mark) as total, AVG(mark) as average, COUNT(mark) as sub_count
                    FROM marks 
                    WHERE student_id = ? AND class_id = ? AND term_id = ?
                ");
                $stmtMarks->execute([$stuId, $classId, $termId]);
                $marks = $stmtMarks->fetch();

                $total = $marks['total'] !== null ? floatval($marks['total']) : 0.00;
                $average = $marks['average'] !== null ? floatval($marks['average']) : 0.00;
                $subCount = intval($marks['sub_count']);

                // Get previous term ID (if current term is Term 2, previous is Term 1, etc.)
                $prevTermId = null;
                $stmtTerm = $this->db->prepare("SELECT id, name FROM terms WHERE id = ?");
                $stmtTerm->execute([$termId]);
                $termName = $stmtTerm->fetchColumn(1);
                
                if ($termName === 'Term 2') {
                    $prevTermId = $this->db->query("SELECT id FROM terms WHERE name = 'Term 1'")->fetchColumn();
                } elseif ($termName === 'Term 3') {
                    $prevTermId = $this->db->query("SELECT id FROM terms WHERE name = 'Term 2'")->fetchColumn();
                }

                // Get previous rank if exists
                $prevRank = null;
                if ($prevTermId) {
                    $stmtPrevRank = $this->db->prepare("SELECT class_rank FROM rankings WHERE student_id = ? AND class_id = ? AND term_id = ?");
                    $stmtPrevRank->execute([$stuId, $classId, $prevTermId]);
                    $prevRankVal = $stmtPrevRank->fetchColumn();
                    if ($prevRankVal) {
                        $prevRank = intval($prevRankVal);
                    }
                }

                $studentResults[] = [
                    'student_id' => $stuId,
                    'total_marks' => $total,
                    'average_marks' => $average,
                    'previous_rank' => $prevRank,
                    'sub_count' => $subCount
                ];
            }

            // Sort by Total Marks DESC, then Average Marks DESC
            usort($studentResults, function($a, $b) {
                if ($a['total_marks'] == $b['total_marks']) {
                    return ($b['average_marks'] <=> $a['average_marks']);
                }
                return ($b['total_marks'] <=> $a['total_marks']);
            });

            // Assign ranks (Class Ranks)
            $rank = 1;
            foreach ($studentResults as &$res) {
                // Determine rank change
                $posChange = null;
                if ($res['previous_rank'] !== null) {
                    $posChange = $res['previous_rank'] - $rank; // positive value is improvement, negative is decline
                }

                $res['class_rank'] = $rank;
                $res['position_change'] = $posChange;

                // Save/update class rank temporarily
                $stmtSave = $this->db->prepare("
                    INSERT INTO rankings (student_id, class_id, term_id, total_marks, average_marks, class_rank, grade_rank, previous_rank, position_change)
                    VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        total_marks = VALUES(total_marks),
                        average_marks = VALUES(average_marks),
                        class_rank = VALUES(class_rank),
                        previous_rank = VALUES(previous_rank),
                        position_change = VALUES(position_change)
                ");
                $stmtSave->execute([
                    $res['student_id'],
                    $classId,
                    $termId,
                    $res['total_marks'],
                    $res['average_marks'],
                    $res['class_rank'],
                    $res['previous_rank'],
                    $res['position_change']
                ]);

                $rank++;
            }

            // --- GRADE WIDE RANKING CALCULATION ---
            // Find all classes in this grade for the current academic year
            $stmtGradeClasses = $this->db->prepare("SELECT id FROM classes WHERE grade_id = ? AND academic_year_id = ?");
            $stmtGradeClasses->execute([$gradeId, $yearId]);
            $gradeClassIds = $stmtGradeClasses->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($gradeClassIds)) {
                // Get rankings records for all students across these classes for the current term
                $inClause = implode(',', array_fill(0, count($gradeClassIds), '?'));
                $stmtGradeRankQuery = $this->db->prepare("
                    SELECT id, student_id, total_marks, average_marks 
                    FROM rankings 
                    WHERE term_id = ? AND class_id IN ($inClause)
                    ORDER BY total_marks DESC, average_marks DESC
                ");
                
                $execParams = array_merge([$termId], $gradeClassIds);
                $stmtGradeRankQuery->execute($execParams);
                $gradeRankings = $stmtGradeRankQuery->fetchAll();

                $gRank = 1;
                $stmtUpdateGradeRank = $this->db->prepare("UPDATE rankings SET grade_rank = ? WHERE id = ?");
                foreach ($gradeRankings as $gRecord) {
                    $stmtUpdateGradeRank->execute([$gRank, $gRecord['id']]);
                    $gRank++;
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // --- REPORT CARD DATA EXTRACTION ---

    public function getStudentReportCardData($studentId, $classId, $termId) {
        // 1. Basic Student Info
        $stmtStudent = $this->db->prepare("
            SELECT s.*, c.id as class_id, c.academic_year_id, g.name as grade_name, sec.name as section_name, ay.year as academic_year, t.full_name as class_teacher_name
            FROM students s
            JOIN student_class sc ON s.id = sc.student_id
            JOIN classes c ON sc.class_id = c.id
            JOIN grades g ON c.grade_id = g.id
            JOIN sections sec ON c.section_id = sec.id
            JOIN academic_years ay ON sc.academic_year_id = ay.id
            LEFT JOIN teachers t ON c.teacher_id = t.id
            WHERE s.id = ? AND sc.class_id = ? AND s.status = 'active'
        ");
        $stmtStudent->execute([$studentId, $classId]);
        $student = $stmtStudent->fetch();

        if (!$student) {
            return null;
        }

        $gradeName = $student['grade_name'];
        $isPracticalBased = ($gradeName === 'Grade 1' || $gradeName === 'Grade 2');
        $academicYearId = $student['academic_year_id'];

        $data = [
            'student' => $student,
            'is_practical_based' => $isPracticalBased,
            'term_id' => $termId,
            'summary' => [
                'total_marks' => 0.00,
                'average_marks' => 0.00,
                'class_rank' => '-',
                'grade_rank' => '-',
                'position_change' => null
            ]
        ];

        // 3. Attendance Details for the selected term
        $stmtAtt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_days
            FROM attendance a
            WHERE student_id = ? AND class_id = ?
        ");
        $stmtAtt->execute([$studentId, $classId]);
        $att = $stmtAtt->fetch();
        
        $totalDays = intval($att['total_days']);
        $presentDays = intval($att['present_days']);
        $absentDays = intval($att['absent_days']);
        $leaveDays = intval($att['leave_days']);
        
        $attPercent = 100.0;
        if ($totalDays > 0) {
            $attPercent = ($presentDays / $totalDays) * 100;
        }
        
        $data['attendance'] = [
            'total_days' => $totalDays,
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'leave_days' => $leaveDays,
            'percentage' => round($attPercent, 1)
        ];
        $data['attendance_percentage'] = round($attPercent, 1);

        // 4. Performance data
        if ($isPracticalBased) {
            // Practical Evaluation Scores mapped to subjects key for reports listing compatibility
            $stmtEval = $this->db->prepare("
                SELECT 
                    pa.name as subject_name,
                    pe.score as mark,
                    pe.comments
                FROM practical_activities pa
                LEFT JOIN practical_evaluations pe ON pa.id = pe.practical_activity_id AND pe.student_id = ? AND pe.class_id = ? AND pe.term_id = ?
                ORDER BY pa.name
            ");
            $stmtEval->execute([$studentId, $classId, $termId]);
            $data['subjects'] = $stmtEval->fetchAll();
            $data['practical_evaluations'] = $data['subjects'];
        } else {
            // Written Mark details
            $gradeRange = ($gradeName === 'Grade 3' || $gradeName === 'Grade 4' || $gradeName === 'Grade 5') ? '3-5' : 
                          (($gradeName === 'Grade 6' || $gradeName === 'Grade 7' || $gradeName === 'Grade 8' || $gradeName === 'Grade 9') ? '6-9' : '10-11');

            if ($gradeRange === '10-11') {
                $stmtSubjects = $this->db->prepare("
                    SELECT 
                        s.name as subject_name,
                        m.mark,
                        t.full_name as teacher_name
                    FROM subjects s
                    LEFT JOIN student_subject_assignments ssa ON s.id = ssa.subject_id AND ssa.student_id = ? AND ssa.academic_year_id = ?
                    LEFT JOIN class_subjects cs ON s.id = cs.subject_id AND cs.class_id = ?
                    LEFT JOIN teachers t ON cs.teacher_id = t.id
                    LEFT JOIN marks m ON s.id = m.subject_id AND m.student_id = ? AND m.class_id = ? AND m.term_id = ?
                    WHERE s.grade_range = '10-11' AND (s.is_group_subject = 0 OR ssa.id IS NOT NULL)
                    ORDER BY s.is_group_subject, s.name
                ");
                $stmtSubjects->execute([$studentId, $academicYearId, $classId, $studentId, $classId, $termId]);
            } else {
                $stmtSubjects = $this->db->prepare("
                    SELECT 
                        s.name as subject_name,
                        m.mark,
                        t.full_name as teacher_name
                    FROM class_subjects cs
                    JOIN subjects s ON cs.subject_id = s.id
                    LEFT JOIN teachers t ON cs.teacher_id = t.id
                    LEFT JOIN marks m ON s.id = m.subject_id AND m.student_id = ? AND m.class_id = ? AND m.term_id = ?
                    WHERE cs.class_id = ?
                    ORDER BY s.name
                ");
                $stmtSubjects->execute([$studentId, $classId, $termId, $classId]);
            }
            $data['subjects'] = $stmtSubjects->fetchAll();

            // 5. Ranking Details for the selected term
            $stmtRank = $this->db->prepare("
                SELECT * FROM rankings 
                WHERE student_id = ? AND class_id = ? AND term_id = ?
            ");
            $stmtRank->execute([$studentId, $classId, $termId]);
            $rankDetails = $stmtRank->fetch();
            
            $data['rank_details'] = $rankDetails;
            $data['summary'] = $rankDetails ?: [
                'total_marks' => 0.00,
                'average_marks' => 0.00,
                'class_rank' => '-',
                'grade_rank' => '-',
                'position_change' => null
            ];
        }

        // 6. Report Comments (as row array to support array accesses in view)
        $stmtComment = $this->db->prepare("
            SELECT * FROM report_comments 
            WHERE student_id = ? AND class_id = ? AND term_id = ?
        ");
        $stmtComment->execute([$studentId, $classId, $termId]);
        $data['comments'] = $stmtComment->fetch() ?: ['comments' => ''];

        return $data;
    }

    public function saveComments($studentId, $classId, $termId, $comments) {
        $stmt = $this->db->prepare("
            INSERT INTO report_comments (student_id, class_id, term_id, comments)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE comments = VALUES(comments)
        ");
        return $stmt->execute([$studentId, $classId, $termId, cleanInput($comments)]);
    }

    public function getClassPerformanceSummary($classId, $termId) {
        // First check if the class is primary (Grade 1 or 2)
        $stmtClass = $this->db->prepare("
            SELECT g.name 
            FROM classes c
            JOIN grades g ON c.grade_id = g.id
            WHERE c.id = ?
        ");
        $stmtClass->execute([$classId]);
        $gradeName = $stmtClass->fetchColumn();
        
        $isPrimary = ($gradeName === 'Grade 1' || $gradeName === 'Grade 2');
        
        if ($isPrimary) {
            // Fetch performance based on practical evaluations
            $stmt = $this->db->prepare("
                SELECT 
                    s.id as student_id,
                    s.admission_number,
                    s.full_name,
                    COUNT(pe.id) as total_evals,
                    AVG(pe.score) as avg_score,
                    (
                        SELECT COALESCE((SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 100.0)
                        FROM attendance 
                        WHERE student_id = s.id AND class_id = ?
                    ) as attendance_percentage
                FROM students s
                JOIN student_class sc ON s.id = sc.student_id
                LEFT JOIN practical_evaluations pe ON s.id = pe.student_id AND pe.class_id = ? AND pe.term_id = ?
                WHERE sc.class_id = ? AND s.status = 'active'
                GROUP BY s.id, s.admission_number, s.full_name
                ORDER BY avg_score DESC, s.full_name ASC
            ");
            $stmt->execute([$classId, $classId, $termId, $classId]);
            return $stmt->fetchAll();
        } else {
            // Return rankings for all students in class sorted by rank
            $stmt = $this->db->prepare("
                SELECT r.*, s.admission_number, s.full_name,
                    (
                        SELECT COALESCE((SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 100.0)
                        FROM attendance 
                        WHERE student_id = s.id AND class_id = ?
                    ) as attendance_percentage
                FROM rankings r
                JOIN students s ON r.student_id = s.id
                WHERE r.class_id = ? AND r.term_id = ?
                ORDER BY r.class_rank
            ");
            $stmt->execute([$classId, $classId, $termId]);
            return $stmt->fetchAll();
        }
    }
}

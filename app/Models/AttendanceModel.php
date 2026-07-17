<?php
require_once __DIR__ . '/../../config/database.php';

class AttendanceModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAttendanceByDate($classId, $date) {
        // Returns all active students in the class with their attendance status on that date (if any)
        $stmt = $this->db->prepare("
            SELECT s.id as student_id, s.admission_number, s.full_name, s.gender, s.photo, a.status, a.id as attendance_id
            FROM students s
            JOIN student_class sc ON s.id = sc.student_id
            LEFT JOIN attendance a ON s.id = a.student_id AND a.class_id = ? AND a.date = ?
            WHERE sc.class_id = ? AND s.status = 'active'
            ORDER BY s.full_name
        ");
        $stmt->execute([$classId, $date, $classId]);
        return $stmt->fetchAll();
    }

    public function saveAttendance($classId, $date, $records, $markedBy) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO attendance (student_id, class_id, date, status, marked_by)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)
            ");
            
            foreach ($records as $studentId => $status) {
                if (in_array($status, ['Present', 'Absent', 'Leave'])) {
                    $stmt->execute([$studentId, $classId, $date, $status, $markedBy]);
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getStudentStats($studentId, $classId) {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_count
            FROM attendance
            WHERE student_id = ? AND class_id = ?
        ");
        $stmt->execute([$studentId, $classId]);
        $stats = $stmt->fetch();
        
        $percentage = 0;
        if ($stats['total_days'] > 0) {
            $percentage = ($stats['present_count'] / $stats['total_days']) * 100;
        }
        $stats['percentage'] = round($percentage, 1);
        return $stats;
    }

    public function getClassStats($classId, $startDate = null, $endDate = null) {
        // Return average daily attendance percentage for class
        $sql = "SELECT 
                    COUNT(*) as total_records,
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count
                FROM attendance
                WHERE class_id = ?";
        
        $params = [$classId];
        if ($startDate && $endDate) {
            $sql .= " AND date BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();

        $percentage = 0;
        if ($res['total_records'] > 0) {
            $percentage = ($res['present_count'] / $res['total_records']) * 100;
        }
        return round($percentage, 1);
    }

    public function getLowAttendanceStudents($classId, $threshold = 80.00) {
        // Get list of active students in class whose attendance is below threshold
        $stmt = $this->db->prepare("
            SELECT s.id, s.admission_number, s.full_name, sc.class_id
            FROM students s
            JOIN student_class sc ON s.id = sc.student_id
            WHERE sc.class_id = ? AND s.status = 'active'
        ");
        $stmt->execute([$classId]);
        $students = $stmt->fetchAll();

        $lowAttendance = [];
        foreach ($students as $stu) {
            $stats = $this->getStudentStats($stu['id'], $classId);
            // Only flag if there are at least 5 school days recorded to avoid flagging new records
            if ($stats['total_days'] >= 3 && $stats['percentage'] < $threshold) {
                $stu['percentage'] = $stats['percentage'];
                $stu['present_days'] = $stats['present_count'];
                $stu['total_days'] = $stats['total_days'];
                $lowAttendance[] = $stu;
            }
        }
        return $lowAttendance;
    }

    public function getMonthlyGrid($classId, $year, $month) {
        // Fetch all attendance for a class in a given month/year
        $startDate = "$year-$month-01";
        $endDate = date("Y-m-t", strtotime($startDate));

        $stmt = $this->db->prepare("
            SELECT student_id, date, status 
            FROM attendance 
            WHERE class_id = ? AND date BETWEEN ? AND ?
        ");
        $stmt->execute([$classId, $startDate, $endDate]);
        $rows = $stmt->fetchAll();

        // Structure as: [student_id => [ '2026-03-01' => 'Present', ... ]]
        $grid = [];
        foreach ($rows as $row) {
            $grid[$row['student_id']][$row['date']] = $row['status'];
        }
        return $grid;
    }
}

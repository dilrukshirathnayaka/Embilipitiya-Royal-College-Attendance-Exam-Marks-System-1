<?php
require_once __DIR__ . '/../../config/database.php';

class StudentModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll($filters = [], $limit = 50, $offset = 0) {
        $sql = "SELECT s.*, c.id as class_id, g.name as grade_name, sec.name as section_name, ay.year as academic_year 
                FROM students s 
                LEFT JOIN student_class sc ON s.id = sc.student_id 
                LEFT JOIN classes c ON sc.class_id = c.id 
                LEFT JOIN grades g ON c.grade_id = g.id 
                LEFT JOIN sections sec ON c.section_id = sec.id 
                LEFT JOIN academic_years ay ON sc.academic_year_id = ay.id 
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['search'])) {
            $sql .= " AND (s.full_name LIKE ? OR s.admission_number LIKE ?)";
            $params[] = "%" . $filters['search'] . "%";
            $params[] = "%" . $filters['search'] . "%";
        }
        if (!empty($filters['grade_id'])) {
            $sql .= " AND c.grade_id = ?";
            $params[] = $filters['grade_id'];
        }
        if (!empty($filters['section_id'])) {
            $sql .= " AND c.section_id = ?";
            $params[] = $filters['section_id'];
        }
        if (!empty($filters['academic_year_id'])) {
            $sql .= " AND (sc.academic_year_id = ? OR sc.academic_year_id IS NULL)";
            $params[] = $filters['academic_year_id'];
        } else {
            // Default to active academic year if no year is specified but a class filter exists
            $sql .= " AND (ay.is_active = 1 OR sc.academic_year_id IS NULL)";
        }
        if (!empty($filters['status'])) {
            $sql .= " AND s.status = ?";
            $params[] = $filters['status'];
        }

        $sql .= " ORDER BY g.id, sec.id, s.full_name LIMIT ? OFFSET ?";
        
        $stmt = $this->db->prepare($sql);
        
        // Bind parameters
        $i = 1;
        foreach ($params as $param) {
            $stmt->bindValue($i++, $param);
        }
        $stmt->bindValue($i++, (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue($i++, (int)$offset, PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCount($filters = []) {
        $sql = "SELECT COUNT(DISTINCT s.id) 
                FROM students s 
                LEFT JOIN student_class sc ON s.id = sc.student_id 
                LEFT JOIN classes c ON sc.class_id = c.id 
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['search'])) {
            $sql .= " AND (s.full_name LIKE ? OR s.admission_number LIKE ?)";
            $params[] = "%" . $filters['search'] . "%";
            $params[] = "%" . $filters['search'] . "%";
        }
        if (!empty($filters['grade_id'])) {
            $sql .= " AND c.grade_id = ?";
            $params[] = $filters['grade_id'];
        }
        if (!empty($filters['section_id'])) {
            $sql .= " AND c.section_id = ?";
            $params[] = $filters['section_id'];
        }
        if (!empty($filters['academic_year_id'])) {
            $sql .= " AND sc.academic_year_id = ?";
            $params[] = $filters['academic_year_id'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND s.status = ?";
            $params[] = $filters['status'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT s.*, sc.class_id, c.grade_id, c.section_id, g.name as grade_name, sec.name as section_name, ay.year as academic_year, ay.id as academic_year_id
            FROM students s 
            LEFT JOIN student_class sc ON s.id = sc.student_id 
            LEFT JOIN classes c ON sc.class_id = c.id 
            LEFT JOIN grades g ON c.grade_id = g.id 
            LEFT JOIN sections sec ON c.section_id = sec.id
            LEFT JOIN academic_years ay ON sc.academic_year_id = ay.id
            WHERE s.id = ? 
            ORDER BY ay.is_active DESC, sc.id DESC LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByClass($classId) {
        $stmt = $this->db->prepare("
            SELECT s.* 
            FROM students s
            JOIN student_class sc ON s.id = sc.student_id
            WHERE sc.class_id = ? AND s.status = 'active'
            ORDER BY s.full_name
        ");
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }

    public function create($data, $classId = null, $academicYearId = null) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO students (admission_number, full_name, date_of_birth, gender, address, parent_name, parent_contact, parent_email, photo, admission_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['admission_number'],
                $data['full_name'],
                $data['date_of_birth'],
                $data['gender'],
                $data['address'],
                $data['parent_name'],
                $data['parent_contact'],
                $data['parent_email'] ?? null,
                $data['photo'] ?? null,
                $data['admission_date'],
                $data['status']
            ]);
            $studentId = $this->db->lastInsertId();

            if ($classId && $academicYearId) {
                $this->enrollInClass($studentId, $classId, $academicYearId);
            }

            $this->db->commit();
            return $studentId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update($id, $data, $classId = null, $academicYearId = null) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                UPDATE students SET 
                    admission_number = ?, 
                    full_name = ?, 
                    date_of_birth = ?, 
                    gender = ?, 
                    address = ?, 
                    parent_name = ?, 
                    parent_contact = ?, 
                    parent_email = ?, 
                    photo = COALESCE(?, photo), 
                    admission_date = ?, 
                    status = ? 
                WHERE id = ?
            ");
            $stmt->execute([
                $data['admission_number'],
                $data['full_name'],
                $data['date_of_birth'],
                $data['gender'],
                $data['address'],
                $data['parent_name'],
                $data['parent_contact'],
                $data['parent_email'] ?? null,
                $data['photo'] ?? null,
                $data['admission_date'],
                $data['status'],
                $id
            ]);

            if ($classId && $academicYearId) {
                // Check if already enrolled in this academic year
                $stmtCheck = $this->db->prepare("SELECT id FROM student_class WHERE student_id = ? AND academic_year_id = ?");
                $stmtCheck->execute([$id, $academicYearId]);
                $exists = $stmtCheck->fetch();

                if ($exists) {
                    $stmtUpdate = $this->db->prepare("UPDATE student_class SET class_id = ? WHERE student_id = ? AND academic_year_id = ?");
                    $stmtUpdate->execute([$classId, $id, $academicYearId]);
                } else {
                    $this->enrollInClass($id, $classId, $academicYearId);
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function enrollInClass($studentId, $classId, $academicYearId) {
        $stmt = $this->db->prepare("INSERT INTO student_class (student_id, class_id, academic_year_id) VALUES (?, ?, ?)
                                    ON DUPLICATE KEY UPDATE class_id = ?");
        return $stmt->execute([$studentId, $classId, $academicYearId, $classId]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM students WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // Elective subjects (Grades 10-11 groups)
    public function getAssignedElectives($studentId, $academicYearId) {
        $stmt = $this->db->prepare("
            SELECT s.* FROM subjects s
            JOIN student_subject_assignments ssa ON s.id = ssa.subject_id
            WHERE ssa.student_id = ? AND ssa.academic_year_id = ?
        ");
        $stmt->execute([$studentId, $academicYearId]);
        return $stmt->fetchAll();
    }

    public function assignElectives($studentId, $subjectIds, $academicYearId) {
        $this->db->beginTransaction();
        try {
            // Delete current assignments for this student and year
            $stmtDel = $this->db->prepare("
                DELETE ssa FROM student_subject_assignments ssa
                JOIN subjects s ON ssa.subject_id = s.id
                WHERE ssa.student_id = ? AND ssa.academic_year_id = ?
            ");
            $stmtDel->execute([$studentId, $academicYearId]);

            // Insert new ones
            if (!empty($subjectIds)) {
                $stmtIns = $this->db->prepare("INSERT INTO student_subject_assignments (student_id, subject_id, academic_year_id) VALUES (?, ?, ?)");
                foreach ($subjectIds as $subId) {
                    if ($subId > 0) {
                        $stmtIns->execute([$studentId, $subId, $academicYearId]);
                    }
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getByAdmissionNumber($admissionNumber) {
        $stmt = $this->db->prepare("
            SELECT s.*, sc.class_id, c.grade_id, c.section_id, g.name as grade_name, sec.name as section_name, ay.year as academic_year, ay.id as academic_year_id
            FROM students s 
            LEFT JOIN student_class sc ON s.id = sc.student_id 
            LEFT JOIN classes c ON sc.class_id = c.id 
            LEFT JOIN grades g ON c.grade_id = g.id 
            LEFT JOIN sections sec ON c.section_id = sec.id
            LEFT JOIN academic_years ay ON sc.academic_year_id = ay.id
            WHERE s.admission_number = ? AND s.status = 'active'
            ORDER BY ay.is_active DESC, sc.id DESC LIMIT 1
        ");
        $stmt->execute([$admissionNumber]);
        return $stmt->fetch();
    }
}

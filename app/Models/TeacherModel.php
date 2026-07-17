<?php
require_once __DIR__ . '/../../config/database.php';

class TeacherModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll() {
        return $this->db->query("SELECT t.*, u.username FROM teachers t 
                                LEFT JOIN users u ON t.user_id = u.id 
                                ORDER BY t.full_name")->fetchAll();
    }

    public function getActiveTeachers() {
        return $this->db->query("SELECT * FROM teachers WHERE status = 'active' ORDER BY full_name")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT t.*, u.username FROM teachers t 
                                    LEFT JOIN users u ON t.user_id = u.id 
                                    WHERE t.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByUserId($userId) {
        $stmt = $this->db->prepare("SELECT * FROM teachers WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO teachers (teacher_number, full_name, email, contact_number, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['teacher_number'],
            $data['full_name'],
            $data['email'],
            $data['contact_number'],
            $data['status']
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE teachers SET teacher_number = ?, full_name = ?, email = ?, contact_number = ?, status = ? WHERE id = ?");
        return $stmt->execute([
            $data['teacher_number'],
            $data['full_name'],
            $data['email'],
            $data['contact_number'],
            $data['status'],
            $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM teachers WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

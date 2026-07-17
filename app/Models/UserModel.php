<?php
require_once __DIR__ . '/../../config/database.php';

class UserModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function authenticate($username, $password) {
        $stmt = $this->db->prepare("SELECT u.*, t.full_name as teacher_name FROM users u 
                                    LEFT JOIN teachers t ON u.id = t.user_id 
                                    WHERE u.username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT u.*, t.full_name as teacher_name FROM users u 
                                    LEFT JOIN teachers t ON u.id = t.user_id 
                                    WHERE u.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getTeachersWithNoUsers() {
        // Return teachers who don't have a login account mapped yet
        return $this->db->query("SELECT id, full_name, email FROM teachers WHERE user_id IS NULL AND status = 'active'")->fetchAll();
    }

    public function getAllUsers() {
        return $this->db->query("SELECT u.*, t.full_name as teacher_name FROM users u 
                                LEFT JOIN teachers t ON u.id = t.user_id 
                                ORDER BY u.role, u.username")->fetchAll();
    }

    public function create($username, $password, $role, $email, $teacherId = null) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO users (username, password, role, email) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $hashed, $role, $email]);
            $userId = $this->db->lastInsertId();

            if ($role === 'teacher' && $teacherId) {
                $stmtTeacher = $this->db->prepare("UPDATE teachers SET user_id = ? WHERE id = ?");
                $stmtTeacher->execute([$userId, $teacherId]);
            }
            $this->db->commit();
            return $userId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update($id, $username, $email, $password = null) {
        if ($password) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $this->db->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
            return $stmt->execute([$username, $email, $hashed, $id]);
        } else {
            $stmt = $this->db->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            return $stmt->execute([$username, $email, $id]);
        }
    }

    public function delete($id) {
        $this->db->beginTransaction();
        try {
            // Dissociate any teacher first
            $stmtTeacher = $this->db->prepare("UPDATE teachers SET user_id = NULL WHERE user_id = ?");
            $stmtTeacher->execute([$id]);

            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}

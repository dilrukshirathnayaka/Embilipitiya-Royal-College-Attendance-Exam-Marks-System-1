<?php
require_once __DIR__ . '/../../config/database.php';

class LogModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getLogs($search = null, $limit = 100, $offset = 0) {
        $sql = "SELECT l.*, u.username FROM activity_logs l 
                LEFT JOIN users u ON l.user_id = u.id";
        $params = [];
        if (!empty($search)) {
            $sql .= " WHERE l.action LIKE ? OR l.details LIKE ? OR u.username LIKE ?";
            $params[] = "%" . $search . "%";
            $params[] = "%" . $search . "%";
            $params[] = "%" . $search . "%";
        }
        $sql .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
        
        $stmt = $this->db->prepare($sql);
        $i = 1;
        foreach ($params as $p) {
            $stmt->bindValue($i++, $p);
        }
        $stmt->bindValue($i++, (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue($i++, (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCount($search = null) {
        if (!empty($search)) {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM activity_logs l 
                LEFT JOIN users u ON l.user_id = u.id 
                WHERE l.action LIKE ? OR l.details LIKE ? OR u.username LIKE ?
            ");
            $stmt->execute(["%" . $search . "%", "%" . $search . "%", "%" . $search . "%"]);
            return $stmt->fetchColumn();
        }
        return $this->db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
    }

    public function clearAll() {
        return $this->db->exec("TRUNCATE TABLE activity_logs");
    }
}

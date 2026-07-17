<?php

class BackupController {
    private $classModel;

    public function __construct() {
        requireRole('admin');
        $this->classModel = new ClassModel();
    }

    public function index() {
        // Render backup/restore view
        require_once __DIR__ . '/../Views/admin/backup.php';
    }

    public function runBackup() {
        try {
            $db = Database::getConnection();
            $tables = [];
            $result = $db->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }

            $sqlOutput = "-- ERC Management Database Backup\n";
            $sqlOutput .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
            $sqlOutput .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                // Drop Table statement
                $sqlOutput .= "DROP TABLE IF EXISTS `$table`;\n";
                
                // Show Create Table
                $stmt = $db->query("SHOW CREATE TABLE `$table`");
                $row = $stmt->fetch(PDO::FETCH_NUM);
                $sqlOutput .= $row[1] . ";\n\n";

                // Get table rows
                $stmtData = $db->query("SELECT * FROM `$table`");
                $fieldsCount = $stmtData->columnCount();

                while ($rowData = $stmtData->fetch(PDO::FETCH_NUM)) {
                    $sqlOutput .= "INSERT INTO `$table` VALUES(";
                    for ($j = 0; $j < $fieldsCount; $j++) {
                        if (isset($rowData[$j])) {
                            // Escape strings
                            $val = str_replace("\n", "\\n", addslashes($rowData[$j]));
                            $sqlOutput .= "'" . $val . "'";
                        } else {
                            $sqlOutput .= "NULL";
                        }
                        if ($j < ($fieldsCount - 1)) {
                            $sqlOutput .= ",";
                        }
                    }
                    $sqlOutput .= ");\n";
                }
                $sqlOutput .= "\n";
            }

            $sqlOutput .= "SET FOREIGN_KEY_CHECKS=1;\n";

            // Headers to prompt file download
            $fileName = "erc_backup_" . date('Ymd_His') . ".sql";
            
            logActivity('Created Database Backup', "Backup file '$fileName' generated.");

            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename=' . $fileName);
            header('Content-Length: ' . strlen($sqlOutput));
            echo $sqlOutput;
            exit;
        } catch (Exception $e) {
            setFlash('danger', 'Backup failed: ' . $e->getMessage());
            redirect('/index.php?route=admin/backup');
        }
    }

    public function runRestore() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['backup_file']['tmp_name'];
                $fileName = $_FILES['backup_file']['name'];

                try {
                    $sqlContent = file_get_contents($fileTmpPath);
                    $db = Database::getConnection();

                    // Temporarily disable foreign keys
                    $db->exec("SET FOREIGN_KEY_CHECKS=0;");

                    // Explode by semicolon (crude but usually works for basic dump statements)
                    // Better: split queries safely using regex to ensure we don't break queries containing semicolons in strings.
                    // We will parse line-by-line or query-by-query.
                    $queries = $this->splitSqlQueries($sqlContent);
                    
                    $successCount = 0;
                    $errorCount = 0;

                    foreach ($queries as $query) {
                        $query = trim($query);
                        if (!empty($query)) {
                            try {
                                $db->exec($query);
                                $successCount++;
                            } catch (PDOException $ex) {
                                $errorCount++;
                                // Log the error but keep going
                                error_log("Restore Query Error: " . $ex->getMessage());
                            }
                        }
                    }

                    $db->exec("SET FOREIGN_KEY_CHECKS=1;");
                    
                    logActivity('Restored Database Backup', "Backup file '$fileName' restored. Success queries: $successCount, errors: $errorCount.");

                    if ($errorCount > 0) {
                        setFlash('warning', "Database restoration completed with some warnings. Success: $successCount, Errors: $errorCount. Please verify data integrity.");
                    } else {
                        setFlash('success', "Database successfully restored from '$fileName'. Total operations run: $successCount.");
                    }
                } catch (Exception $e) {
                    setFlash('danger', 'Restore failed: ' . $e->getMessage());
                }
            } else {
                setFlash('danger', 'Error uploading backup file.');
            }
        }
        redirect('/index.php?route=admin/backup');
    }

    // Helper: Safely split SQL query statements
    private function splitSqlQueries($sql) {
        $queries = [];
        $query = '';
        $inString = false;
        $stringChar = '';
        $escaped = false;

        $lines = explode("\n", $sql);
        foreach ($lines as $line) {
            // Skip comments
            if (preg_match('/^--/', trim($line)) || preg_match('/^\/\*/', trim($line))) {
                continue;
            }

            $length = strlen($line);
            for ($i = 0; $i < $length; $i++) {
                $char = $line[$i];

                if ($escaped) {
                    $query .= $char;
                    $escaped = false;
                    continue;
                }

                if ($char === '\\') {
                    $query .= $char;
                    $escaped = true;
                    continue;
                }

                if ($inString) {
                    $query .= $char;
                    if ($char === $stringChar) {
                        $inString = false;
                    }
                } else {
                    $query .= $char;
                    if ($char === "'" || $char === '"' || $char === '`') {
                        $inString = true;
                        $stringChar = $char;
                    } elseif ($char === ';') {
                        $queries[] = $query;
                        $query = '';
                    }
                }
            }
            $query .= "\n";
        }
        if (!empty(trim($query))) {
            $queries[] = $query;
        }
        return $queries;
    }
}

<?php
$pageTitle = 'Database Backup & Restore';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="font-weight-800 text-dark">System Database Utility</h2>
        <p class="text-muted">Export complete sql tables and records for external backup, or restore the database using a valid dump file.</p>
    </div>
</div>

<div class="row">
    <!-- Database Export Card -->
    <div class="col-md-6 mb-4">
        <div class="premium-card h-100">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-cloud-arrow-down text-success me-2"></i>Export SQL Database</span>
            </div>
            
            <div class="p-2">
                <p class="text-muted">Download a complete snapshot of the school management database. This includes tables structure, constraints, teacher logs, student lists, grades evaluations, attendance, and exam marks records.</p>
                <div class="alert alert-info border-0 bg-info bg-opacity-10 text-dark rounded-3 small">
                    <i class="fa-solid fa-circle-info me-2 text-info"></i>Backups are exported in standard SQL syntax and are compatible with MySQL / MariaDB databases.
                </div>
                
                <div class="mt-4">
                    <a href="index.php?route=admin/backup/run" class="btn btn-primary btn-lg w-100 py-3 rounded-3 shadow-sm">
                        <i class="fa-solid fa-download me-2 text-warning"></i>Generate & Download Backup
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Database Restore Card -->
    <div class="col-md-6 mb-4">
        <div class="premium-card h-100">
            <div class="premium-card-header">
                <span class="card-title-lg"><i class="fa-solid fa-cloud-arrow-up text-danger me-2"></i>Restore SQL Database</span>
            </div>
            
            <div class="p-2">
                <p class="text-muted">Restore database tables and indices from an uploaded SQL backup file. Note that this process may overwrite or replace current tables!</p>
                
                <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-dark rounded-3 small">
                    <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i><strong>WARNING:</strong> Executing a restore operation will overwrite current active databases. It is recommended to download a current backup first!
                </div>
                
                <form action="index.php?route=admin/backup/restore" method="POST" enctype="multipart/form-data" class="mt-3">
                    <div class="mb-4">
                        <label class="form-label font-weight-600">Select Backup File (.sql)</label>
                        <input type="file" class="form-control" name="backup_file" accept=".sql" required>
                    </div>
                    
                    <button type="submit" class="btn btn-danger btn-lg w-100 py-3 rounded-3 shadow-sm" onclick="return confirm('CRITICAL CONFIRMATION: Are you sure you want to proceed with database restoration? This will modify and replace active system tables.')">
                        <i class="fa-solid fa-rotate-left me-2"></i>Execute Database Restore
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

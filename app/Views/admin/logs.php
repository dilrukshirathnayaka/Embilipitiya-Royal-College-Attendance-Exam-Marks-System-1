<?php
$pageTitle = 'Activity Logs';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="font-weight-800 text-dark">System Operations Audit Trail</h2>
        <p class="text-muted">Review trace logs of user interactions, modifications, data backups, and security events.</p>
    </div>
    <div class="col-md-4 text-end">
        <?php if (!empty($logs)): ?>
            <a href="index.php?route=admin/logs/clear" class="btn btn-outline-danger rounded-3 shadow-sm" onclick="return confirm('WARNING: Are you sure you want to delete all activity log history? This action is irreversible.')">
                <i class="fa-solid fa-trash-arrow-up me-2"></i>Clear Audit Log History
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Search Panel -->
<div class="premium-card mb-4 no-print">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="route" value="admin/logs">
        
        <div class="col-md-10">
            <label class="form-label font-weight-600">Search Audit Logs</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" class="form-control border-start-0" name="search" placeholder="Search by action type, user, phone number, or student name details..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter me-2"></i>Filter</button>
        </div>
    </form>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="premium-card">
            <div class="table-responsive">
                <table class="table custom-table table-hover">
                    <thead>
                        <tr>
                            <th>Log Timestamp</th>
                            <th>User Account</th>
                            <th>Action Type</th>
                            <th>Activity Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No audit logs recorded in database.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><code class="text-muted fw-bold"><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></code></td>
                                    <td>
                                        <strong class="text-dark">
                                            <i class="fa-solid fa-user-circle me-1 text-primary"></i>
                                            <?= htmlspecialchars($log['username'] ?? 'System Process') ?>
                                        </strong>
                                    </td>
                                    <td><span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-2"><?= htmlspecialchars($log['action']) ?></span></td>
                                    <td class="text-muted"><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                                    <td><code class="small"><?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-center mt-4">
                    <ul class="pagination">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?route=admin/logs&page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= ($p === $page) ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?route=admin/logs&page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?route=admin/logs&page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

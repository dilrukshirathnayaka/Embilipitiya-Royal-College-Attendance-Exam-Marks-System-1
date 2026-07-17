<?php
$pageTitle = 'Student Transcript Portal';
require_once __DIR__ . '/../layouts/header.php';
?>

<style>
    <?php if (!isLoggedIn()): ?>
    body {
        background: linear-gradient(135deg, #061624 0%, var(--primary-color) 100%) !important;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    <?php endif; ?>
    .transcript-search-card {
        background: rgba(255, 255, 255, 0.95);
        border-radius: 25px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        padding: 40px;
        width: 480px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
</style>

<div class="<?= isLoggedIn() ? 'd-flex justify-content-center align-items-center py-5' : '' ?>">
    <div class="transcript-search-card mx-auto">
        <div class="text-center mb-4">
            <!-- SVG Crest Logo -->
            <svg class="mb-3" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width: 85px; height: 85px;">
                <polygon points="50,5 90,25 90,65 50,95 10,65 10,25" fill="#0d2b45" stroke="#d4af37" stroke-width="4"/>
                <path d="M50,15 L78,32 L78,60 L50,82 L22,60 L22,32 Z" fill="#d4af37" opacity="0.9"/>
                <text x="50" y="55" font-family="'Outfit', sans-serif" font-weight="900" font-size="26" fill="#0d2b45" text-anchor="middle">ERC</text>
                <path d="M30,73 L50,85 L70,73" fill="none" stroke="#d4af37" stroke-width="3"/>
            </svg>
            <h4 class="font-weight-800 text-dark mb-1" style="font-size: 1.35rem; text-transform: uppercase; letter-spacing: 0.5px;">Student Transcript Portal</h4>
            <p class="text-muted small">Embilipitiya Royal College</p>
        </div>

        <form action="index.php" method="GET">
            <input type="hidden" name="route" value="student/report/search">
            
            <!-- Admission Number input -->
            <div class="form-floating mb-3">
                <input type="text" class="form-control" id="admissionInput" name="admission_number" placeholder="Admission Number" required autofocus pattern="S-[0-9]{4}-[0-9]{3}" title="Format must be S-YYYY-XXX (e.g. S-2026-001)">
                <label for="admissionInput"><i class="fa-solid fa-graduation-cap text-muted me-2"></i>Admission Number (e.g. S-2026-001)</label>
            </div>

            <!-- Term selection dropdown -->
            <div class="form-floating mb-4">
                <select class="form-select" id="termSelect" name="term_id" required>
                    <option value="">-- Choose Term --</option>
                    <?php foreach ($terms as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="termSelect"><i class="fa-solid fa-calendar-week text-muted me-2"></i>Select Term</label>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary w-100 py-3 fs-6 rounded-3 shadow mb-3">
                <i class="fa-solid fa-file-invoice-dollar me-2 text-warning"></i>Find progress report
            </button>

            <!-- Back Link -->
            <div class="text-center mt-3">
                <?php if (isLoggedIn()): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="index.php?route=admin/dashboard" class="text-decoration-none small text-muted"><i class="fa-solid fa-arrow-left me-1"></i>Back to Admin Dashboard</a>
                    <?php else: ?>
                        <a href="index.php?route=teacher/dashboard" class="text-decoration-none small text-muted"><i class="fa-solid fa-arrow-left me-1"></i>Back to Teacher Dashboard</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="index.php?route=auth/login" class="text-decoration-none small text-muted"><i class="fa-solid fa-right-to-bracket me-1"></i>Secure Staff Login Portal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

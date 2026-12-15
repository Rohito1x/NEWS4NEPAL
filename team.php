<?php
$pageTitle = 'Our Team';
$pageDescription = 'Meet the leadership, editors, reporters, and team behind News4Nepal (Explain Media Pvt. Ltd.).';

require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/company_info.php';
require_once __DIR__ . '/backend/include/team_store.php';

$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);

$teamMembers = [];
$departments = [];

try {
    $pdo = Database::getConnection();
    if ($pdo) {
        $teamMembers = TeamStore::getAll($pdo, true);
        foreach ($teamMembers as $m) {
            $dept = trim((string)($m['department'] ?? ''));
            if ($dept !== '' && !in_array($dept, $departments, true)) {
                $departments[] = $dept;
            }
        }
    }
} catch (\Throwable $e) {
    error_log('Team page query notice: ' . $e->getMessage());
}

include_once __DIR__ . '/includes/header.php';
?>

<div class="careers-page-wrap">
    <!-- TEAM HERO -->
    <section class="careers-hero">
        <div class="careers-hero-inner">
            <span class="careers-pill-badge">EDITORIAL &amp; LEADERSHIP</span>
            <h1 class="careers-title">Meet the Team Behind <?= htmlspecialchars(CompanyInfo::BRAND_NAME, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="careers-subtitle">
                Operated by <?= htmlspecialchars(CompanyInfo::NAME, ENT_QUOTES, 'UTF-8') ?>, our editors, reporters, and digital storytellers work every day to deliver verified, fearless, public-interest journalism.
            </p>
            <div class="careers-cta-row">
                <a href="#teamGridSection" class="btn-primary-glow">Meet <?= count($teamMembers) ?> Team <?= count($teamMembers) === 1 ? 'Member' : 'Members' ?> ↓</a>
                <a href="about.php" class="btn-ghost-glow">About Us &amp; Standards</a>
            </div>
        </div>
    </section>

    <!-- TEAM GRID SECTION -->
    <section class="team-page-section" id="teamGridSection">
        <div class="section-container">
            <div class="team-section-header">
                <div>
                    <span class="section-label">PEOPLE OF NEWS4NEPAL</span>
                    <h2>Our Newsroom &amp; Leadership Team</h2>
                </div>
                <?php if (count($departments) > 1): ?>
                    <div class="dept-filters" id="teamDeptFilters">
                        <button type="button" class="dept-filter-btn active" data-dept="all">All (<?= count($teamMembers) ?>)</button>
                        <?php foreach ($departments as $dept): ?>
                            <button type="button" class="dept-filter-btn" data-dept="<?= htmlspecialchars(strtolower($dept), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php include __DIR__ . '/includes/team_cards.php'; ?>

            <div class="team-bottom-cta">
                <div>
                    <h3>Want to collaborate or join our newsroom?</h3>
                    <p>Explore current openings or reach out directly to our editorial desk.</p>
                </div>
                <div class="team-bottom-cta-actions">
                    <a href="careers.php" class="btn-primary-glow">Explore Careers →</a>
                    <a href="contact.php" class="team-cta-outline">Contact Us</a>
                </div>
            </div>
        </div>
    </section>
</div>

<?php if (count($departments) > 1): ?>
<script>
document.querySelectorAll('#teamDeptFilters .dept-filter-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('#teamDeptFilters .dept-filter-btn').forEach(function (b) {
            b.classList.remove('active');
        });
        btn.classList.add('active');
        const target = btn.getAttribute('data-dept');
        document.querySelectorAll('.team-grid .team-card').forEach(function (card) {
            const dept = card.getAttribute('data-dept');
            card.style.display = (target === 'all' || dept === target) ? '' : 'none';
        });
    });
});
</script>
<?php endif; ?>

<?php include_once __DIR__ . '/includes/footer.php'; ?>

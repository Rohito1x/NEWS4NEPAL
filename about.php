<?php
$pageTitle = 'About Us & Editorial Standards';
$pageDescription = 'Learn about News4Nepal, operated by Explain Media Pvt. Ltd., our independent journalistic mission, and company registration details.';

require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/company_info.php';
require_once __DIR__ . '/backend/include/settings_helper.php';
require_once __DIR__ . '/backend/include/team_store.php';

$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);
$teamMembers = [];
try {
    $pdo = Database::getConnection(false);
    if ($pdo) {
        $teamMembers = TeamStore::getAll($pdo, true, 6);
    }
} catch (\Throwable $e) {
    error_log('About team query notice: ' . $e->getMessage());
}

include_once __DIR__ . '/includes/header.php';
$liveContact = SettingsStore::contactInfo();
?>

<div class="careers-page-wrap">
    <section class="careers-hero">
        <div class="careers-hero-inner">
            <span class="careers-pill-badge">NEWSROOM MANIFESTO</span>
            <h1 class="careers-title">Uncompromising Truth. Fearless Public Journalism.</h1>
            <p class="careers-subtitle">
                News4Nepal (operated by <?= htmlspecialchars(CompanyInfo::NAME, ENT_QUOTES, 'UTF-8') ?>) was established on a single foundational principle: that an informed public is the cornerstone of democracy, justice, and human progress.
            </p>
        </div>
    </section>

    <div class="section-container" style="padding: 50px 20px;">
        <!-- EDITORIAL PILLARS -->
        <div class="perks-grid" style="margin-bottom: 50px;">
            <div class="perk-card">
                <div class="perk-icon">⚖️</div>
                <h3>Editorial Independence</h3>
                <p>We accept zero commercial or political funding that dictates our coverage. Our reporters and editors follow facts wherever they lead without fear or favor.</p>
            </div>
            <div class="perk-card">
                <div class="perk-icon">🔍</div>
                <h3>Rigorous Fact Verification</h3>
                <p>Every claim, quotation, statistic, and visual document undergoes a strict multi-tier verification process before publication.</p>
            </div>
            <div class="perk-card">
                <div class="perk-icon">📢</div>
                <h3>Accountability & Transparency</h3>
                <p>If we make an error, we correct it openly and promptly with an explicit editor's note explaining what was corrected and why.</p>
            </div>
        </div>

        <!-- DEEP STORY BLOCK -->
        <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:40px; margin-bottom:40px; line-height:1.8; color:#334155;">
            <h2 style="font-size:24px; font-weight:800; color:#0f172a; margin-bottom:16px;">Our Story & Standards</h2>
            <p style="margin-bottom:16px;">
                Operated by <?= htmlspecialchars(CompanyInfo::NAME, ENT_QUOTES, 'UTF-8') ?> from <?= htmlspecialchars(CompanyInfo::ADDRESS_SHORT, ENT_QUOTES, 'UTF-8') ?>, News4Nepal has grown into a trusted digital news channel. In an era saturated with partisan spin, clickbait rumors, and algorithm-driven misinformation, our newsroom is committed to slow, rigorous, verified investigative journalism.
            </p>
            <p style="margin-bottom:16px;">
                Our coverage spans national governance, constitutional law, environmental resilience across the Himalayas, economic trends, grassroots public interest exposés, and high-tech transformation in South Asia.
            </p>

            <h3 style="font-size:18px; font-weight:800; color:#0f172a; margin:28px 0 12px 0;">Code of Journalistic Ethics</h3>
            <ul style="padding-left:22px; margin-bottom:20px;">
                <li><strong>No Conflicts of Interest:</strong> Staff journalists cannot accept gifts, paid junkets, or favors from government officials, political parties, or commercial interests.</li>
                <li><strong>Source Protection:</strong> We protect confidential whistleblowers and sources with the highest level of cryptographic and legal rigor.</li>
                <li><strong>Right of Reply:</strong> Any individual or institution subjected to criticism or investigative allegations is offered a fair, reasonable opportunity to respond before publication.</li>
            </ul>

            <div style="display:flex; gap:16px; flex-wrap:wrap; margin-top:30px; border-top:1px solid #e2e8f0; padding-top:24px;">
                <a href="team.php" class="btn-primary-glow">Meet Our Team →</a>
                <a href="careers.php" class="btn-ghost" style="padding:12px 20px; font-weight:700; text-decoration:none; color:#0f172a; border:1px solid #cbd5e1; border-radius:8px;">Join Our Newsroom</a>
                <a href="contact.php" class="btn-ghost" style="padding:12px 20px; font-weight:700; text-decoration:none; color:#0f172a; border:1px solid #cbd5e1; border-radius:8px;">Contact Editorial Desk</a>
            </div>
        </div>

        <!-- TEAM SECTION PREVIEW -->
        <div class="about-team-section" id="team">
            <div class="team-section-header">
                <div>
                    <span class="section-label">OUR TEAM</span>
                    <h2>Editorial &amp; Leadership Team</h2>
                </div>
                <a href="team.php" class="view-all">View Full Team →</a>
            </div>
            <?php include __DIR__ . '/includes/team_cards.php'; ?>
        </div>

        <!-- COMPANY REGISTRATION & LEGAL DETAILS -->
        <div class="company-reg-card" id="company-details">
            <span class="section-label">LEGAL &amp; REGISTRATION</span>
            <h2>Company &amp; Tax Registration Details</h2>
            <p class="company-reg-intro">
                Official corporate incorporation and Inland Revenue registration information for <?= htmlspecialchars(CompanyInfo::BRAND_NAME, ENT_QUOTES, 'UTF-8') ?>.
            </p>
            <div class="company-reg-grid">
                <?php
                $aboutRows = CompanyInfo::registrationRows();
                if ($liveContact['address'] !== '') {
                    $aboutRows[] = ['label' => 'Newsroom Office Address', 'value' => $liveContact['address']];
                }
                if ($liveContact['phone'] !== '') {
                    $aboutRows[] = ['label' => 'Contact Phone', 'value' => $liveContact['phone']];
                }
                if ($liveContact['email'] !== '') {
                    $aboutRows[] = ['label' => 'Contact Email', 'value' => $liveContact['email']];
                }
                foreach ($aboutRows as $row): ?>
                    <div class="company-reg-item">
                        <span class="company-reg-label"><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="company-reg-value"><?= htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>

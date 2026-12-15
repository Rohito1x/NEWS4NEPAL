<?php
/**
 * Shared team card grid renderer used by team.php and about.php.
 * Expects $teamMembers (array) and optional $teamPrefixUrl (string, default '').
 */
$prefix = $teamPrefixUrl ?? '';
?>
<?php if (empty($teamMembers)): ?>
    <div class="team-empty-state">
        <p>Team profiles are being updated. Please check back shortly.</p>
    </div>
<?php else: ?>
    <div class="team-grid">
        <?php foreach ($teamMembers as $member):
            $hasPhoto = !empty($member['photo']);
            $photoSrc = $hasPhoto ? $prefix . ltrim($member['photo'], '/') : $prefix . 'assets/images/logo.png?v=2';
            $photoClass = $hasPhoto ? 'team-photo' : 'team-photo is-logo-mode';
            $dept = trim((string)($member['department'] ?? 'Editorial'));
            $socialLinks = array_filter([
                ['label' => 'FB', 'title' => 'Facebook', 'url' => TeamStore::sanitizeUrl($member['social_facebook'] ?? null)],
                ['label' => 'X',  'title' => 'X / Twitter', 'url' => TeamStore::sanitizeUrl($member['social_x'] ?? null)],
                ['label' => 'IN', 'title' => 'LinkedIn', 'url' => TeamStore::sanitizeUrl($member['social_linkedin'] ?? null)],
            ], fn($s) => !empty($s['url']));
        ?>
        <article class="team-card" data-dept="<?= htmlspecialchars(strtolower($dept), ENT_QUOTES, 'UTF-8') ?>">
            <div class="team-card-top">
                <div class="team-photo-wrap">
                    <img src="<?= htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($member['name'] ?? 'Team Member', ENT_QUOTES, 'UTF-8') ?>"
                         class="<?= $photoClass ?>"
                         loading="lazy"
                         onerror="this.src='<?= htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8') ?>assets/images/logo.png?v=2'; this.classList.add('is-logo-mode');">
                </div>
                <?php if ($dept !== ''): ?>
                    <span class="team-dept-badge"><?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="team-card-body">
                <h3 class="team-member-name"><?= htmlspecialchars($member['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                <div class="team-role-badge"><?= htmlspecialchars($member['role'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

                <?php if (!empty($member['bio'])): ?>
                    <p class="team-member-bio"><?= nl2br(htmlspecialchars($member['bio'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($member['email']) || !empty($member['phone']) || !empty($socialLinks)): ?>
                <div class="team-card-footer">
                    <div class="team-contact-links">
                        <?php if (!empty($member['email'])): ?>
                            <a href="mailto:<?= htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8') ?>" class="team-contact-pill" title="Email">
                                ✉️ <?= htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($member['phone'])): ?>
                            <?php $telHref = preg_replace('/[^0-9+]/', '', (string)$member['phone']); ?>
                            <a href="tel:<?= htmlspecialchars($telHref ?: $member['phone'], ENT_QUOTES, 'UTF-8') ?>" class="team-contact-pill" title="Call">
                                📞 <?= htmlspecialchars($member['phone'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($socialLinks)): ?>
                        <div class="team-social-row">
                            <?php foreach ($socialLinks as $soc): ?>
                                <a href="<?= htmlspecialchars($soc['url'], ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="team-social-pill"
                                   title="<?= htmlspecialchars($soc['title'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($soc['label'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

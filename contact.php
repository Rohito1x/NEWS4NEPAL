<?php
$pageTitle = 'Contact Us & Send a News Tip';
$pageDescription = 'Contact News4Nepal editorial desk, send confidential news tips, or request corrections.';

require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/include/settings_helper.php';
require_once __DIR__ . '/backend/include/company_info.php';
require_once __DIR__ . '/backend/core/Mailer.php';
$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Spam check
    if (!empty($_POST['url_trap'])) {
        $sent = true;
    } else {
        $type = trim($_POST['inquiry_type'] ?? 'General');
        $name = trim($_POST['sender_name'] ?? '');
        $email = trim($_POST['sender_email'] ?? '');
        $phone = trim($_POST['sender_phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($email) || empty($message)) {
            $error = 'Please fill out all required fields (Name, Email, and Message).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Retrieve desk email from DB settings
            $settings = SettingsStore::getAll();
            $liveContact = SettingsStore::contactInfo();
            $deskEmail = $liveContact['email'] ?: ($settings['mail_from_address'] ?? 'ranjeetpandeydigital@gmail.com');
            $siteName = $settings['site_name'] ?? 'News4Nepal';

            // Compose Newsroom desk notification
            $deskSubject = "[{$siteName} Desk] " . ($type ? "[$type] " : "") . $subject;
            $deskBody = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 32px; background: #0f172a; border-radius: 12px; color: #f1f5f9;'>
                <div style='border-bottom: 1px solid #334155; padding-bottom: 16px; margin-bottom: 20px;'>
                    <h2 style='color: #38bdf8; margin: 0 0 6px 0; font-size: 20px;'>New Newsroom Contact / News Tip</h2>
                    <p style='color: #94a3b8; font-size: 13px; margin: 0;'>Submitted from {$siteName} online contact desk</p>
                </div>
                <div style='background: #1e293b; padding: 18px; border-radius: 8px; font-size: 13px; line-height: 1.8; margin-bottom: 20px;'>
                    <div><strong style='color: #cbd5e1;'>Department:</strong> <span style='color: #38bdf8; font-weight: 700;'>" . htmlspecialchars($type) . "</span></div>
                    <div><strong style='color: #cbd5e1;'>Sender Name:</strong> " . htmlspecialchars($name) . "</div>
                    <div><strong style='color: #cbd5e1;'>Email:</strong> <a href='mailto:" . htmlspecialchars($email) . "' style='color: #38bdf8;'>" . htmlspecialchars($email) . "</a></div>
                    <div><strong style='color: #cbd5e1;'>Phone / WhatsApp:</strong> " . htmlspecialchars($phone ?: 'Not provided') . "</div>
                    <div><strong style='color: #cbd5e1;'>Subject:</strong> " . htmlspecialchars($subject) . "</div>
                    <div><strong style='color: #cbd5e1;'>Submitted At:</strong> " . date('Y-m-d H:i:s T') . "</div>
                </div>
                <div style='background: #020617; border-left: 4px solid #38bdf8; padding: 20px; border-radius: 6px; color: #e2e8f0; font-size: 14px; line-height: 1.7; white-space: pre-wrap;'>" . htmlspecialchars($message) . "</div>
            </div>";

            // Compose user acknowledgment receipt
            $ackSubject = "We received your message — {$siteName}";
            $ackBody = "
            <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 540px; margin: 0 auto; padding: 32px; background: #0f172a; border-radius: 12px; color: #f1f5f9;'>
                <h2 style='color: #ffffff; margin-top: 0;'>Thank you for reaching out, " . htmlspecialchars($name) . "</h2>
                <p style='color: #cbd5e1; font-size: 14px; line-height: 1.6;'>We have received your message regarding <strong>\"" . htmlspecialchars($subject) . "\"</strong>. Our editorial desk reviews all inquiries and news tips promptly.</p>
                <p style='color: #94a3b8; font-size: 13px; line-height: 1.6;'>If your submission requires editorial follow-up or verification, a journalist or desk member will reach out to you directly.</p>
                <div style='border-top: 1px solid #334155; margin-top: 24px; padding-top: 16px;'>
                    <p style='color: #64748b; font-size: 12px; margin: 0;'>&copy; " . date('Y') . " {$siteName}. All rights reserved.</p>
                </div>
            </div>";

            try {
                Mailer::init();
                Mailer::send($deskEmail, $deskSubject, $deskBody);
                Mailer::send($email, $ackSubject, $ackBody);
            } catch (\Throwable $e) {
                error_log("Contact form email dispatch failed: " . $e->getMessage());
            }

            $sent = true;
        }
    }
}

include_once __DIR__ . '/includes/header.php';
?>

<div class="careers-page-wrap">
    <section class="careers-hero">
        <div class="careers-hero-inner">
            <span class="careers-pill-badge">GET IN TOUCH</span>
            <h1 class="careers-title">Contact Our Newsroom & Send News Tips</h1>
            <p class="careers-subtitle">
                Have a breaking story, an investigative lead, a correction, or an inquiry for our editors? We are listening.
            </p>
        </div>
    </section>

    <div class="section-container" style="padding: 50px 20px;">
        <div class="grid gap-8 lg:grid-cols-[1fr_360px]" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:35px;">
            <!-- CONTACT FORM -->
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:36px; box-shadow:0 8px 24px -10px rgba(0,0,0,0.06);">
                <span class="section-label">DIRECT DESK</span>
                <h2 style="font-size:24px; font-weight:800; margin:6px 0 16px 0;">Send Us a Message</h2>

                <?php if ($sent): ?>
                    <div class="apply-alert-msg success" style="margin-bottom:24px;">
                        <strong>Thank you!</strong> Your message has been routed to our editorial desk. If your tip warrants follow-up, our reporters will be in touch.
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="apply-alert-msg error" style="margin-bottom:24px;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="apply-form-grid">
                    <input type="text" name="url_trap" style="display:none;" tabindex="-1" autocomplete="off">

                    <div>
                        <label class="apply-label">Inquiry Department *</label>
                        <select name="inquiry_type" class="apply-input">
                            <option value="News Tip">🔴 Confidential News Tip / Whistleblower</option>
                            <option value="Editorial">Editorial Desk & Feedback</option>
                            <option value="Correction">Correction / Fact-Check Request</option>
                            <option value="Press Release">Press Release / Media Pitch</option>
                            <option value="Advertising">Advertising & Sponsorships</option>
                        </select>
                    </div>

                    <div>
                        <label class="apply-label">Your Full Name *</label>
                        <input type="text" name="sender_name" class="apply-input" placeholder="e.g. Sunil Adhikari" required>
                    </div>

                    <div>
                        <label class="apply-label">Email Address *</label>
                        <input type="email" name="sender_email" class="apply-input" placeholder="e.g. sunil@example.com" required>
                    </div>

                    <div>
                        <label class="apply-label">Phone / WhatsApp (Optional)</label>
                        <input type="tel" name="sender_phone" class="apply-input" placeholder="+977 98XXXXXXXX">
                    </div>

                    <div class="apply-col-span-2">
                        <label class="apply-label">Subject *</label>
                        <input type="text" name="subject" class="apply-input" placeholder="Brief headline of your message or tip..." required>
                    </div>

                    <div class="apply-col-span-2">
                        <label class="apply-label">Details / News Tip Message *</label>
                        <textarea name="message" rows="5" class="apply-textarea" placeholder="Provide background context, documents, dates, and locations..." required></textarea>
                    </div>

                    <div class="apply-col-span-2">
                        <button type="submit" class="btn-primary-glow" style="border:none; cursor:pointer; width:100%; justify-content:center; padding:14px; font-size:15px;">
                            Transmit Message Securely →
                        </button>
                    </div>
                </form>
            </div>

            <!-- NEWSROOM INFO CARDS -->
            <?php $liveContact = SettingsStore::contactInfo(); ?>
            <div style="display:flex; flex-direction:column; gap:20px;">
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:26px;">
                    <span style="font-size:24px; display:block; margin-bottom:8px;">📍</span>
                    <h3 style="font-size:17px; font-weight:800; margin-bottom:6px;">Office Address</h3>
                    <p style="color:#64748b; font-size:14px; line-height:1.6;">
                        <strong><?= htmlspecialchars(CompanyInfo::NAME, ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars(CompanyInfo::BRAND_NAME, ENT_QUOTES, 'UTF-8') ?>)<br>
                        <?= htmlspecialchars($liveContact['address'] !== '' ? $liveContact['address'] : CompanyInfo::ADDRESS, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>

                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:26px;">
                    <span style="font-size:24px; display:block; margin-bottom:8px;">📞</span>
                    <h3 style="font-size:17px; font-weight:800; margin-bottom:8px;">Direct Contact &amp; Tips</h3>
                    <?php if ($liveContact['phone'] !== ''): ?>
                        <?php $telHref = preg_replace('/[^0-9+]/', '', $liveContact['phone']); ?>
                        <div style="margin-bottom:8px; font-size:14px; color:#334155;">
                            <strong>Phone:</strong>
                            <a href="tel:<?= htmlspecialchars($telHref ?: $liveContact['phone'], ENT_QUOTES, 'UTF-8') ?>" style="color:#0f172a; font-weight:700; text-decoration:none;">
                                <?= htmlspecialchars($liveContact['phone'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if ($liveContact['email'] !== ''): ?>
                        <div style="margin-bottom:10px; font-size:13px; color:#334155;">
                            <strong>Email:</strong>
                            <a href="mailto:<?= htmlspecialchars($liveContact['email'], ENT_QUOTES, 'UTF-8') ?>" style="color:#e8231a; font-weight:700; text-decoration:none;">
                                <?= htmlspecialchars($liveContact['email'], ENT_QUOTES, 'UTF-8') ?> ↗
                            </a>
                        </div>
                    <?php endif; ?>
                    <p style="color:#64748b; font-size:13px; line-height:1.6; margin:0;">
                        Send editorial inquiries, corrections, or confidential tips directly to our newsroom desk.
                    </p>
                </div>

                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:26px;">
                    <span style="font-size:24px; display:block; margin-bottom:8px;">🏢</span>
                    <h3 style="font-size:17px; font-weight:800; margin-bottom:8px;">Company &amp; PAN Registration</h3>
                    <p style="color:#64748b; font-size:13px; line-height:1.75; margin:0;">
                        <strong>Reg. No.:</strong> <?= htmlspecialchars(CompanyInfo::REG_NUMBER, ENT_QUOTES, 'UTF-8') ?><br>
                        <strong>PAN No.:</strong> <?= htmlspecialchars(CompanyInfo::PAN_NUMBER, ENT_QUOTES, 'UTF-8') ?><br>
                        <strong>Registered:</strong> <?= htmlspecialchars(CompanyInfo::REG_DATE_BS . ' (' . CompanyInfo::REG_DATE_AD . ')', ENT_QUOTES, 'UTF-8') ?><br>
                        <strong>Reg. Office:</strong> <?= htmlspecialchars(CompanyInfo::ADDRESS, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>

                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:26px;">
                    <span style="font-size:24px; display:block; margin-bottom:8px;">💼</span>
                    <h3 style="font-size:17px; font-weight:800; margin-bottom:6px;">Careers & Freelance Pitches</h3>
                    <p style="color:#64748b; font-size:14px; line-height:1.6; margin-bottom:12px;">
                        Looking to write or report for News4Nepal? Check our active job openings.
                    </p>
                    <a href="careers.php" class="btn-ghost" style="display:inline-block; padding:8px 14px; font-weight:700; font-size:13px; text-decoration:none; border:1px solid #cbd5e1; border-radius:6px; color:#0f172a;">
                        Browse Open Roles →
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>

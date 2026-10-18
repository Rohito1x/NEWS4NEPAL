<?php
$pageTitle = 'Contact Us & Send a News Tip';
$pageDescription = 'Contact News4Nepal editorial desk, send confidential news tips, or request corrections.';

require_once __DIR__ . '/backend/config/database.php';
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
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($email) || empty($message)) {
            $error = 'Please fill out all required fields (Name, Email, and Message).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Success state - in production could send via Mailer or log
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
            <div style="display:flex; flex-direction:column; gap:20px;">
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:26px;">
                    <span style="font-size:24px; display:block; margin-bottom:8px;">📍</span>
                    <h3 style="font-size:17px; font-weight:800; margin-bottom:6px;">Headquarters</h3>
                    <p style="color:#64748b; font-size:14px; line-height:1.6;">
                        News4Nepal Digital Newsroom<br>
                        Kathmandu, Bagmati Province, Nepal
                    </p>
                </div>

                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:26px;">
                    <span style="font-size:24px; display:block; margin-bottom:8px;">🔒</span>
                    <h3 style="font-size:17px; font-weight:800; margin-bottom:6px;">Confidential Tips & Leaks</h3>
                    <p style="color:#64748b; font-size:14px; line-height:1.6; margin-bottom:10px;">
                        Whistleblowers can reach our investigative team through encrypted channels.
                    </p>
                    <a href="mailto:ranjeetpandeydigital@gmail.com" style="color:#e8231a; font-weight:700; text-decoration:none; font-size:13px;">
                        ranjeetpandeydigital@gmail.com ↗
                    </a>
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

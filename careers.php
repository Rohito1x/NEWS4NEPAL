<?php
$pageTitle = 'Careers & Job Openings';
$pageDescription = 'Join News4Nepal. Explore journalism, digital media, engineering, and newsroom careers.';

require_once __DIR__ . '/backend/config/database.php';
$config = require __DIR__ . '/backend/config/app.php';
Database::init($config['database']);
$jobs = [];
$departments = [];

try {
    $pdo = Database::getConnection();
    if ($pdo) {
        $jobsStmt = $pdo->query("SELECT * FROM careers WHERE status = 'active' ORDER BY created_at DESC");
        $jobs = $jobsStmt->fetchAll(PDO::FETCH_ASSOC);

        $deptStmt = $pdo->query("SELECT DISTINCT department FROM careers WHERE status = 'active' ORDER BY department");
        $departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (\Throwable $e) {
    error_log('Careers query notice: ' . $e->getMessage());
    $jobs = [];
    $departments = [];
}

include_once __DIR__ . '/includes/header.php';
?>

<div class="careers-page-wrap">
    <!-- CAREERS HERO -->
    <section class="careers-hero">
        <div class="careers-hero-inner">
            <span class="careers-pill-badge">✨ WE'RE HIRING</span>
            <h1 class="careers-title">Build the Future of Fearless Journalism in Nepal</h1>
            <p class="careers-subtitle">
                At News4Nepal, we hold power to account, amplify silenced voices, and deliver independent, verified truth to millions of citizens across Nepal and the diaspora. Explore open roles across our editorial, investigative, multimedia, and engineering desks.
            </p>
            <div class="careers-cta-row">
                <a href="#openings" class="btn-primary-glow">Explore <?= count($jobs) ?> Open Positions ↓</a>
                <a href="#whyUs" class="btn-ghost-glow">Why Join Our Newsroom</a>
            </div>
        </div>
    </section>

    <!-- CULTURE & PERKS -->
    <section class="careers-perks-section" id="whyUs">
        <div class="section-container">
            <div class="section-center-head">
                <span class="section-label">OUR NEWSROOM CULTURE</span>
                <h2>Why Work at News4Nepal?</h2>
                <p>We provide journalists and creatives the autonomy, protection, and modern digital tools to do career-defining work.</p>
            </div>

            <div class="perks-grid">
                <div class="perk-card">
                    <div class="perk-icon">🛡️</div>
                    <h3>Uncompromising Freedom</h3>
                    <p>Zero corporate or political censorship. Our editorial charter guarantees independent reporting driven solely by public interest.</p>
                </div>
                <div class="perk-card">
                    <div class="perk-icon">⚡</div>
                    <h3>Fast-Paced Innovation</h3>
                    <p>Work with high-end cinema equipment, live data dashboards, mobile news apps, and cutting-edge digital storytelling formats.</p>
                </div>
                <div class="perk-card">
                    <div class="perk-icon">💼</div>
                    <h3>Competitive Packages</h3>
                    <p>Above-industry salary packages, comprehensive health insurance, travel allowances, and performance bonuses.</p>
                </div>
                <div class="perk-card">
                    <div class="perk-icon">🌍</div>
                    <h3>Nationwide & Global Reach</h3>
                    <p>Your investigations and stories reach millions of readers across digital channels, search aggregators, and broadcast feeds.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- JOB OPENINGS LIST -->
    <section class="careers-openings-section" id="openings">
        <div class="section-container">
            <div class="openings-header-bar">
                <div>
                    <span class="section-label">OPPORTUNITIES</span>
                    <h2>Current Vacancies</h2>
                </div>
                <!-- Department Filter Pills -->
                <div class="dept-filters" id="deptFilters">
                    <button class="dept-filter-btn active" data-dept="all">All Departments (<?= count($jobs) ?>)</button>
                    <?php foreach ($departments as $dept): ?>
                        <button class="dept-filter-btn" data-dept="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($jobs)): ?>
                <div class="no-openings-card">
                    <h3>No Openings Currently Available</h3>
                    <p>We are not actively hiring at this moment, but we are always eager to meet exceptional journalists. Send an open pitch to <a href="mailto:careers@news4nepal.com">careers@news4nepal.com</a>.</p>
                </div>
            <?php else: ?>
                <div class="jobs-accordion-list">
                    <?php foreach ($jobs as $idx => $job): ?>
                    <article class="job-card" data-department="<?= htmlspecialchars($job['department']) ?>">
                        <div class="job-card-header" onclick="toggleJobDetails('job-<?= $job['id'] ?>')">
                            <div class="job-main-info">
                                <div class="job-meta-tags">
                                    <span class="job-dept-tag"><?= htmlspecialchars($job['department']) ?></span>
                                    <span class="job-type-tag"><?= htmlspecialchars($job['job_type']) ?></span>
                                    <span class="job-loc-tag">📍 <?= htmlspecialchars($job['location']) ?></span>
                                </div>
                                <h3 class="job-title"><?= htmlspecialchars($job['title']) ?></h3>
                                <div class="job-quick-specs">
                                    <span><strong>Experience:</strong> <?= htmlspecialchars($job['experience_level']) ?></span>
                                    <span>•</span>
                                    <span><strong>Compensation:</strong> <strong class="salary-text"><?= htmlspecialchars($job['salary_range']) ?></strong></span>
                                    <?php if (!empty($job['deadline'])): ?>
                                        <span>•</span>
                                        <span class="deadline-text"><strong>Deadline:</strong> <?= htmlspecialchars(NepaliDate::format($job['deadline']), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="job-toggle-action">
                                <button type="button" class="view-job-btn" id="btn-job-<?= $job['id'] ?>">View Details & Apply ↓</button>
                            </div>
                        </div>

                        <!-- Expandable Details -->
                        <div class="job-card-body" id="job-<?= $job['id'] ?>" style="display:none;">
                            <div class="job-detail-block">
                                <h4>Role Overview</h4>
                                <p><?= nl2br(htmlspecialchars($job['description'])) ?></p>
                            </div>

                            <div class="job-detail-block">
                                <h4>Requirements & Qualifications</h4>
                                <ul class="req-bullets">
                                    <?php foreach (explode("\n", $job['requirements']) as $req): if (trim($req)): ?>
                                        <li><?= htmlspecialchars(trim($req)) ?></li>
                                    <?php endif; endforeach; ?>
                                </ul>
                            </div>

                            <?php if (!empty($job['benefits'])): ?>
                            <div class="job-detail-block">
                                <h4>Perks & Compensation</h4>
                                <ul class="ben-bullets">
                                    <?php foreach (explode("\n", $job['benefits']) as $ben): if (trim($ben)): ?>
                                        <li><?= htmlspecialchars(trim($ben)) ?></li>
                                    <?php endif; endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>

                            <div class="job-apply-banner">
                                <div>
                                    <h5>Interested in this position?</h5>
                                    <p>Submit your resume, portfolio links, and an optional cover letter below.</p>
                                </div>
                                <button type="button" class="btn-apply-fast" onclick="openApplyForm(<?= $job['id'] ?>, '<?= addslashes(htmlspecialchars($job['title'])) ?>')">
                                    Apply Now →
                                </button>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- APPLICATION FORM SECTION -->
    <section class="careers-apply-section" id="applySection">
        <div class="section-container">
            <div class="apply-box">
                <div class="apply-box-header">
                    <span class="section-label">SUBMIT CREDENTIALS</span>
                    <h2>Application Form</h2>
                    <p>Complete this form to apply directly to our recruitment committee. We review every application confidentially.</p>
                </div>

                <div id="applyAlert" style="display:none;" class="apply-alert-msg"></div>

                <form id="careerApplicationForm" enctype="multipart/form-data" class="apply-form-grid">
                    <div>
                        <label class="apply-label">Selected Position *</label>
                        <select name="career_id" id="applyJobSelect" class="apply-input" required>
                            <option value="">-- Choose Position --</option>
                            <?php foreach ($jobs as $job): ?>
                                <option value="<?= $job['id'] ?>"><?= htmlspecialchars($job['title']) ?> (<?= htmlspecialchars($job['department']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="apply-label">Full Name *</label>
                        <input type="text" name="applicant_name" class="apply-input" placeholder="e.g. Aayush Shrestha" required>
                    </div>

                    <div>
                        <label class="apply-label">Email Address *</label>
                        <input type="email" name="applicant_email" class="apply-input" placeholder="e.g. aayush@example.com" required>
                    </div>

                    <div>
                        <label class="apply-label">Phone Number *</label>
                        <input type="tel" name="applicant_phone" class="apply-input" placeholder="+977 98XXXXXXXX" required>
                    </div>

                    <div class="apply-col-span-2">
                        <label class="apply-label">Portfolio, GitHub, or Published Articles URL</label>
                        <input type="url" name="portfolio_url" class="apply-input" placeholder="https://yourportfolio.com or https://muckrack.com/yourprofile">
                    </div>

                    <div class="apply-col-span-2">
                        <label class="apply-label">Attach CV / Resume (.PDF, .DOC, .DOCX — Max 10MB) *</label>
                        <div class="resume-dropzone">
                            <input type="file" name="resume" id="resumeFileInput" accept=".pdf,.doc,.docx" required>
                            <div class="dropzone-text">
                                <span class="drop-icon">📄</span>
                                <span class="drop-hint" id="dropHintText">Click to choose or drag & drop your resume file</span>
                                <span class="drop-types">Supported formats: PDF, Microsoft Word (DOC, DOCX)</span>
                            </div>
                        </div>
                    </div>

                    <div class="apply-col-span-2">
                        <label class="apply-label">Cover Note / Pitch (Optional)</label>
                        <textarea name="cover_letter" rows="4" class="apply-textarea" placeholder="Tell us why you want to join News4Nepal and how your experience aligns with our editorial mission..."></textarea>
                    </div>

                    <div class="apply-col-span-2">
                        <button type="submit" id="submitAppBtn" class="btn-submit-application">
                            Submit Application Confidentially →
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<script>
function toggleJobDetails(id) {
    const el = document.getElementById(id);
    const btn = document.getElementById('btn-' + id);
    if (!el) return;
    if (el.style.display === 'none' || el.style.display === '') {
        el.style.display = 'block';
        if (btn) btn.textContent = 'Hide Details ↑';
    } else {
        el.style.display = 'none';
        if (btn) btn.textContent = 'View Details & Apply ↓';
    }
}

function openApplyForm(jobId, jobTitle) {
    const select = document.getElementById('applyJobSelect');
    if (select) {
        select.value = jobId;
    }
    const formSection = document.getElementById('applySection');
    if (formSection) {
        formSection.scrollIntoView({ behavior: 'smooth' });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Department filtering
    const filterBtns = document.querySelectorAll('.dept-filter-btn');
    const jobCards = document.querySelectorAll('.job-card');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const dept = this.getAttribute('data-dept');

            jobCards.forEach(card => {
                if (dept === 'all' || card.getAttribute('data-department') === dept) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // File input label update
    const fileInput = document.getElementById('resumeFileInput');
    const dropHint = document.getElementById('dropHintText');
    if (fileInput && dropHint) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                dropHint.innerHTML = '<strong>Attached:</strong> ' + this.files[0].name + ' (' + Math.round(this.files[0].size / 1024) + ' KB)';
            }
        });
    }

    // Handle AJAX Application Form Submission
    const form = document.getElementById('careerApplicationForm');
    const alertBox = document.getElementById('applyAlert');
    const submitBtn = document.getElementById('submitAppBtn');

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            alertBox.style.display = 'none';
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Submitting Application...';

            const formData = new FormData(form);

            try {
                const response = await fetch('./backend/api/careers.php?action=apply', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    alertBox.className = 'apply-alert-msg success';
                    alertBox.textContent = result.message || 'Application submitted successfully!';
                    alertBox.style.display = 'block';
                    form.reset();
                    if (dropHint) dropHint.textContent = 'Click to choose or drag & drop your resume file';
                } else {
                    alertBox.className = 'apply-alert-msg error';
                    alertBox.textContent = result.error || 'Failed to submit application. Please verify details.';
                    alertBox.style.display = 'block';
                }
            } catch (err) {
                alertBox.className = 'apply-alert-msg error';
                alertBox.textContent = 'Connection error. Please try again.';
                alertBox.style.display = 'block';
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Submit Application Confidentially →';
            }
        });
    }
});
</script>

<?php include_once __DIR__ . '/includes/footer.php'; ?>

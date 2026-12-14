<?php
$pageTitle = 'Careers & Job Postings';

require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
Auth::startSession();

$pdo = Database::getConnection();

// Handle Form Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_job') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $department = trim($_POST['department'] ?? 'Editorial');
        $jobType = trim($_POST['job_type'] ?? 'Full-time');
        $location = trim($_POST['location'] ?? 'Kathmandu, Nepal');
        $experience = trim($_POST['experience_level'] ?? 'Mid-Level');
        $salary = trim($_POST['salary_range'] ?? 'Negotiable');
        $description = trim($_POST['description'] ?? '');
        $requirements = trim($_POST['requirements'] ?? '');
        $benefits = trim($_POST['benefits'] ?? '');
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
        $status = in_array($_POST['status'] ?? '', ['active', 'closed', 'draft']) ? $_POST['status'] : 'active';

        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $title), '-'));
        if (empty($slug)) $slug = 'job-' . time();

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE careers 
                SET title = :title, slug = :slug, department = :dept, job_type = :jt, location = :loc,
                    experience_level = :exp, salary_range = :sal, description = :desc, requirements = :req,
                    benefits = :ben, deadline = :dl, status = :status
                WHERE id = :id
            ");
            $stmt->execute([
                ':title' => $title, ':slug' => $slug, ':dept' => $department, ':jt' => $jobType,
                ':loc' => $location, ':exp' => $experience, ':sal' => $salary, ':desc' => $description,
                ':req' => $requirements, ':ben' => $benefits, ':dl' => $deadline, ':status' => $status,
                ':id' => $id
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Job opening updated successfully.'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO careers (title, slug, department, job_type, location, experience_level, salary_range, description, requirements, benefits, deadline, status)
                VALUES (:title, :slug, :dept, :jt, :loc, :exp, :sal, :desc, :req, :ben, :dl, :status)
            ");
            $stmt->execute([
                ':title' => $title, ':slug' => $slug, ':dept' => $department, ':jt' => $jobType,
                ':loc' => $location, ':exp' => $experience, ':sal' => $salary, ':desc' => $description,
                ':req' => $requirements, ':ben' => $benefits, ':dl' => $deadline, ':status' => $status
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'New career opening created successfully.'];
        }
        header('Location: index.php?tab=jobs');
        exit;
    }

    if ($action === 'toggle_job_status') {
        $id = (int)($_POST['id'] ?? 0);
        $curStatus = $_POST['current_status'] ?? 'active';
        $newStatus = ($curStatus === 'active') ? 'closed' : 'active';
        $pdo->prepare("UPDATE careers SET status = :st WHERE id = :id")->execute([':st' => $newStatus, ':id' => $id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Job status updated to ' . ucfirst($newStatus) . '.'];
        header('Location: index.php?tab=jobs');
        exit;
    }

    if ($action === 'delete_job') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM careers WHERE id = :id")->execute([':id' => $id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Job listing deleted successfully.'];
        header('Location: index.php?tab=jobs');
        exit;
    }

    if ($action === 'update_app_status') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $_POST['app_status'] ?? 'pending';
        if (in_array($st, ['pending', 'reviewed', 'shortlisted', 'rejected'])) {
            $pdo->prepare("UPDATE job_applications SET status = :st WHERE id = :id")->execute([':st' => $st, ':id' => $id]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Applicant status updated.'];
        }
        header('Location: index.php?tab=applications');
        exit;
    }

    if ($action === 'delete_app') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM job_applications WHERE id = :id")->execute([':id' => $id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Application removed.'];
        header('Location: index.php?tab=applications');
        exit;
    }
}

$activeTab = $_GET['tab'] ?? 'jobs';
$editId = (int)($_GET['edit'] ?? 0);
$editJob = null;
if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM careers WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editJob = $stmt->fetch();
}

// Fetch jobs with application count
$jobsStmt = $pdo->query("
    SELECT c.*, COUNT(ja.id) as applications_count 
    FROM careers c 
    LEFT JOIN job_applications ja ON c.id = ja.career_id 
    GROUP BY c.id 
    ORDER BY c.created_at DESC
");
$jobs = $jobsStmt->fetchAll();

// Fetch applications
$appsStmt = $pdo->query("
    SELECT ja.*, c.title as job_title, c.department 
    FROM job_applications ja 
    JOIN careers c ON ja.career_id = c.id 
    ORDER BY ja.created_at DESC
");
$applications = $appsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="text-2xl font-black text-white flex items-center gap-3">
            <svg class="w-7 h-7 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Careers & Newsroom Recruitment
        </h1>
        <p class="text-sm text-slate-400 mt-1">Manage job openings, post new vacancies, and review candidate applications with resumes.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="../../careers.php" target="_blank" class="btn-ghost flex items-center gap-2 text-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            View Live Careers Page
        </a>
        <button onclick="document.getElementById('jobFormCard').scrollIntoView({behavior: 'smooth'})" class="btn-primary flex items-center gap-2 text-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Post New Vacancy
        </button>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="admin-tabs">
    <a href="?tab=jobs" class="admin-tab-btn <?= $activeTab === 'jobs' ? 'active' : '' ?> flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
        Job Openings (<?= count($jobs) ?>)
    </a>
    <a href="?tab=applications" class="admin-tab-btn <?= $activeTab === 'applications' ? 'active' : '' ?> flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        Candidate Applications (<?= count($applications) ?>)
    </a>
</div>

<?php if ($activeTab === 'jobs'): ?>
    <!-- LIST OF JOBS -->
    <div class="card mb-8">
        <div class="flex items-center justify-between mb-4">
            <h3 class="card-title text-white">Current Job Postings</h3>
            <span class="text-xs text-slate-400">Total: <?= count($jobs) ?> listings</span>
        </div>
        
        <?php if (empty($jobs)): ?>
            <div class="empty-state py-10"><p>No job postings found. Use the form below to post one.</p></div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-300">
                    <thead class="bg-slate-800/60 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="p-3">Job Title & Department</th>
                            <th class="p-3">Type & Location</th>
                            <th class="p-3">Salary & Exp</th>
                            <th class="p-3">Deadline</th>
                            <th class="p-3">Apps</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($jobs as $j): ?>
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="p-3 font-semibold text-white">
                                <?= htmlspecialchars($j['title']) ?>
                                <div class="text-xs font-normal text-slate-400"><?= htmlspecialchars($j['department']) ?></div>
                            </td>
                            <td class="p-3 text-xs">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300"><?= htmlspecialchars($j['job_type']) ?></span>
                                <div class="text-slate-400 mt-1"><?= htmlspecialchars($j['location']) ?></div>
                            </td>
                            <td class="p-3 text-xs">
                                <div class="text-emerald-400 font-semibold"><?= htmlspecialchars($j['salary_range']) ?></div>
                                <div class="text-slate-400"><?= htmlspecialchars($j['experience_level']) ?></div>
                            </td>
                            <td class="p-3 text-xs text-slate-400">
                                <?= $j['deadline'] ? htmlspecialchars(NepaliDate::format($j['deadline']), ENT_QUOTES, 'UTF-8') : 'Open Until Filled' ?>
                            </td>
                            <td class="p-3">
                                <a href="?tab=applications" class="px-2.5 py-1 rounded-full text-xs font-bold <?= $j['applications_count'] > 0 ? 'bg-brand-500/20 text-brand-400' : 'bg-slate-800 text-slate-400' ?>">
                                    <?= (int)$j['applications_count'] ?> applicants
                                </a>
                            </td>
                            <td class="p-3">
                                <span class="badge <?= $j['status'] === 'active' ? 'badge-green' : ($j['status'] === 'closed' ? 'badge-red' : 'badge-yellow') ?>">
                                    <?= ucfirst($j['status']) ?>
                                </span>
                            </td>
                            <td class="p-3 text-right space-x-2">
                                <a href="?tab=jobs&edit=<?= $j['id'] ?>#jobFormCard" class="btn-sm bg-slate-700 hover:bg-slate-600 text-slate-200">Edit</a>
                                <form method="post" class="inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_job_status">
                                    <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                    <input type="hidden" name="current_status" value="<?= $j['status'] ?>">
                                    <button type="submit" class="btn-sm <?= $j['status'] === 'active' ? 'bg-amber-600/20 text-amber-400 hover:bg-amber-600/30' : 'bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600/30' ?>">
                                        <?= $j['status'] === 'active' ? 'Close' : 'Activate' ?>
                                    </button>
                                </form>
                                <form method="post" class="inline" onsubmit="return confirm('Delete this job opening and all associated applications?')">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="action" value="delete_job">
                                    <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                    <button type="submit" class="btn-sm bg-red-900/30 text-red-400 hover:bg-red-900/50">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- POST / EDIT JOB FORM -->
    <div class="card" id="jobFormCard">
        <h3 class="card-title text-white mb-2">
            <svg class="w-5 h-5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <?= $editJob ? 'Edit Job Opening: ' . htmlspecialchars($editJob['title']) : 'Post a New Job Opening' ?>
        </h3>
        <p class="text-xs text-slate-400 mb-6">Create attractive, structured job descriptions to attract top journalistic, creative, and technical talent.</p>

        <form method="post" class="space-y-5">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="save_job">
            <input type="hidden" name="id" value="<?= $editJob ? $editJob['id'] : 0 ?>">

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Job Title</label>
                    <input name="title" value="<?= htmlspecialchars($editJob['title'] ?? '') ?>" class="input" placeholder="e.g. Senior Investigative Reporter" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Department</label>
                    <select name="department" class="select">
                        <?php 
                        $depts = ['Editorial', 'Digital Media', 'Technology', 'Photography & Visuals', 'Fact Checking', 'Marketing & Sales', 'Operations & Administration'];
                        foreach ($depts as $d): ?>
                            <option value="<?= $d ?>" <?= ($editJob['department'] ?? 'Editorial') === $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Job Type</label>
                    <select name="job_type" class="select">
                        <?php 
                        $types = ['Full-time', 'Part-time', 'Remote', 'Contract', 'Internship'];
                        foreach ($types as $t): ?>
                            <option value="<?= $t ?>" <?= ($editJob['job_type'] ?? 'Full-time') === $t ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Location</label>
                    <input name="location" value="<?= htmlspecialchars($editJob['location'] ?? 'Kathmandu, Nepal') ?>" class="input" placeholder="Kathmandu / Hybrid / Remote">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Experience Level</label>
                    <input name="experience_level" value="<?= htmlspecialchars($editJob['experience_level'] ?? 'Mid-Level (2+ years)') ?>" class="input" placeholder="e.g. Senior (4+ years)">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Salary Range / Compensation</label>
                    <input name="salary_range" value="<?= htmlspecialchars($editJob['salary_range'] ?? 'Negotiable') ?>" class="input" placeholder="e.g. Rs. 60,000 - 80,000 / month">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Application Deadline</label>
                    <input type="date" name="deadline" value="<?= htmlspecialchars($editJob['deadline'] ?? '') ?>" class="input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Listing Status</label>
                    <select name="status" class="select">
                        <option value="active" <?= ($editJob['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active (Visible on careers page)</option>
                        <option value="closed" <?= ($editJob['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Closed (Applications disabled)</option>
                        <option value="draft" <?= ($editJob['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft (Internal only)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Job Description & Role Summary</label>
                    <textarea name="description" rows="4" class="textarea" placeholder="Detail the core duties, editorial mission, and key objectives of this role..." required><?= htmlspecialchars($editJob['description'] ?? '') ?></textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Requirements & Qualifications (One per line)</label>
                    <textarea name="requirements" rows="4" class="textarea" placeholder="Degree, years of experience, reporting skills, software proficiency..." required><?= htmlspecialchars($editJob['requirements'] ?? '') ?></textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">Perks & Benefits (One per line)</label>
                    <textarea name="benefits" rows="3" class="textarea" placeholder="Health insurance, flexible hours, press credentials, gear stipend..."><?= htmlspecialchars($editJob['benefits'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-3">
                <button type="submit" class="btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <?= $editJob ? 'Update Job Opening' : 'Publish Job Vacancy' ?>
                </button>
                <?php if ($editJob): ?>
                    <a href="index.php?tab=jobs" class="btn-ghost">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- CANDIDATE APPLICATIONS TAB -->
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <h3 class="card-title text-white">Received Candidate Applications</h3>
            <span class="text-xs text-slate-400">Total: <?= count($applications) ?> applications</span>
        </div>

        <?php if (empty($applications)): ?>
            <div class="empty-state py-12"><p>No job applications received yet.</p></div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($applications as $app): ?>
                <div class="p-4 rounded-xl border border-slate-800 bg-slate-900/40 hover:border-slate-700 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div>
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-base text-white"><?= htmlspecialchars($app['applicant_name']) ?></span>
                                <span class="badge <?= $app['status'] === 'shortlisted' ? 'badge-green' : ($app['status'] === 'pending' ? 'badge-yellow' : ($app['status'] === 'rejected' ? 'badge-red' : 'badge-gray')) ?>">
                                    <?= ucfirst($app['status']) ?>
                                </span>
                            </div>
                            <div class="text-xs text-slate-400 mt-1">
                                Applied for: <strong class="text-brand-400"><?= htmlspecialchars($app['job_title']) ?></strong> (<?= htmlspecialchars($app['department']) ?>)
                                • <span class="text-slate-500"><?= htmlspecialchars(NepaliDate::format($app['created_at'], false, true), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <!-- Moderation Status Actions -->
                        <div class="flex items-center gap-2">
                            <form method="post" class="inline flex items-center gap-1.5">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="action" value="update_app_status">
                                <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                <select name="app_status" onchange="this.form.submit()" class="select !py-1 !text-xs !w-auto">
                                    <option value="pending" <?= $app['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="reviewed" <?= $app['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                    <option value="shortlisted" <?= $app['status'] === 'shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                                    <option value="rejected" <?= $app['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                </select>
                            </form>
                            <form method="post" class="inline" onsubmit="return confirm('Delete this application?')">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="action" value="delete_app">
                                <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                <button type="submit" class="btn-sm bg-red-900/30 text-red-400 hover:bg-red-900/50">Delete</button>
                            </form>
                        </div>
                    </div>

                    <!-- Contact Details & Resume Download -->
                    <div class="grid gap-3 sm:grid-cols-3 bg-slate-950/60 p-3 rounded-lg text-xs text-slate-300 mb-3 border border-slate-800/80">
                        <div>
                            <span class="text-slate-500 block">Email:</span>
                            <a href="mailto:<?= htmlspecialchars($app['applicant_email']) ?>" class="text-brand-400 hover:underline"><?= htmlspecialchars($app['applicant_email']) ?></a>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Phone:</span>
                            <span><?= htmlspecialchars($app['applicant_phone']) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">CV / Resume & Links:</span>
                            <div class="flex items-center gap-3 mt-0.5">
                                <?php if (!empty($app['resume_path'])): ?>
                                    <a href="../../<?= htmlspecialchars($app['resume_path']) ?>" target="_blank" download class="inline-flex items-center gap-1 text-emerald-400 hover:underline font-bold">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        Download CV
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($app['portfolio_url'])): ?>
                                    <a href="<?= htmlspecialchars($app['portfolio_url']) ?>" target="_blank" class="text-sky-400 hover:underline">Portfolio Link ↗</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($app['cover_letter'])): ?>
                        <div class="text-xs text-slate-300 bg-slate-900/60 p-3 rounded-lg border border-slate-800/50">
                            <span class="text-slate-500 font-semibold block mb-1">Cover Note:</span>
                            <?= nl2br(htmlspecialchars($app['cover_letter'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
if (window.NepaliDate) {
    window.NepaliDate.attachPicker(document.querySelector('[name="deadline"]'));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

$action = $_GET['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'apply' : 'list');

try {
    $db = Database::getConnection();

    if ($action === 'list') {
        $department = trim($_GET['department'] ?? '');
        $sql = "SELECT id, title, slug, department, job_type, location, experience_level, salary_range, description, requirements, benefits, deadline, status, created_at 
                FROM careers 
                WHERE status = 'active'";
        $params = [];
        if (!empty($department) && $department !== 'all') {
            $sql .= " AND department = :dept";
            $params[':dept'] = $department;
        }
        $sql .= " ORDER BY created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $jobs = $stmt->fetchAll();

        // Also fetch list of unique departments
        $deptStmt = $db->query("SELECT DISTINCT department FROM careers WHERE status = 'active' ORDER BY department");
        $departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode([
            'success' => true,
            'data' => $jobs,
            'departments' => $departments
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        $slug = trim($_GET['slug'] ?? '');
        if ($id > 0) {
            $stmt = $db->prepare("SELECT * FROM careers WHERE id = :id AND status = 'active'");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $db->prepare("SELECT * FROM careers WHERE slug = :slug AND status = 'active'");
            $stmt->execute([':slug' => $slug]);
        }
        $job = $stmt->fetch();
        if (!$job) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Job opening not found']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $job], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'apply') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Method not allowed']);
            exit;
        }

        $careerId = (int)($_POST['career_id'] ?? 0);
        $name = trim($_POST['applicant_name'] ?? '');
        $email = trim($_POST['applicant_email'] ?? '');
        $phone = trim($_POST['applicant_phone'] ?? '');
        $portfolio = trim($_POST['portfolio_url'] ?? '');
        $coverLetter = trim($_POST['cover_letter'] ?? '');

        if ($careerId <= 0 || empty($name) || empty($email) || empty($phone)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Please fill in all required fields (Name, Email, Phone).']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Please enter a valid email address.']);
            exit;
        }

        // Verify career exists and is active
        $chk = $db->prepare("SELECT id, title FROM careers WHERE id = :id AND status = 'active'");
        $chk->execute([':id' => $careerId]);
        $job = $chk->fetch();
        if (!$job) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'This job opening is no longer accepting applications.']);
            exit;
        }

        // Handle Resume Upload
        if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Please attach your CV / Resume file.']);
            exit;
        }

        $file = $_FILES['resume'];
        $allowedExtensions = ['pdf', 'doc', 'docx'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Only PDF, DOC, and DOCX resumes are accepted.']);
            exit;
        }

        if ($file['size'] > 10 * 1024 * 1024) { // 10MB
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Resume file size cannot exceed 10MB.']);
            exit;
        }

        $uploadDir = __DIR__ . '/../../uploads/resumes/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $safeFileName = 'resume_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $uploadDir . $safeFileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to save uploaded resume file.']);
            exit;
        }

        $dbPath = 'uploads/resumes/' . $safeFileName;

        $stmt = $db->prepare("
            INSERT INTO job_applications (career_id, applicant_name, applicant_email, applicant_phone, portfolio_url, resume_path, cover_letter, status, created_at)
            VALUES (:cid, :name, :email, :phone, :portfolio, :resume, :cover, 'pending', NOW())
        ");
        $stmt->execute([
            ':cid' => $careerId,
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':portfolio' => $portfolio,
            ':resume' => $dbPath,
            ':cover' => $coverLetter
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Thank you! Your application for "' . $job['title'] . '" has been received. Our editorial hiring team will review your credentials and contact you.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}

<?php
$pageTitle = 'Media Library';

require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
Auth::startSession();

$pdo = Database::getConnection();
$uploadDir = __DIR__ . '/../../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
    Security::requireCsrf();
    $folder = trim($_POST['folder'] ?? '');

    $files = $_FILES['files'];
    $total = count($files['name']);

    for ($i = 0; $i < $total; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','svg','mp4','webm','pdf','doc','docx'];
        if (!in_array($ext, $allowed)) continue;

        $origName = $files['name'][$i];
        $filename = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $uploadDir . $filename;

        if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
            $mime = mime_content_type($dest);
            $size = filesize($dest);
            $imgInfo = @getimagesize($dest);
            $width = $imgInfo[0] ?? 0;
            $height = $imgInfo[1] ?? 0;

            $id = sprintf('%s-%s-%s-%s-%s', substr(bin2hex(random_bytes(4)),0,8), substr(bin2hex(random_bytes(2)),0,4), substr(bin2hex(random_bytes(2)),0,4), substr(bin2hex(random_bytes(2)),0,4), substr(bin2hex(random_bytes(6)),0,12));

            $stmt = $pdo->prepare("INSERT INTO media (id, user_id, filename, original_name, mime_type, file_size, width, height) VALUES (:id, :uid, :fn, :orig, :mime, :size, :w, :h)");
            $stmt->execute([':id'=>$id, ':uid'=>Auth::userId(), ':fn'=>$filename, ':orig'=>$origName, ':mime'=>$mime, ':size'=>$size, ':w'=>$width, ':h'=>$height]);

            if (in_array($ext, ['jpg','jpeg','png','gif']) && function_exists('imagewebp')) {
                $webpPath = preg_replace('/\.(jpg|jpeg|png|gif)$/', '.webp', $dest);
                $src = null;
                if ($ext === 'jpg' || $ext === 'jpeg') $src = @imagecreatefromjpeg($dest);
                elseif ($ext === 'png') { $src = @imagecreatefrompng($dest); imagepalettetotruecolor($src); imagesavealpha($src, true); }
                elseif ($ext === 'gif') $src = @imagecreatefromgif($dest);
                if ($src) { @imagewebp($src, $webpPath, 85); imagedestroy($src); }
            }
        }
    }
    $_SESSION['flash'] = ['type'=>'success', 'message'=>"$total file(s) uploaded."];
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

$media = $pdo->query("SELECT m.*, COALESCE(u.full_name,u.username) as uploaded_by FROM media m LEFT JOIN users u ON m.user_id=u.id ORDER BY m.created_at DESC LIMIT 100")->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Media Library</h1>
        <p><?= count($media) ?> files</p>
    </div>
</div>

<div class="card mb-8">
    <h3 class="card-title">Upload Files</h3>
    <form method="post" enctype="multipart/form-data" class="mt-4">
        <?= Security::csrfField() ?>
        <div class="border-2 border-dashed border-slate-700 rounded-2xl p-10 text-center hover:border-brand-500 transition cursor-pointer" onclick="document.getElementById('fileInput').click()">
            <svg class="mx-auto w-12 h-12 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
            <p class="mt-3 text-sm text-slate-400">Click to upload or drag & drop</p>
            <p class="text-xs text-slate-600 mt-1">JPG, PNG, WebP, GIF, MP4, PDF (max 10MB)</p>
            <input id="fileInput" name="files[]" type="file" multiple accept="image/*,video/*,.pdf" class="hidden" onchange="this.form.submit()">
        </div>
        <button type="submit" class="btn-primary mt-4">Upload</button>
    </form>
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
    <?php if (empty($media)): ?>
        <div class="col-span-full empty-state py-8"><p>No media uploaded yet.</p></div>
    <?php else: ?>
        <?php foreach ($media as $m): ?>
        <div class="group relative rounded-xl overflow-hidden border border-slate-800 bg-slate-900/60 hover:border-slate-600 transition">
            <?php if (str_starts_with($m['mime_type'], 'image/')): ?>
                <img src="../../uploads/<?= $m['filename'] ?>" alt="<?= htmlspecialchars($m['original_name']) ?>" class="w-full h-32 object-cover" loading="lazy">
            <?php else: ?>
                <div class="w-full h-32 flex items-center justify-center bg-slate-800 text-slate-500 text-xs"><?= strtoupper(pathinfo($m['filename'], PATHINFO_EXTENSION)) ?></div>
            <?php endif; ?>
            <div class="p-2">
                <p class="text-xs text-slate-400 truncate"><?= htmlspecialchars($m['original_name']) ?></p>
                <p class="text-[10px] text-slate-600"><?= number_format($m['file_size'] / 1024, 1) ?> KB</p>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

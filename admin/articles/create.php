<?php
$pageTitle = 'Create Article';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';
require_once __DIR__ . '/../../backend/core/FileUpload.php';
require_once __DIR__ . '/../../backend/include/author_helper.php';

$config = require __DIR__ . '/../../backend/config/app.php';
$siteRoot = $config['app']['url'];
Database::init($config['database']);
Security::init($config['security']);
FileUpload::init($config['upload']);
Auth::startSession();
$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $content = $_POST['content'] ?? '';
    $excerpt = trim($_POST['excerpt'] ?? '');
    $category_id = $_POST['category_id'] ?: null;
    $sub_category_id = $_POST['sub_category_id'] ?: null;
    $author_id = $_POST['author_id'] ?: Auth::userId();
    $author_name = AuthorHelper::normalizeAuthorName($_POST['author_name'] ?? '');
    $action_override = $_POST['action'] ?? '';
    $status = ($action_override === 'draft' || $action_override === 'published') ? $action_override : ($_POST['status'] ?? 'draft');
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_desc = trim($_POST['meta_description'] ?? '');
    $meta_keywords = trim($_POST['meta_keywords'] ?? '');
    $tags_input = trim($_POST['tags'] ?? '');
    $is_breaking = isset($_POST['is_breaking']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_hero = isset($_POST['is_hero']) ? 1 : 0;
    $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
    $scheduled_at = $_POST['scheduled_at'] ?: null;
    $reading_time = max(1, ceil(str_word_count(strip_tags($content)) / 200));
    $publish_positions = $_POST['publish_positions'] ?? [];

    $errors = [];
    if (empty($title)) $errors[] = 'Title is required.';

    $featured_image = trim($_POST['existing_featured_image'] ?? '');
    $useWatermark = !empty($_POST['watermark_logo']);
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = FileUpload::upload($_FILES['featured_image'], 'news/featured', ['watermark' => $useWatermark]);
        if ($uploadResult['success']) {
            $featured_image = $uploadResult['path'];
        } else {
            $errors[] = 'Featured image upload: ' . $uploadResult['error'];
        }
    }

    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $title), '-'));
        $baseSlug = $slug;
        $counter = 1;
        $check = $pdo->prepare("SELECT COUNT(*) FROM news WHERE slug = ?");
        $check->execute([$slug]);
        while ($check->fetchColumn() > 0) {
            $slug = $baseSlug . '-' . $counter++;
            $check->execute([$slug]);
        }
    }

    if (empty($errors)) {
        $id = implode('-', [
            substr(bin2hex(random_bytes(4)), 0, 8),
            substr(bin2hex(random_bytes(2)), 0, 4),
            substr(bin2hex(random_bytes(2)), 0, 4),
            substr(bin2hex(random_bytes(2)), 0, 4),
            substr(bin2hex(random_bytes(6)), 0, 12)
        ]);

        $hasCustomAuthorCol = AuthorHelper::ensureAuthorNameColumn($pdo);

        try {
            $pdo->beginTransaction();

            $insertCols = "id, title, subtitle, slug, content, excerpt, featured_image, category_id, sub_category_id, author_id" . ($hasCustomAuthorCol ? ", author_name" : "") . ", status, meta_title, meta_description, meta_keywords, og_image, allow_comments, is_breaking, is_featured, is_hero, scheduled_at, published_at, reading_time, created_at, updated_at";
            $insertVals = ":id, :title, :subtitle, :slug, :content, :excerpt, :fi, :cat, :subcat, :author" . ($hasCustomAuthorCol ? ", :author_name" : "") . ", :status, :mt, :md, :mk, :og, :ac, :breaking, :featured, :hero, :scheduled, :published, :rt, NOW(), NOW()";
            $stmt = $pdo->prepare("INSERT INTO news ({$insertCols}) VALUES ({$insertVals})");

            $insertParams = [
                ':id' => $id, ':title' => $title, ':subtitle' => $subtitle, ':slug' => $slug,
                ':content' => $content, ':excerpt' => $excerpt,
                ':fi' => $featured_image ?: null,
                ':cat' => $category_id, ':subcat' => $sub_category_id,
                ':author' => $author_id, ':status' => $status,
                ':mt' => $meta_title ?: $title, ':md' => $meta_desc ?: $excerpt, ':mk' => $meta_keywords ?: null,
                ':og' => $featured_image ?: null,
                ':ac' => $allow_comments,
                ':breaking' => $is_breaking, ':featured' => $is_featured, ':hero' => $is_hero,
                ':scheduled' => $scheduled_at,
                ':published' => ($status === 'published') ? date('Y-m-d H:i:s') : ($scheduled_at ?: null),
                ':rt' => $reading_time,
            ];
            if ($hasCustomAuthorCol) {
                $insertParams[':author_name'] = $author_name;
            }
            $stmt->execute($insertParams);

            // Save publish positions
            if (!empty($publish_positions)) {
                $ppStmt = $pdo->prepare("INSERT INTO news_publish_positions (news_id, position_id) VALUES (?, ?)");
                foreach ($publish_positions as $posId) {
                    $ppStmt->execute([$id, (int)$posId]);
                }
            }

            // Save tags
            $tags = array_filter(array_map('trim', explode(',', $tags_input)));
            if (!empty($tags)) {
                $tagStmt = $pdo->prepare("INSERT IGNORE INTO tags (name, slug) VALUES (?, ?)");
                $linkStmt = $pdo->prepare("INSERT IGNORE INTO news_tags (news_id, tag_id) VALUES (?, ?)");
                foreach ($tags as $tag) {
                    $tagSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $tag), '-'));
                    $tagStmt->execute([$tag, $tagSlug]);
                    $tagId = $pdo->lastInsertId();
                    if (!$tagId) {
                        $tagId = $pdo->query("SELECT id FROM tags WHERE slug = '$tagSlug'")->fetchColumn();
                    }
                    if ($tagId) $linkStmt->execute([$id, $tagId]);
                }
            }

            $pdo->commit();

            // Auto-post to Facebook Page if published upon creation
            if ($status === 'published' && (!isset($_POST['post_to_facebook']) || $_POST['post_to_facebook'] == '1')) {
                try {
                    require_once __DIR__ . '/../../backend/include/facebook_helper.php';
                    $articleUrl = rtrim($siteRoot, '/') . '/article.php?slug=' . urlencode($slug);
                    $fbMessage = $title . (!empty($subtitle) ? "\n\n" . $subtitle : '');

                    $fbResult = publish_to_facebook_page($fbMessage, $articleUrl);
                    if (!empty($fbResult['success']) && !empty($fbResult['post_id'])) {
                        $fbStmt = $pdo->prepare("UPDATE news SET fb_post_id = ?, fb_posted_at = NOW() WHERE id = ?");
                        $fbStmt->execute([$fbResult['post_id'], $id]);
                    } else {
                        error_log("[Facebook Auto-Post] Error on article ID {$id}: " . ($fbResult['error'] ?? 'Unknown error'));
                    }
                } catch (\Throwable $fbEx) {
                    error_log("[Facebook Auto-Post] Exception on article ID {$id}: " . $fbEx->getMessage());
                }
            }

            Auth::log('create_article', 'news', $id, null, ['title' => $title, 'status' => $status]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Article created successfully.'];
            header('Location: edit.php?id=' . $id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
$categories = $pdo->query("SELECT id, name, slug FROM categories ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT id, username, full_name FROM users WHERE is_active=1 ORDER BY full_name")->fetchAll();
$positions = $pdo->query("SELECT id, name, slug FROM publish_positions ORDER BY sort_order")->fetchAll();
?>
<div class="page-header">
    <div>
        <h1>Create Article</h1>
        <p>Write and publish a new story</p>
    </div>
    <a href="list.php" class="btn-ghost text-sm">&larr; Back to articles</a>
</div>

<form method="post" enctype="multipart/form-data" onsubmit="return validateForm(event)">
    <?= Security::csrfField() ?>

    <?php if (!empty($errors)): ?>
        <div class="card mb-6 border-red-500/30 bg-red-500/10">
            <ul class="list-disc list-inside text-sm text-red-300">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <!-- Title -->
            <div class="card">
                <input name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required
                       class="input text-xl font-bold !text-gray-900 !border-transparent !bg-white !px-0 !text-2xl"
                       placeholder="Article headline..." id="titleInput" oninput="autoSlug()">
            </div>

            <!-- Subtitle -->
            <div class="card">
                <label class="input-label">Subtitle</label>
                <input name="subtitle" value="<?= htmlspecialchars($_POST['subtitle'] ?? '') ?>"
                       class="input" placeholder="Optional subtitle or summary line">
            </div>

            <!-- Content (CKEditor) -->
            <div class="card">
                <label class="input-label">Content</label>
                <textarea name="content" id="editor" class="hidden"><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
            </div>

            <!-- Excerpt -->
            <div class="card">
                <label class="input-label">News Summary / Excerpt</label>
                <textarea name="excerpt" rows="3" class="textarea" placeholder="Brief summary for previews and SEO"><?= htmlspecialchars($_POST['excerpt'] ?? '') ?></textarea>
            </div>

            <!-- SEO -->
            <div class="card">
                <h4 class="card-title">SEO Settings</h4>
                <p class="card-desc">Search engine optimization metadata</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="input-label">SEO Title</label>
                        <input name="meta_title" value="<?= htmlspecialchars($_POST['meta_title'] ?? '') ?>" class="input" placeholder="Leave empty to use article title">
                    </div>
                    <div>
                        <label class="input-label">SEO Keywords</label>
                        <input name="meta_keywords" value="<?= htmlspecialchars($_POST['meta_keywords'] ?? '') ?>" class="input" placeholder="keyword1, keyword2, keyword3">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="input-label">SEO Description</label>
                    <textarea name="meta_description" rows="2" class="textarea" placeholder="Leave empty to use excerpt"><?= htmlspecialchars($_POST['meta_description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Publish -->
            <div class="card">
                <h4 class="card-title">Publishing</h4>
                <div class="space-y-3">
                    <div>
                        <label class="input-label">Status</label>
                        <select name="status" class="select" onchange="toggleSchedule(this.value)">
                            <option value="draft" selected>Draft</option>
                            <option value="published">Published</option>
                            <option value="review">Submit for Review</option>
                            <option value="scheduled">Scheduled</option>
                        </select>
                    </div>
                    <div id="scheduleField" class="hidden">
                        <label class="input-label">Schedule Date</label>
                        <input name="scheduled_at" type="datetime-local" class="input">
                    </div>
                    <div>
                        <label class="input-label">Date (BS)</label>
                        <div class="input" style="background: #f8fafc; color: #334155; cursor: default;">
                            <?= htmlspecialchars(NepaliDate::currentBsDate(true), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Organization -->
            <div class="card">
                <h4 class="card-title">Organization</h4>
                <div class="space-y-3">
                    <div>
                        <label class="input-label">Slug</label>
                        <input name="slug" value="<?= htmlspecialchars($_POST['slug'] ?? '') ?>" class="input" placeholder="auto-generated" id="slugInput">
                    </div>
                    <div>
                        <label class="input-label">Category</label>
                        <select name="category_id" class="select" onchange="loadSubCategories(this.value)">
                            <option value="">— Select —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= ($_POST['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Sub Category</label>
                        <select name="sub_category_id" class="select" id="subCategorySelect">
                            <option value="">— None —</option>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Author</label>
                        <select name="author_id" class="select">
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= ($_POST['author_id'] ?? Auth::userId()) == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['full_name'] ?: $u['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Author Name (Byline)</label>
                        <input name="author_name" type="text" class="input" maxlength="150"
                               value="<?= htmlspecialchars($_POST['author_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="e.g. Ranjeet Pandey (optional)">
                        <p class="text-[11px] text-slate-400 mt-1">Displayed on article page; leave blank to use selected account.</p>
                    </div>
                </div>
            </div>

            <!-- Featured Image -->
            <div class="card">
                <h4 class="card-title">Featured Image</h4>
                <div id="featuredPreview" class="<?= !empty($_POST['existing_featured_image']) && $_POST['existing_featured_image'] !== 'new' && $_POST['existing_featured_image'] !== '__remove__' ? '' : 'hidden' ?> mb-3">
                    <div class="relative overflow-hidden rounded-lg border border-slate-700 bg-slate-900">
                        <img src="<?= !empty($_POST['existing_featured_image']) && $_POST['existing_featured_image'] !== 'new' && $_POST['existing_featured_image'] !== '__remove__' ? $siteRoot . '/' . htmlspecialchars($_POST['existing_featured_image']) : '' ?>" alt="" class="w-full h-44 object-cover block">
                        <img id="featuredWatermarkOverlay" src="<?= $siteRoot ?>/assets/images/logo.png?v=2" alt="News4Nepal Watermark" class="hidden absolute bottom-2 right-2 h-9 w-auto pointer-events-none drop-shadow">
                    </div>
                    <button type="button" onclick="removeFeaturedImage()" class="text-xs text-red-400 mt-1 hover:text-red-300">Remove</button>
                </div>
                <div id="featuredFallbackBadge" class="<?= !empty($_POST['existing_featured_image']) && $_POST['existing_featured_image'] !== 'new' && $_POST['existing_featured_image'] !== '__remove__' ? 'hidden' : '' ?> mb-3 flex items-center gap-3 rounded-lg border border-slate-700/80 bg-slate-900/80 p-2.5">
                    <img src="<?= $siteRoot ?>/assets/images/logo.png?v=2" alt="News4Nepal Logo" class="h-11 w-14 object-contain rounded bg-slate-950 p-1 border border-slate-800">
                    <div class="text-xs text-slate-400 leading-snug">
                        <div class="font-semibold text-slate-200">News4Nepal Default Logo</div>
                        <div>Shown automatically if no photo is uploaded.</div>
                    </div>
                </div>
                <div class="dropzone" id="featuredDropzone" onclick="document.getElementById('featuredInput').click()" ondragover="event.preventDefault()" ondrop="handleFeaturedDrop(event)">
                    <p class="text-sm text-slate-400">Click or drag image here</p>
                    <p class="text-xs text-slate-600 mt-1">JPG, PNG, WebP — Max 10MB</p>
                </div>
                <label class="flex items-center gap-2 text-xs text-emerald-400 mt-3 cursor-pointer">
                    <input type="checkbox" name="watermark_logo" id="watermarkLogoCheck" value="1" checked class="rounded border-slate-600 bg-slate-800 text-emerald-500">
                    <span>Stamp News4Nepal logo watermark on uploaded photo</span>
                </label>
                <input type="file" name="featured_image" id="featuredInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewFeaturedImage(this)">
                <input type="hidden" name="existing_featured_image" id="existingFeaturedImage" value="<?= htmlspecialchars($_POST['existing_featured_image'] ?? '') ?>">
            </div>

            <!-- Gallery Images -->
            <div class="card">
                <h4 class="card-title">Gallery Images</h4>
                <div class="dropzone" id="galleryDropzone" ondragover="event.preventDefault()" ondrop="handleGalleryDrop(event)" onclick="document.getElementById('galleryInput').click()">
                    <p class="text-sm text-slate-400">Drop multiple images or click to upload</p>
                    <p class="text-xs text-slate-600 mt-1">JPG, PNG, WebP — Max 10MB each</p>
                </div>
                <input type="file" name="gallery_files[]" id="galleryInput" accept="image/jpeg,image/png,image/webp" multiple class="hidden" onchange="handleGalleryFiles(this.files)">
                <div class="gallery-grid" id="galleryGrid"></div>
                <div class="progress-bar hidden" id="galleryProgress"><div class="fill" id="galleryProgressFill"></div></div>
                <input type="hidden" name="gallery_images" id="galleryImagesInput" value="">
            </div>

            <!-- Publish Positions -->
            <div class="card">
                <h4 class="card-title">Publish Position</h4>
                <div class="checkbox-grid">
                    <?php foreach ($positions as $p): ?>
                        <label>
                            <input type="checkbox" name="publish_positions[]" value="<?= $p['id'] ?>"
                                <?= in_array($p['id'], $_POST['publish_positions'] ?? []) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($p['name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tags -->
            <div class="card">
                <h4 class="card-title">Tags</h4>
                <div class="tags-container" id="tagsContainer" onclick="document.getElementById('tagInputField').focus()">
                    <div id="tagList" class="flex flex-wrap gap-1"></div>
                    <input type="text" id="tagInputField" class="tag-input" placeholder="Type and press Enter to add tag" onkeydown="addTag(event)">
                </div>
                <input type="hidden" name="tags" id="tagsInput" value="<?= htmlspecialchars($_POST['tags'] ?? '') ?>">
            </div>

            <!-- Flags -->
            <div class="card">
                <h4 class="card-title">Flags</h4>
                <div class="space-y-2">
                    <label class="flex items-center gap-3 text-sm text-slate-400 cursor-pointer">
                        <input type="checkbox" name="is_breaking" value="1" class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> Breaking News
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-400 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> Featured Story
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-400 cursor-pointer">
                        <input type="checkbox" name="is_hero" value="1" class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> Hero Story
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-400 cursor-pointer">
                        <input type="checkbox" name="allow_comments" value="1" checked class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> Allow Comments
                    </label>
                    <label class="flex items-center gap-3 text-sm text-blue-400 cursor-pointer pt-2 border-t border-slate-700/60">
                        <input type="checkbox" name="post_to_facebook" value="1" checked class="rounded border-slate-600 bg-slate-800 text-blue-500 focus:ring-blue-500"> Auto-post to Facebook Page
                    </label>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-2">
                <button type="submit" name="action" value="draft" class="btn-ghost flex-1 text-sm">Save Draft</button>
                <button type="submit" name="action" value="published" class="btn-primary flex-1 text-sm">Publish</button>
            </div>
        </div>
    </div>
</form>

<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script>
let editorInstance;
let galleryImages = [];

ClassicEditor.create(document.getElementById('editor'), {
    toolbar: {
        items: [
            'undo', 'redo', '|',
            'heading', '|',
            'bold', 'italic', 'underline', 'strikethrough', '|',
            'bulletedList', 'numberedList', '|',
            'alignment', 'outdent', 'indent', '|',
            'link', 'blockQuote', 'insertTable', 'codeBlock', '|',
            'imageUpload', 'mediaEmbed', '|',
            'fontSize', 'fontColor', 'highlight', '|',
            'removeFormat',
            'fullScreen', 'wordCount'
        ],
        shouldNotGroupWhenFull: true
    },
    heading: {
        options: [
            { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
            { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
            { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
            { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
            { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
        ]
    },
    placeholder: 'Write your article here...',
    licenseKey: ''
}).then(editor => {
    editorInstance = editor;
    document.querySelector('#editor').style.display = 'none';
}).catch(error => {
    console.error('CKEditor error:', error);
    document.querySelector('#editor').classList.remove('hidden');
    document.querySelector('#editor').style.display = 'block';
});

function autoSlug() {
    const title = document.getElementById('titleInput').value;
    const slugInput = document.getElementById('slugInput');
    if (!slugInput.value || slugInput.dataset.auto === 'true') {
        slugInput.value = title.toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '');
        slugInput.dataset.auto = 'true';
    }
}

function toggleSchedule(val) {
    document.getElementById('scheduleField').style.display = val === 'scheduled' ? 'block' : 'none';
}

function loadSubCategories(categoryId) {
    const select = document.getElementById('subCategorySelect');
    select.innerHTML = '<option value="">— None —</option>';
    if (categoryId) {
        fetch('<?= $siteRoot ?>/backend/api/categories.php?parent_id=' + categoryId)
            .then(r => r.json())
            .then(data => {
                if (data.categories) {
                    data.categories.forEach(c => {
                        const opt = document.createElement('option');
                        opt.value = c.id;
                        opt.textContent = c.name;
                        select.appendChild(opt);
                    });
                }
            }).catch(() => {});
    }
}

// Featured image
function previewFeaturedImage(input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 10485760) { alert('Image exceeds 10MB limit'); input.value = ''; return; }
    if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { alert('Only JPG, PNG, WebP allowed'); input.value = ''; return; }
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById('featuredPreview');
        preview.querySelector('img').src = e.target.result;
        preview.classList.remove('hidden');
        const fallback = document.getElementById('featuredFallbackBadge');
        if (fallback) fallback.classList.add('hidden');
        syncWatermarkOverlay();
        document.getElementById('existingFeaturedImage').value = 'new';
    };
    reader.readAsDataURL(file);
}

function syncWatermarkOverlay() {
    const overlay = document.getElementById('featuredWatermarkOverlay');
    const check = document.getElementById('watermarkLogoCheck');
    const hasNewFile = document.getElementById('featuredInput')?.files?.length > 0;
    if (overlay && check) {
        overlay.classList.toggle('hidden', !(check.checked && hasNewFile));
    }
}

document.getElementById('watermarkLogoCheck')?.addEventListener('change', syncWatermarkOverlay);

function handleFeaturedDrop(e) {
    e.preventDefault();
    const file = e.dataTransfer.files[0];
    if (file) { document.getElementById('featuredInput').files = e.dataTransfer.files; previewFeaturedImage(document.getElementById('featuredInput')); }
}

function removeFeaturedImage() {
    document.getElementById('featuredPreview').classList.add('hidden');
    document.getElementById('featuredPreview').querySelector('img').src = '';
    document.getElementById('featuredInput').value = '';
    const fallback = document.getElementById('featuredFallbackBadge');
    if (fallback) fallback.classList.remove('hidden');
    syncWatermarkOverlay();
    document.getElementById('existingFeaturedImage').value = '__remove__';
}

// Gallery
function handleGalleryFiles(files) {
    for (const file of files) {
        if (file.size > 10485760) { showToast('error', file.name + ' exceeds 10MB limit'); continue; }
        if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { showToast('error', file.name + ' has invalid type'); continue; }
        const reader = new FileReader();
        reader.onload = function(e) {
            galleryImages.push({ src: e.target.result, file: file, path: '', saved: false });
            renderGallery();
        };
        reader.readAsDataURL(file);
    }
}

function handleGalleryDrop(e) {
    e.preventDefault();
    handleGalleryFiles(e.dataTransfer.files);
}

function renderGallery() {
    const grid = document.getElementById('galleryGrid');
    grid.innerHTML = '';
    galleryImages.forEach((img, i) => {
        const div = document.createElement('div');
        div.className = 'gallery-item';
        div.innerHTML = '<button type="button" class="remove-btn" onclick="removeGalleryItem(' + i + ')" title="Remove">&times;</button>'
            + '<img src="' + img.src + '" alt="" draggable="false">'
            + '<div class="sort-handle" draggable="true" data-index="' + i + '">↕</div>';
        grid.appendChild(div);
    });
    updateGalleryInput();
    if (galleryImages.length > 0) {
        document.getElementById('galleryDropzone').classList.add('has-files');
    }
}

function removeGalleryItem(index) {
    galleryImages.splice(index, 1);
    renderGallery();
    if (galleryImages.length === 0) document.getElementById('galleryDropzone').classList.remove('has-files');
}

function updateGalleryInput() {
    document.getElementById('galleryImagesInput').value = JSON.stringify(galleryImages.map(i => ({ src: i.src, path: i.path, saved: i.saved })));
}

// Tags
let tags = [];

function addTag(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const input = document.getElementById('tagInputField');
        const tag = input.value.trim();
        if (tag && !tags.includes(tag)) {
            tags.push(tag);
            renderTags();
        }
        input.value = '';
    }
}

function removeTag(index) {
    tags.splice(index, 1);
    renderTags();
}

function renderTags() {
    const list = document.getElementById('tagList');
    list.innerHTML = '';
    tags.forEach((tag, i) => {
        const span = document.createElement('span');
        span.className = 'tag';
        span.innerHTML = tag + '<span class="remove-tag" onclick="removeTag(' + i + ')">&times;</span>';
        list.appendChild(span);
    });
    document.getElementById('tagsInput').value = tags.join(',');
}

// Restore tags from POST
<?php if (!empty($_POST['tags'])): ?>
tags = <?= json_encode(array_filter(array_map('trim', explode(',', $_POST['tags'])))) ?>;
renderTags();
<?php endif; ?>

// Toast
function showToast(type, message) {
    let container = document.querySelector('.toast-container');
    if (!container) { container = document.createElement('div'); container.className = 'toast-container'; document.body.appendChild(container); }
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 4000);
}

// Form validation
function validateForm(e) {
    const title = document.querySelector('[name="title"]').value.trim();
    if (!title) { showToast('error', 'Title is required'); return false; }
    if (editorInstance) {
        document.querySelector('[name="content"]').value = editorInstance.getData();
    }
    return true;
}

document.querySelector('[name="status"]').addEventListener('change', function() {
    toggleSchedule(this.value);
});

if (window.NepaliDate) {
    window.NepaliDate.attachPicker(document.querySelector('[name="scheduled_at"]'));
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

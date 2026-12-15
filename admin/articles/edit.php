<?php
$pageTitle = 'Edit Article';

// Load Database config and core modules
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

$id = $_GET['id'] ?? '';
if (!$id) {
    header('Location: list.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    require_once __DIR__ . '/../includes/header.php';
    echo "<div class='empty-state'><p>Article not found.</p><a href='list.php' class='btn-ghost mt-4'>Back to Articles</a></div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Fetch current gallery if table exists
$existingGallery = [];
try {
    $galleryStmt = $pdo->prepare("SELECT * FROM news_gallery WHERE news_id = ? ORDER BY sort_order");
    $galleryStmt->execute([$id]);
    $existingGallery = $galleryStmt->fetchAll();
} catch (Exception $e) {}

// Fetch publish positions
$existingPositions = [];
try {
    $posStmt = $pdo->prepare("SELECT position_id FROM news_publish_positions WHERE news_id = ?");
    $posStmt->execute([$id]);
    $existingPositions = $posStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

// Fetch tags
$existingTags = [];
try {
    $tagStmt = $pdo->prepare("SELECT t.name FROM tags t JOIN news_tags nt ON t.id = nt.tag_id WHERE nt.news_id = ?");
    $tagStmt->execute([$id]);
    $existingTags = $tagStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $content = $_POST['content'] ?? '';
    $excerpt = trim($_POST['excerpt'] ?? '');
    $category_id = $_POST['category_id'] ?: null;
    $sub_category_id = $_POST['sub_category_id'] ?: null;
    $author_id = $_POST['author_id'] ?: $article['author_id'];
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
    $is_trending = isset($_POST['is_trending']) ? 1 : 0;
    $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
    $scheduled_at = !empty($_POST['scheduled_at']) ? $_POST['scheduled_at'] : null;
    $reading_time = max(1, ceil(str_word_count(strip_tags($content)) / 200));
    $publish_positions = $_POST['publish_positions'] ?? [];

    if (empty($title)) {
        $errors[] = 'Title is required.';
    }

    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $title), '-'));
    }

    // Check slug uniqueness except for current article
    $slugCheck = $pdo->prepare("SELECT COUNT(*) FROM news WHERE slug = ? AND id != ?");
    $slugCheck->execute([$slug, $id]);
    if ($slugCheck->fetchColumn() > 0) {
        $slug = $slug . '-' . time();
    }

    // Handle featured image
    $featured_image = $article['featured_image'];
    $removeImage = ($_POST['existing_featured_image'] ?? '') === '__remove__';

    $useWatermark = !empty($_POST['watermark_logo']);
    if ($removeImage) {
        if ($featured_image) {
            FileUpload::deleteFile($featured_image);
        }
        $featured_image = null;
    } elseif (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = FileUpload::upload($_FILES['featured_image'], 'news/featured', ['watermark' => $useWatermark]);
        if ($uploadResult['success']) {
            if ($article['featured_image']) {
                FileUpload::deleteFile($article['featured_image']);
            }
            $featured_image = $uploadResult['path'];
        } else {
            $errors[] = 'Featured image upload: ' . $uploadResult['error'];
        }
    }

    // Determine published_at
    $published_at = $article['published_at'];
    if ($status === 'published' && !$published_at) {
        $published_at = date('Y-m-d H:i:s');
    }

    if (empty($errors)) {
        $hasCustomAuthorCol = AuthorHelper::ensureAuthorNameColumn($pdo);

        try {
            $pdo->beginTransaction();

            $authorNameSetSql = $hasCustomAuthorCol ? "\n                    author_name = :author_name," : "";
            $stmt = $pdo->prepare("
                UPDATE news SET 
                    title = :title, 
                    subtitle = :subtitle, 
                    slug = :slug, 
                    content = :content, 
                    excerpt = :excerpt, 
                    featured_image = :fi, 
                    category_id = :cat, 
                    sub_category_id = :subcat, 
                    author_id = :author,{$authorNameSetSql}
                    status = :status, 
                    meta_title = :mt, 
                    meta_description = :md, 
                    meta_keywords = :mk, 
                    og_image = :og,
                    is_breaking = :breaking, 
                    is_featured = :featured, 
                    is_hero = :hero, 
                    is_trending = :trending,
                    allow_comments = :ac, 
                    scheduled_at = :scheduled, 
                    published_at = :published, 
                    reading_time = :rt, 
                    updated_at = NOW() 
                WHERE id = :id
            ");

            $updateParams = [
                ':id' => $id,
                ':title' => $title,
                ':subtitle' => $subtitle,
                ':slug' => $slug,
                ':content' => $content,
                ':excerpt' => $excerpt,
                ':fi' => $featured_image,
                ':cat' => $category_id,
                ':subcat' => $sub_category_id,
                ':author' => $author_id,
                ':status' => $status,
                ':mt' => $meta_title ?: $title,
                ':md' => $meta_desc ?: $excerpt,
                ':mk' => $meta_keywords ?: null,
                ':og' => $featured_image ?: null,
                ':breaking' => $is_breaking,
                ':featured' => $is_featured,
                ':hero' => $is_hero,
                ':trending' => $is_trending,
                ':ac' => $allow_comments,
                ':scheduled' => $scheduled_at,
                ':published' => $published_at,
                ':rt' => $reading_time,
            ];
            if ($hasCustomAuthorCol) {
                $updateParams[':author_name'] = $author_name;
            }
            $stmt->execute($updateParams);

            // Update publish positions
            try {
                $pdo->prepare("DELETE FROM news_publish_positions WHERE news_id = ?")->execute([$id]);
                if (!empty($publish_positions)) {
                    $ppStmt = $pdo->prepare("INSERT INTO news_publish_positions (news_id, position_id) VALUES (?, ?)");
                    foreach ($publish_positions as $posId) {
                        $ppStmt->execute([$id, (int)$posId]);
                    }
                }
            } catch (Exception $e) {}

            // Update tags
            try {
                $pdo->prepare("DELETE FROM news_tags WHERE news_id = ?")->execute([$id]);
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
                        if ($tagId) {
                            $linkStmt->execute([$id, $tagId]);
                        }
                    }
                }
            } catch (Exception $e) {}

            $pdo->commit();

            // Hook: Facebook Page Auto-Post
            // Rule: Only post when article is published for the first time (avoid re-posting on edits),
            // unless the administrator explicitly checked 'repost_to_facebook'.
            $wasAlreadyPublished = ($article['status'] === 'published');
            $hasExistingFbPost   = !empty($article['fb_post_id']);
            $isFirstTimePublish  = ($status === 'published' && (!$wasAlreadyPublished || !$hasExistingFbPost));
            $explicitRepost      = !empty($_POST['repost_to_facebook']) && ($status === 'published');

            if ($isFirstTimePublish || $explicitRepost) {
                try {
                    require_once __DIR__ . '/../../backend/include/facebook_helper.php';
                    $articleUrl = rtrim($siteRoot, '/') . '/article.php?slug=' . urlencode($slug);
                    $fbMessage  = $title . (!empty($subtitle) ? "\n\n" . $subtitle : '');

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

            Auth::log('update_article', 'news', $id, null, ['title' => $title, 'status' => $status]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Article updated successfully.'];
            header('Location: edit.php?id=' . $id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Update failed: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
$categories = $pdo->query("SELECT id, name, slug FROM categories ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT id, username, full_name FROM users WHERE is_active=1 ORDER BY full_name")->fetchAll();
$positions = [];
try {
    $positions = $pdo->query("SELECT id, name, slug FROM publish_positions ORDER BY sort_order")->fetchAll();
} catch (Exception $e) {}

$subCategories = [];
if ($article['category_id']) {
    $sc = $pdo->prepare("SELECT id, name FROM categories WHERE parent_id = ? ORDER BY name");
    $sc->execute([$article['category_id']]);
    $subCategories = $sc->fetchAll();
}
?>

<div class="page-header">
    <div>
        <h1>Edit Article</h1>
        <p class="text-xs text-slate-400">ID: <?= htmlspecialchars($id) ?> &bull; Views: <?= number_format($article['views'] ?? 0) ?></p>
    </div>
    <div class="flex gap-2">
        <a href="list.php" class="btn-ghost text-sm">&larr; Back to Articles</a>
        <a href="<?= $siteRoot ?>/article.php?slug=<?= urlencode($article['slug']) ?>" target="_blank" class="btn-ghost text-sm">
            <span>↗</span> Preview Live
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="card mb-6 border-red-500/30 bg-red-500/10">
        <ul class="list-disc list-inside text-sm text-red-300">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" onsubmit="return validateForm(event)">
    <?= Security::csrfField() ?>

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <!-- Title -->
            <div class="card">
                <label class="input-label">Headline / Title <span class="text-red-400">*</span></label>
                <input name="title" value="<?= htmlspecialchars($_POST['title'] ?? $article['title']) ?>" required
                       class="input text-xl font-bold !text-gray-900 !border-transparent !bg-white !px-3 !py-2 !text-2xl rounded-lg"
                       placeholder="Article headline..." id="titleInput" oninput="autoSlug()">
            </div>

            <!-- Subtitle -->
            <div class="card">
                <label class="input-label">Subtitle / Deck</label>
                <input name="subtitle" value="<?= htmlspecialchars($_POST['subtitle'] ?? ($article['subtitle'] ?? '')) ?>"
                       class="input" placeholder="Secondary headline or context summary">
            </div>

            <!-- Content (CKEditor) -->
            <div class="card">
                <label class="input-label">Full Content <span class="text-red-400">*</span></label>
                <textarea name="content" id="editor" class="hidden"><?= htmlspecialchars($_POST['content'] ?? $article['content']) ?></textarea>
            </div>

            <!-- Excerpt -->
            <div class="card">
                <label class="input-label">News Summary / Excerpt</label>
                <textarea name="excerpt" rows="3" class="textarea" placeholder="Brief summary for social feeds, cards, and meta preview"><?= htmlspecialchars($_POST['excerpt'] ?? ($article['excerpt'] ?? '')) ?></textarea>
            </div>

            <!-- SEO Settings -->
            <div class="card">
                <h4 class="card-title">SEO & Metadata</h4>
                <p class="card-desc">Optimize visibility for Google, Bing, and Social Shares</p>
                <div class="grid gap-4 sm:grid-cols-2 mt-3">
                    <div>
                        <label class="input-label">SEO Title</label>
                        <input name="meta_title" value="<?= htmlspecialchars($_POST['meta_title'] ?? ($article['meta_title'] ?? '')) ?>" class="input" placeholder="Defaults to headline if blank">
                    </div>
                    <div>
                        <label class="input-label">SEO Keywords</label>
                        <input name="meta_keywords" value="<?= htmlspecialchars($_POST['meta_keywords'] ?? ($article['meta_keywords'] ?? '')) ?>" class="input" placeholder="nepal, politics, economy">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="input-label">Meta Description</label>
                    <textarea name="meta_description" rows="2" class="textarea" placeholder="Defaults to excerpt if blank"><?= htmlspecialchars($_POST['meta_description'] ?? ($article['meta_description'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Publishing Controls -->
            <div class="card">
                <h4 class="card-title">Publishing State</h4>
                <div class="space-y-3 mt-3">
                    <div>
                        <label class="input-label">Status</label>
                        <select name="status" class="select" onchange="toggleSchedule(this.value)">
                            <option value="draft" <?= ($article['status'] === 'draft') ? 'selected' : '' ?>>Draft</option>
                            <option value="published" <?= ($article['status'] === 'published') ? 'selected' : '' ?>>Published</option>
                            <option value="review" <?= ($article['status'] === 'review') ? 'selected' : '' ?>>In Review</option>
                            <option value="scheduled" <?= ($article['status'] === 'scheduled') ? 'selected' : '' ?>>Scheduled</option>
                            <option value="archived" <?= ($article['status'] === 'archived') ? 'selected' : '' ?>>Archived</option>
                        </select>
                    </div>

                    <div id="scheduleField" class="<?= ($article['status'] === 'scheduled') ? '' : 'hidden' ?>">
                        <label class="input-label">Schedule Date</label>
                        <input name="scheduled_at" type="datetime-local" class="input"
                               value="<?= $article['scheduled_at'] ? date('Y-m-d\TH:i', strtotime($article['scheduled_at'])) : '' ?>">
                    </div>

                    <div>
                        <label class="input-label">Date (BS)</label>
                        <div class="input" style="background: #f8fafc; color: #334155; cursor: default;">
                            <?= htmlspecialchars(NepaliDate::format($article['published_at'] ?: ($article['created_at'] ?: date('Y-m-d H:i:s')), true), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>

                    <!-- Facebook Page Auto-Post Status -->
                    <div class="pt-3 border-t border-slate-700/60 mt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-300">Facebook Auto-Publish</span>
                            <?php if (!empty($article['fb_post_id'])): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Posted</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-700 text-slate-400">Not Posted</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($article['fb_post_id'])): ?>
                            <p class="text-[11px] text-slate-400 mt-1 font-mono break-all">
                                ID: <?= htmlspecialchars($article['fb_post_id']) ?>
                            </p>
                            <label class="flex items-center gap-2 text-xs text-blue-400 mt-2 cursor-pointer">
                                <input type="checkbox" name="repost_to_facebook" value="1" class="rounded border-slate-600 bg-slate-800 text-blue-500 focus:ring-blue-500">
                                Re-publish to Facebook Page
                            </label>
                        <?php else: ?>
                            <p class="text-[11px] text-slate-400 mt-1">
                                Will automatically post to Facebook when status is changed to Published.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Organization -->
            <div class="card">
                <h4 class="card-title">Organization</h4>
                <div class="space-y-3 mt-3">
                    <div>
                        <label class="input-label">URL Slug</label>
                        <input name="slug" value="<?= htmlspecialchars($_POST['slug'] ?? $article['slug']) ?>" class="input" id="slugInput">
                    </div>
                    <div>
                        <label class="input-label">Category</label>
                        <select name="category_id" class="select" onchange="loadSubCategories(this.value)">
                            <option value="">— Select Category —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= (($article['category_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Sub Category</label>
                        <select name="sub_category_id" class="select" id="subCategorySelect">
                            <option value="">— None —</option>
                            <?php foreach ($subCategories as $sc): ?>
                                <option value="<?= $sc['id'] ?>" <?= (($article['sub_category_id'] ?? '') == $sc['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sc['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Author</label>
                        <select name="author_id" class="select">
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= (($article['author_id'] ?? '') == $u['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u['full_name'] ?: $u['username']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="input-label">Author Name (Byline)</label>
                        <input name="author_name" type="text" class="input" maxlength="150"
                               value="<?= htmlspecialchars($_POST['author_name'] ?? ($article['author_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="e.g. Ranjeet Pandey (optional)">
                        <p class="text-[11px] text-slate-400 mt-1">Displayed on article page; leave blank to use selected account.</p>
                    </div>
                </div>
            </div>

            <!-- Featured Image -->
            <div class="card">
                <h4 class="card-title">Featured Image</h4>
                <div id="featuredPreview" class="<?= !empty($article['featured_image']) ? '' : 'hidden' ?> mb-3">
                    <div class="relative overflow-hidden rounded-lg border border-slate-700 bg-slate-900">
                        <img src="<?= !empty($article['featured_image']) ? $siteRoot . '/' . htmlspecialchars($article['featured_image']) : '' ?>" alt="" class="w-full h-44 object-cover block">
                        <img id="featuredWatermarkOverlay" src="<?= $siteRoot ?>/assets/images/logo.png?v=2" alt="News4Nepal Watermark" class="hidden absolute bottom-2 right-2 h-9 w-auto pointer-events-none drop-shadow">
                    </div>
                    <button type="button" onclick="removeFeaturedImage()" class="text-xs text-red-400 mt-2 hover:text-red-300 font-semibold block">✕ Remove Image</button>
                </div>
                <div id="featuredFallbackBadge" class="<?= !empty($article['featured_image']) ? 'hidden' : '' ?> mb-3 flex items-center gap-3 rounded-lg border border-slate-700/80 bg-slate-900/80 p-2.5">
                    <img src="<?= $siteRoot ?>/assets/images/logo.png?v=2" alt="News4Nepal Logo" class="h-11 w-14 object-contain rounded bg-slate-950 p-1 border border-slate-800">
                    <div class="text-xs text-slate-400 leading-snug">
                        <div class="font-semibold text-slate-200">News4Nepal Default Logo</div>
                        <div>Shown automatically if no photo is uploaded.</div>
                    </div>
                </div>
                <div class="dropzone" id="featuredDropzone" onclick="document.getElementById('featuredInput').click()" ondragover="event.preventDefault()" ondrop="handleFeaturedDrop(event)">
                    <p class="text-sm text-slate-300 font-medium">Click or drag image here</p>
                    <p class="text-xs text-slate-500 mt-1">JPG, PNG, WebP — Auto adjusted</p>
                </div>
                <label class="flex items-center gap-2 text-xs text-emerald-400 mt-3 cursor-pointer">
                    <input type="checkbox" name="watermark_logo" id="watermarkLogoCheck" value="1" checked class="rounded border-slate-600 bg-slate-800 text-emerald-500">
                    <span>Stamp News4Nepal logo watermark on uploaded photo</span>
                </label>
                <input type="file" name="featured_image" id="featuredInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewFeaturedImage(this)">
                <input type="hidden" name="existing_featured_image" id="existingFeaturedImage" value="<?= htmlspecialchars($article['featured_image'] ?? '') ?>">
            </div>

            <!-- Publish Positions -->
            <?php if (!empty($positions)): ?>
            <div class="card">
                <h4 class="card-title">Homepage Placements</h4>
                <div class="checkbox-grid mt-2">
                    <?php foreach ($positions as $p): ?>
                        <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                            <input type="checkbox" name="publish_positions[]" value="<?= $p['id'] ?>"
                                <?= in_array($p['id'], $existingPositions) ? 'checked' : '' ?>
                                class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500">
                            <?= htmlspecialchars($p['name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tags -->
            <div class="card">
                <h4 class="card-title">Tags</h4>
                <div class="tags-container mt-2" id="tagsContainer" onclick="document.getElementById('tagInputField').focus()">
                    <div id="tagList" class="flex flex-wrap gap-1"></div>
                    <input type="text" id="tagInputField" class="tag-input" placeholder="Type & Enter to add" onkeydown="addTag(event)">
                </div>
                <input type="hidden" name="tags" id="tagsInput" value="<?= htmlspecialchars(implode(',', $existingTags)) ?>">
            </div>

            <!-- News Badges / Flags -->
            <div class="card">
                <h4 class="card-title">Visibility Badges</h4>
                <div class="space-y-2 mt-3">
                    <label class="flex items-center gap-3 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_breaking" value="1" <?= !empty($article['is_breaking']) ? 'checked' : '' ?> class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> 
                        <span>🔴 Breaking News</span>
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" <?= !empty($article['is_featured']) ? 'checked' : '' ?> class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> 
                        <span>⭐ Featured Story</span>
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_hero" value="1" <?= !empty($article['is_hero']) ? 'checked' : '' ?> class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> 
                        <span>⚡ Hero Banner</span>
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_trending" value="1" <?= !empty($article['is_trending']) ? 'checked' : '' ?> class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> 
                        <span>🔥 Trending Now</span>
                    </label>
                    <label class="flex items-center gap-3 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" name="allow_comments" value="1" <?= !empty($article['allow_comments']) ? 'checked' : '' ?> class="rounded border-slate-600 bg-slate-800 text-brand-600 focus:ring-brand-500"> 
                        <span>💬 Allow User Comments</span>
                    </label>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-2">
                <a href="list.php" class="btn-ghost flex-1 text-sm text-center">Cancel</a>
                <button type="submit" name="action" value="draft" class="btn-ghost flex-1 text-sm">Save Draft</button>
                <button type="submit" name="action" value="published" class="btn-primary flex-1 text-sm">Update & Publish</button>
            </div>
        </div>
    </div>
</form>

<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script>
let editorInstance;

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
    placeholder: 'Write your story with full formatting...',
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
    const slugInput = document.getElementById('slugInput');
    if (!slugInput.value) {
        const title = document.getElementById('titleInput').value;
        slugInput.value = title.toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '');
    }
}

function toggleSchedule(val) {
    const field = document.getElementById('scheduleField');
    if (field) field.classList.toggle('hidden', val !== 'scheduled');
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

// Featured Image Handler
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
    if (file) {
        document.getElementById('featuredInput').files = e.dataTransfer.files;
        previewFeaturedImage(document.getElementById('featuredInput'));
    }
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

// Tags Management
let tags = <?= json_encode(array_values(array_filter($existingTags))) ?>;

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
        span.className = 'tag bg-brand-600/20 text-brand-300 text-xs px-2.5 py-1 rounded-full flex items-center gap-1.5 border border-brand-500/30';
        span.innerHTML = tag + '<span class="remove-tag cursor-pointer text-slate-400 hover:text-white" onclick="removeTag(' + i + ')">&times;</span>';
        list.appendChild(span);
    });
    document.getElementById('tagsInput').value = tags.join(',');
}

renderTags();

// Form validation
function validateForm(e) {
    const title = document.querySelector('[name="title"]').value.trim();
    if (!title) { alert('Title is required'); return false; }
    if (editorInstance) {
        document.querySelector('[name="content"]').value = editorInstance.getData();
    }
    return true;
}

if (window.NepaliDate) {
    window.NepaliDate.attachPicker(document.querySelector('[name="scheduled_at"]'));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
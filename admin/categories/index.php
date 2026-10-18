<?php
$pageTitle = 'Categories';
require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/core/Auth.php';
require_once __DIR__ . '/../../backend/core/Security.php';

$config = require __DIR__ . '/../../backend/config/app.php';
Database::init($config['database']);
Security::init($config['security']);
Auth::startSession();
$pdo = Database::getConnection();

$defaultCategories = [
    ['name' => 'Politics', 'slug' => 'politics', 'parent_id' => null, 'description' => 'Political news and analysis', 'meta_title' => 'Politics', 'meta_description' => 'Political news and analysis', 'sort_order' => 1],
    ['name' => 'Nepal', 'slug' => 'nepal', 'parent_id' => null, 'description' => 'News from Nepal', 'meta_title' => 'Nepal', 'meta_description' => 'News from Nepal', 'sort_order' => 2],
    ['name' => 'World', 'slug' => 'world', 'parent_id' => null, 'description' => 'World news', 'meta_title' => 'World', 'meta_description' => 'World news', 'sort_order' => 3],
    ['name' => 'Business', 'slug' => 'business', 'parent_id' => null, 'description' => 'Business and economy', 'meta_title' => 'Business', 'meta_description' => 'Business and economy', 'sort_order' => 4],
    ['name' => 'Technology', 'slug' => 'technology', 'parent_id' => null, 'description' => 'Technology updates', 'meta_title' => 'Technology', 'meta_description' => 'Technology updates', 'sort_order' => 5],
    ['name' => 'Sports', 'slug' => 'sports', 'parent_id' => null, 'description' => 'Sports coverage', 'meta_title' => 'Sports', 'meta_description' => 'Sports coverage', 'sort_order' => 6],
    ['name' => 'Entertainment', 'slug' => 'entertainment', 'parent_id' => null, 'description' => 'Entertainment news', 'meta_title' => 'Entertainment', 'meta_description' => 'Entertainment news', 'sort_order' => 7],
];

$existingCategorySlugs = $pdo->query("SELECT slug FROM categories WHERE slug IN ('" . implode("','", array_map(fn($cat) => $cat['slug'], $defaultCategories)) . "')")->fetchAll(PDO::FETCH_COLUMN);
if (count($existingCategorySlugs) < count($defaultCategories)) {
    $seedStmt = $pdo->prepare('INSERT INTO categories (name, slug, description, parent_id, meta_title, meta_description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
    foreach ($defaultCategories as $cat) {
        if (!in_array($cat['slug'], $existingCategorySlugs, true)) {
            $seedStmt->execute([$cat['name'], $cat['slug'], $cat['description'], $cat['parent_id'], $cat['meta_title'], $cat['meta_description'], $cat['sort_order']]);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';
    if (Auth::hasRole(['super-admin', 'editor', 'manager'])) {
        try {
            if ($action === 'create') {
                $name = trim($_POST['name'] ?? '');
                $slug = trim($_POST['slug'] ?? '');
                $desc = trim($_POST['description'] ?? '');
                $parent_id = $_POST['parent_id'] ?: null;
                if (empty($name)) throw new Exception('Name is required');
                if (empty($slug)) $slug = strtolower(trim(preg_replace('/[^a-z0-9-]+/', '-', $name), '-'));
                $meta_title = trim($_POST['meta_title'] ?? '');
                $meta_desc = trim($_POST['meta_description'] ?? '');
                $sort_order = (int)($_POST['sort_order'] ?? 0);

                $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ?");
                $check->execute([$slug]);
                if ($check->fetchColumn() > 0) throw new Exception('Slug already exists');

                $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, parent_id, meta_title, meta_description, sort_order, is_active) VALUES (?,?,?,?,?,?,?,1)");
                $stmt->execute([$name, $slug, $desc, $parent_id, $meta_title, $meta_desc, $sort_order]);
                Auth::log('create_category', 'category', null, null, ['name' => $name]);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category created'];

            } elseif ($action === 'edit') {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $slug = trim($_POST['slug'] ?? '');
                $desc = trim($_POST['description'] ?? '');
                $parent_id = $_POST['parent_id'] ?: null;
                $meta_title = trim($_POST['meta_title'] ?? '');
                $meta_desc = trim($_POST['meta_description'] ?? '');
                $sort_order = (int)($_POST['sort_order'] ?? 0);
                if (empty($slug)) $slug = strtolower(trim(preg_replace('/[^a-z0-9-]+/', '-', $name), '-'));

                $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, parent_id=?, meta_title=?, meta_description=?, sort_order=? WHERE id=?")
                    ->execute([$name, $slug, $desc, $parent_id, $meta_title, $meta_desc, $sort_order, $id]);
                Auth::log('update_category', 'category', $id, null, ['name' => $name]);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category updated'];

            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                $pdo->prepare("UPDATE news SET category_id = NULL WHERE category_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE categories SET parent_id = NULL WHERE parent_id = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
                Auth::log('delete_category', 'category', $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category deleted'];
            }
        } catch (Exception $e) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
    }
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

$categories = $pdo->query("SELECT c.*, p.name as parent_name, (SELECT COUNT(*) FROM news n WHERE n.category_id=c.id) as article_count FROM categories c LEFT JOIN categories p ON c.parent_id=p.id ORDER BY c.sort_order, c.name")->fetchAll();
$parentOptions = $pdo->query("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name")->fetchAll();

function renderCategoryRows($categories, $parentId = null, $level = 0) {
    $items = array_values(array_filter($categories, function ($c) use ($parentId) {
        return (int)($c['parent_id'] ?? 0) === (int)$parentId;
    }));

    if (empty($items)) {
        return '';
    }

    $html = '';
    foreach ($items as $c) {
        $indent = str_repeat('— ', $level);
        $html .= '<tr>';
        $html .= '<td class="font-medium text-white">' . htmlspecialchars($indent . $c['name']) . '</td>';
        $html .= '<td class="text-slate-400">' . htmlspecialchars($c['parent_name'] ?? '—') . '</td>';
        $html .= '<td class="text-slate-400">/' . htmlspecialchars($c['slug']) . '</td>';
        $html .= '<td>' . (int)$c['article_count'] . '</td>';
        $html .= '<td><form method="post" onsubmit="return confirm(\'Delete ' . addslashes($c['name']) . '?\')" class="inline">' . Security::csrfField() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int)$c['id'] . '"><button type="submit" class="btn-ghost btn-sm text-red-400">Delete</button></form></td>';
        $html .= '</tr>';
        $html .= renderCategoryRows($categories, $c['id'], $level + 1);
    }

    return $html;
}
?>
<div class="page-header">
    <div><h1>Categories</h1><p><?= count($categories) ?> total</p></div>
</div>

<div class="grid gap-6 lg:grid-cols-[1fr_1.5fr]">
    <div class="card">
        <h3 class="card-title">Add Category / Subcategory</h3>
        <form method="post" class="space-y-3 mt-4">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div><label class="input-label">Name</label><input name="name" required class="input"></div>
            <div><label class="input-label">Slug</label><input name="slug" class="input" placeholder="auto-generated"></div>
            <div><label class="input-label">Parent Category</label>
                <select name="parent_id" class="select"><option value="">— Top Level —</option>
                <?php foreach ($parentOptions as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="input-label">Description</label><textarea name="description" rows="2" class="textarea"></textarea></div>
            <div><label class="input-label">Meta Title</label><input name="meta_title" class="input"></div>
            <div><label class="input-label">Meta Description</label><textarea name="meta_description" rows="2" class="textarea"></textarea></div>
            <div><label class="input-label">Sort Order</label><input name="sort_order" type="number" value="0" class="input"></div>
            <button type="submit" class="btn-primary">Add Category</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Parent</th><th>Slug</th><th>Articles</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="5" class="text-center py-8 text-slate-500">No categories yet</td></tr>
                <?php else: ?>
                    <?= renderCategoryRows($categories) ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Categories';
$db = getDB();
$errors = [];

// Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if (!$name) { $errors[] = 'Name is required.'; }
    else {
        $slug = slugify($name);
        $check = $db->prepare("SELECT id FROM categories WHERE slug = ?");
        $check->execute([$slug]);
        if ($check->fetch()) { $errors[] = 'A category with this name already exists.'; }
        else {
            $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?,?,?)")->execute([$name, $slug, $desc]);
            setFlash('success', "Category \"$name\" added.");
            redirect(SITE_URL . '/admin/categories.php');
        }
    }
}
// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $db->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_POST['delete_id']]);
    setFlash('success', 'Category deleted.');
    redirect(SITE_URL . '/admin/categories.php');
}

$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.is_active=1
    GROUP BY c.id ORDER BY c.name
")->fetchAll();
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <h1>Categories</h1>
</div>

<div style="display:grid; grid-template-columns:1fr 2fr; gap:24px; align-items:start;">
    <!-- Add Form -->
    <div class="form-section">
        <h3>Add Category</h3>
        <?php if (!empty($errors)): ?>
        <div style="background:rgba(224,85,85,0.1); border:1px solid var(--red); border-radius:var(--radius); padding:12px; margin-bottom:16px;">
            <?php foreach ($errors as $e): ?><p style="color:var(--red); font-size:13px;"><?= sanitize($e) ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Name *</label>
                <input type="text" name="name" required placeholder="e.g. Electronics">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2" placeholder="Optional description"></textarea>
            </div>
            <button type="submit" name="add" class="btn btn-gold btn-full">
                <i class="fa fa-plus"></i> Add Category
            </button>
        </form>
    </div>

    <!-- List -->
    <div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td style="font-weight:500;"><?= sanitize($c['name']) ?></td>
                    <td><code style="font-size:12px; color:var(--text-muted);"><?= sanitize($c['slug']) ?></code></td>
                    <td><?= $c['product_count'] ?></td>
                    <td>
                        <form method="POST" id="delCat<?= $c['id'] ?>" style="display:inline;">
                            <input type="hidden" name="delete_id" value="<?= $c['id'] ?>">
                            <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delCat<?= $c['id'] ?>','Delete &quot;<?= addslashes($c['name']) ?>&quot;? Products will be uncategorized.')">
                                <i class="fa fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($categories)): ?>
                <tr><td colspan="4" style="text-align:center; color:var(--text-muted); padding:30px;">No categories yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/admin_footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/admin/products.php');

$product = $db->prepare("SELECT * FROM products WHERE id = ?");
$product->execute([$id]);
$product = $product->fetch();
if (!$product) { setFlash('error', 'Product not found.'); redirect(SITE_URL . '/admin/products.php'); }

$pageTitle = 'Edit: ' . $product['name'];
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$existingImages = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC");
$existingImages->execute([$id]);
$existingImages = $existingImages->fetchAll();
$errors = [];

// Handle delete image
if (isset($_GET['delete_img'])) {
    $imgId = (int)$_GET['delete_img'];
    $img = $db->prepare("SELECT * FROM product_images WHERE id = ? AND product_id = ?");
    $img->execute([$imgId, $id]);
    $img = $img->fetch();
    if ($img) {
        $path = UPLOAD_PATH . $img['image_path'];
        if (file_exists($path)) unlink($path);
        $db->prepare("DELETE FROM product_images WHERE id = ?")->execute([$imgId]);
        // If deleted was primary, set next as primary
        if ($img['is_primary']) {
            $next = $db->prepare("SELECT id FROM product_images WHERE product_id = ? ORDER BY sort_order ASC LIMIT 1");
            $next->execute([$id]);
            $next = $next->fetchColumn();
            if ($next) $db->prepare("UPDATE product_images SET is_primary=1 WHERE id=?")->execute([$next]);
        }
        setFlash('success', 'Image deleted.');
    }
    redirect(SITE_URL . '/admin/edit_product.php?id=' . $id);
}

// Handle set primary
if (isset($_GET['set_primary'])) {
    $imgId = (int)$_GET['set_primary'];
    $db->prepare("UPDATE product_images SET is_primary=0 WHERE product_id=?")->execute([$id]);
    $db->prepare("UPDATE product_images SET is_primary=1 WHERE id=? AND product_id=?")->execute([$imgId, $id]);
    setFlash('success', 'Primary image updated.');
    redirect(SITE_URL . '/admin/edit_product.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $catId       = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $discount    = min(100, max(0, (float)($_POST['discount_percent'] ?? 0)));
    $stock       = max(0, (int)($_POST['stock'] ?? 0));
    $featured    = isset($_POST['is_featured']) ? 1 : 0;
    $active      = isset($_POST['is_active']) ? 1 : 0;

    if (!$name)    $errors[] = 'Product name is required.';
    if ($price <= 0) $errors[] = 'Price must be greater than 0.';

    if (empty($errors)) {
        $slug = slugify($name);
        $slugCheck = $db->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
        $slugCheck->execute([$slug, $id]);
        if ($slugCheck->fetch()) $slug .= '-' . $id;

        $db->prepare("UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, discount_percent=?, stock=?, is_featured=?, is_active=?, updated_at=NOW() WHERE id=?")
           ->execute([$catId ?: null, $name, $slug, $description, $price, $discount, $stock, $featured, $active, $id]);

        // New image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $uploadDir = UPLOAD_PATH;
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $allowedTypes = ['image/jpeg','image/png','image/gif','image/webp'];
            $hasPrimary = (bool)$db->prepare("SELECT COUNT(*) FROM product_images WHERE product_id=? AND is_primary=1")->execute([$id]);
            $maxSort = $db->prepare("SELECT MAX(sort_order) FROM product_images WHERE product_id=?");
            $maxSort->execute([$id]);
            $sortOrder = ((int)$maxSort->fetchColumn()) + 1;
            $primarySet = $hasPrimary;

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if (!$tmpName || $_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $mime = mime_content_type($tmpName);
                if (!in_array($mime, $allowedTypes)) continue;
                $ext = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
                $filename = 'prod_' . $id . '_' . uniqid() . '.' . strtolower($ext);
                if (move_uploaded_file($tmpName, $uploadDir . $filename)) {
                    $isPrimary = (!$primarySet) ? 1 : 0;
                    if ($isPrimary) $primarySet = true;
                    $db->prepare("INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?,?,?,?,?)")
                       ->execute([$id, $filename, $name, $isPrimary, $sortOrder++]);
                }
            }
        }

        // Reload product data
        $product = $db->prepare("SELECT * FROM products WHERE id = ?")->execute([$id]) ? $db->prepare("SELECT * FROM products WHERE id = ?"): null;
        $product = $db->prepare("SELECT * FROM products WHERE id = ?");
        $product->execute([$id]);
        $product = $product->fetch();

        setFlash('success', "Product updated successfully!");
        redirect(SITE_URL . '/admin/edit_product.php?id=' . $id);
    }
}
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <div>
        <a href="products.php" style="color:var(--text-muted); font-size:13px;"><i class="fa fa-arrow-left"></i> Back to Products</a>
        <h1 style="margin-top:6px;">Edit Product</h1>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="<?= SITE_URL ?>/pages/product.php?id=<?= $id ?>" target="_blank" class="btn btn-outline btn-sm">
            <i class="fa fa-eye"></i> Preview
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div style="background:rgba(224,85,85,0.1); border:1px solid var(--red); border-radius:var(--radius); padding:16px; margin-bottom:24px;">
    <?php foreach ($errors as $e): ?><p style="color:var(--red); font-size:13px;"><i class="fa fa-exclamation-circle"></i> <?= sanitize($e) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="admin-form-grid">
    <div>
        <div class="form-section">
            <h3>Basic Information</h3>
            <div class="form-group">
                <label>Product Name *</label>
                <input type="text" name="name" required value="<?= sanitize($product['name']) ?>">
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">— No Category —</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $product['category_id'] == $c['id'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="5"><?= sanitize($product['description']) ?></textarea>
            </div>
        </div>

        <div class="form-section">
            <h3>Pricing & Inventory</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Price ($) *</label>
                    <input type="number" name="price" step="0.01" min="0" required value="<?= $product['price'] ?>">
                </div>
                <div class="form-group">
                    <label>Discount (%)</label>
                    <input type="number" name="discount_percent" step="0.01" min="0" max="100" value="<?= $product['discount_percent'] ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Stock Quantity</label>
                <input type="number" name="stock" min="0" value="<?= $product['stock'] ?>">
            </div>
        </div>

        <!-- Existing Images -->
        <?php if (!empty($existingImages)): ?>
        <div class="form-section">
            <h3>Current Images</h3>
            <div style="display:flex; flex-wrap:wrap; gap:12px;">
                <?php
                // Re-fetch after potential redirect
                $existingImages2 = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC");
                $existingImages2->execute([$id]);
                foreach ($existingImages2->fetchAll() as $img):
                    $src = file_exists(UPLOAD_PATH . $img['image_path'])
                        ? UPLOAD_URL . $img['image_path']
                        : 'https://placehold.co/90x90/16161f/c9a84c?text=?';
                ?>
                <div style="position:relative; width:90px;">
                    <div class="image-preview-item" style="width:90px; height:90px;">
                        <img src="<?= $src ?>" alt="">
                        <?php if ($img['is_primary']): ?>
                            <span class="primary-badge">Primary</span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; gap:4px; margin-top:4px;">
                        <?php if (!$img['is_primary']): ?>
                        <a href="?id=<?= $id ?>&set_primary=<?= $img['id'] ?>" class="btn btn-outline btn-sm" style="flex:1; padding:3px 0; font-size:10px; justify-content:center;" title="Set as primary">
                            <i class="fa fa-star"></i>
                        </a>
                        <?php endif; ?>
                        <a href="?id=<?= $id ?>&delete_img=<?= $img['id'] ?>" onclick="return confirm('Delete this image?')" class="btn btn-danger btn-sm" style="flex:1; padding:3px 0; font-size:10px; justify-content:center;" title="Delete">
                            <i class="fa fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Add More Images -->
        <div class="form-section">
            <h3>Add More Images</h3>
            <div class="image-upload-zone" id="imageUploadZone">
                <input type="file" name="images[]" id="productImages" multiple accept="image/*">
                <div class="upload-icon"><i class="fa fa-cloud-upload-alt"></i></div>
                <div class="upload-text"><strong>Click or drag & drop</strong> to add images</div>
            </div>
            <div class="image-previews" id="imagePreviews"></div>
        </div>
    </div>

    <!-- Right Column -->
    <div>
        <div class="form-section">
            <h3>Visibility & Settings</h3>
            <div style="display:flex; flex-direction:column; gap:16px;">
                <label style="display:flex; align-items:center; gap:12px; cursor:pointer; text-transform:none; letter-spacing:0; font-size:14px; font-weight:normal; color:var(--text);">
                    <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?> style="width:auto; accent-color:var(--gold);">
                    <span><strong>Active</strong> — Visible to customers</span>
                </label>
                <label style="display:flex; align-items:center; gap:12px; cursor:pointer; text-transform:none; letter-spacing:0; font-size:14px; font-weight:normal; color:var(--text);">
                    <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?> style="width:auto; accent-color:var(--gold);">
                    <span><strong>Featured</strong> — Show on homepage</span>
                </label>
            </div>
            <div style="margin-top:16px; padding-top:14px; border-top:1px solid var(--border); font-size:12px; color:var(--text-muted);">
                <div>Slug: <code style="color:var(--gold-light);"><?= $product['slug'] ?></code></div>
                <div style="margin-top:4px;">Created: <?= date('M j, Y', strtotime($product['created_at'])) ?></div>
                <div>Updated: <?= date('M j, Y', strtotime($product['updated_at'])) ?></div>
            </div>
        </div>

        <div class="form-section">
            <h3>Actions</h3>
            <button type="submit" class="btn btn-gold btn-full btn-lg" style="margin-bottom:10px;">
                <i class="fa fa-save"></i> Update Product
            </button>
            <a href="products.php" class="btn btn-ghost btn-full" style="margin-bottom:10px;">Cancel</a>
            <form method="POST" action="products.php" id="delProductForm" style="margin-top:10px;">
                <input type="hidden" name="delete_id" value="<?= $id ?>">
                <button type="button" class="btn btn-danger btn-full" onclick="confirmDelete('delProductForm','Permanently delete this product and all its images?')">
                    <i class="fa fa-trash"></i> Delete Product
                </button>
            </form>
        </div>
    </div>
</form>

<?php include __DIR__ . '/admin_footer.php'; ?>

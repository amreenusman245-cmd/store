<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Add Product';
$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$errors = [];
$success = false;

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
        // Ensure unique slug
        $slugCheck = $db->prepare("SELECT id FROM products WHERE slug = ?");
        $slugCheck->execute([$slug]);
        if ($slugCheck->fetch()) $slug .= '-' . time();

        $stmt = $db->prepare("INSERT INTO products (category_id, name, slug, description, price, discount_percent, stock, is_featured, is_active) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$catId ?: null, $name, $slug, $description, $price, $discount, $stock, $featured, $active]);
        $productId = $db->lastInsertId();

        // Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $uploadDir = UPLOAD_PATH;
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $allowedTypes = ['image/jpeg','image/png','image/gif','image/webp'];
            $primarySet = false;
            $sortOrder = 0;

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if (!$tmpName || $_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $mime = mime_content_type($tmpName);
                if (!in_array($mime, $allowedTypes)) continue;
                $ext  = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
                $filename = 'prod_' . $productId . '_' . uniqid() . '.' . strtolower($ext);
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($tmpName, $dest)) {
                    $isPrimary = (!$primarySet) ? 1 : 0;
                    if ($isPrimary) $primarySet = true;
                    $db->prepare("INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?,?,?,?,?)")
                       ->execute([$productId, $filename, $name, $isPrimary, $sortOrder++]);
                }
            }
        }

        setFlash('success', "Product \"$name\" added successfully!");
        redirect(SITE_URL . '/admin/products.php');
    }
}
?>
<?php include __DIR__ . '/admin_header.php'; ?>

<div class="admin-header">
    <div>
        <a href="products.php" style="color:var(--text-muted); font-size:13px;"><i class="fa fa-arrow-left"></i> Back to Products</a>
        <h1 style="margin-top:6px;">Add New Product</h1>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div style="background:rgba(224,85,85,0.1); border:1px solid var(--red); border-radius:var(--radius); padding:16px; margin-bottom:24px;">
    <?php foreach ($errors as $e): ?><p style="color:var(--red); font-size:13px;"><i class="fa fa-exclamation-circle"></i> <?= sanitize($e) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="admin-form-grid">
    <!-- Left Column -->
    <div>
        <div class="form-section">
            <h3>Basic Information</h3>
            <div class="form-group">
                <label>Product Name *</label>
                <input type="text" name="name" required placeholder="e.g. Wireless Headphones Pro" value="<?= sanitize($_POST['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">— No Category —</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($_POST['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="5" placeholder="Detailed product description..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-section">
            <h3>Pricing & Inventory</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Price ($) *</label>
                    <input type="number" name="price" step="0.01" min="0" required placeholder="0.00" value="<?= sanitize($_POST['price'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Discount (%)</label>
                    <input type="number" name="discount_percent" step="0.01" min="0" max="100" placeholder="0" value="<?= sanitize($_POST['discount_percent'] ?? '0') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Stock Quantity</label>
                <input type="number" name="stock" min="0" placeholder="0" value="<?= sanitize($_POST['stock'] ?? '0') ?>">
            </div>
        </div>

        <div class="form-section">
            <h3>Product Images</h3>
            <p style="color:var(--text-muted); font-size:13px; margin-bottom:16px;">Upload multiple images. The first image will be set as primary.</p>
            <div class="image-upload-zone" id="imageUploadZone">
                <input type="file" name="images[]" id="productImages" multiple accept="image/*">
                <div class="upload-icon"><i class="fa fa-cloud-upload-alt"></i></div>
                <div class="upload-text">
                    <strong>Click or drag & drop</strong> images here<br>
                    <span style="font-size:12px;">JPG, PNG, GIF, WEBP — Multiple files allowed</span>
                </div>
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
                    <input type="checkbox" name="is_active" value="1" <?= ($_POST['is_active'] ?? '1') ? 'checked' : '' ?> style="width:auto; accent-color:var(--gold);">
                    <span><strong>Active</strong> — Visible to customers</span>
                </label>
                <label style="display:flex; align-items:center; gap:12px; cursor:pointer; text-transform:none; letter-spacing:0; font-size:14px; font-weight:normal; color:var(--text);">
                    <input type="checkbox" name="is_featured" value="1" <?= isset($_POST['is_featured']) ? 'checked' : '' ?> style="width:auto; accent-color:var(--gold);">
                    <span><strong>Featured</strong> — Show on homepage</span>
                </label>
            </div>
        </div>

        <div class="form-section">
            <h3>Preview</h3>
            <div style="background:var(--bg); border-radius:var(--radius); overflow:hidden; border:1px solid var(--border);">
                <div style="height:160px; background:var(--bg-raised); display:flex; align-items:center; justify-content:center; color:var(--text-faint);">
                    <i class="fa fa-image" style="font-size:40px;"></i>
                </div>
                <div style="padding:14px;">
                    <div id="previewName" style="font-family:var(--font-serif); font-size:16px; margin-bottom:6px; color:var(--text);">Product Name</div>
                    <div id="previewPrice" style="color:var(--gold-light); font-size:18px; font-weight:600;">$0.00</div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Actions</h3>
            <button type="submit" class="btn btn-gold btn-full btn-lg" style="margin-bottom:10px;">
                <i class="fa fa-save"></i> Save Product
            </button>
            <a href="products.php" class="btn btn-ghost btn-full">Cancel</a>
        </div>
    </div>
</form>

<script>
// Live preview
document.querySelector('[name="name"]').addEventListener('input', function() {
    document.getElementById('previewName').textContent = this.value || 'Product Name';
});
document.querySelector('[name="price"]').addEventListener('input', function() {
    const disc = parseFloat(document.querySelector('[name="discount_percent"]').value) || 0;
    const price = parseFloat(this.value) || 0;
    const final = disc > 0 ? price - (price * disc / 100) : price;
    document.getElementById('previewPrice').textContent = '$' + final.toFixed(2);
});
document.querySelector('[name="discount_percent"]').addEventListener('input', function() {
    const disc = parseFloat(this.value) || 0;
    const price = parseFloat(document.querySelector('[name="price"]').value) || 0;
    const final = disc > 0 ? price - (price * disc / 100) : price;
    document.getElementById('previewPrice').textContent = '$' + final.toFixed(2);
});
</script>

<?php include __DIR__ . '/admin_footer.php'; ?>

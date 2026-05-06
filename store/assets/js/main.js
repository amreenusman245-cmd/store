// ============================================================
// ShopForge — Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initToasts();
    initGallery();
    initQuantity();
    initAddToCart();
    initCartActions();
    initImageUpload();
    initAdminTabs();
    autoFadeFlash();
});

// --- Mobile Menu ---
function initMobileMenu() {
    const btn = document.getElementById('mobileMenuBtn');
    const nav = document.getElementById('mobileNav');
    if (!btn || !nav) return;
    btn.addEventListener('click', () => {
        nav.classList.toggle('open');
        btn.innerHTML = nav.classList.contains('open')
            ? '<i class="fa fa-times"></i>'
            : '<i class="fa fa-bars"></i>';
    });
}

// --- Auto Fade Flash Banner ---
function autoFadeFlash() {
    const flash = document.getElementById('flashBanner');
    if (flash) {
        setTimeout(() => {
            flash.style.transition = 'opacity 0.5s ease';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }, 4000);
    }
}

// --- Toast Notifications ---
let toastContainer;
function initToasts() {
    toastContainer = document.createElement('div');
    toastContainer.className = 'toast-container';
    document.body.appendChild(toastContainer);
}

function showToast(message, type = 'info') {
    if (!toastContainer) initToasts();
    const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<i class="fa ${icons[type] || icons.info} toast-icon"></i><span>${message}</span>`;
    toastContainer.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// --- Product Image Gallery ---
function initGallery() {
    const mainImg = document.getElementById('galleryMain');
    const thumbs = document.querySelectorAll('.gallery-thumb');
    if (!mainImg || !thumbs.length) return;
    thumbs.forEach(thumb => {
        thumb.addEventListener('click', () => {
            const src = thumb.dataset.src;
            mainImg.style.opacity = '0.3';
            setTimeout(() => {
                mainImg.src = src;
                mainImg.style.opacity = '1';
            }, 150);
            thumbs.forEach(t => t.classList.remove('active'));
            thumb.classList.add('active');
        });
    });
    if (thumbs[0]) thumbs[0].classList.add('active');
}

// --- Quantity Controls ---
function initQuantity() {
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.closest('.qty-control').querySelector('.qty-input');
            let val = parseInt(input.value) || 1;
            if (btn.dataset.action === 'dec') val = Math.max(1, val - 1);
            if (btn.dataset.action === 'inc') val = Math.min(99, val + 1);
            input.value = val;
        });
    });
}

// --- Add to Cart (AJAX) ---
function initAddToCart() {
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const productId = btn.dataset.productId;
            const qtyInput = document.querySelector('.qty-input');
            const qty = qtyInput ? parseInt(qtyInput.value) : 1;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Adding...';
            try {
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', qty);
                formData.append('action', 'add');
                const res = await fetch(SITE_URL + '/pages/cart_actions.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message, 'success');
                    updateCartBadge(data.cart_count);
                    btn.innerHTML = '<i class="fa fa-check"></i> Added!';
                    setTimeout(() => { btn.innerHTML = '<i class="fa fa-shopping-bag"></i> Add to Cart'; btn.disabled = false; }, 2000);
                } else {
                    showToast(data.message || 'Failed to add item', 'error');
                    btn.innerHTML = '<i class="fa fa-shopping-bag"></i> Add to Cart';
                    btn.disabled = false;
                }
            } catch (err) {
                showToast('Network error. Please try again.', 'error');
                btn.innerHTML = '<i class="fa fa-shopping-bag"></i> Add to Cart';
                btn.disabled = false;
            }
        });
    });
}

function updateCartBadge(count) {
    let badge = document.querySelector('.cart-badge');
    const cartBtn = document.querySelector('.cart-btn');
    if (!cartBtn) return;
    if (count > 0) {
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'cart-badge';
            cartBtn.appendChild(badge);
        }
        badge.textContent = count;
    } else if (badge) {
        badge.remove();
    }
}

// --- Cart Update/Remove ---
function initCartActions() {
    // Update quantity in cart
    document.querySelectorAll('.cart-qty-input').forEach(input => {
        input.addEventListener('change', async () => {
            const productId = input.dataset.productId;
            const qty = Math.max(1, parseInt(input.value) || 1);
            input.value = qty;
            await cartAction('update', productId, qty);
        });
    });
}

async function removeFromCart(productId) {
    if (!confirm('Remove this item from your cart?')) return;
    await cartAction('remove', productId, 0);
    location.reload();
}

async function cartAction(action, productId, qty) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('product_id', productId);
    formData.append('quantity', qty);
    try {
        const res = await fetch(SITE_URL + '/pages/cart_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            updateCartBadge(data.cart_count);
            if (action === 'update') location.reload();
        }
    } catch (err) { showToast('Error updating cart', 'error'); }
}

// --- Image Upload Preview (Admin) ---
function initImageUpload() {
    const zone = document.getElementById('imageUploadZone');
    const fileInput = document.getElementById('productImages');
    const previews = document.getElementById('imagePreviews');
    if (!zone || !fileInput || !previews) return;

    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', e => {
        e.preventDefault(); zone.classList.remove('dragover');
        handleFiles(Array.from(e.dataTransfer.files));
    });
    fileInput.addEventListener('change', () => handleFiles(Array.from(fileInput.files)));

    function handleFiles(files) {
        files.filter(f => f.type.startsWith('image/')).forEach((file, idx) => {
            const reader = new FileReader();
            reader.onload = e => {
                const item = document.createElement('div');
                item.className = 'image-preview-item';
                item.innerHTML = `
                    <img src="${e.target.result}" alt="">
                    ${idx === 0 && previews.children.length === 0 ? '<span class="primary-badge">Primary</span>' : ''}
                    <button type="button" class="remove-img" onclick="this.closest('.image-preview-item').remove()">
                        <i class="fa fa-times"></i>
                    </button>`;
                previews.appendChild(item);
            };
            reader.readAsDataURL(file);
        });
    }
}

// --- Admin Tabs ---
function initAdminTabs() {
    const tabs = document.querySelectorAll('.tab-btn');
    const panels = document.querySelectorAll('.tab-panel');
    if (!tabs.length) return;
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            tab.classList.add('active');
            document.getElementById(tab.dataset.tab)?.classList.add('active');
        });
    });
}

// --- Delete Confirm ---
function confirmDelete(formId, message) {
    if (confirm(message || 'Are you sure you want to delete this?')) {
        document.getElementById(formId)?.submit();
    }
}

// Expose SITE_URL for JS — injected from PHP via inline script in footer or here statically
const SITE_URL = window.SITE_URL || '';

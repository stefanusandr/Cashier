<?php
require_once __DIR__ . '/../layouts/header.php';
?>
<main class="main-container pos-page">
    <div class="page-head-bar">
        <div>
            <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main);">
                <i class="fa-solid fa-cash-register" style="color: var(--primary);"></i> Layar Transaksi Kasir (POS)
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Pindai atau pilih barang belanja, atur kuantitas, lalu proses pembayaran tunai &amp; cetak struk PDF.
            </p>
        </div>
        <a href="/orders" class="btn-outline">
            <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi
        </a>
    </div>

    <div id="pos-alert-box" class="alert" style="display: none;" role="alert">
        <i id="pos-alert-icon" class="fa-solid fa-circle-exclamation"></i>
        <span id="pos-alert-text"></span>
    </div>

    <div class="pos-layout">
        <!-- Kiri: Pencarian Barcode & Katalog Cepat -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-barcode"></i> Pencarian &amp; Katalog Produk</h2>
                <span class="badge-pill-muted" id="catalog-count"><?= count($items) ?> Produk</span>
            </div>
            <div class="card-body">
                <form id="barcode-form" class="pos-search-row" autocomplete="off">
                    <div class="input-container" style="flex: 1;">
                        <i class="fa-solid fa-magnifying-glass input-icon"></i>
                        <input
                            type="text"
                            id="barcode-input"
                            class="form-input"
                            placeholder="Scan barcode / ketik kode (misal BRG001) atau nama produk..."
                            autofocus
                        >
                    </div>
                    <input
                        type="number"
                        id="quick-qty-input"
                        class="form-input"
                        style="width: 90px; padding-left: 0.75rem; text-align: center;"
                        value="1"
                        min="1"
                        step="1"
                        title="Kuantitas awal"
                    >
                    <button type="submit" class="btn-primary" style="width: auto; padding: 0.8rem 1.25rem;" id="btn-add-barcode">
                        <i class="fa-solid fa-plus"></i> Tambah
                    </button>
                </form>

                <div class="pos-product-grid" id="pos-product-grid">
                    <?php foreach ($items as $it): ?>
                        <?php
                            $outOfStock = $it->getStockQty() <= 0;
                            $lowStock = !$outOfStock && $it->isLowStock();
                        ?>
                        <button
                            type="button"
                            class="pos-product-card <?= $outOfStock ? 'is-disabled' : '' ?>"
                            data-code="<?= htmlspecialchars($it->getItemCode()) ?>"
                            data-name="<?= htmlspecialchars(strtolower($it->getItemName())) ?>"
                            onclick="addProductByCode('<?= htmlspecialchars($it->getItemCode(), ENT_QUOTES) ?>')"
                            <?= $outOfStock ? 'title="Stok habis"' : '' ?>
                        >
                            <div class="pos-prod-top">
                                <span class="pos-prod-code"><?= htmlspecialchars($it->getItemCode()) ?></span>
                                <?php if ($outOfStock): ?>
                                    <span class="stock-tag stock-empty">Habis</span>
                                <?php elseif ($lowStock): ?>
                                    <span class="stock-tag stock-low">Stok: <?= $it->getStockQty() ?></span>
                                <?php else: ?>
                                    <span class="stock-tag stock-ok">Stok: <?= $it->getStockQty() ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="pos-prod-name"><?= htmlspecialchars($it->getItemName()) ?></div>
                            <div class="pos-prod-price">
                                Rp <?= number_format($it->getUnitPrice(), 0, ',', '.') ?>
                                <small>/ <?= htmlspecialchars($it->getUnit()) ?></small>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Kanan: Keranjang Belanja & Pembayaran -->
        <section class="card pos-cart-card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-cart-shopping"></i> Keranjang Belanja</h2>
                <button type="button" class="btn-text-danger" onclick="clearCart()" id="btn-clear-cart">
                    <i class="fa-solid fa-trash-can"></i> Kosongkan
                </button>
            </div>

            <div class="table-responsive" style="max-height: 310px; overflow-y: auto;">
                <table class="pos-table" id="cart-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th style="width: 115px; text-align: center;">Qty</th>
                            <th style="text-align: right;">Subtotal</th>
                            <th style="width: 36px;"></th>
                        </tr>
                    </thead>
                    <tbody id="cart-tbody">
                        <tr id="cart-empty-row">
                            <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 2.25rem 1rem;">
                                <i class="fa-solid fa-basket-shopping" style="font-size: 1.5rem; margin-bottom: 0.4rem; display: block; opacity: 0.5;"></i>
                                Keranjang belanja masih kosong.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="pos-checkout-box">
                <!-- Rekomendasi Cross-Selling AI -->
                <div id="pos-ai-box" class="pos-ai-box" style="display: none;">
                    <div class="pos-ai-title">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Rekomendasi AI (Cross-Selling)
                    </div>
                    <div id="pos-ai-list" class="pos-ai-list"></div>
                </div>

                <div class="pos-summary-line">
                    <span>Total Item</span>
                    <strong id="summary-item-count">0 item</strong>
                </div>
                <div class="pos-summary-grand">
                    <span>TOTAL TAGIHAN</span>
                    <span id="summary-grand-total">Rp 0</span>
                </div>

                <div class="form-group" style="margin-top: 1rem; margin-bottom: 0.75rem;">
                    <label for="paid-amount-input" class="form-label">Nominal Uang Dibayarkan (Tunai)</label>
                    <div class="input-container">
                        <span class="input-icon" style="font-size: 0.85rem; font-weight: 700;">Rp</span>
                        <input
                            type="number"
                            id="paid-amount-input"
                            class="form-input"
                            placeholder="0"
                            min="0"
                            step="500"
                        >
                    </div>
                    <div class="quick-cash-row">
                        <button type="button" class="quick-cash-btn" onclick="setExactCash()">Uang Pas</button>
                        <button type="button" class="quick-cash-btn" onclick="addCash(10000)">+10rb</button>
                        <button type="button" class="quick-cash-btn" onclick="addCash(20000)">+20rb</button>
                        <button type="button" class="quick-cash-btn" onclick="addCash(50000)">+50rb</button>
                        <button type="button" class="quick-cash-btn" onclick="addCash(100000)">+100rb</button>
                    </div>
                </div>

                <div class="pos-change-box" id="change-box">
                    <span>Uang Kembalian</span>
                    <strong id="summary-change">Rp 0</strong>
                </div>

                <div id="payment-warning" class="pos-inline-warn" style="display: none;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span id="payment-warning-text"></span>
                </div>

                <button
                    type="button"
                    id="btn-checkout"
                    class="btn-primary"
                    style="margin-top: 0.9rem;"
                    disabled
                    onclick="submitCheckout()"
                >
                    <i class="fa-solid fa-print"></i>
                    <span>Proses Transaksi &amp; Cetak PDF</span>
                </button>
            </div>
        </section>
    </div>
</main>

<!-- Modal Transaksi Berhasil -->
<div id="receipt-modal" class="modal-backdrop" style="display: none;">
    <div class="modal-card">
        <div class="modal-success-icon">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <h2 style="font-size: 1.3rem; font-weight: 800; color: var(--text-main);">Transaksi Berhasil!</h2>
        <p style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.25rem;" id="modal-order-id"></p>

        <div class="modal-summary">
            <div><span>Total Tagihan</span><strong id="modal-total">Rp 0</strong></div>
            <div><span>Tunai Dibayar</span><strong id="modal-paid">Rp 0</strong></div>
            <div class="modal-change-row"><span>Kembalian</span><strong id="modal-change">Rp 0</strong></div>
        </div>

        <div style="display: flex; gap: 0.75rem; margin-top: 1.25rem;">
            <a href="#" id="modal-pdf-link" target="_blank" class="btn-primary" style="text-decoration: none;">
                <i class="fa-solid fa-file-pdf"></i> Lihat / Cetak Struk PDF
            </a>
            <button type="button" class="btn-outline" onclick="closeReceiptModal()">
                Transaksi Baru
            </button>
        </div>
    </div>
</div>

<script>
const CATALOG = <?php
    $catalogArr = [];
    foreach ($items as $it) {
        $catalogArr[$it->getItemCode()] = $it->toArray();
    }
    echo json_encode($catalogArr, JSON_UNESCAPED_UNICODE);
?>;

let cart = []; // [{ item_code, item_name, unit, unit_price, stock_qty, quantity }]

function formatRp(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function showPosAlert(type, message) {
    const box = document.getElementById('pos-alert-box');
    const icon = document.getElementById('pos-alert-icon');
    const text = document.getElementById('pos-alert-text');
    box.className = 'alert alert-' + type;
    icon.className = 'fa-solid ' + (type === 'danger' ? 'fa-circle-exclamation' : (type === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-check'));
    text.textContent = message;
    box.style.display = 'flex';
}

function hidePosAlert() {
    document.getElementById('pos-alert-box').style.display = 'none';
}

// Live filter katalog saat mengetik di barcode input
document.getElementById('barcode-input').addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    const cards = document.querySelectorAll('.pos-product-card');
    let visible = 0;
    cards.forEach(card => {
        const code = (card.dataset.code || '').toLowerCase();
        const name = (card.dataset.name || '').toLowerCase();
        const match = !q || code.includes(q) || name.includes(q);
        card.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    document.getElementById('catalog-count').textContent = visible + ' Produk';
});

document.getElementById('barcode-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    hidePosAlert();
    const codeInput = document.getElementById('barcode-input');
    const qtyInput = document.getElementById('quick-qty-input');
    const rawCode = (codeInput.value || '').trim();
    const rawQty = qtyInput.value;

    if (!rawCode) {
        showPosAlert('warning', 'Pindai atau masukkan kode barcode produk terlebih dahulu!');
        codeInput.focus();
        return;
    }

    const qtyNum = Number(rawQty);
    if (!Number.isInteger(qtyNum) || qtyNum < 0) {
        showPosAlert('danger', qtyNum < 0 ? 'Kuantitas tidak boleh berupa angka negatif!' : 'Kuantitas harus berupa bilangan bulat utuh!');
        qtyInput.value = 1;
        qtyInput.focus();
        return;
    }
    if (qtyNum === 0) {
        showPosAlert('warning', 'Kuantitas belanja minimal 1 unit!');
        qtyInput.value = 1;
        qtyInput.focus();
        return;
    }

    // Cari exact code terlebih dahulu (atau search via API)
    const upperCode = rawCode.toUpperCase();
    if (CATALOG[upperCode]) {
        addProductByCode(upperCode, qtyNum);
        codeInput.value = '';
        codeInput.dispatchEvent(new Event('input'));
        qtyInput.value = 1;
        codeInput.focus();
        return;
    }

    try {
        const res = await fetch('/pos/search?q=' + encodeURIComponent(rawCode));
        const data = await res.json();
        if (data.found && data.items && data.items.length > 0) {
            const matched = data.items[0];
            CATALOG[matched.item_code] = matched;
            addProductByCode(matched.item_code, qtyNum);
            codeInput.value = '';
            codeInput.dispatchEvent(new Event('input'));
            qtyInput.value = 1;
        } else {
            showPosAlert('danger', `Produk dengan kode [${rawCode}] tidak ditemukan di katalog toko.`);
        }
    } catch (err) {
        showPosAlert('danger', 'Gagal mencari produk: koneksi bermasalah.');
    }
    codeInput.focus();
});

function addProductByCode(code, addQty = 1) {
    hidePosAlert();
    const product = CATALOG[code];
    if (!product) {
        showPosAlert('danger', `Produk [${code}] tidak ditemukan.`);
        return;
    }
    if (product.stock_qty <= 0) {
        showPosAlert('warning', `Stok produk '${product.item_name}' sedang habis (0 ${product.unit}).`);
        return;
    }

    const existing = cart.find(c => c.item_code === code);
    const targetQty = (existing ? existing.quantity : 0) + addQty;
    if (targetQty > product.stock_qty) {
        showPosAlert('warning', `Stok tidak mencukupi! Sisa stok '${product.item_name}' hanya tersedia ${product.stock_qty} ${product.unit}.`);
        return;
    }

    if (existing) {
        existing.quantity = targetQty;
    } else {
        cart.push({
            item_code: product.item_code,
            item_name: product.item_name,
            unit: product.unit,
            unit_price: Number(product.unit_price),
            stock_qty: Number(product.stock_qty),
            quantity: addQty
        });
    }
    renderCart();
}

function updateCartQty(code, rawVal) {
    hidePosAlert();
    const idx = cart.findIndex(c => c.item_code === code);
    if (idx === -1) return;

    const num = Number(rawVal);
    if (rawVal === '' || isNaN(num) || !Number.isInteger(num)) {
        showPosAlert('danger', 'Format kuantitas tidak valid, masukkan bilangan bulat utuh.');
        renderCart();
        return;
    }
    if (num < 0) {
        showPosAlert('danger', 'Kuantitas tidak boleh berupa angka negatif!');
        renderCart();
        return;
    }
    if (num === 0) {
        showPosAlert('warning', 'Kuantitas belanja minimal 1 unit! Gunakan tombol hapus untuk mengeluarkan item.');
        cart[idx].quantity = 1;
        renderCart();
        return;
    }
    if (num > cart[idx].stock_qty) {
        showPosAlert('warning', `Stok tidak mencukupi! Sisa stok '${cart[idx].item_name}' hanya tersedia ${cart[idx].stock_qty} ${cart[idx].unit}.`);
        cart[idx].quantity = cart[idx].stock_qty;
        renderCart();
        return;
    }

    cart[idx].quantity = num;
    renderCart();
}

function stepCartQty(code, delta) {
    const item = cart.find(c => c.item_code === code);
    if (!item) return;
    if (item.quantity + delta <= 0) {
        removeCartItem(code);
        return;
    }
    updateCartQty(code, item.quantity + delta);
}

function removeCartItem(code) {
    cart = cart.filter(c => c.item_code !== code);
    renderCart();
}

function clearCart() {
    cart = [];
    document.getElementById('paid-amount-input').value = '';
    hidePosAlert();
    renderCart();
}

function getGrandTotal() {
    return cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
}

function renderCart() {
    const tbody = document.getElementById('cart-tbody');
    tbody.innerHTML = '';

    if (cart.length === 0) {
        tbody.innerHTML = `
            <tr id="cart-empty-row">
                <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 2.25rem 1rem;">
                    <i class="fa-solid fa-basket-shopping" style="font-size: 1.5rem; margin-bottom: 0.4rem; display: block; opacity: 0.5;"></i>
                    Keranjang belanja masih kosong.
                </td>
            </tr>`;
    } else {
        cart.forEach(item => {
            const sub = item.unit_price * item.quantity;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <div style="font-weight: 700; color: var(--text-main);">${escapeHtml(item.item_name)}</div>
                    <small style="color: var(--text-muted);">${escapeHtml(item.item_code)} &bull; ${formatRp(item.unit_price)}</small>
                </td>
                <td style="text-align: center;">
                    <div class="qty-stepper">
                        <button type="button" onclick="stepCartQty('${escapeAttr(item.item_code)}', -1)">-</button>
                        <input type="number" min="1" max="${item.stock_qty}" step="1" value="${item.quantity}"
                            onchange="updateCartQty('${escapeAttr(item.item_code)}', this.value)">
                        <button type="button" onclick="stepCartQty('${escapeAttr(item.item_code)}', 1)">+</button>
                    </div>
                </td>
                <td style="text-align: right; font-weight: 700;">${formatRp(sub)}</td>
                <td style="text-align: right;">
                    <button type="button" class="btn-icon-remove" onclick="removeCartItem('${escapeAttr(item.item_code)}')" title="Hapus">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    const totalQty = cart.reduce((s, c) => s + c.quantity, 0);
    document.getElementById('summary-item-count').textContent = `${totalQty} item (${cart.length} jenis)`;
    document.getElementById('summary-grand-total').textContent = formatRp(getGrandTotal());
    evaluatePayment();
    refreshAiRecommendations();
}

async function refreshAiRecommendations() {
    const box = document.getElementById('pos-ai-box');
    const list = document.getElementById('pos-ai-list');
    if (!box || !list) return;

    if (cart.length === 0) {
        box.style.display = 'none';
        list.innerHTML = '';
        return;
    }

    try {
        const res = await fetch('/pos/ai-recommend', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ codes: cart.map(c => c.item_code) })
        });
        const data = await res.json();
        const recs = data.recommendations || [];
        if (recs.length === 0) {
            box.style.display = 'none';
            return;
        }

        list.innerHTML = '';
        recs.forEach(r => {
            CATALOG[r.item_code] = CATALOG[r.item_code] || r;
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'pos-ai-chip';
            chip.title = r.reason;
            chip.onclick = () => addProductByCode(r.item_code, 1);
            chip.innerHTML = `<span>+ ${escapeHtml(r.item_name)}</span><small>${formatRp(r.unit_price)}</small>`;
            list.appendChild(chip);
        });
        box.style.display = 'block';
    } catch (e) {
        box.style.display = 'none';
    }
}

function setExactCash() {
    const total = getGrandTotal();
    document.getElementById('paid-amount-input').value = total > 0 ? total : '';
    evaluatePayment();
}

function addCash(amount) {
    const input = document.getElementById('paid-amount-input');
    const cur = parseFloat(input.value || '0') || 0;
    input.value = Math.max(0, cur + amount);
    evaluatePayment();
}

document.getElementById('paid-amount-input').addEventListener('input', evaluatePayment);

function evaluatePayment() {
    const grandTotal = getGrandTotal();
    const paidInput = document.getElementById('paid-amount-input');
    const rawPaid = paidInput.value.trim();
    const paid = Number(rawPaid);
    const changeEl = document.getElementById('summary-change');
    const warnBox = document.getElementById('payment-warning');
    const warnText = document.getElementById('payment-warning-text');
    const btnCheckout = document.getElementById('btn-checkout');

    paidInput.style.borderColor = '';
    warnBox.style.display = 'none';

    if (cart.length === 0) {
        changeEl.textContent = 'Rp 0';
        btnCheckout.disabled = true;
        return;
    }

    if (rawPaid === '') {
        changeEl.textContent = 'Rp 0';
        warnText.textContent = 'Masukkan nominal uang yang diserahkan pelanggan!';
        warnBox.style.display = 'flex';
        btnCheckout.disabled = true;
        return;
    }

    if (isNaN(paid) || paid < 0) {
        paidInput.style.borderColor = '#ef4444';
        changeEl.textContent = 'Rp 0';
        warnText.textContent = 'Nominal pembayaran tunai tidak boleh bernilai negatif!';
        warnBox.style.display = 'flex';
        btnCheckout.disabled = true;
        return;
    }

    if (paid < grandTotal) {
        paidInput.style.borderColor = '#ef4444';
        changeEl.textContent = 'Rp 0';
        warnText.textContent = `Uang pembayaran kurang! Kurang ${formatRp(grandTotal - paid)} lagi untuk melunasi transaksi.`;
        warnBox.style.display = 'flex';
        btnCheckout.disabled = true;
        return;
    }

    changeEl.textContent = formatRp(paid - grandTotal);
    btnCheckout.disabled = false;
}

async function submitCheckout() {
    if (cart.length === 0) return;
    const paidVal = document.getElementById('paid-amount-input').value.trim();
    const btn = document.getElementById('btn-checkout');
    btn.disabled = true;

    try {
        const res = await fetch('/pos/checkout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                items: cart.map(c => ({ item_code: c.item_code, quantity: c.quantity })),
                paid_amount: paidVal
            })
        });
        const data = await res.json();

        if (!res.ok || !data.success) {
            showPosAlert('danger', data.message || 'Gagal memproses transaksi.');
            evaluatePayment();
            return;
        }

        // Update stok lokal katalog
        cart.forEach(c => {
            if (CATALOG[c.item_code]) {
                CATALOG[c.item_code].stock_qty -= c.quantity;
            }
        });
        refreshCatalogCards();

        const ord = data.order;
        document.getElementById('modal-order-id').textContent = 'No. Struk: ' + ord.order_id;
        document.getElementById('modal-total').textContent = formatRp(ord.total_amount);
        document.getElementById('modal-paid').textContent = formatRp(ord.paid_amount);
        document.getElementById('modal-change').textContent = formatRp(ord.change_amount);
        document.getElementById('modal-pdf-link').href = data.receipt_url;
        document.getElementById('receipt-modal').style.display = 'flex';

        clearCart();
    } catch (err) {
        showPosAlert('danger', 'Terjadi kesalahan jaringan saat menyimpan transaksi.');
        evaluatePayment();
    }
}

function refreshCatalogCards() {
    document.querySelectorAll('.pos-product-card').forEach(card => {
        const code = card.dataset.code;
        const p = CATALOG[code];
        if (!p) return;
        const tag = card.querySelector('.stock-tag');
        if (p.stock_qty <= 0) {
            card.classList.add('is-disabled');
            tag.className = 'stock-tag stock-empty';
            tag.textContent = 'Habis';
        } else if (p.stock_qty <= p.min_stock) {
            card.classList.remove('is-disabled');
            tag.className = 'stock-tag stock-low';
            tag.textContent = 'Stok: ' + p.stock_qty;
        } else {
            card.classList.remove('is-disabled');
            tag.className = 'stock-tag stock-ok';
            tag.textContent = 'Stok: ' + p.stock_qty;
        }
    });
}

function closeReceiptModal() {
    document.getElementById('receipt-modal').style.display = 'none';
    document.getElementById('barcode-input').focus();
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}
function escapeAttr(str) {
    return String(str).replace(/'/g, "\\'");
}
</script>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>

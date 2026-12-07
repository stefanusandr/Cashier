<?php
require_once __DIR__ . '/../layouts/header.php';
$isAdmin = strtoupper($user['role'] ?? '') === 'ADMIN';

$lowStockCount = 0;
$outOfStockCount = 0;
foreach ($items as $it) {
    if ($it->getStockQty() <= 0) {
        $outOfStockCount++;
    } elseif ($it->isLowStock()) {
        $lowStockCount++;
    }
}
?>
<main class="main-container">
    <div class="page-head-bar">
        <div>
            <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main);">
                <i class="fa-solid fa-boxes-stacked" style="color: var(--primary);"></i> Manajemen Produk &amp; Stok
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Kelola katalog barang, harga jual, batas stok minimum, serta pantau riwayat mutasi stok (Sprint 3 - Minggu 11).
            </p>
        </div>
        <a href="/pos" class="btn-outline">
            <i class="fa-solid fa-cart-shopping"></i> Buka Layar POS
        </a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
            <i class="fa-solid <?= $flash['type'] === 'danger' ? 'fa-circle-exclamation' : ($flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-info') ?>"></i>
            <span><?= htmlspecialchars($flash['message']) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$isAdmin): ?>
        <div class="alert alert-info" role="alert">
            <i class="fa-solid fa-shield-halved"></i>
            <span>Anda masuk sebagai <strong>CASHIER</strong> (Mode Lihat Katalog). Penambahan atau perubahan master data produk hanya dapat dilakukan oleh <strong>ADMIN</strong>.</span>
        </div>
    <?php endif; ?>

    <?php if (!empty($aiUrgent)): ?>
        <div class="alert alert-warning" role="alert" style="justify-content: space-between; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>
                    <strong>Prediksi SmartKasir AI:</strong> <?= count($aiUrgent) ?> produk perlu perhatian restock
                    (prioritas: <strong><?= htmlspecialchars($aiUrgent[0]['item_name']) ?></strong> &mdash; <?= htmlspecialchars($aiUrgent[0]['reason']) ?>).
                </span>
            </div>
            <a href="/ai" style="font-weight: 700; color: var(--warning-text); text-decoration: underline; font-size: 0.82rem;">Lihat Semua Prediksi AI &rarr;</a>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Stok -->
    <div class="metrics-grid" style="margin-bottom: 1.5rem;">
        <div class="metric-card">
            <div class="metric-icon-box icon-blue"><i class="fa-solid fa-cubes"></i></div>
            <div>
                <div class="metric-val"><?= count($items) ?></div>
                <div class="metric-label">Total SKU Produk</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box icon-amber"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div>
                <div class="metric-val"><?= $lowStockCount ?></div>
                <div class="metric-label">Stok Menipis (Low Alert)</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box" style="background: var(--danger-light); color: var(--danger);"><i class="fa-solid fa-ban"></i></div>
            <div>
                <div class="metric-val"><?= $outOfStockCount ?></div>
                <div class="metric-label">Stok Kosong / Habis</div>
            </div>
        </div>
    </div>

    <div class="items-layout <?= $isAdmin ? '' : 'items-layout-full' ?>">
        <?php if ($isAdmin): ?>
        <!-- Form Tambah Produk Baru (Week 9 Defensive IMK) -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-plus-circle"></i> Tambah Produk Baru</h2>
            </div>
            <div class="card-body">
                <form action="/items/store" method="POST" id="form-add-item" novalidate autocomplete="off">
                    <div id="item-form-error" class="alert alert-danger" style="display: none; margin-bottom: 1rem;" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span id="item-form-error-text"></span>
                    </div>

                    <div class="form-group">
                        <label for="add-item-code" class="form-label">Kode Produk / Barcode *</label>
                        <input type="text" name="item_code" id="add-item-code" class="form-input form-input-plain"
                            placeholder="Contoh: BRG006" maxlength="30"
                            value="<?= htmlspecialchars($oldForm['item_code'] ?? '', ENT_QUOTES) ?>" required>
                        <small style="color: var(--text-muted); font-size: 0.72rem;">Hanya huruf, angka, garis bawah (_), dan hubung (-).</small>
                    </div>

                    <div class="form-group">
                        <label for="add-item-name" class="form-label">Nama Produk *</label>
                        <input type="text" name="item_name" id="add-item-name" class="form-input form-input-plain"
                            placeholder="Contoh: Matcha Latte Dingin" maxlength="150"
                            value="<?= htmlspecialchars($oldForm['item_name'] ?? '', ENT_QUOTES) ?>" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="form-group">
                            <label for="add-unit" class="form-label">Satuan *</label>
                            <input type="text" name="unit" id="add-unit" class="form-input form-input-plain"
                                placeholder="Cup / Pcs / Botol" maxlength="30"
                                value="<?= htmlspecialchars($oldForm['unit'] ?? 'Pcs', ENT_QUOTES) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="add-price" class="form-label">Harga Jual (Rp) *</label>
                            <input type="number" name="unit_price" id="add-price" class="form-input form-input-plain"
                                placeholder="15000" min="1" step="100"
                                value="<?= htmlspecialchars($oldForm['unit_price'] ?? '', ENT_QUOTES) ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="form-group">
                            <label for="add-stock" class="form-label">Stok Awal *</label>
                            <input type="number" name="stock_qty" id="add-stock" class="form-input form-input-plain"
                                min="0" step="1"
                                value="<?= htmlspecialchars($oldForm['stock_qty'] ?? '0', ENT_QUOTES) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="add-min-stock" class="form-label">Batas Min. Stok *</label>
                            <input type="number" name="min_stock" id="add-min-stock" class="form-input form-input-plain"
                                min="0" step="1"
                                value="<?= htmlspecialchars($oldForm['min_stock'] ?? '5', ENT_QUOTES) ?>" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="margin-top: 0.5rem;">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Produk Baru
                    </button>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <!-- Daftar Produk -->
        <section class="card">
            <div class="card-header" style="gap: 1rem; flex-wrap: wrap;">
                <h2 class="card-title"><i class="fa-solid fa-list"></i> Daftar Master Produk</h2>
                <div class="input-container" style="width: 240px;">
                    <i class="fa-solid fa-magnifying-glass input-icon"></i>
                    <input type="text" id="item-table-search" class="form-input" style="padding-top: 0.5rem; padding-bottom: 0.5rem; font-size: 0.85rem;" placeholder="Cari kode atau nama...">
                </div>
            </div>
            <div class="table-responsive">
                <table class="pos-table" id="items-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <?php if ($isAdmin): ?>
                            <th style="text-align: right;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="<?= $isAdmin ? 6 : 5 ?>" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                    Belum ada produk terdaftar.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $it): ?>
                                <?php
                                    $out = $it->getStockQty() <= 0;
                                    $low = !$out && $it->isLowStock();
                                ?>
                                <tr data-search="<?= htmlspecialchars(strtolower($it->getItemCode() . ' ' . $it->getItemName())) ?>">
                                    <td><strong><?= htmlspecialchars($it->getItemCode()) ?></strong></td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($it->getItemName()) ?></div>
                                        <small style="color: var(--text-muted);">Satuan: <?= htmlspecialchars($it->getUnit()) ?> &bull; Min: <?= $it->getMinStock() ?></small>
                                    </td>
                                    <td>Rp <?= number_format($it->getUnitPrice(), 0, ',', '.') ?></td>
                                    <td><strong><?= $it->getStockQty() ?></strong> <?= htmlspecialchars($it->getUnit()) ?></td>
                                    <td>
                                        <?php if ($out): ?>
                                            <span class="stock-tag stock-empty">Habis</span>
                                        <?php elseif ($low): ?>
                                            <span class="stock-tag stock-low">Menipis</span>
                                        <?php else: ?>
                                            <span class="stock-tag stock-ok">Aman</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($isAdmin): ?>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <button type="button" class="btn-mini btn-mini-green"
                                            onclick='openStockModal(<?= json_encode($it->toArray(), JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            title="Restock / Penyesuaian Stok">
                                            <i class="fa-solid fa-boxes-packing"></i> Stok
                                        </button>
                                        <button type="button" class="btn-mini btn-mini-blue"
                                            onclick='openEditModal(<?= json_encode($it->toArray(), JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            title="Edit Info Produk">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="/items/delete" method="POST" style="display: inline;" onsubmit="return confirm('Hapus produk <?= htmlspecialchars($it->getItemCode(), ENT_QUOTES) ?>?');">
                                            <input type="hidden" name="item_code" value="<?= htmlspecialchars($it->getItemCode()) ?>">
                                            <button type="submit" class="btn-mini btn-mini-red" title="Hapus Produk">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Riwayat Mutasi Stok (Stock Logs) -->
    <section class="card" style="margin-top: 1.5rem;">
        <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Audit Riwayat Mutasi Stok Terbaru</h2>
            <span style="font-size: 0.8rem; color: var(--text-muted);">15 Aktivitas Terakhir</span>
        </div>
        <div class="table-responsive">
            <table class="pos-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Kode Barang</th>
                        <th>Jenis Mutasi</th>
                        <th>Perubahan</th>
                        <th>Stok Sebelum &rarr; Sesudah</th>
                        <th>Referensi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stockLogs)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">
                                Belum ada log mutasi stok tercatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stockLogs as $log): ?>
                            <tr>
                                <td><?= htmlspecialchars($log->getCreatedAt() ?? '-') ?></td>
                                <td><strong><?= htmlspecialchars($log->getItemCode()) ?></strong></td>
                                <td>
                                    <span class="stock-tag <?= $log->getType() === 'SALE' ? 'stock-low' : ($log->getType() === 'RESTOCK' ? 'stock-ok' : 'badge-cashier') ?>">
                                        <?= htmlspecialchars($log->getType()) ?>
                                    </span>
                                </td>
                                <td style="font-weight: 700; color: <?= $log->getChangeQty() >= 0 ? 'var(--icon-green-fg)' : 'var(--danger)' ?>;">
                                    <?= $log->getChangeQty() >= 0 ? '+' . $log->getChangeQty() : $log->getChangeQty() ?>
                                </td>
                                <td><?= $log->getPreviousStock() ?> &rarr; <strong><?= $log->getCurrentStock() ?></strong></td>
                                <td><code><?= htmlspecialchars($log->getReferenceId() ?? '-') ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php if ($isAdmin): ?>
<!-- Modal Edit Produk -->
<div id="edit-item-modal" class="modal-backdrop" style="display: none;">
    <div class="modal-card" style="text-align: left; max-width: 460px;">
        <h2 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 1rem;">Edit Data Produk</h2>
        <form action="/items/update" method="POST" autocomplete="off">
            <div class="form-group">
                <label class="form-label">Kode Produk</label>
                <input type="text" name="item_code" id="edit-item-code" class="form-input form-input-plain" readonly style="background: var(--surface-muted);">
            </div>
            <div class="form-group">
                <label class="form-label">Nama Produk *</label>
                <input type="text" name="item_name" id="edit-item-name" class="form-input form-input-plain" maxlength="150" required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                <div class="form-group">
                    <label class="form-label">Satuan *</label>
                    <input type="text" name="unit" id="edit-unit" class="form-input form-input-plain" maxlength="30" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga Jual (Rp) *</label>
                    <input type="number" name="unit_price" id="edit-price" class="form-input form-input-plain" min="1" step="100" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Batas Min. Stok *</label>
                <input type="number" name="min_stock" id="edit-min-stock" class="form-input form-input-plain" min="0" step="1" required>
            </div>
            <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
                <button type="button" class="btn-outline" onclick="document.getElementById('edit-item-modal').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Penyesuaian Stok -->
<div id="stock-modal" class="modal-backdrop" style="display: none;">
    <div class="modal-card" style="text-align: left; max-width: 440px;">
        <h2 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 0.35rem;">Penyesuaian / Restock Barang</h2>
        <p id="stock-modal-sub" style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;"></p>
        <form action="/items/adjust-stock" method="POST" autocomplete="off">
            <input type="hidden" name="item_code" id="stock-item-code">
            <div class="form-group">
                <label class="form-label">Jenis Mutasi</label>
                <select name="type" class="form-input form-input-plain">
                    <option value="RESTOCK">RESTOCK (Barang Masuk +)</option>
                    <option value="ADJUSTMENT">ADJUSTMENT (Koreksi Stok +/-)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Perubahan Kuantitas (Delta Qty) *</label>
                <input type="number" name="delta_qty" id="stock-delta-qty" class="form-input form-input-plain" step="1" placeholder="Contoh: 20 atau -2" required>
            </div>
            <div class="form-group">
                <label class="form-label">No. Referensi / Keterangan</label>
                <input type="text" name="reference_id" class="form-input form-input-plain" maxlength="50" placeholder="Contoh: PO-20261201 atau Opname" value="RESTOCK-ADMIN">
            </div>
            <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                <button type="submit" class="btn-primary">Proses Mutasi Stok</button>
                <button type="button" class="btn-outline" onclick="document.getElementById('stock-modal').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.getElementById('item-table-search')?.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#items-table tbody tr[data-search]').forEach(tr => {
        tr.style.display = (!q || tr.dataset.search.includes(q)) ? '' : 'none';
    });
});

document.getElementById('form-add-item')?.addEventListener('submit', function(e) {
    const code = document.getElementById('add-item-code').value.trim();
    const name = document.getElementById('add-item-name').value.trim();
    const price = Number(document.getElementById('add-price').value);
    const stock = Number(document.getElementById('add-stock').value);
    const minStock = Number(document.getElementById('add-min-stock').value);
    const errBox = document.getElementById('item-form-error');
    const errText = document.getElementById('item-form-error-text');

    errBox.style.display = 'none';
    let msg = '';

    if (!code) {
        msg = 'Kode produk tidak boleh kosong! Wajib diisi kode unik atau barcode.';
    } else if (!/^[A-Za-z0-9_-]+$/.test(code)) {
        msg = 'Kode produk hanya boleh berisi huruf, angka, garis bawah (_), dan tanda hubung (-).';
    } else if (!name) {
        msg = 'Nama produk wajib diisi lengkap!';
    } else if (name.length > 150) {
        msg = 'Nama produk maksimal 150 karakter.';
    } else if (isNaN(price) || price <= 0) {
        msg = price === 0 ? 'Harga jual tidak boleh Rp 0!' : 'Harga satuan produk harus lebih besar dari Rp 0!';
    } else if (!Number.isInteger(stock) || stock < 0) {
        msg = 'Jumlah stok awal barang tidak boleh negatif dan harus bilangan bulat!';
    } else if (!Number.isInteger(minStock) || minStock < 0) {
        msg = 'Batas minimum stok tidak boleh bernilai negatif!';
    }

    if (msg) {
        e.preventDefault();
        errText.textContent = msg;
        errBox.style.display = 'flex';
    }
});

function openEditModal(item) {
    document.getElementById('edit-item-code').value = item.item_code;
    document.getElementById('edit-item-name').value = item.item_name;
    document.getElementById('edit-unit').value = item.unit;
    document.getElementById('edit-price').value = item.unit_price;
    document.getElementById('edit-min-stock').value = item.min_stock;
    document.getElementById('edit-item-modal').style.display = 'flex';
}

function openStockModal(item) {
    document.getElementById('stock-item-code').value = item.item_code;
    document.getElementById('stock-modal-sub').textContent = `${item.item_code} — ${item.item_name} (Stok saat ini: ${item.stock_qty} ${item.unit})`;
    document.getElementById('stock-delta-qty').value = '';
    document.getElementById('stock-modal').style.display = 'flex';
}
</script>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>

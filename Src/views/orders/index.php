<?php
require_once __DIR__ . '/../layouts/header.php';
?>
<main class="main-container">
    <div class="page-head-bar">
        <div>
            <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main);">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i> Riwayat Transaksi &amp; Rekap Omzet
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Rekapitulasi transaksi penjualan kasir dan akses cetak ulang struk PDF (Sprint 3 - Minggu 11).
            </p>
        </div>
        <a href="/pos" class="btn-primary" style="width: auto; text-decoration: none;">
            <i class="fa-solid fa-plus"></i> Transaksi Baru
        </a>
    </div>

    <div class="metrics-grid" style="margin-bottom: 1.5rem;">
        <div class="metric-card">
            <div class="metric-icon-box icon-blue"><i class="fa-solid fa-receipt"></i></div>
            <div>
                <div class="metric-val"><?= $summary['total_orders'] ?></div>
                <div class="metric-label">Total Transaksi Tercatat</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box icon-green"><i class="fa-solid fa-sack-dollar"></i></div>
            <div>
                <div class="metric-val" style="font-size: 1.3rem;">Rp <?= number_format($summary['total_revenue'], 0, ',', '.') ?></div>
                <div class="metric-label">Total Omzet Penjualan</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box icon-purple"><i class="fa-solid fa-calendar-day"></i></div>
            <div>
                <div class="metric-val"><?= $summary['today_orders'] ?></div>
                <div class="metric-label">Transaksi Hari Ini</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box icon-amber"><i class="fa-solid fa-coins"></i></div>
            <div>
                <div class="metric-val" style="font-size: 1.3rem;">Rp <?= number_format($summary['today_revenue'], 0, ',', '.') ?></div>
                <div class="metric-label">Omzet Hari Ini</div>
            </div>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-table-list"></i> Daftar Transaksi Penjualan</h2>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Menampilkan maksimal 100 transaksi terbaru</span>
        </div>
        <div class="table-responsive">
            <table class="pos-table">
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Kasir</th>
                        <th>Total Tagihan</th>
                        <th>Tunai Bayar</th>
                        <th>Kembalian</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                Belum ada riwayat transaksi.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <?php $cashier = $ord->getUser(); ?>
                            <tr>
                                <td><strong style="color: var(--primary);"><?= htmlspecialchars($ord->getOrderId()) ?></strong></td>
                                <td><?= htmlspecialchars($ord->getOrderDate()) ?></td>
                                <td><?= htmlspecialchars($cashier ? $cashier->getFullName() : ('User #' . $ord->getUserId())) ?></td>
                                <td><strong>Rp <?= number_format($ord->getTotalAmount(), 0, ',', '.') ?></strong></td>
                                <td>Rp <?= number_format($ord->getPaidAmount(), 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($ord->getChangeAmount(), 0, ',', '.') ?></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button type="button" class="btn-mini btn-mini-blue"
                                        onclick="showOrderDetail('<?= htmlspecialchars($ord->getOrderId(), ENT_QUOTES) ?>')">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </button>
                                    <a href="/pos/receipt?order_id=<?= urlencode($ord->getOrderId()) ?>" target="_blank" class="btn-mini btn-mini-green" style="text-decoration: none;">
                                        <i class="fa-solid fa-file-pdf"></i> Struk PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<!-- Modal Detail Order -->
<div id="order-detail-modal" class="modal-backdrop" style="display: none;">
    <div class="modal-card" style="text-align: left; max-width: 520px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h2 style="font-size: 1.15rem; font-weight: 800;" id="od-title">Detail Transaksi</h2>
            <button type="button" class="btn-icon-remove" onclick="document.getElementById('order-detail-modal').style.display='none'">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="od-meta" style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;"></div>
        <table class="pos-table" style="margin-bottom: 1rem;">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody id="od-tbody"></tbody>
        </table>
        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border); padding-top: 0.85rem;">
            <strong id="od-total" style="font-size: 1.05rem;"></strong>
            <a href="#" id="od-pdf-btn" target="_blank" class="btn-primary" style="width: auto; padding: 0.6rem 1rem; text-decoration: none;">
                <i class="fa-solid fa-file-pdf"></i> Cetak Struk PDF
            </a>
        </div>
    </div>
</div>

<script>
async function showOrderDetail(orderId) {
    try {
        const res = await fetch('/orders/detail?order_id=' + encodeURIComponent(orderId));
        const data = await res.json();
        if (!data.success) return;

        const ord = data.order;
        document.getElementById('od-title').textContent = 'Detail ' + ord.order_id;
        document.getElementById('od-meta').textContent = `Waktu: ${ord.order_date} • Kasir: ${ord.user ? ord.user.full_name : '-'}`;

        const tbody = document.getElementById('od-tbody');
        tbody.innerHTML = '';
        (ord.items || []).forEach(it => {
            const name = it.item ? it.item.item_name : it.item_code;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${name} <small style="color: var(--text-muted);">(${it.item_code})</small></td>
                <td style="text-align: center;">${it.quantity}</td>
                <td style="text-align: right; font-weight: 700;">Rp ${Math.round(it.subtotal).toLocaleString('id-ID')}</td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('od-total').textContent = 'Total: Rp ' + Math.round(ord.total_amount).toLocaleString('id-ID');
        document.getElementById('od-pdf-btn').href = data.receipt_url;
        document.getElementById('order-detail-modal').style.display = 'flex';
    } catch (e) {
        alert('Gagal memuat detail transaksi.');
    }
}
</script>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>

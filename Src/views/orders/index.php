<?php
require_once __DIR__ . '/../layouts/header.php';
?>
<main class="main-container">
    <header class="page-hero">
        <div class="page-hero-main">
            <span class="page-hero-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
            <div>
                <h1>Riwayat Transaksi</h1>
                <p>Kelola transaksi penjualan dan pantau rekap omzet toko.</p>
            </div>
        </div>
        <div class="page-hero-actions">
            <a href="/pos" class="btn-primary"><i class="fa-solid fa-plus"></i> Transaksi Baru</a>
        </div>
    </header>

    <div class="stat-layout">
        <div class="stat-feature">
            <div>
                <div class="stat-feature-label"><i class="fa-solid fa-arrow-trend-up"></i> Total Omzet Penjualan</div>
                <div class="stat-feature-value">Rp <?= number_format($summary['total_revenue'], 0, ',', '.') ?></div>
                <div class="stat-feature-note">Akumulasi seluruh transaksi yang tercatat</div>
            </div>
            <div class="stat-feature-foot"><i class="fa-solid fa-sack-dollar"></i> Ringkasan pendapatan SmartKasir</div>
        </div>

        <div class="stat-quad">
            <div class="metric-card">
                <div class="metric-icon-box icon-blue"><i class="fa-solid fa-receipt"></i></div>
                <div>
                    <div class="metric-val"><?= $summary['total_orders'] ?></div>
                    <div class="metric-label">Total Transaksi</div>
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
                <div class="metric-icon-box icon-green"><i class="fa-solid fa-coins"></i></div>
                <div>
                    <div class="metric-val is-sm">Rp <?= number_format($summary['today_revenue'], 0, ',', '.') ?></div>
                    <div class="metric-label">Omzet Hari Ini</div>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon-box icon-amber"><i class="fa-solid fa-chart-column"></i></div>
                <div>
                    <div class="metric-val"><?= count($orders) ?></div>
                    <div class="metric-label">Transaksi Ditampilkan</div>
                </div>
            </div>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title"><i class="fa-solid fa-list-ul"></i> Daftar Transaksi Penjualan</h2>
                <p class="card-sub">Informasi pembayaran dan aktivitas transaksi terbaru (maksimal 100).</p>
            </div>
            <span class="pill-count"><?= count($orders) ?> Transaksi</span>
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
                        <th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" class="cell-empty">Belum ada riwayat transaksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <?php
                                $cashier = $ord->getUser();
                                $cashierName = $cashier ? $cashier->getFullName() : ('User #' . $ord->getUserId());
                            ?>
                            <tr>
                                <td><span class="id-chip"><?= htmlspecialchars($ord->getOrderId()) ?></span></td>
                                <td><span class="cell-time"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($ord->getOrderDate()) ?></span></td>
                                <td>
                                    <span class="cell-user">
                                        <span class="cell-user-dot"><?= htmlspecialchars(strtoupper(mb_substr($cashierName, 0, 1))) ?></span>
                                        <?= htmlspecialchars($cashierName) ?>
                                    </span>
                                </td>
                                <td class="cell-strong">Rp <?= number_format($ord->getTotalAmount(), 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($ord->getPaidAmount(), 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($ord->getChangeAmount(), 0, ',', '.') ?></td>
                                <td class="cell-right">
                                    <button type="button" class="btn-mini btn-mini-blue"
                                        onclick="showOrderDetail('<?= htmlspecialchars($ord->getOrderId(), ENT_QUOTES) ?>')">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </button>
                                    <a href="/pos/receipt?order_id=<?= urlencode($ord->getOrderId()) ?>" target="_blank" class="btn-mini btn-mini-green">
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
    <div class="modal-card modal-card-left" style="max-width: 520px;">
        <div class="modal-head">
            <h2 class="modal-title" id="od-title">Detail Transaksi</h2>
            <button type="button" class="btn-icon-remove" onclick="document.getElementById('order-detail-modal').style.display='none'">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="od-meta" class="modal-sub"></div>
        <table class="pos-table" style="margin-bottom: 1rem;">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="cell-center">Qty</th>
                    <th class="cell-right">Subtotal</th>
                </tr>
            </thead>
            <tbody id="od-tbody"></tbody>
        </table>
        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border); padding-top: 0.85rem;">
            <strong id="od-total" style="font-size: 1.05rem;"></strong>
            <a href="#" id="od-pdf-btn" target="_blank" class="btn-primary btn-auto">
                <i class="fa-solid fa-file-pdf"></i> Cetak Struk PDF
            </a>
        </div>
    </div>
</div>

<script>
function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

async function showOrderDetail(orderId) {
    try {
        const res = await fetch('/orders/detail?order_id=' + encodeURIComponent(orderId));
        const data = await res.json();
        if (!res.ok || !data.success) {
            alert(data.message || 'Gagal memuat detail transaksi.');
            return;
        }

        const ord = data.order;
        document.getElementById('od-title').textContent = 'Detail ' + ord.order_id;
        document.getElementById('od-meta').textContent = `Waktu: ${ord.order_date} • Kasir: ${ord.user ? ord.user.full_name : '-'}`;

        const tbody = document.getElementById('od-tbody');
        tbody.innerHTML = '';
        (ord.items || []).forEach(it => {
            const name = it.item ? it.item.item_name : it.item_code;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(name)} <small style="color: var(--text-muted);">(${escapeHtml(it.item_code)})</small></td>
                <td style="text-align: center;">${Number(it.quantity) || 0}</td>
                <td style="text-align: right; font-weight: 700;">Rp ${Math.round(Number(it.subtotal) || 0).toLocaleString('id-ID')}</td>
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

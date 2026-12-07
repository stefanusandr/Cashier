<?php
require_once __DIR__ . '/../layouts/header.php';
?>

<main class="main-container">
    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
            <i class="fa-solid <?= $flash['type'] === 'danger' ? 'fa-circle-exclamation' : ($flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-info') ?>"></i>
            <span><?= htmlspecialchars($flash['message']) ?></span>
        </div>
    <?php endif; ?>

    <!-- Hero Banner -->
    <header class="page-hero">
        <div class="page-hero-main">
            <span class="page-hero-icon"><i class="fa-solid fa-gauge"></i></span>
            <div>
                <h1>Halo, <?= htmlspecialchars($user['full_name']) ?>!</h1>
                <p>Anda masuk sebagai <strong><?= htmlspecialchars($user['role']) ?></strong> di <strong><?= htmlspecialchars($user['store_name']) ?></strong>.</p>
            </div>
        </div>
        <div class="page-hero-actions">
            <span class="page-hero-badge"><i class="fa-solid fa-database"></i> DB: <?= strtoupper($activeDriver) ?></span>
            <a href="/pos" class="btn-primary"><i class="fa-solid fa-cart-shopping"></i> Buka Kasir</a>
        </div>
    </header>

    <!-- Metrics Cards -->
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon-box icon-blue">
                <i class="fa-solid fa-box-open"></i>
            </div>
            <div>
                <div class="metric-val"><?= $itemCount ?></div>
                <div class="metric-label">Total Produk Terdaftar</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon-box icon-amber">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <div class="metric-val"><?= $lowStockCount ?></div>
                <div class="metric-label">Stok Menipis / Perlu Restock</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon-box icon-green">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div>
                <div class="metric-val"><?= $orderCount ?></div>
                <div class="metric-label">Riwayat Transaksi</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-icon-box icon-purple">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <div class="metric-val is-sm">Aktif</div>
                <div class="metric-label">Sesi Autentikasi (Sprint 1)</div>
            </div>
        </div>
    </div>

    <!-- Dashboard Content Grid -->
    <div class="dashboard-grid">
        <!-- Riwayat Transaksi Terbaru -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi Terbaru</h2>
                    <p class="card-sub">Ringkasan aktivitas penjualan terbaru</p>
                </div>
                <a href="/orders" class="btn-outline">Lihat semua <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="pos-table">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Waktu</th>
                            <th>Total Tagihan</th>
                            <th>Uang Bayar</th>
                            <th>Kembalian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="5" class="cell-empty">Belum ada transaksi tercatat.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td><span class="id-chip"><?= htmlspecialchars($ord->getOrderId()) ?></span></td>
                                    <td><span class="cell-time"><?= htmlspecialchars($ord->getOrderDate()) ?></span></td>
                                    <td class="cell-strong">Rp <?= number_format($ord->getTotalAmount(), 0, ',', '.') ?></td>
                                    <td>Rp <?= number_format($ord->getPaidAmount(), 0, ',', '.') ?></td>
                                    <td>Rp <?= number_format($ord->getChangeAmount(), 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Panel Aksi Cepat / Modul Sprint -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-compass"></i> Menu &amp; Sprint Navigasi</h2>
            </div>
            <div class="card-body">
                <div class="action-grid">
                    <a href="/pos" class="action-btn">
                        <div class="action-icon" style="color: var(--icon-green-fg);">
                            <i class="fa-solid fa-cart-shopping"></i>
                        </div>
                        <div>
                            <div>Kasir / Layar POS</div>
                            <small>Sprint 2 (Transaksi, Pembayaran &amp; Struk PDF)</small>
                        </div>
                    </a>

                    <a href="/items" class="action-btn">
                        <div class="action-icon" style="color: var(--icon-blue-fg);">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </div>
                        <div>
                            <div>Katalog Produk &amp; Stok</div>
                            <small>Sprint 3 Minggu 11 (Master Data &amp; Restock)</small>
                        </div>
                    </a>

                    <a href="/orders" class="action-btn">
                        <div class="action-icon" style="color: var(--icon-purple-fg);">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <div>
                            <div>Riwayat Transaksi &amp; Omzet</div>
                            <small>Sprint 3 Minggu 11 (Rekap &amp; Cetak Ulang PDF)</small>
                        </div>
                    </a>

                    <a href="/ai" class="action-btn">
                        <div class="action-icon" style="color: var(--primary-text);">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <div>
                            <div>SmartKasir AI Insights</div>
                            <small>Prediksi Restock, Jam Sibuk &amp; Asisten AI</small>
                        </div>
                    </a>

                    <div class="note-box">
                        <strong><i class="fa-solid fa-circle-check"></i> Status Progres (Minggu 11)</strong>
                        <p>Sprint 1 (Auth), Week 9 (Defensive Coding), Sprint 2 (POS &amp; Struk PDF), dan fitur Master Data Produk serta Riwayat Transaksi (Minggu 11) telah aktif dan terintegrasi.</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>

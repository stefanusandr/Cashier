<?php
require_once __DIR__ . '/../layouts/header.php';
?>
<main class="main-container">
    <div class="page-head-bar">
        <div>
            <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main);">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: var(--primary);"></i> SmartKasir AI Insights &amp; Asisten
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Prediksi kehabisan stok (Weighted Moving Average), analisis jam sibuk, dan asisten bisnis berbasis data toko.
            </p>
        </div>
        <div style="display: flex; gap: 0.6rem;">
            <a href="/pos" class="btn-outline"><i class="fa-solid fa-cart-shopping"></i> Layar POS</a>
            <a href="/items" class="btn-primary" style="width: auto; text-decoration: none;"><i class="fa-solid fa-boxes-stacked"></i> Kelola Stok</a>
        </div>
    </div>

    <!-- Ringkasan Eksekutif AI -->
    <div class="ai-summary-banner">
        <div class="ai-badge-chip"><i class="fa-solid fa-brain"></i> RINGKASAN ANALISIS AI</div>
        <p style="font-size: 0.95rem; line-height: 1.55; margin-top: 0.45rem; color: #eef2ff;">
            <?= htmlspecialchars($insights['executive_summary']) ?>
        </p>
    </div>

    <!-- Metrik AI -->
    <div class="metrics-grid" style="margin-bottom: 1.5rem;">
        <div class="metric-card">
            <div class="metric-icon-box icon-purple"><i class="fa-solid fa-basket-shopping"></i></div>
            <div>
                <div class="metric-val" style="font-size: 1.3rem;">Rp <?= number_format($insights['avg_basket'], 0, ',', '.') ?></div>
                <div class="metric-label">Rata-rata Nilai Struk</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box icon-blue"><i class="fa-solid fa-clock"></i></div>
            <div>
                <div class="metric-val"><?= $insights['peak_hour'] ? htmlspecialchars($insights['peak_hour']['hour']) : '-' ?></div>
                <div class="metric-label">Jam Sibuk Kasir</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box" style="background: var(--danger-light); color: var(--danger);"><i class="fa-solid fa-fire"></i></div>
            <div>
                <div class="metric-val"><?= $insights['critical_count'] ?></div>
                <div class="metric-label">Produk Stok Kritis (AI)</div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon-box icon-amber"><i class="fa-solid fa-bell"></i></div>
            <div>
                <div class="metric-val"><?= $insights['warning_count'] ?></div>
                <div class="metric-label">Perlu Rencana Restock</div>
            </div>
        </div>
    </div>

    <div class="ai-grid-top">
        <!-- Asisten Tanya Jawab AI -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-robot" style="color: var(--primary);"></i> SmartKasir AI Assistant</h2>
                <span class="badge-pill-muted">Lokal &amp; Real-time</span>
            </div>
            <div class="card-body">
                <div id="ai-chat-log" class="ai-chat-log">
                    <div class="ai-msg ai-msg-bot">
                        <strong>SmartKasir AI:</strong> Halo <?= htmlspecialchars($user['full_name']) ?>! Tanyakan apa saja tentang produk terlaris, prediksi restock, omzet, atau jam sibuk toko.
                    </div>
                </div>

                <div class="quick-cash-row" style="margin-bottom: 0.75rem;">
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Produk apa yang paling laris?')">Produk terlaris?</button>
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Barang apa yang harus segera di-restock?')">Saran restock?</button>
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Jam berapa toko paling ramai?')">Jam sibuk?</button>
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Berapa total omzet dan rata-rata transaksi?')">Ringkasan omzet?</button>
                </div>

                <form id="ai-ask-form" style="display: flex; gap: 0.5rem;" autocomplete="off">
                    <input type="text" id="ai-question-input" class="form-input form-input-plain" placeholder="Ketik pertanyaan Anda untuk AI..." required>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 0.75rem 1.2rem;">
                        <i class="fa-solid fa-paper-plane"></i> Tanya
                    </button>
                </form>
            </div>
        </section>

        <!-- Top Produk & Jam Sibuk -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-ranking-star" style="color: #f59e0b;"></i> Produk Terlaris &amp; Jam Ramai</h2>
            </div>
            <div class="card-body">
                <h3 style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.65rem; text-transform: uppercase;">Top 5 Produk Terjual</h3>
                <div style="display: flex; flex-direction: column; gap: 0.55rem; margin-bottom: 1.25rem;">
                    <?php
                    $maxQty = 1;
                    foreach ($insights['top_products'] as $tp) {
                        $maxQty = max($maxQty, (int)$tp['qty_sold']);
                    }
                    foreach ($insights['top_products'] as $tp):
                        $qty = (int)$tp['qty_sold'];
                        $pct = $maxQty > 0 ? round(($qty / $maxQty) * 100) : 0;
                    ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.82rem; margin-bottom: 0.2rem;">
                                <strong><?= htmlspecialchars($tp['item_name']) ?></strong>
                                <span><?= $qty ?> <?= htmlspecialchars($tp['unit']) ?> (Rp <?= number_format((float)$tp['revenue'], 0, ',', '.') ?>)</span>
                            </div>
                            <div class="ai-bar-track">
                                <div class="ai-bar-fill" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h3 style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.5rem; text-transform: uppercase;">Distribusi Jam Transaksi</h3>
                <?php if (empty($insights['hour_distribution'])): ?>
                    <p style="font-size: 0.82rem; color: var(--text-muted);">Belum ada data jam transaksi.</p>
                <?php else: ?>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                        <?php foreach ($insights['hour_distribution'] as $hb): ?>
                            <div class="ai-hour-chip">
                                <strong><?= htmlspecialchars($hb['hour']) ?></strong>
                                <span><?= $hb['orders'] ?> trx</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Tabel Prediksi Stok & Saran Restock AI -->
    <section class="card" style="margin-top: 1.5rem;">
        <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-chart-line" style="color: var(--primary);"></i> Prediksi Kehabisan Stok &amp; Rekomendasi Restock AI</h2>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Metode: Weighted Moving Average + Buffer 14 Hari</span>
        </div>
        <div class="table-responsive">
            <table class="pos-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Sisa Stok</th>
                        <th>Laju Jual / Hari</th>
                        <th>Estimasi Habis</th>
                        <th>Status AI</th>
                        <th>Saran Restock</th>
                        <th>Analisis Rekomendasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($insights['forecasts'] as $fc): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($fc['item_name']) ?></strong><br>
                                <small style="color: var(--text-muted);"><?= htmlspecialchars($fc['item_code']) ?></small>
                            </td>
                            <td><strong><?= $fc['stock_qty'] ?></strong> <?= htmlspecialchars($fc['unit']) ?></td>
                            <td><?= $fc['avg_daily_sales'] ?> / hari</td>
                            <td><strong><?= $fc['days_until_empty'] ?> hari</strong></td>
                            <td>
                                <span class="stock-tag <?= $fc['urgency'] === 'CRITICAL' ? 'stock-empty' : ($fc['urgency'] === 'WARNING' ? 'stock-low' : 'stock-ok') ?>">
                                    <?= htmlspecialchars($fc['urgency']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($fc['recommended_restock'] > 0): ?>
                                    <strong style="color: var(--primary);">+<?= $fc['recommended_restock'] ?> <?= htmlspecialchars($fc['unit']) ?></strong>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">Cukup</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.8rem; color: var(--text-secondary);"><?= htmlspecialchars($fc['reason']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
function appendChat(role, text) {
    const log = document.getElementById('ai-chat-log');
    const div = document.createElement('div');
    div.className = 'ai-msg ' + (role === 'user' ? 'ai-msg-user' : 'ai-msg-bot');
    const label = role === 'user' ? 'Anda:' : 'SmartKasir AI:';
    const strong = document.createElement('strong');
    strong.textContent = label + ' ';
    div.appendChild(strong);

    const span = document.createElement('span');
    span.style.whiteSpace = 'pre-line';
    span.textContent = text;
    div.appendChild(span);

    log.appendChild(div);
    log.scrollTop = log.scrollHeight;
}

async function sendQuestion(q) {
    const trimmed = q.trim();
    if (!trimmed) return;
    appendChat('user', trimmed);
    try {
        const res = await fetch('/ai/ask', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question: trimmed })
        });
        const data = await res.json();
        appendChat('bot', data.answer || 'Maaf, saya belum bisa memproses pertanyaan tersebut.');
    } catch (e) {
        appendChat('bot', 'Terjadi kesalahan koneksi saat menghubungi SmartKasir AI.');
    }
}

function askPreset(q) {
    document.getElementById('ai-question-input').value = q;
    sendQuestion(q);
    document.getElementById('ai-question-input').value = '';
}

document.getElementById('ai-ask-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const input = document.getElementById('ai-question-input');
    const q = input.value;
    input.value = '';
    sendQuestion(q);
});
</script>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>

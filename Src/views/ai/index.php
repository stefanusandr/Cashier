<?php
require_once __DIR__ . '/../layouts/header.php';
?>
<main class="main-container">
    <header class="page-hero">
        <div class="page-hero-main">
            <span class="page-hero-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
            <div>
                <h1>SmartKasir AI Insights &amp; Asisten</h1>
                <p>Prediksi kehabisan stok (Weighted Moving Average), analisis jam sibuk, dan asisten bisnis berbasis data toko.</p>
            </div>
        </div>
        <div class="page-hero-actions">
            <a href="/pos" class="btn-outline"><i class="fa-solid fa-cart-shopping"></i> Layar POS</a>
            <a href="/items" class="btn-primary"><i class="fa-solid fa-boxes-stacked"></i> Kelola Stok</a>
        </div>
    </header>

    <!-- Ringkasan Eksekutif AI -->
    <div class="ai-summary-banner">
        <div class="ai-badge-chip"><i class="fa-solid fa-brain"></i> RINGKASAN ANALISIS AI</div>
        <p>
            <?= htmlspecialchars($insights['executive_summary']) ?>
        </p>
    </div>

    <!-- Metrik AI -->
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon-box icon-purple"><i class="fa-solid fa-basket-shopping"></i></div>
            <div>
                <div class="metric-val is-sm">Rp <?= number_format($insights['avg_basket'], 0, ',', '.') ?></div>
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
            <div class="metric-icon-box icon-red"><i class="fa-solid fa-fire"></i></div>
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
                <h2 class="card-title"><i class="fa-solid fa-robot"></i> SmartKasir AI Assistant</h2>
                <span class="badge-pill-muted">Lokal &amp; Real-time</span>
            </div>
            <div class="card-body">
                <div id="ai-chat-log" class="ai-chat-log">
                    <div class="ai-msg ai-msg-bot">
                        <strong>SmartKasir AI:</strong> Halo <?= htmlspecialchars($user['full_name']) ?>! Tanyakan apa saja tentang produk terlaris, prediksi restock, omzet, atau jam sibuk toko.
                    </div>
                </div>

                <div class="chip-row">
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Produk apa yang paling laris?')">Produk terlaris?</button>
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Barang apa yang harus segera di-restock?')">Saran restock?</button>
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Jam berapa toko paling ramai?')">Jam sibuk?</button>
                    <button type="button" class="quick-cash-btn" onclick="askPreset('Berapa total omzet dan rata-rata transaksi?')">Ringkasan omzet?</button>
                </div>

                <form id="ai-ask-form" class="ai-ask-form" autocomplete="off">
                    <input type="text" id="ai-question-input" class="form-input form-input-plain" placeholder="Ketik pertanyaan Anda untuk AI..." required>
                    <button type="submit" class="btn-primary">
                        <i class="fa-solid fa-paper-plane"></i> Tanya
                    </button>
                </form>
            </div>
        </section>

        <!-- Top Produk & Jam Sibuk -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fa-solid fa-ranking-star"></i> Produk Terlaris &amp; Jam Ramai</h2>
            </div>
            <div class="card-body">
                <h3 class="ai-block-title">Top 5 Produk Terjual</h3>
                <div class="ai-rank-list">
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
                            <div class="ai-rank-row">
                                <strong><?= htmlspecialchars($tp['item_name']) ?></strong>
                                <span><?= $qty ?> <?= htmlspecialchars($tp['unit']) ?> (Rp <?= number_format((float)$tp['revenue'], 0, ',', '.') ?>)</span>
                            </div>
                            <div class="ai-bar-track">
                                <div class="ai-bar-fill" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h3 class="ai-block-title">Distribusi Jam Transaksi</h3>
                <?php if (empty($insights['hour_distribution'])): ?>
                    <p class="card-meta">Belum ada data jam transaksi.</p>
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
    <section class="card section-gap">
        <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-chart-line"></i> Prediksi Kehabisan Stok &amp; Rekomendasi Restock AI</h2>
            <span class="pill-count">Weighted Moving Average + Buffer 14 Hari</span>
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
                                <small class="table-note"><?= htmlspecialchars($fc['item_code']) ?></small>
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
                                    <strong class="cell-accent">+<?= $fc['recommended_restock'] ?> <?= htmlspecialchars($fc['unit']) ?></strong>
                                <?php else: ?>
                                    <span class="cell-muted">Cukup</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-wrap"><?= htmlspecialchars($fc['reason']) ?></td>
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

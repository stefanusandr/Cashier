<?php
namespace SmartKasir\Services;

use SmartKasir\Config\Database;
use SmartKasir\Models\Item;
use PDO;

/**
 * Class AIService
 * Menyediakan fitur kecerdasan buatan & analitik prediktif berbasis data lokal SmartKasir:
 * 1. Prediksi kehabisan stok & rekomendasi restock (Weighted Moving Average + Safety Buffer).
 * 2. Rekomendasi Cross-Selling keranjang kasir (Market Basket Co-occurrence / Confidence).
 * 3. SmartKasir AI Assistant (Ringkasan bisnis, jam sibuk, & tanya-jawab bahasa alami).
 */
class AIService
{
    /**
     * Menghitung prediksi kehabisan stok dan rekomendasi jumlah restock untuk setiap produk.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getStockForecasts(): array
    {
        $pdo = Database::getConnection();
        $items = Item::getAll();

        // Hitung rentang hari aktif histori transaksi untuk normalisasi laju penjualan harian
        $spanRow = $pdo->query("
            SELECT 
                MIN(DATE(order_date)) AS min_date,
                MAX(DATE(order_date)) AS max_date
            FROM orders
        ")->fetch();

        $activeDays = 7;
        if (!empty($spanRow['min_date']) && !empty($spanRow['max_date'])) {
            $d1 = strtotime((string)$spanRow['min_date']);
            $d2 = strtotime((string)$spanRow['max_date']);
            if ($d1 !== false && $d2 !== false) {
                $activeDays = max(1, (int)floor(($d2 - $d1) / 86400) + 1);
            }
        }
        $windowDays = min(30, max(3, $activeDays));

        // Ambil total qty terjual per item dari order_details
        $salesRows = $pdo->query("
            SELECT od.item_code, COALESCE(SUM(od.quantity), 0) AS total_sold, COUNT(DISTINCT od.order_id) AS order_hits
            FROM order_details od
            GROUP BY od.item_code
        ")->fetchAll();

        $salesMap = [];
        foreach ($salesRows as $r) {
            $salesMap[$r['item_code']] = [
                'total_sold' => (int)$r['total_sold'],
                'order_hits' => (int)$r['order_hits'],
            ];
        }

        // Ambil penjualan terbaru (7 hari terakhir dari tanggal order terbaru) untuk Weighted Moving Average
        $maxDateStr = !empty($spanRow['max_date']) ? (string)$spanRow['max_date'] : date('Y-m-d');
        $cutoffTs = strtotime($maxDateStr . ' -7 days');
        $cutoffDate = $cutoffTs !== false ? date('Y-m-d', $cutoffTs) : date('Y-m-d', strtotime('-7 days'));

        $stmtRecent = $pdo->prepare("
            SELECT od.item_code, COALESCE(SUM(od.quantity), 0) AS recent_sold
            FROM order_details od
            INNER JOIN orders o ON o.order_id = od.order_id
            WHERE DATE(o.order_date) >= ?
            GROUP BY od.item_code
        ");
        $stmtRecent->execute([$cutoffDate]);
        $recentSalesRows = $stmtRecent->fetchAll();

        $recentMap = [];
        foreach ($recentSalesRows as $r) {
            $recentMap[$r['item_code']] = (int)$r['recent_sold'];
        }

        $forecasts = [];
        foreach ($items as $item) {
            $code = $item->getItemCode();
            $stock = $item->getStockQty();
            $minStock = $item->getMinStock();

            $totalSold = $salesMap[$code]['total_sold'] ?? 0;
            $recentSold = $recentMap[$code] ?? 0;

            // Weighted Moving Average: 60% laju 7 hari terakhir + 40% laju keseluruhan periode
            $overallDaily = $totalSold > 0 ? ($totalSold / $windowDays) : 0.0;
            $recentDaily = $recentSold > 0 ? ($recentSold / 7.0) : 0.0;
            $wmaDaily = ($recentDaily * 0.6) + ($overallDaily * 0.4);

            // Fallback baseline minimal jika belum banyak histori transaksi agar prediksi tetap informatif
            $effectiveDaily = $wmaDaily > 0 ? round($wmaDaily, 2) : max(0.5, round($minStock * 0.15, 2));
            $daysLeft = $stock <= 0 ? 0.0 : round($stock / $effectiveDaily, 1);

            // Target stok 14 hari + buffer min_stock
            $targetStock = (int)ceil(($effectiveDaily * 14) + $minStock);
            $recommendedRestock = max(0, $targetStock - $stock);

            if ($stock <= 0 || $stock <= $minStock || $daysLeft <= 3.0) {
                $urgency = 'CRITICAL';
            } elseif ($daysLeft <= 7.0 || $stock <= ($minStock * 1.5)) {
                $urgency = 'WARNING';
            } else {
                $urgency = 'SAFE';
            }

            if ($stock <= 0) {
                $reason = "Stok habis! Segera restock minimal +{$recommendedRestock} {$item->getUnit()} untuk kebutuhan 14 hari.";
            } elseif ($urgency === 'CRITICAL') {
                $reason = "Diprediksi habis dalam ±{$daysLeft} hari (laju {$effectiveDaily}/hari). Disarankan restock +{$recommendedRestock} {$item->getUnit()}.";
            } elseif ($urgency === 'WARNING') {
                $reason = "Stok cukup untuk ±{$daysLeft} hari. Rencanakan pengadaan +{$recommendedRestock} {$item->getUnit()} minggu ini.";
            } else {
                $reason = "Persediaan aman untuk ±{$daysLeft} hari ke depan (laju {$effectiveDaily}/hari).";
            }

            $forecasts[] = [
                'item_code' => $code,
                'item_name' => $item->getItemName(),
                'unit' => $item->getUnit(),
                'stock_qty' => $stock,
                'min_stock' => $minStock,
                'total_sold' => $totalSold,
                'avg_daily_sales' => $effectiveDaily,
                'days_until_empty' => $daysLeft,
                'recommended_restock' => $recommendedRestock,
                'urgency' => $urgency,
                'reason' => $reason,
            ];
        }

        // Urutkan berdasarkan tingkat urgensi paling tinggi lalu sisa hari paling sedikit
        $priority = ['CRITICAL' => 0, 'WARNING' => 1, 'SAFE' => 2];
        usort($forecasts, function ($a, $b) use ($priority) {
            $pa = $priority[$a['urgency']] ?? 9;
            $pb = $priority[$b['urgency']] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return $a['days_until_empty'] <=> $b['days_until_empty'];
        });

        return $forecasts;
    }

    /**
     * Memberikan rekomendasi produk pendamping (Cross-Selling) untuk keranjang POS
     * menggunakan analisis Market Basket Co-occurrence + fallback Popularity.
     *
     * @param string[] $cartItemCodes
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getCartRecommendations(array $cartItemCodes, int $limit = 3): array
    {
        $cleanCodes = array_values(array_unique(array_filter(array_map(
            fn($c) => strtoupper(trim((string)$c)),
            $cartItemCodes
        ))));

        if (empty($cleanCodes)) {
            return [];
        }

        $pdo = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($cleanCodes), '?'));

        // Hitung jumlah order yang memuat item di keranjang
        $stmtBase = $pdo->prepare("
            SELECT COUNT(DISTINCT order_id)
            FROM order_details
            WHERE item_code IN ($placeholders)
        ");
        $stmtBase->execute($cleanCodes);
        $baseOrderCount = max(1, (int)$stmtBase->fetchColumn());

        // Cari item lain yang sering dibeli bersamaan pada order yang sama
        $sqlCo = "
            SELECT 
                od2.item_code,
                i.item_name,
                i.unit,
                i.unit_price,
                i.stock_qty,
                COUNT(DISTINCT od2.order_id) AS pair_count,
                SUM(od2.quantity) AS pair_qty
            FROM order_details od1
            INNER JOIN order_details od2 ON od1.order_id = od2.order_id
            INNER JOIN items i ON i.item_code = od2.item_code
            WHERE od1.item_code IN ($placeholders)
              AND od2.item_code NOT IN ($placeholders)
              AND i.stock_qty > 0
            GROUP BY od2.item_code, i.item_name, i.unit, i.unit_price, i.stock_qty
            ORDER BY pair_count DESC, pair_qty DESC
            LIMIT ?
        ";

        $stmtCo = $pdo->prepare($sqlCo);
        $params = array_merge($cleanCodes, $cleanCodes);
        $idx = 1;
        foreach ($params as $p) {
            $stmtCo->bindValue($idx++, $p);
        }
        $stmtCo->bindValue($idx, $limit, PDO::PARAM_INT);
        $stmtCo->execute();

        $recommendations = [];
        $usedCodes = $cleanCodes;

        while ($row = $stmtCo->fetch()) {
            $confidence = min(98, (int)round(((int)$row['pair_count'] / $baseOrderCount) * 100));
            $usedCodes[] = $row['item_code'];
            $recommendations[] = [
                'item_code' => $row['item_code'],
                'item_name' => $row['item_name'],
                'unit' => $row['unit'],
                'unit_price' => (float)$row['unit_price'],
                'stock_qty' => (int)$row['stock_qty'],
                'confidence' => max(25, $confidence),
                'strategy' => 'ASSOCIATION',
                'reason' => "Sering dibeli bersamaan ({$confidence}% kecocokan keranjang)",
            ];
        }

        // Fallback Popularity: jika belum cukup dari co-occurrence, lengkapi dengan produk terlaris
        if (count($recommendations) < $limit) {
            $needed = $limit - count($recommendations);
            $exclPh = implode(',', array_fill(0, count($usedCodes), '?'));
            $sqlPop = "
                SELECT 
                    i.item_code, i.item_name, i.unit, i.unit_price, i.stock_qty,
                    COALESCE(SUM(od.quantity), 0) AS total_sold
                FROM items i
                LEFT JOIN order_details od ON od.item_code = i.item_code
                WHERE i.item_code NOT IN ($exclPh)
                  AND i.stock_qty > 0
                GROUP BY i.item_code, i.item_name, i.unit, i.unit_price, i.stock_qty
                ORDER BY total_sold DESC, i.stock_qty DESC
                LIMIT ?
            ";
            $stmtPop = $pdo->prepare($sqlPop);
            $idx = 1;
            foreach ($usedCodes as $uc) {
                $stmtPop->bindValue($idx++, $uc);
            }
            $stmtPop->bindValue($idx, $needed, PDO::PARAM_INT);
            $stmtPop->execute();

            while ($row = $stmtPop->fetch()) {
                $sold = (int)$row['total_sold'];
                $recommendations[] = [
                    'item_code' => $row['item_code'],
                    'item_name' => $row['item_name'],
                    'unit' => $row['unit'],
                    'unit_price' => (float)$row['unit_price'],
                    'stock_qty' => (int)$row['stock_qty'],
                    'confidence' => $sold > 0 ? 75 : 60,
                    'strategy' => 'POPULARITY',
                    'reason' => $sold > 0
                        ? "Menu favorit pelanggan ({$sold} terjual) — cocok ditawarkan sebagai add-on"
                        : "Stok tersedia melimpah — cocok ditawarkan ke pelanggan",
                ];
            }
        }

        return $recommendations;
    }

    /**
     * Menghasilkan insight analitik penjualan, jam sibuk, produk terlaris, dan ringkasan eksekutif AI.
     *
     * @return array<string, mixed>
     */
    public function getBusinessInsights(): array
    {
        $pdo = Database::getConnection();

        $totals = $pdo->query("
            SELECT 
                COUNT(*) AS total_orders,
                COALESCE(SUM(total_amount), 0) AS total_revenue,
                COALESCE(AVG(total_amount), 0) AS avg_basket
            FROM orders
        ")->fetch();

        $topProducts = $pdo->query("
            SELECT 
                i.item_code,
                i.item_name,
                i.unit,
                COALESCE(SUM(od.quantity), 0) AS qty_sold,
                COALESCE(SUM(od.subtotal), 0) AS revenue
            FROM items i
            LEFT JOIN order_details od ON od.item_code = i.item_code
            GROUP BY i.item_code, i.item_name, i.unit
            ORDER BY qty_sold DESC, revenue DESC
            LIMIT 5
        ")->fetchAll();

        // Analisis jam sibuk (kompatibel SQLite & MySQL dengan substr/HOUR di PHP)
        $orderDates = $pdo->query("SELECT order_date, total_amount FROM orders")->fetchAll();
        $hourBuckets = [];
        foreach ($orderDates as $row) {
            $ts = strtotime((string)$row['order_date']);
            if ($ts === false) {
                continue;
            }
            $h = date('H', $ts);
            if (!isset($hourBuckets[$h])) {
                $hourBuckets[$h] = ['hour' => $h . ':00', 'orders' => 0, 'revenue' => 0.0];
            }
            $hourBuckets[$h]['orders']++;
            $hourBuckets[$h]['revenue'] += (float)$row['total_amount'];
        }
        ksort($hourBuckets);

        $peakHour = null;
        foreach ($hourBuckets as $bucket) {
            if ($peakHour === null || $bucket['orders'] > $peakHour['orders']) {
                $peakHour = $bucket;
            }
        }

        $forecasts = $this->getStockForecasts();
        $criticalItems = array_values(array_filter($forecasts, fn($f) => $f['urgency'] === 'CRITICAL'));
        $warningItems = array_values(array_filter($forecasts, fn($f) => $f['urgency'] === 'WARNING'));

        $bestProd = $topProducts[0] ?? null;
        $avgBasket = (float)($totals['avg_basket'] ?? 0);
        $totalOrders = (int)($totals['total_orders'] ?? 0);
        $totalRevenue = (float)($totals['total_revenue'] ?? 0);

        $summaryParts = [];
        if ($totalOrders > 0 && $bestProd) {
            $summaryParts[] = "Tercatat {$totalOrders} transaksi dengan total omzet Rp " . number_format($totalRevenue, 0, ',', '.') .
                " (rata-rata Rp " . number_format($avgBasket, 0, ',', '.') . " per struk).";
            $summaryParts[] = "Produk paling laris adalah {$bestProd['item_name']} ({$bestProd['qty_sold']} {$bestProd['unit']} terjual).";
        } else {
            $summaryParts[] = "Belum ada transaksi penjualan yang tercatat; lakukan transaksi di Layar POS agar AI dapat mempelajari pola belanja.";
        }
        if ($peakHour) {
            $summaryParts[] = "Jam sibuk kasir terdeteksi pada pukul {$peakHour['hour']} ({$peakHour['orders']} transaksi).";
        }
        if (!empty($criticalItems)) {
            $names = implode(', ', array_map(fn($x) => $x['item_name'], array_slice($criticalItems, 0, 3)));
            $summaryParts[] = "Perhatian: " . count($criticalItems) . " produk berada pada status stok kritis ({$names}).";
        } else {
            $summaryParts[] = "Seluruh stok produk saat ini berada dalam kondisi terkendali.";
        }

        return [
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'avg_basket' => $avgBasket,
            'top_products' => $topProducts,
            'hour_distribution' => array_values($hourBuckets),
            'peak_hour' => $peakHour,
            'forecasts' => $forecasts,
            'critical_count' => count($criticalItems),
            'warning_count' => count($warningItems),
            'executive_summary' => implode(' ', $summaryParts),
        ];
    }

    /**
     * Menjawab pertanyaan bahasa alami kasir/admin berdasarkan data riil toko (Rule+NLP Intent Engine).
     *
     * @param string $question
     * @return array{answer: string, intent: string, suggestions: string[]}
     */
    public function answerBusinessQuestion(string $question): array
    {
        $q = mb_strtolower(trim($question));
        if ($q === '') {
            return [
                'intent' => 'EMPTY',
                'answer' => 'Silakan ketik pertanyaan Anda tentang stok, produk terlaris, omzet, atau jam sibuk toko.',
                'suggestions' => [
                    'Produk apa yang paling laris?',
                    'Barang apa yang harus segera di-restock?',
                    'Jam berapa toko paling ramai?',
                    'Berapa total omzet dan rata-rata transaksi?',
                ],
            ];
        }

        $insights = $this->getBusinessInsights();

        // Intent 1: Restock / Stok Kritis / Menipis
        if (preg_match('/(restock|habis|kritis|menipis|stok|beli|kulak|persediaan)/', $q)) {
            $urgent = array_values(array_filter(
                $insights['forecasts'],
                fn($f) => in_array($f['urgency'], ['CRITICAL', 'WARNING'], true)
            ));

            if (empty($urgent)) {
                return [
                    'intent' => 'RESTOCK_ADVICE',
                    'answer' => 'Saat ini seluruh stok produk terpantau aman dan belum ada item yang mendesak untuk di-restock.',
                    'suggestions' => ['Produk apa yang paling laris?', 'Berapa total omzet dan rata-rata transaksi?'],
                ];
            }

            $lines = ["Berdasarkan prediksi laju penjualan & batas minimum stok, berikut prioritas restock:"];
            foreach (array_slice($urgent, 0, 5) as $idx => $u) {
                $num = $idx + 1;
                $lines[] = "{$num}. [{$u['urgency']}] {$u['item_name']} (sisa {$u['stock_qty']} {$u['unit']}, estimasi habis ±{$u['days_until_empty']} hari) -> saran restock +{$u['recommended_restock']} {$u['unit']}.";
            }

            return [
                'intent' => 'RESTOCK_ADVICE',
                'answer' => implode("\n", $lines),
                'suggestions' => ['Produk apa yang paling laris?', 'Jam berapa toko paling ramai?'],
            ];
        }

        // Intent 2: Produk Terlaris / Favorit
        if (preg_match('/(laris|laku|favorit|teratas|top|terbanyak|best)/', $q)) {
            $top = $insights['top_products'];
            if (empty($top) || (int)$top[0]['qty_sold'] === 0) {
                return [
                    'intent' => 'TOP_PRODUCTS',
                    'answer' => 'Belum ada data penjualan yang cukup untuk menentukan produk terlaris.',
                    'suggestions' => ['Barang apa yang harus segera di-restock?'],
                ];
            }

            $lines = ["Peringkat produk paling laris di SmartKasir:"];
            foreach (array_slice($top, 0, 3) as $idx => $p) {
                $num = $idx + 1;
                $rev = number_format((float)$p['revenue'], 0, ',', '.');
                $lines[] = "{$num}. {$p['item_name']} — terjual {$p['qty_sold']} {$p['unit']} (kontribusi Rp {$rev}).";
            }

            return [
                'intent' => 'TOP_PRODUCTS',
                'answer' => implode("\n", $lines),
                'suggestions' => ['Barang apa yang harus segera di-restock?', 'Jam berapa toko paling ramai?'],
            ];
        }

        // Intent 3: Jam Sibuk / Ramai
        if (preg_match('/(jam|sibuk|ramai|waktu|kapan|puncak|peak)/', $q)) {
            $peak = $insights['peak_hour'];
            if (!$peak) {
                return [
                    'intent' => 'PEAK_HOUR',
                    'answer' => 'Belum ada data waktu transaksi untuk memetakan jam sibuk.',
                    'suggestions' => ['Berapa total omzet dan rata-rata transaksi?'],
                ];
            }
            $rev = number_format((float)$peak['revenue'], 0, ',', '.');
            return [
                'intent' => 'PEAK_HOUR',
                'answer' => "Jam sibuk kasir tercatat pada pukul {$peak['hour']} dengan {$peak['orders']} transaksi (total Rp {$rev}). Pastikan stok minuman/makanan favorit siap sebelum jam tersebut.",
                'suggestions' => ['Produk apa yang paling laris?', 'Barang apa yang harus segera di-restock?'],
            ];
        }

        // Intent 4: Omzet / Penjualan / Rata-rata
        if (preg_match('/(omzet|omset|pendapatan|penjualan|total|transaksi|rata|untung|revenue)/', $q)) {
            $totRev = number_format((float)$insights['total_revenue'], 0, ',', '.');
            $avgB = number_format((float)$insights['avg_basket'], 0, ',', '.');
            return [
                'intent' => 'REVENUE_SUMMARY',
                'answer' => "Total omzet tercatat sebesar Rp {$totRev} dari {$insights['total_orders']} transaksi, dengan rata-rata nilai belanja (average basket size) Rp {$avgB} per struk.",
                'suggestions' => ['Produk apa yang paling laris?', 'Jam berapa toko paling ramai?'],
            ];
        }

        // Default fallback: Ringkasan Eksekutif AI
        return [
            'intent' => 'EXECUTIVE_SUMMARY',
            'answer' => $insights['executive_summary'],
            'suggestions' => [
                'Produk apa yang paling laris?',
                'Barang apa yang harus segera di-restock?',
                'Jam berapa toko paling ramai?',
                'Berapa total omzet dan rata-rata transaksi?',
            ],
        ];
    }
}

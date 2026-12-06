<?php
namespace SmartKasir\Services;

use SmartKasir\Models\Order;
use SmartKasir\Models\OrderDetail;
use SmartKasir\Config\Database;
use Exception;
use PDO;

/**
 * Class TransactionService
 * Mengelola kalkulasi subtotal, total tagihan, validasi pembayaran tunai,
 * serta eksekusi transaksi basis data ACID untuk POS (Sprint 2 - SKPL-F04, F05, F06, NFR-REL-01).
 */
class TransactionService
{
    private ProductService $productService;

    public function __construct(?ProductService $productService = null)
    {
        $this->productService = $productService ?? new ProductService();
    }

    /**
     * Menghitung subtotal dari harga satuan dikalikan kuantitas (SKPL-F04).
     */
    public function calculateSubtotal(float $unitPrice, int $qty): float
    {
        if ($qty <= 0) {
            return 0.0;
        }
        return round($unitPrice * $qty, 2);
    }

    /**
     * Menjumlahkan seluruh subtotal belanjaan menjadi total belanja akhir (SKPL-F05).
     *
     * @param OrderDetail[]|array $cartItems
     * @return float
     */
    public function calculateGrandTotal(array $cartItems): float
    {
        $total = 0.0;
        foreach ($cartItems as $item) {
            if ($item instanceof OrderDetail) {
                $total += $item->getSubtotal();
            } elseif (is_array($item) && isset($item['subtotal'])) {
                $total += (float)$item['subtotal'];
            }
        }
        return round($total, 2);
    }

    /**
     * Memvalidasi apakah uang bayar cukup untuk melunasi total belanja (SKPL-F06).
     */
    public function validatePayment(float $grandTotal, float $paidAmount): bool
    {
        return $paidAmount >= $grandTotal && $grandTotal >= 0;
    }

    /**
     * Menghitung nominal kembalian yang harus diserahkan ke pelanggan (SKPL-F06).
     */
    public function calculateChange(float $grandTotal, float $paidAmount): float
    {
        if (!$this->validatePayment($grandTotal, $paidAmount)) {
            return 0.0;
        }
        return round($paidAmount - $grandTotal, 2);
    }

    /**
     * Membuat ID transaksi unik berformat TRX-YYYYMMDD-XXXX.
     */
    public function generateNextOrderId(): string
    {
        $pdo = Database::getConnection();
        $datePrefix = 'TRX-' . date('Ymd') . '-';
        $stmt = $pdo->prepare("SELECT order_id FROM orders WHERE order_id LIKE ? ORDER BY order_id DESC LIMIT 1");
        $stmt->execute([$datePrefix . '%']);
        $lastId = $stmt->fetchColumn();

        $nextSeq = 1;
        if (is_string($lastId) && preg_match('/-(\d{4})$/', $lastId, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        }

        return $datePrefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Memvalidasi input keranjang dan nominal bayar secara defensif (Week 9),
     * lalu mengeksekusi penyimpanan transaksi ACID (Sprint 2).
     *
     * @param int $userId
     * @param array $rawCartItems [['item_code' => string, 'quantity' => mixed], ...]
     * @param mixed $rawPaidAmount
     * @return array{success: bool, message: string, order?: Order}
     */
    public function processCheckout(int $userId, array $rawCartItems, $rawPaidAmount): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Sesi kasir tidak valid. Silakan login kembali.'];
        }

        if (empty($rawCartItems)) {
            return ['success' => false, 'message' => 'Keranjang belanja masih kosong. Tambahkan minimal 1 produk.'];
        }

        // Gabungkan item yang sama dan validasi tipe kuantitas
        $aggregated = [];
        foreach ($rawCartItems as $entry) {
            if (!is_array($entry)) {
                return ['success' => false, 'message' => 'Format data keranjang tidak valid.'];
            }

            $code = trim((string)($entry['item_code'] ?? ''));
            $rawQty = $entry['quantity'] ?? null;

            if ($code === '') {
                return ['success' => false, 'message' => 'Kode barang tidak boleh kosong.'];
            }

            if ($rawQty === null || $rawQty === '' || !is_numeric($rawQty)) {
                return ['success' => false, 'message' => "Format kuantitas untuk kode [{$code}] tidak valid, masukkan angka bulat."];
            }

            $qtyFloat = (float)$rawQty;
            if (floor($qtyFloat) !== $qtyFloat) {
                return ['success' => false, 'message' => "Kuantitas untuk [{$code}] harus berupa bilangan bulat utuh."];
            }

            $qty = (int)$qtyFloat;
            if ($qty < 0) {
                return ['success' => false, 'message' => "Kuantitas untuk [{$code}] tidak boleh berupa angka negatif!"];
            }
            if ($qty === 0) {
                return ['success' => false, 'message' => "Kuantitas belanja untuk [{$code}] minimal 1 unit!"];
            }

            $aggregated[$code] = ($aggregated[$code] ?? 0) + $qty;
        }

        $details = [];
        foreach ($aggregated as $code => $qty) {
            $item = $this->productService->getItem($code);
            if (!$item) {
                return ['success' => false, 'message' => "Produk dengan kode [{$code}] tidak ditemukan di katalog toko."];
            }

            if (!$item->canDeduct($qty)) {
                return [
                    'success' => false,
                    'message' => "Stok untuk '{$item->getItemName()}' tidak mencukupi! Sisa stok tersedia {$item->getStockQty()} {$item->getUnit()}."
                ];
            }

            $subtotal = $this->calculateSubtotal($item->getUnitPrice(), $qty);
            $detail = new OrderDetail(null, '', $code, $qty, $subtotal);
            $detail->setItem($item);
            $details[] = $detail;
        }

        $grandTotal = $this->calculateGrandTotal($details);

        if ($rawPaidAmount === null || $rawPaidAmount === '' || !is_numeric($rawPaidAmount)) {
            return ['success' => false, 'message' => 'Nominal uang pembayaran wajib diisi dengan angka yang valid!'];
        }

        $paidAmount = round((float)$rawPaidAmount, 2);
        if (!is_finite($paidAmount) || $paidAmount < 0) {
            return ['success' => false, 'message' => 'Nominal pembayaran tunai tidak boleh bernilai negatif!'];
        }

        if (!$this->validatePayment($grandTotal, $paidAmount)) {
            $shortfall = number_format($grandTotal - $paidAmount, 0, ',', '.');
            return [
                'success' => false,
                'message' => "Uang pembayaran kurang! Kurang Rp {$shortfall} lagi untuk melunasi transaksi."
            ];
        }

        $changeAmount = $this->calculateChange($grandTotal, $paidAmount);
        $orderId = $this->generateNextOrderId();

        $order = new Order(
            $orderId,
            date('Y-m-d H:i:s'),
            $userId,
            $grandTotal,
            $paidAmount,
            $changeAmount
        );
        foreach ($details as $detail) {
            $detail->setOrderId($orderId);
            $order->addItem($detail);
        }

        try {
            $this->commitTransaction($order);
            return [
                'success' => true,
                'message' => "Transaksi {$orderId} berhasil disimpan.",
                'order' => $order,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Transaksi gagal diproses: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Mengambil ringkasan omzet transaksi untuk halaman riwayat (Week 11 - SKPL-F09).
     */
    public function getSalesSummary(): array
    {
        $pdo = Database::getConnection();
        $row = $pdo->query("
            SELECT 
                COUNT(*) AS total_orders,
                COALESCE(SUM(total_amount), 0) AS total_revenue
            FROM orders
        ")->fetch();

        $today = date('Y-m-d');
        $stmtToday = $pdo->prepare("
            SELECT 
                COUNT(*) AS today_orders,
                COALESCE(SUM(total_amount), 0) AS today_revenue
            FROM orders
            WHERE DATE(order_date) = ?
        ");
        $stmtToday->execute([$today]);
        $todayRow = $stmtToday->fetch();

        return [
            'total_orders' => (int)($row['total_orders'] ?? 0),
            'total_revenue' => (float)($row['total_revenue'] ?? 0),
            'today_orders' => (int)($todayRow['today_orders'] ?? 0),
            'today_revenue' => (float)($todayRow['today_revenue'] ?? 0),
        ];
    }

    /**
     * Menjalankan penyimpanan transaksi menggunakan mekanisme ACID Database Transaction (NFR-REL-01).
     * Memasukkan data ke tabel orders, order_details, dan memotong stock_qty.
     *
     * @param Order $order
     * @return bool
     * @throws Exception
     */
    public function commitTransaction(Order $order): bool
    {
        if (empty($order->getItems())) {
            throw new Exception('Order tidak memiliki item belanja.');
        }

        if (!$this->validatePayment($order->getTotalAmount(), $order->getPaidAmount())) {
            throw new Exception('Nominal pembayaran kurang dari total tagihan.');
        }

        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            // 1. Simpan Header Order
            $stmtOrder = $pdo->prepare("
                INSERT INTO orders (order_id, order_date, user_id, total_amount, paid_amount, change_amount)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtOrder->execute([
                $order->getOrderId(),
                $order->getOrderDate(),
                $order->getUserId(),
                $order->getTotalAmount(),
                $order->getPaidAmount(),
                $order->getChangeAmount()
            ]);

            // 2. Simpan setiap detail dan potong stok
            $stmtDetail = $pdo->prepare("
                INSERT INTO order_details (order_id, item_code, quantity, subtotal)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($order->getItems() as $detail) {
                $stmtDetail->execute([
                    $order->getOrderId(),
                    $detail->getItemCode(),
                    $detail->getQuantity(),
                    $detail->getSubtotal()
                ]);

                // Potong stok produk
                $item = $this->productService->getItem($detail->getItemCode());
                if (!$item || !$item->canDeduct($detail->getQuantity())) {
                    throw new Exception("Stok untuk produk '{$detail->getItemCode()}' tidak mencukupi.");
                }

                $this->productService->updateStock(
                    $detail->getItemCode(),
                    -$detail->getQuantity(),
                    'SALE',
                    $order->getOrderId()
                );
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

<?php
namespace SmartKasir\Services;

use SmartKasir\Models\Item;
use SmartKasir\Models\StockLog;
use SmartKasir\Config\Database;
use PDO;

/**
 * Class ProductService
 * Menangani logika bisnis master data barang dan pembaruan inventaris (Sprint 2 & 3).
 * Sesuai spesifikasi DPPL 3.2.
 */
class ProductService
{
    /**
     * Mengambil data produk berdasarkan kode barang (SKPL-F03, NFR-PERF-01).
     *
     * @param string $itemCode
     * @return Item|null
     */
    public function getItem(string $itemCode): ?Item
    {
        return Item::findByCode($itemCode);
    }

    /**
     * Memperbarui kuantitas stok produk dan mencatat riwayat perubahan (SKPL-F08).
     *
     * @param string $itemCode
     * @param int $deltaQty Perubahan kuantitas (positif untuk restock, negatif untuk pengurangan)
     * @param string $type Jenis mutasi ('SALE', 'RESTOCK', 'ADJUSTMENT')
     * @param string|null $referenceId Referensi nomor transaksi atau DO
     * @return bool
     */
    public function updateStock(string $itemCode, int $deltaQty, string $type = 'ADJUSTMENT', ?string $referenceId = null): bool
    {
        $item = $this->getItem($itemCode);
        if (!$item) {
            return false;
        }

        $prevStock = $item->getStockQty();
        $newStock = $prevStock + $deltaQty;

        if ($newStock < 0) {
            return false; // Stok tidak boleh negatif
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE items SET stock_qty = ? WHERE item_code = ?");
        $success = $stmt->execute([$newStock, $itemCode]);

        if ($success) {
            StockLog::create($itemCode, $deltaQty, $prevStock, $newStock, $type, $referenceId);
        }

        return $success;
    }

    /**
     * Menyimpan produk baru atau memperbarui data produk yang ada (SKPL-F08).
     *
     * @param Item $item
     * @return bool
     */
    public function saveProduct(Item $item): bool
    {
        $pdo = Database::getConnection();
        $existing = $this->getItem($item->getItemCode());

        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE items 
                SET item_name = ?, unit = ?, unit_price = ?, min_stock = ?, stock_qty = ? 
                WHERE item_code = ?
            ");
            return $stmt->execute([
                $item->getItemName(),
                $item->getUnit(),
                $item->getUnitPrice(),
                $item->getMinStock(),
                $item->getStockQty(),
                $item->getItemCode()
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO items (item_code, item_name, unit, unit_price, min_stock, stock_qty)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            return $stmt->execute([
                $item->getItemCode(),
                $item->getItemName(),
                $item->getUnit(),
                $item->getUnitPrice(),
                $item->getMinStock(),
                $item->getStockQty()
            ]);
        }
    }

    /**
     * Mengambil seluruh daftar barang
     *
     * @return Item[]
     */
    public function getAllProducts(): array
    {
        return Item::getAll();
    }

    /**
     * Mencari produk berdasarkan kode barang atau nama produk (SKPL-F03).
     *
     * @param string $query
     * @return Item[]
     */
    public function searchProducts(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return $this->getAllProducts();
        }

        $pdo = Database::getConnection();
        $like = '%' . $q . '%';
        $stmt = $pdo->prepare("
            SELECT * FROM items
            WHERE item_code LIKE ? OR item_name LIKE ?
            ORDER BY CASE WHEN item_code = ? THEN 0 ELSE 1 END, item_code ASC
        ");
        $stmt->execute([$like, $like, $q]);

        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new Item(
                $row['item_code'],
                $row['item_name'],
                $row['unit'],
                (float)$row['unit_price'],
                (int)$row['min_stock'],
                (int)$row['stock_qty'],
                $row['created_at'] ?? null
            );
        }
        return $items;
    }

    /**
     * Validasi defensif data master produk sesuai aturan Form 3 (Week 9 & Week 11).
     *
     * @return array{valid: bool, message: string, clean?: array}
     */
    public function validateProductInput(array $data, bool $isCreate = true): array
    {
        $itemCode = strtoupper(trim((string)($data['item_code'] ?? '')));
        $itemName = trim((string)($data['item_name'] ?? ''));
        $unit = trim((string)($data['unit'] ?? 'Pcs'));
        $rawPrice = $data['unit_price'] ?? null;
        $rawMinStock = $data['min_stock'] ?? 5;
        $rawStockQty = $data['stock_qty'] ?? 0;

        if ($itemCode === '') {
            return ['valid' => false, 'message' => 'Kode produk tidak boleh kosong! Wajib diisi kode unik atau barcode.'];
        }
        if (strlen($itemCode) > 30) {
            return ['valid' => false, 'message' => 'Kode produk maksimal 30 karakter.'];
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $itemCode)) {
            return ['valid' => false, 'message' => 'Kode produk hanya boleh berisi huruf, angka, garis bawah (_), dan tanda hubung (-).'];
        }
        if ($isCreate && $this->getItem($itemCode) !== null) {
            return ['valid' => false, 'message' => "Kode produk [{$itemCode}] sudah digunakan oleh produk lain. Gunakan kode berbeda."];
        }

        if ($itemName === '') {
            return ['valid' => false, 'message' => 'Nama produk wajib diisi lengkap!'];
        }
        if (mb_strlen($itemName) > 150) {
            $len = mb_strlen($itemName);
            return ['valid' => false, 'message' => "Nama produk maksimal 150 karakter (saat ini {$len} karakter)."];
        }

        if ($unit === '') {
            $unit = 'Pcs';
        }
        if (mb_strlen($unit) > 30) {
            return ['valid' => false, 'message' => 'Satuan produk maksimal 30 karakter.'];
        }

        if ($rawPrice === null || $rawPrice === '' || !is_numeric($rawPrice)) {
            return ['valid' => false, 'message' => 'Harga jual harus berupa bilangan angka tanpa huruf atau simbol mata uang.'];
        }
        $unitPrice = round((float)$rawPrice, 2);
        if ($unitPrice < 0) {
            return ['valid' => false, 'message' => 'Harga satuan produk harus lebih besar dari Rp 0!'];
        }
        if ($unitPrice == 0.0) {
            return ['valid' => false, 'message' => 'Harga jual tidak boleh Rp 0! Masukkan nominal harga yang valid.'];
        }

        if ($rawStockQty === null || $rawStockQty === '' || !is_numeric($rawStockQty) || floor((float)$rawStockQty) !== (float)$rawStockQty) {
            return ['valid' => false, 'message' => 'Jumlah stok barang harus berupa bilangan bulat yang valid.'];
        }
        $stockQty = (int)$rawStockQty;
        if ($stockQty < 0) {
            return ['valid' => false, 'message' => 'Jumlah stok barang tidak boleh negatif!'];
        }

        if ($rawMinStock === null || $rawMinStock === '' || !is_numeric($rawMinStock) || floor((float)$rawMinStock) !== (float)$rawMinStock) {
            return ['valid' => false, 'message' => 'Batas minimum stok harus berupa bilangan bulat.'];
        }
        $minStock = (int)$rawMinStock;
        if ($minStock < 0) {
            return ['valid' => false, 'message' => 'Batas minimum stok tidak boleh bernilai negatif! Default rekomendasi adalah 5.'];
        }

        return [
            'valid' => true,
            'message' => 'Valid',
            'clean' => [
                'item_code' => $itemCode,
                'item_name' => $itemName,
                'unit' => $unit,
                'unit_price' => $unitPrice,
                'min_stock' => $minStock,
                'stock_qty' => $stockQty,
            ]
        ];
    }

    /**
     * Membuat produk baru dengan validasi defensif dan mencatat stok awal jika > 0.
     */
    public function createProduct(array $data): array
    {
        $check = $this->validateProductInput($data, true);
        if (!$check['valid']) {
            return ['success' => false, 'message' => $check['message']];
        }

        $c = $check['clean'];
        $item = new Item($c['item_code'], $c['item_name'], $c['unit'], $c['unit_price'], $c['min_stock'], $c['stock_qty']);

        if (!$this->saveProduct($item)) {
            return ['success' => false, 'message' => 'Gagal menyimpan produk baru ke basis data.'];
        }

        if ($c['stock_qty'] > 0) {
            StockLog::create($c['item_code'], $c['stock_qty'], 0, $c['stock_qty'], 'RESTOCK', 'INIT-STOCK');
        }

        return ['success' => true, 'message' => "Produk [{$c['item_code']}] {$c['item_name']} berhasil ditambahkan.", 'item' => $item];
    }

    /**
     * Memperbarui informasi produk yang sudah ada.
     */
    public function updateProduct(string $itemCode, array $data): array
    {
        $existing = $this->getItem($itemCode);
        if (!$existing) {
            return ['success' => false, 'message' => "Produk [{$itemCode}] tidak ditemukan."];
        }

        $data['item_code'] = $itemCode;
        // Pertahankan stock_qty saat edit info kecuali diubah eksplisit via penyesuaian stok
        if (!isset($data['stock_qty'])) {
            $data['stock_qty'] = $existing->getStockQty();
        }

        $check = $this->validateProductInput($data, false);
        if (!$check['valid']) {
            return ['success' => false, 'message' => $check['message']];
        }

        $c = $check['clean'];
        $item = new Item($c['item_code'], $c['item_name'], $c['unit'], $c['unit_price'], $c['min_stock'], $c['stock_qty']);

        if (!$this->saveProduct($item)) {
            return ['success' => false, 'message' => 'Gagal memperbarui data produk.'];
        }

        return ['success' => true, 'message' => "Data produk [{$c['item_code']}] berhasil diperbarui.", 'item' => $item];
    }

    /**
     * Menghapus produk jika belum pernah dipakai pada transaksi.
     */
    public function deleteProduct(string $itemCode): array
    {
        $existing = $this->getItem($itemCode);
        if (!$existing) {
            return ['success' => false, 'message' => "Produk [{$itemCode}] tidak ditemukan."];
        }

        $pdo = Database::getConnection();
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM order_details WHERE item_code = ?");
        $stmtCheck->execute([$itemCode]);
        if ((int)$stmtCheck->fetchColumn() > 0) {
            return [
                'success' => false,
                'message' => "Produk [{$itemCode}] tidak dapat dihapus karena sudah tercatat pada riwayat transaksi penjualan."
            ];
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM stock_logs WHERE item_code = ?")->execute([$itemCode]);
            $pdo->prepare("DELETE FROM items WHERE item_code = ?")->execute([$itemCode]);
            $pdo->commit();
            return ['success' => true, 'message' => "Produk [{$itemCode}] berhasil dihapus dari katalog."];
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Gagal menghapus produk: ' . $e->getMessage()];
        }
    }
}

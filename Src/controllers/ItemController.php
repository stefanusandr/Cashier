<?php
namespace SmartKasir\Controllers;

use SmartKasir\Services\ProductService;
use SmartKasir\Services\AIService;
use SmartKasir\Models\StockLog;
use SmartKasir\Utils\SessionManager;

/**
 * Class ItemController
 * Mengelola antarmuka dan manipulasi master data barang/produk ritel (Sprint 3 - Week 11).
 * Sesuai kebutuhan SKPL-F08 dan aturan validasi defensif Week 9.
 */
class ItemController
{
    private ProductService $productService;

    public function __construct(?ProductService $productService = null)
    {
        $this->productService = $productService ?? new ProductService();
    }

    /**
     * Menampilkan daftar master barang dan riwayat mutasi stok.
     */
    public function index(): void
    {
        if (!SessionManager::isLoggedIn()) {
            SessionManager::setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses katalog produk.');
            header('Location: /login');
            exit;
        }

        $items = $this->productService->getAllProducts();
        $stockLogs = StockLog::getRecent(15);
        $aiService = new AIService();
        $aiForecasts = $aiService->getStockForecasts();
        $aiUrgent = array_values(array_filter($aiForecasts, fn($f) => $f['urgency'] !== 'SAFE'));
        $user = SessionManager::getUser();
        $flash = SessionManager::getFlash();
        $oldForm = $_SESSION['old_item_form'] ?? [];
        unset($_SESSION['old_item_form']);
        $pageTitle = 'Manajemen Produk & Stok - SmartKasir POS';

        require_once __DIR__ . '/../views/items/index.php';
    }

    /**
     * Menyimpan produk baru (POST /items/store).
     */
    public function store(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /items');
            exit;
        }

        $result = $this->productService->createProduct($_POST);
        if ($result['success']) {
            unset($_SESSION['old_item_form']);
            SessionManager::setFlash('success', $result['message']);
        } else {
            $_SESSION['old_item_form'] = [
                'item_code' => (string)($_POST['item_code'] ?? ''),
                'item_name' => (string)($_POST['item_name'] ?? ''),
                'unit' => (string)($_POST['unit'] ?? 'Pcs'),
                'unit_price' => (string)($_POST['unit_price'] ?? ''),
                'min_stock' => (string)($_POST['min_stock'] ?? '5'),
                'stock_qty' => (string)($_POST['stock_qty'] ?? '0'),
            ];
            SessionManager::setFlash('danger', $result['message']);
        }

        header('Location: /items');
        exit;
    }

    /**
     * Memperbarui produk yang ada (POST /items/update).
     */
    public function update(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /items');
            exit;
        }

        $itemCode = trim((string)($_POST['item_code'] ?? ''));
        $result = $this->productService->updateProduct($itemCode, $_POST);

        SessionManager::setFlash($result['success'] ? 'success' : 'danger', $result['message']);
        header('Location: /items');
        exit;
    }

    /**
     * Menyesuaikan stok barang (RESTOCK / ADJUSTMENT) (POST /items/adjust-stock).
     */
    public function adjustStock(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /items');
            exit;
        }

        $itemCode = trim((string)($_POST['item_code'] ?? ''));
        $rawDelta = $_POST['delta_qty'] ?? null;
        $type = strtoupper(trim((string)($_POST['type'] ?? 'RESTOCK')));
        $reference = trim((string)($_POST['reference_id'] ?? 'MANUAL-ADJ'));

        if ($itemCode === '') {
            SessionManager::setFlash('danger', 'Kode produk wajib dipilih.');
            header('Location: /items');
            exit;
        }

        if (!in_array($type, ['RESTOCK', 'ADJUSTMENT'], true)) {
            $type = 'ADJUSTMENT';
        }

        if ($rawDelta === null || $rawDelta === '' || !is_numeric($rawDelta) || floor((float)$rawDelta) !== (float)$rawDelta) {
            SessionManager::setFlash('danger', 'Perubahan jumlah stok harus berupa bilangan bulat yang valid.');
            header('Location: /items');
            exit;
        }

        $deltaQty = (int)$rawDelta;
        if ($deltaQty === 0) {
            SessionManager::setFlash('warning', 'Jumlah penyesuaian stok tidak boleh 0.');
            header('Location: /items');
            exit;
        }

        if ($type === 'RESTOCK' && $deltaQty < 0) {
            SessionManager::setFlash('danger', 'Restock barang masuk harus bernilai positif!');
            header('Location: /items');
            exit;
        }

        $item = $this->productService->getItem($itemCode);
        if (!$item) {
            SessionManager::setFlash('danger', "Produk [{$itemCode}] tidak ditemukan.");
            header('Location: /items');
            exit;
        }

        $ok = $this->productService->updateStock($itemCode, $deltaQty, $type, $reference !== '' ? $reference : 'MANUAL-ADJ');
        if ($ok) {
            $newStock = $item->getStockQty() + $deltaQty;
            SessionManager::setFlash('success', "Stok [{$itemCode}] {$item->getItemName()} berhasil diperbarui menjadi {$newStock} {$item->getUnit()}.");
        } else {
            SessionManager::setFlash('danger', "Gagal menyesuaikan stok: stok akhir [{$itemCode}] tidak boleh bernilai negatif!");
        }

        header('Location: /items');
        exit;
    }

    /**
     * Menghapus produk dari katalog (POST /items/delete).
     */
    public function delete(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /items');
            exit;
        }

        $itemCode = trim((string)($_POST['item_code'] ?? ''));
        $result = $this->productService->deleteProduct($itemCode);
        SessionManager::setFlash($result['success'] ? 'success' : 'danger', $result['message']);
        header('Location: /items');
        exit;
    }

    private function requireAdmin(): bool
    {
        if (!SessionManager::isLoggedIn()) {
            SessionManager::setFlash('warning', 'Silakan masuk terlebih dahulu.');
            header('Location: /login');
            exit;
        }

        if (!SessionManager::hasRole('ADMIN')) {
            SessionManager::setFlash('danger', 'Akses ditolak: hanya Administrator yang dapat mengubah master data produk & stok.');
            header('Location: /items');
            exit;
        }

        return true;
    }
}

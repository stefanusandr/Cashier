<?php
namespace SmartKasir\Controllers;

use SmartKasir\Services\TransactionService;
use SmartKasir\Services\ProductService;
use SmartKasir\Services\PdfReceiptService;
use SmartKasir\Models\Order;
use SmartKasir\Utils\SessionManager;

/**
 * Class POSController
 * Controller inti transaksi kasir, checkout penjualan, cetak struk PDF, dan riwayat order.
 * Memenuhi Sprint 2 (SKPL-F03 s.d. F07) & Sprint 3 Week 11 (SKPL-F09).
 */
class POSController
{
    private TransactionService $transactionService;
    private ProductService $productService;
    private PdfReceiptService $pdfService;

    public function __construct(
        ?TransactionService $transactionService = null,
        ?ProductService $productService = null,
        ?PdfReceiptService $pdfService = null
    ) {
        $this->transactionService = $transactionService ?? new TransactionService();
        $this->productService = $productService ?? new ProductService();
        $this->pdfService = $pdfService ?? new PdfReceiptService();
    }

    /**
     * Menampilkan antarmuka POS kasir (Layout 1 DPPL)
     */
    public function index(): void
    {
        if (!SessionManager::isLoggedIn()) {
            SessionManager::setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses layar kasir.');
            header('Location: /login');
            exit;
        }

        $user = SessionManager::getUser();
        $flash = SessionManager::getFlash();
        $items = $this->productService->getAllProducts();
        $pageTitle = 'Layar Kasir (POS) - SmartKasir';

        require_once __DIR__ . '/../views/pos/index.php';
    }

    /**
     * Endpoint API pencarian barang berdasarkan barcode/kode atau nama barang (SKPL-F03).
     */
    public function searchItem(): void
    {
        header('Content-Type: application/json');
        if (!SessionManager::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['found' => false, 'message' => 'Sesi login berakhir.', 'items' => []]);
            exit;
        }

        $code = trim((string)($_GET['code'] ?? ''));
        $query = trim((string)($_GET['q'] ?? ''));

        if ($code !== '') {
            $item = $this->productService->getItem($code);
            echo json_encode([
                'found' => $item !== null,
                'item' => $item ? $item->toArray() : null,
                'items' => $item ? [$item->toArray()] : [],
            ]);
            exit;
        }

        $matches = $this->productService->searchProducts($query);
        $arr = array_map(fn($it) => $it->toArray(), $matches);

        echo json_encode([
            'found' => count($arr) > 0,
            'item' => $arr[0] ?? null,
            'items' => $arr,
        ]);
        exit;
    }

    /**
     * Memproses checkout transaksi penjualan dan cetak struk PDF (SKPL-F04 s.d. F07).
     */
    public function checkout(): void
    {
        header('Content-Type: application/json');

        if (!SessionManager::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesi login tidak aktif. Silakan masuk kembali.']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Metode request harus POST.']);
            exit;
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '', true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $rawItems = $payload['items'] ?? [];
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($rawItems)) {
            $rawItems = [];
        }

        $paidAmount = $payload['paid_amount'] ?? null;
        $user = SessionManager::getUser();
        $userId = (int)($user['user_id'] ?? 0);

        $result = $this->transactionService->processCheckout($userId, $rawItems, $paidAmount);

        if (!$result['success']) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => $result['message'],
            ]);
            exit;
        }

        /** @var Order $order */
        $order = $result['order'];
        $pdfPath = $this->pdfService->generateReceiptPdf($order->getOrderId());
        $pdfFilename = $pdfPath ? basename($pdfPath) : null;

        echo json_encode([
            'success' => true,
            'message' => $result['message'],
            'order' => $order->toArray(),
            'pdf_url' => $pdfFilename ? '/receipts/' . $pdfFilename : null,
            'receipt_url' => '/pos/receipt?order_id=' . urlencode($order->getOrderId()),
        ]);
        exit;
    }

    /**
     * Menampilkan atau mengunduh struk PDF transaksi (SKPL-F07).
     */
    public function receipt(): void
    {
        if (!SessionManager::isLoggedIn()) {
            header('Location: /login');
            exit;
        }

        $orderId = trim((string)($_GET['order_id'] ?? ''));
        if ($orderId === '') {
            http_response_code(400);
            echo 'Parameter order_id wajib disertakan.';
            exit;
        }

        $order = Order::findById($orderId);
        if (!$order) {
            http_response_code(404);
            echo 'Transaksi tidak ditemukan.';
            exit;
        }

        $filePath = __DIR__ . "/../../public/receipts/receipt_{$orderId}.pdf";
        if (!is_file($filePath)) {
            $filePath = $this->pdfService->generateReceiptPdf($orderId);
        }

        if (!$filePath || !is_file($filePath)) {
            http_response_code(500);
            echo 'Gagal membuat file struk PDF.';
            exit;
        }

        $isDownload = isset($_GET['download']) && $_GET['download'] === '1';
        $disposition = $isDownload ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header("Content-Disposition: {$disposition}; filename=\"receipt_{$orderId}.pdf\"");
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    /**
     * Menampilkan halaman riwayat transaksi penjualan & omzet (Sprint 3 - Week 11, SKPL-F09).
     */
    public function history(): void
    {
        if (!SessionManager::isLoggedIn()) {
            SessionManager::setFlash('warning', 'Silakan masuk terlebih dahulu untuk melihat riwayat transaksi.');
            header('Location: /login');
            exit;
        }

        $user = SessionManager::getUser();
        $flash = SessionManager::getFlash();
        $orders = Order::getAll(100);
        $summary = $this->transactionService->getSalesSummary();
        $pageTitle = 'Riwayat Transaksi - SmartKasir POS';

        require_once __DIR__ . '/../views/orders/index.php';
    }

    /**
     * Mengembalikan detail item untuk satu order (JSON) untuk modal riwayat transaksi.
     */
    public function orderDetail(): void
    {
        header('Content-Type: application/json');
        if (!SessionManager::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $orderId = trim((string)($_GET['order_id'] ?? ''));
        $order = $orderId !== '' ? Order::findById($orderId) : null;
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'order' => $order->toArray(),
            'receipt_url' => '/pos/receipt?order_id=' . urlencode($order->getOrderId()),
        ]);
        exit;
    }
}

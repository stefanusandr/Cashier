<?php
namespace SmartKasir\Services;

use SmartKasir\Models\Order;

/**
 * Class PdfReceiptService
 * Menghasilkan file struk belanja dalam format PDF digital (Sprint 2 - SKPL-F07).
 * Menggunakan generator PDF 1.4 mandiri tanpa ketergantungan library eksternal.
 */
class PdfReceiptService
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? __DIR__ . '/../../public/receipts';
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0777, true);
        }
    }

    /**
     * Mengisi template struk belanja dan mengonversi menjadi file PDF (SKPL-F07).
     *
     * @param string $orderId
     * @return string|null Path file PDF yang dihasilkan
     */
    public function generateReceiptPdf(string $orderId): ?string
    {
        $order = Order::findById($orderId);
        if (!$order) {
            return null;
        }

        $data = $this->formatReceiptData($order);
        $fileName = "receipt_{$orderId}.pdf";
        $filePath = $this->storageDir . '/' . $fileName;

        $lines = $this->buildReceiptLines($data);
        $pdfBinary = $this->renderLinesToPdf($lines);

        if (file_put_contents($filePath, $pdfBinary) === false) {
            return null;
        }

        return $filePath;
    }

    /**
     * Mempersiapkan data transaksi terformat untuk dicetak ke template struk.
     */
    public function formatReceiptData(Order $order): array
    {
        $user = $order->getUser();
        $store = $user ? $user->getStore() : null;

        return [
            'store_name' => $store ? $store->getStoreName() : 'SmartKasir POS',
            'store_address' => $store ? $store->getAddress() : 'Jl. Ketintang No. 156, Surabaya',
            'store_phone' => $store ? $store->getPhone() : '-',
            'order_id' => $order->getOrderId(),
            'order_date' => $order->getOrderDate(),
            'cashier_name' => $user ? $user->getFullName() : 'Kasir',
            'items' => $order->toArray()['items'],
            'total_amount' => $order->getTotalAmount(),
            'paid_amount' => $order->getPaidAmount(),
            'change_amount' => $order->getChangeAmount(),
        ];
    }

    /**
     * Menyusun baris teks terformat lebar 38 karakter ala struk kasir thermal 80mm.
     *
     * @return array<int, array{text: string, bold: bool, align: string}>
     */
    private function buildReceiptLines(array $data): array
    {
        $width = 38;
        $sep = str_repeat('-', $width);
        $dblSep = str_repeat('=', $width);

        $lines = [
            ['text' => 'SMARTKASIR POS', 'bold' => true, 'align' => 'center'],
            ['text' => $this->truncate((string)$data['store_name'], $width), 'bold' => true, 'align' => 'center'],
            ['text' => $this->truncate((string)$data['store_address'], $width), 'bold' => false, 'align' => 'center'],
            ['text' => 'Telp: ' . $this->truncate((string)$data['store_phone'], $width - 6), 'bold' => false, 'align' => 'center'],
            ['text' => $dblSep, 'bold' => false, 'align' => 'left'],
            ['text' => 'No   : ' . $data['order_id'], 'bold' => true, 'align' => 'left'],
            ['text' => 'Tgl  : ' . $data['order_date'], 'bold' => false, 'align' => 'left'],
            ['text' => 'Kasir: ' . $this->truncate((string)$data['cashier_name'], $width - 7), 'bold' => false, 'align' => 'left'],
            ['text' => $sep, 'bold' => false, 'align' => 'left'],
        ];

        foreach ($data['items'] as $entry) {
            $itemName = $entry['item']['item_name'] ?? $entry['item_code'];
            $unitPrice = (float)($entry['item']['unit_price'] ?? 0);
            $qty = (int)($entry['quantity'] ?? 0);
            $subtotal = (float)($entry['subtotal'] ?? 0);

            if ($unitPrice <= 0 && $qty > 0) {
                $unitPrice = $subtotal / $qty;
            }

            $lines[] = ['text' => $this->truncate((string)$itemName, $width), 'bold' => true, 'align' => 'left'];

            $leftPart = sprintf('%d x %s', $qty, $this->formatRp($unitPrice));
            $rightPart = $this->formatRp($subtotal);
            $lines[] = ['text' => $this->padRow($leftPart, $rightPart, $width), 'bold' => false, 'align' => 'left'];
        }

        $lines[] = ['text' => $sep, 'bold' => false, 'align' => 'left'];
        $lines[] = ['text' => $this->padRow('TOTAL BELANJA', $this->formatRp((float)$data['total_amount']), $width), 'bold' => true, 'align' => 'left'];
        $lines[] = ['text' => $this->padRow('TUNAI BAYAR', $this->formatRp((float)$data['paid_amount']), $width), 'bold' => false, 'align' => 'left'];
        $lines[] = ['text' => $this->padRow('KEMBALIAN', $this->formatRp((float)$data['change_amount']), $width), 'bold' => true, 'align' => 'left'];
        $lines[] = ['text' => $dblSep, 'bold' => false, 'align' => 'left'];
        $lines[] = ['text' => 'Terima kasih atas kunjungan Anda!', 'bold' => true, 'align' => 'center'];
        $lines[] = ['text' => 'Barang yang sudah dibeli tidak dapat', 'bold' => false, 'align' => 'center'];
        $lines[] = ['text' => 'ditukar atau dikembalikan.', 'bold' => false, 'align' => 'center'];

        return $lines;
    }

    /**
     * Merender array baris menjadi file PDF 1.4 valid.
     */
    private function renderLinesToPdf(array $lines): string
    {
        $pageWidth = 236; // ~83mm struk thermal
        $marginX = 14;
        $marginTop = 18;
        $marginBottom = 18;
        $lineHeight = 11;
        $fontSize = 8.2;

        $pageHeight = max(240, $marginTop + $marginBottom + (count($lines) * $lineHeight) + 6);

        $stream = "BT\n";
        $y = $pageHeight - $marginTop - $fontSize;

        foreach ($lines as $line) {
            $fontRef = $line['bold'] ? '/F2' : '/F1';
            $text = $this->sanitizePdfText($line['text']);

            $x = $marginX;
            if ($line['align'] === 'center') {
                // Lebar karakter Courier ~ 0.6 * fontSize
                $textWidth = strlen($text) * ($fontSize * 0.6);
                $x = max($marginX, ($pageWidth - $textWidth) / 2);
            }

            $stream .= sprintf(
                "%s %.2f Tf\n1 0 0 1 %.2f %.2f Tm\n(%s) Tj\n",
                $fontRef,
                $fontSize,
                $x,
                $y,
                $this->escapePdfString($text)
            );
            $y -= $lineHeight;
        }
        $stream .= "ET\n";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = sprintf(
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>\nendobj\n",
            $pageWidth,
            $pageHeight
        );
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>\nendobj\n";
        $objects[] = sprintf(
            "6 0 obj\n<< /Length %d >>\nstream\n%sendstream\nendobj\n",
            strlen($stream),
            $stream
        );

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n", count($objects) + 1);
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF",
            count($objects) + 1,
            $xrefOffset
        );

        return $pdf;
    }

    private function padRow(string $left, string $right, int $width): string
    {
        $spaceCount = $width - strlen($left) - strlen($right);
        if ($spaceCount < 1) {
            $maxLeft = max(1, $width - strlen($right) - 1);
            $left = substr($left, 0, $maxLeft);
            $spaceCount = max(1, $width - strlen($left) - strlen($right));
        }
        return $left . str_repeat(' ', $spaceCount) . $right;
    }

    private function formatRp(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private function truncate(string $text, int $maxLen): string
    {
        $clean = $this->sanitizePdfText($text);
        if (strlen($clean) <= $maxLen) {
            return $clean;
        }
        return substr($clean, 0, max(1, $maxLen - 3)) . '...';
    }

    private function sanitizePdfText(string $text): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        }
        return trim(preg_replace('/\s+/', ' ', $ascii) ?? '');
    }

    private function escapePdfString(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}

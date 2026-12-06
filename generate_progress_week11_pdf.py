from reportlab.lib.pagesizes import A4
from reportlab.lib import colors
from reportlab.platypus import (
    SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak, HRFlowable
)
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.pdfgen import canvas


class NumberedCanvas(canvas.Canvas):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self._saved_page_states = []

    def showPage(self):
        self._saved_page_states.append(dict(self.__dict__))
        self._startPage()

    def save(self):
        num_pages = len(self._saved_page_states)
        for state in self._saved_page_states:
            self.__dict__.update(state)
            self.draw_page_decorations(num_pages)
            canvas.Canvas.showPage(self)
        canvas.Canvas.save(self)

    def draw_page_decorations(self, page_count):
        if self._pageNumber == 1:
            return
        self.saveState()
        self.setFont('Helvetica', 8)
        self.setFillColor(colors.HexColor('#64748B'))
        self.drawString(40, 810, "LAPORAN PROGRES TUBES IMPAL (MINGGU 8 - MINGGU 11) — SMARTKASIR POS")
        self.drawRightString(555, 810, "Sprint 2 & Awal Sprint 3")
        self.setStrokeColor(colors.HexColor('#CBD5E1'))
        self.setLineWidth(0.6)
        self.line(40, 804, 555, 804)
        self.line(40, 45, 555, 45)
        self.drawString(40, 32, "Implementasi Perangkat Lunak (IMPAL) — S1 Informatika Telkom University Surabaya")
        self.drawRightString(555, 32, f"Halaman {self._pageNumber} dari {page_count}")
        self.restoreState()


def build_progress_pdf(filename="Docs/Progress_Tubes_Minggu8_sd_11.pdf"):
    doc = SimpleDocTemplate(
        filename,
        pagesize=A4,
        leftMargin=40,
        rightMargin=40,
        topMargin=50,
        bottomMargin=55
    )

    styles = getSampleStyleSheet()
    primary = colors.HexColor('#0F172A')
    accent = colors.HexColor('#1E40AF')
    emerald = colors.HexColor('#047857')
    text_dark = colors.HexColor('#1E293B')
    text_muted = colors.HexColor('#475569')

    cover_title = ParagraphStyle(
        'CoverTitle', parent=styles['Normal'], fontName='Helvetica-Bold',
        fontSize=19, leading=25, textColor=accent, alignment=1, spaceAfter=10
    )
    cover_sub = ParagraphStyle(
        'CoverSub', parent=styles['Normal'], fontName='Helvetica',
        fontSize=11, leading=16, textColor=text_muted, alignment=1, spaceAfter=20
    )
    h1 = ParagraphStyle(
        'H1', parent=styles['Normal'], fontName='Helvetica-Bold',
        fontSize=12.5, leading=17, textColor=accent, spaceBefore=10, spaceAfter=6, keepWithNext=True
    )
    h2 = ParagraphStyle(
        'H2', parent=styles['Normal'], fontName='Helvetica-Bold',
        fontSize=10, leading=14, textColor=primary, spaceBefore=8, spaceAfter=4, keepWithNext=True
    )
    body = ParagraphStyle(
        'Body', parent=styles['Normal'], fontName='Helvetica',
        fontSize=8.8, leading=13, textColor=text_dark, spaceAfter=5, alignment=4
    )
    bullet = ParagraphStyle(
        'Bullet', parent=styles['Normal'], fontName='Helvetica',
        fontSize=8.5, leading=12.5, textColor=text_dark, leftIndent=14, firstLineIndent=-10, spaceAfter=3
    )
    th = ParagraphStyle(
        'TH', parent=styles['Normal'], fontName='Helvetica-Bold',
        fontSize=7.5, leading=10, textColor=colors.white, alignment=1
    )
    td = ParagraphStyle(
        'TD', parent=styles['Normal'], fontName='Helvetica',
        fontSize=7.5, leading=10, textColor=text_dark
    )
    td_b = ParagraphStyle(
        'TDB', parent=styles['Normal'], fontName='Helvetica-Bold',
        fontSize=7.5, leading=10, textColor=text_dark
    )

    story = []

    # HALAMAN 1: COVER
    story.append(Spacer(1, 36))
    story.append(Paragraph("LAPORAN PROGRES TUGAS BESAR MINGGU KE-8 S.D. KE-11", ParagraphStyle(
        'Badge', fontName='Helvetica-Bold', fontSize=10.5, leading=14, textColor=emerald, alignment=1, spaceAfter=8
    )))
    story.append(Paragraph("SMARTKASIR<br/>Sistem Point of Sale (POS) Cerdas &amp; Terintegrasi Berbasis Web", cover_title))
    story.append(Paragraph("Rekapitulasi Implementasi Sprint 2 (Minggu 8–10) dan Awal Sprint 3 (Minggu 11)<br/>Mata Kuliah Implementasi Perangkat Lunak (IMPAL)", cover_sub))
    story.append(HRFlowable(width="80%", thickness=2, color=accent, spaceBefore=4, spaceAfter=22))

    info_rows = [
        [Paragraph("<b>Nama Sistem</b>", td_b), Paragraph(": SmartKasir (Point of Sale System)", td)],
        [Paragraph("<b>Cakupan Progres</b>", td_b), Paragraph(": Minggu 8, Minggu 9, Minggu 10 (Sprint 2 Review), dan Minggu 11 (Awal Sprint 3)", td)],
        [Paragraph("<b>Acuan Spesifikasi</b>", td_b), Paragraph(": SKPL-IMPAL-2026-01, DPPL-IMPAL-2026-01, dan Rencana Kerja Scrum", td)],
        [Paragraph("<b>Tech Stack</b>", td_b), Paragraph(": PHP 8.3 (Layered MVC), PDO MySQL/SQLite, HTML5/CSS3/Vanilla JS, Pure-PHP PDF 1.4", td)],
        [Paragraph("<b>Institusi</b>", td_b), Paragraph(": S1 Informatika — Telkom University Surabaya (2026)", td)],
    ]
    t_info = Table(info_rows, colWidths=[125, 390])
    t_info.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, -1), colors.HexColor('#F8FAFC')),
        ('BOX', (0, 0), (-1, -1), 1, colors.HexColor('#CBD5E1')),
        ('TOPPADDING', (0, 0), (-1, -1), 5),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 5),
        ('LEFTPADDING', (0, 0), (-1, -1), 10),
    ]))
    story.append(t_info)
    story.append(Spacer(1, 20))

    story.append(Paragraph("<b>TIM PENGEMBANG (KELOMPOK TUBES):</b>", ParagraphStyle(
        'TeamH', fontName='Helvetica-Bold', fontSize=9.5, leading=13, textColor=accent, alignment=1, spaceAfter=8
    )))
    members = [
        ["No", "Nama Mahasiswa", "NIM", "Fokus Kontribusi Minggu 8–11"],
        ["1", "Stefanus Andri Hendrawan", "103072400115", "Scrum Master, TransactionService ACID & POSController"],
        ["2", "Fatih Khairu Alfifajri", "103072400105", "Auth Defensive Validation, ItemController & Role Guard"],
        ["3", "Irham Maulana A.", "103072400063", "UI/UX Layar Kasir POS, Form Produk & Error Feedback IMK"],
        ["4", "Alif Lutfan A.", "1030724001634", "Integritas Basis Data 3NF, StockLog Audit & Riwayat Order"],
        ["5", "Jevico Royvaldo F.", "103072400151", "PdfReceiptService, Negative Testing (Week 9) & QA Suite"],
    ]
    m_data = []
    for idx, r in enumerate(members):
        st = th if idx == 0 else td
        stb = th if idx == 0 else td_b
        col = 'white' if idx == 0 else '#1E293B'
        m_data.append([
            Paragraph(f"<font color='{col}'>{r[0]}</font>", st),
            Paragraph(f"<font color='{col}'><b>{r[1]}</b></font>", stb),
            Paragraph(f"<font color='{col}'>{r[2]}</font>", st),
            Paragraph(f"<font color='{col}'>{r[3]}</font>", st),
        ])
    t_mem = Table(m_data, colWidths=[25, 165, 95, 230])
    t_mem.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), accent),
        ('GRID', (0, 0), (-1, -1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0, 0), (-1, -1), 'MIDDLE'),
        ('TOPPADDING', (0, 0), (-1, -1), 4.5),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 4.5),
        ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, colors.HexColor('#F1F5F9')]),
    ]))
    story.append(t_mem)
    story.append(Spacer(1, 35))
    story.append(Paragraph("<b>TELKOM UNIVERSITY SURABAYA — 2026</b>", ParagraphStyle(
        'Ftr', fontName='Helvetica-Bold', fontSize=9.5, leading=14, textColor=text_dark, alignment=1
    )))
    story.append(PageBreak())

    # HALAMAN 2: RINGKASAN PROGRES PER MINGGU (WEEK 8 - WEEK 11)
    story.append(Paragraph("1. REKAPITULASI PROGRES MINGGUAN (WEEK 8 S.D. WEEK 11)", h1))
    story.append(HRFlowable(width="100%", thickness=1, color=accent, spaceBefore=2, spaceAfter=8))
    story.append(Paragraph(
        "Setelah Sprint 1 (Autentikasi &amp; Arsitektur MVC) selesai pada Minggu ke-7, tim melanjutkan eksekusi Sprint 2 "
        "(Minggu 8–10) serta memulai fase awal Sprint 3 pada Minggu ke-11. Berikut rincian pencapaian tiap minggu:",
        body
    ))

    weekly_rows = [
        [Paragraph("Minggu", th), Paragraph("Fase Scrum / Topik", th), Paragraph("Target Kebutuhan (SKPL / IMK)", th), Paragraph("Hasil Implementasi Nyata di Kode &amp; Dokumen", th), Paragraph("Status", th)],
        [
            Paragraph("<b>Minggu 8</b>", td_b),
            Paragraph("Sprint 2 Planning &amp; Service Core", td),
            Paragraph("SKPL-F03, F04, F05, NFR-PERF-01", td),
            Paragraph("Pencarian barang cepat via barcode/nama (<code>ProductService::searchProducts</code>, endpoint <code>/pos/search</code>), kalkulasi subtotal &amp; grand total di <code>TransactionService</code>.", td),
            Paragraph("<b>DONE</b>", td_b),
        ],
        [
            Paragraph("<b>Minggu 9</b>", td_b),
            Paragraph("Defensive Coding &amp; Uji Data Error Form IMK", td),
            Paragraph("Validasi Berlapis (Client &amp; Server)", td),
            Paragraph("Laporan 29 Negative Test Cases pada 3 Form (Login, POS, Produk) serta penerapan validasi defensif di <code>AuthService</code>, <code>TransactionService</code>, <code>ProductService</code>, dan preservasi input login.", td),
            Paragraph("<b>DONE</b>", td_b),
        ],
        [
            Paragraph("<b>Minggu 10</b>", td_b),
            Paragraph("Sprint 2 Review: Layar POS &amp; Struk PDF", td),
            Paragraph("SKPL-F06, SKPL-F07, NFR-REL-01", td),
            Paragraph("Antarmuka penuh Layar Kasir POS (<code>Src/views/pos/index.php</code>), checkout ACID (<code>/pos/checkout</code>), pemotongan stok &amp; <code>StockLog</code> otomatis, serta generator Struk PDF 1.4 mandiri di <code>PdfReceiptService</code>.", td),
            Paragraph("<b>DONE</b>", td_b),
        ],
        [
            Paragraph("<b>Minggu 11</b>", td_b),
            Paragraph("Sprint 3 Start: Master Produk &amp; Riwayat Transaksi", td),
            Paragraph("SKPL-F08, SKPL-F09 (Inti)", td),
            Paragraph("Modul CRUD Master Data Produk &amp; penyesuaian stok (<code>ItemController</code>, <code>Src/views/items/index.php</code>), pembatasan hak akses ADMIN, audit mutasi <code>StockLog::getRecent</code>, serta halaman Riwayat Transaksi &amp; Rekap Omzet (<code>/orders</code>).", td),
            Paragraph("<b>DONE</b>", td_b),
        ],
    ]
    t_week = Table(weekly_rows, colWidths=[50, 85, 90, 240, 50], repeatRows=1)
    t_week.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), accent),
        ('GRID', (0, 0), (-1, -1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('TOPPADDING', (0, 0), (-1, -1), 4),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 4),
        ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, colors.HexColor('#F8FAFC')]),
    ]))
    story.append(t_week)

    story.append(Spacer(1, 12))
    story.append(Paragraph("2. DETAIL IMPLEMENTASI FITUR SPRINT 2 (MINGGU 8–10)", h1))
    story.append(HRFlowable(width="100%", thickness=1, color=accent, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph("<b>2.1 Layar Kasir POS &amp; Pencarian Barang (&lt; 1 detik)</b>", h2))
    story.append(Paragraph("&bull; <b>Antarmuka Interaktif (<code>Src/views/pos/index.php</code>):</b> Menampilkan grid produk katalog dengan indikator status stok (Aman, Menipis, Habis), kolom scan barcode dengan filter langsung, serta keranjang belanja dengan pengatur kuantitas (+/-) yang otomatis mencegah kuantitas melebihi stok fisik.", bullet))
    story.append(Paragraph("&bull; <b>Validasi Pembayaran Real-Time:</b> Tombol <i>Proses Transaksi &amp; Cetak PDF</i> terkunci otomatis bila keranjang kosong, nominal bayar belum diisi, bernilai negatif, atau kurang dari grand total belanja, disertai peringatan IMK selisih kekurangan bayar.", bullet))

    story.append(Paragraph("<b>2.2 Transaksi Basis Data ACID &amp; Struk PDF Digital</b>", h2))
    story.append(Paragraph("&bull; <b>Checkout ACID (<code>TransactionService::processCheckout</code>):</b> Menghasilkan nomor struk terurut berformat <code>TRX-YYYYMMDD-XXXX</code>, menyimpan header ke <code>orders</code>, detail item ke <code>order_details</code>, memotong <code>items.stock_qty</code>, serta mencatat mutasi bertipe <code>SALE</code> ke <code>stock_logs</code> dalam satu blok transaksi PDO.", bullet))
    story.append(Paragraph("&bull; <b>Generator Struk PDF (<code>PdfReceiptService::generateReceiptPdf</code>):</b> Menghasilkan berkas PDF 1.4 valid berukuran struk thermal 80mm di folder <code>public/receipts/</code> lengkap dengan header cabang toko, nama kasir, rincian item, total, tunai bayar, dan uang kembalian (dapat dibuka/diunduh melalui <code>/pos/receipt?order_id=...</code>).", bullet))

    story.append(PageBreak())

    # HALAMAN 3: DETAIL MINGGU 11 & VERIFIKASI PENGUJIAN
    story.append(Paragraph("3. DETAIL IMPLEMENTASI MINGGU 11 (AWAL SPRINT 3)", h1))
    story.append(HRFlowable(width="100%", thickness=1, color=accent, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph("<b>3.1 Manajemen Master Data Produk &amp; Penyesuaian Stok (SKPL-F08)</b>", h2))
    story.append(Paragraph("&bull; <b>CRUD Produk (<code>ItemController</code> &amp; <code>ProductService</code>):</b> Mendukung penambahan produk baru (<code>/items/store</code>), pembaruan info produk &amp; harga (<code>/items/update</code>), dan penghapusan aman produk yang belum memiliki riwayat transaksi (<code>/items/delete</code>).", bullet))
    story.append(Paragraph("&bull; <b>Penyesuaian &amp; Audit Stok (<code>/items/adjust-stock</code>):</b> Admin dapat melakukan <code>RESTOCK</code> barang masuk atau <code>ADJUSTMENT</code> koreksi stok dengan pencatatan otomatis ke tabel <code>stock_logs</code>, sekaligus menolak penyesuaian yang membuat stok akhir bernilai negatif.", bullet))
    story.append(Paragraph("&bull; <b>Otorisasi Role (RBAC):</b> Hanya akun dengan role <code>ADMIN</code> yang diizinkan melakukan tambah, ubah, hapus, dan mutasi stok; akun <code>CASHIER</code> hanya memiliki akses lihat katalog.", bullet))

    story.append(Paragraph("<b>3.2 Riwayat Transaksi Penjualan &amp; Rekap Omzet (SKPL-F09)</b>", h2))
    story.append(Paragraph("&bull; <b>Halaman Riwayat (<code>/orders</code> — <code>Src/views/orders/index.php</code>):</b> Menampilkan kartu metrik total transaksi, total omzet, transaksi hari ini, dan omzet hari ini, serta daftar transaksi dengan tombol modal detail item (<code>/orders/detail</code>) dan cetak ulang struk PDF.", bullet))

    story.append(Paragraph("4. HASIL PENGUJIAN TERAUTOMASI &amp; DEFENSIVE CODING", h1))
    story.append(HRFlowable(width="100%", thickness=1, color=accent, spaceBefore=2, spaceAfter=6))
    story.append(Paragraph(
        "Seluruh modul yang dikerjakan hingga Minggu ke-11 telah diuji menggunakan pemeriksaan sintaks PHP (<code>php -l</code> pada 24 berkas), "
        "skrip uji integrasi &amp; kasus negatif (38 skenario uji), serta uji rute HTTP pada server lokal PHP 8.3 (SQLite):",
        body
    ))

    test_rows = [
        [Paragraph("Kelompok Pengujian", th), Paragraph("Cakupan Skenario Uji", th), Paragraph("Hasil", th)],
        [Paragraph("<b>Linting Sintaks PHP</b>", td_b), Paragraph("Pemeriksaan seluruh 24 file PHP di <code>public/index.php</code> dan <code>Src/</code>.", td), Paragraph("<b>PASS (24/24)</b>", td_b)],
        [Paragraph("<b>Auth &amp; Defensive Login</b>", td_b), Paragraph("Spasi kosong, &gt;50 karakter, SQL Injection, password salah, serta login kasir/admin valid.", td), Paragraph("<b>PASS (5/5)</b>", td_b)],
        [Paragraph("<b>Master Produk &amp; Stok (W11)</b>", td_b), Paragraph("Kode kosong, duplikat PK, simbol ilegal, harga 0/negatif/teks, stok &amp; min_stock negatif, CRUD, restock +5, tolak stok akhir negatif.", td), Paragraph("<b>PASS (16/16)</b>", td_b)],
        [Paragraph("<b>Checkout POS &amp; Struk PDF</b>", td_b), Paragraph("Keranjang kosong, kode fiktif, qty 0/negatif/desimal/teks/melebihi stok, uang bayar kosong/kurang/negatif, transaksi ACID, pemotongan stok, validasi PDF 1.4.", td), Paragraph("<b>PASS (17/17)</b>", td_b)],
        [Paragraph("<b>Smoke Test Rute HTTP</b>", td_b), Paragraph("Uji request <code>/login</code>, <code>POST /login</code>, <code>/pos</code>, <code>/pos/search</code>, <code>/items</code>, <code>/orders</code>, dan <code>/logout</code> pada PHP built-in server.", td), Paragraph("<b>PASS (7/7)</b>", td_b)],
    ]
    t_test = Table(test_rows, colWidths=[125, 315, 75], repeatRows=1)
    t_test.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), accent),
        ('GRID', (0, 0), (-1, -1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0, 0), (-1, -1), 'MIDDLE'),
        ('TOPPADDING', (0, 0), (-1, -1), 4),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 4),
        ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, colors.HexColor('#F8FAFC')]),
    ]))
    story.append(t_test)

    story.append(Spacer(1, 10))
    story.append(Paragraph("5. RENCANA SPRINT 3 SELANJUTNYA (MINGGU 12–13)", h1))
    story.append(HRFlowable(width="100%", thickness=1, color=accent, spaceBefore=2, spaceAfter=6))
    story.append(Paragraph("&bull; <b>Minggu 12:</b> Penyempurnaan laporan omzet periodik (filter tanggal / ekspor) serta pengujian UAT bersama seluruh skenario end-to-end.", bullet))
    story.append(Paragraph("&bull; <b>Minggu 13 (Sprint 3 Review Final):</b> Penyusunan dokumen final <code>User_Manual.md</code> dan <code>Software_Test_Document.md</code> serta demonstrasi akhir sistem SmartKasir.", bullet))

    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"PDF Progres Mingguan berhasil dibuat: {filename}")


if __name__ == "__main__":
    build_progress_pdf()

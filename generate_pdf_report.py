import os
import sys
from reportlab.lib.pagesizes import A4
from reportlab.lib import colors
from reportlab.platypus import (
    SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak, KeepTogether, HRFlowable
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
            return  # Halaman cover tidak memiliki header/footer running

        self.saveState()
        self.setFont('Helvetica', 8)
        self.setFillColor(colors.HexColor('#64748B'))
        
        # Running Header
        self.drawString(40, 810, "TUGAS DEFENSIVE CODING (WEEK #9) — RAGAM UJI DATA MASUKAN ERROR FORM IMK")
        self.drawRightString(555, 810, "SmartKasir POS")
        self.setStrokeColor(colors.HexColor('#CBD5E1'))
        self.setLineWidth(0.6)
        self.line(40, 804, 555, 804)

        # Running Footer
        self.line(40, 45, 555, 45)
        self.drawString(40, 32, "Implementasi Perangkat Lunak (IMPAL) — S1 Informatika Telkom University Surabaya")
        page_text = f"Halaman {self._pageNumber} dari {page_count}"
        self.drawRightString(555, 32, page_text)
        self.restoreState()


def build_pdf(filename="Docs/Laporan_Tugas_Week9_Defensive_Coding_SmartKasir.pdf"):
    doc = SimpleDocTemplate(
        filename,
        pagesize=A4,
        leftMargin=40,
        rightMargin=40,
        topMargin=50,
        bottomMargin=55
    )

    styles = getSampleStyleSheet()

    # Custom color palette
    primary_color = colors.HexColor('#0F172A')   # Slate 900
    accent_blue = colors.HexColor('#1E40AF')     # Blue 800
    text_dark = colors.HexColor('#1E293B')       # Slate 800
    text_muted = colors.HexColor('#475569')      # Slate 600

    title_style = ParagraphStyle(
        'CoverTitle',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=19,
        leading=25,
        textColor=accent_blue,
        alignment=1, # Center
        spaceAfter=10
    )

    subtitle_style = ParagraphStyle(
        'CoverSubtitle',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=11,
        leading=16,
        textColor=text_muted,
        alignment=1,
        spaceAfter=20
    )

    h1_style = ParagraphStyle(
        'Heading1_Custom',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=12,
        leading=16,
        textColor=accent_blue,
        spaceBefore=10,
        spaceAfter=6,
        keepWithNext=True
    )

    h2_style = ParagraphStyle(
        'Heading2_Custom',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=9.5,
        leading=14,
        textColor=primary_color,
        spaceBefore=8,
        spaceAfter=4,
        keepWithNext=True
    )

    body_style = ParagraphStyle(
        'Body_Custom',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8.5,
        leading=12.5,
        textColor=text_dark,
        spaceAfter=5,
        alignment=4 # Justify
    )

    bullet_style = ParagraphStyle(
        'Bullet_Custom',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8,
        leading=11.5,
        textColor=text_dark,
        leftIndent=12,
        firstLineIndent=-8,
        spaceAfter=3
    )

    th_style = ParagraphStyle(
        'TableHeader',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=7.2,
        leading=9.5,
        textColor=colors.white,
        alignment=1 # Center
    )

    td_style = ParagraphStyle(
        'TableCell',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=7,
        leading=9,
        textColor=text_dark
    )

    td_code_style = ParagraphStyle(
        'TableCellCode',
        parent=styles['Normal'],
        fontName='Courier',
        fontSize=6.5,
        leading=8,
        textColor=colors.HexColor('#B91C1C')
    )

    td_bold_style = ParagraphStyle(
        'TableCellBold',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=7,
        leading=9,
        textColor=text_dark
    )

    story = []

    # ==========================================
    # HALAMAN 1: COVER
    # ==========================================
    story.append(Spacer(1, 35))
    story.append(Paragraph("TUGAS KELOMPOK MINGGU KE-9", ParagraphStyle(
        'CoverLabel', fontName='Helvetica-Bold', fontSize=10.5, leading=14, textColor=colors.HexColor('#DC2626'), alignment=1, spaceAfter=8
    )))
    story.append(Paragraph("LAPORAN DEFENSIVE CODING:<br/>RAGAM UJI DATA MASUKAN ERROR FORM IMK", title_style))
    story.append(Paragraph("Perancangan dan Analisis Negative Test Cases pada Sistem SmartKasir (Point of Sale)", subtitle_style))

    story.append(HRFlowable(width="80%", thickness=2, color=accent_blue, spaceBefore=4, spaceAfter=22))

    # Info Box Profil Kelompok
    team_data = [
        [Paragraph("<b>Mata Kuliah</b>", td_bold_style), Paragraph(": Implementasi Perangkat Lunak (IMPAL) / CAK3BAB3-SS1IF-04-REG-01", td_style)],
        [Paragraph("<b>Topik Bahasan</b>", td_bold_style), Paragraph(": 9. DEFENSIVE CODING — Ragam Uji Data Masukan Error Form IMK", td_style)],
        [Paragraph("<b>Aplikasi TUBES</b>", td_bold_style), Paragraph(": SmartKasir (Sistem Kasir Ritel POS Cerdas Berbasis Web)", td_style)],
        [Paragraph("<b>Program Studi</b>", td_bold_style), Paragraph(": S1 Informatika — Fakultas Informatika", td_style)],
        [Paragraph("<b>Institusi</b>", td_bold_style), Paragraph(": Telkom University Surabaya", td_style)],
        [Paragraph("<b>Tahun Akademik</b>", td_bold_style), Paragraph(": Semester Ganjil 2026/2027", td_style)],
    ]
    t_info = Table(team_data, colWidths=[120, 395])
    t_info.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor('#F8FAFC')),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
        ('TOPPADDING', (0,0), (-1,-1), 4.5),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4.5),
        ('LEFTPADDING', (0,0), (-1,-1), 12),
        ('RIGHTPADDING', (0,0), (-1,-1), 12),
    ]))
    story.append(t_info)
    story.append(Spacer(1, 20))

    # Daftar Anggota Kelompok
    story.append(Paragraph("<b>DISUSUN OLEH KELOMPOK TUBES:</b>", ParagraphStyle(
        'AuthorHead', fontName='Helvetica-Bold', fontSize=9, leading=13, textColor=accent_blue, alignment=1, spaceAfter=8
    )))

    members = [
        ["No", "Nama Mahasiswa", "NIM", "Peran dalam Proyek Tubes"],
        ["1", "Stefanus Andri Hendrawan", "103072400115", "Scrum Master & Backend Developer"],
        ["2", "Fatih Khairu Alfifajri", "103072400105", "Auth Logic & Controller Developer"],
        ["3", "Irham Maulana A.", "103072400063", "UI/UX & Frontend IMK Specialist"],
        ["4", "Alif Lutfan A.", "1030724001634", "Database Engineer (3NF) & Validator"],
        ["5", "Jevico Royvaldo F.", "103072400151", "Software QA & Test Automation"]
    ]
    member_table_data = []
    for row_idx, row in enumerate(members):
        style_col = th_style if row_idx == 0 else td_style
        style_bold = th_style if row_idx == 0 else td_bold_style
        member_table_data.append([
            Paragraph(f"<font color='{'white' if row_idx==0 else '#1E293B'}'>{row[0]}</font>", style_col),
            Paragraph(f"<font color='{'white' if row_idx==0 else '#1E293B'}'><b>{row[1]}</b></font>", style_bold),
            Paragraph(f"<font color='{'white' if row_idx==0 else '#1E293B'}'>{row[2]}</font>", style_col),
            Paragraph(f"<font color='{'white' if row_idx==0 else '#1E293B'}'>{row[3]}</font>", style_col),
        ])
    t_members = Table(member_table_data, colWidths=[25, 175, 105, 210])
    t_members.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), accent_blue),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor('#F1F5F9')]),
    ]))
    story.append(t_members)

    story.append(Spacer(1, 35))
    story.append(Paragraph("<b>TELKOM UNIVERSITY SURABAYA</b><br/>2026", ParagraphStyle(
        'UnivFooter', fontName='Helvetica-Bold', fontSize=9.5, leading=13.5, textColor=text_dark, alignment=1
    )))

    story.append(PageBreak())

    # ==========================================
    # HALAMAN 2: BAB I - PENDAHULUAN & TEORI
    # ==========================================
    story.append(Paragraph("BAB I. PENDAHULUAN & LANDASAN TEORI", h1_style))
    story.append(HRFlowable(width="100%", thickness=1, color=accent_blue, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph("<b>1.1 Latar Belakang & Tujuan Pengujian Data Error</b>", h2_style))
    story.append(Paragraph(
        "Dalam rekayasa perangkat lunak, sistem tidak hanya diuji dengan masukan data yang valid (<i>positive testing</i> atau <i>happy path</i>), "
        "melainkan wajib diuji secara ketat terhadap beragam masukan data yang <b>salah, tidak terduga, atau berniat jahat (negative testing)</b>. "
        "Tugas Week #9 mata kuliah Implementasi Perangkat Lunak (IMPAL) berfokus pada <b>Defensive Coding</b> dan perancangan penanganan kesalahan pada form "
        "Interaksi Manusia dan Komputer (IMK). Tujuan dari pengujian ini adalah memastikan sistem kasir <b>SmartKasir (Point of Sale)</b> "
        "tidak mengalami kegagalan fatal (<i>crash</i>, unhandled exception, data corrupt), mampu menolak masukan yang salah secara anggun (<i>graceful failure</i>), "
        "serta memberikan umpan balik (<i>feedback</i>) yang ramah, jelas, dan solutif bagi kasir maupun administrator sesuai kaidah IMK.",
        body_style
    ))

    story.append(Paragraph("<b>1.2 Konsep Defensive Coding</b>", h2_style))
    story.append(Paragraph(
        "<i>Defensive Coding</i> (Pemrograman Defensif) adalah filosofi pengembangan perangkat lunak yang berlandaskan asas <b>\"Never Trust User Input\"</b> "
        "(Jangan pernah mempercayai input pengguna secara mentah). Praktik ini mewajibkan setiap komponen sistem memeriksa validitas data sebelum "
        "memprosesnya lebih jauh ke lapisan bisnis maupun basis data. Penerapan defensive coding mencakup:",
        body_style
    ))
    story.append(Paragraph("&bull; <b>Multi-layered Validation:</b> Validasi berlapis di sisi klien (HTML5 / JavaScript) untuk kecepatan respon UI dan validasi mutlak di sisi server (PHP Controller & Service) untuk integritas keamanan.", bullet_style))
    story.append(Paragraph("&bull; <b>Data Sanitization & Escaping:</b> Pembersihan karakter berbahaya menggunakan <code>htmlspecialchars()</code>, <i>trimming whitespace</i>, dan <i>Prepared Statements</i> (PDO) untuk mencegah SQL Injection & XSS.", bullet_style))
    story.append(Paragraph("&bull; <b>Graceful Exception Handling:</b> Penangkapan galat menggunakan blok <code>try-catch</code> sehingga aplikasi tidak menampilkan halaman <i>error dump</i> atau <i>crash 500</i> kepada kasir.", bullet_style))

    story.append(Paragraph("<b>1.3 Prinsip Interaksi Manusia dan Komputer (IMK) dalam Error Handling</b>", h2_style))
    story.append(Paragraph(
        "Penanganan error dari perspektif IMK berpedoman pada <b>10 Usability Heuristics Jakob Nielsen</b> dan <b>8 Golden Rules Ben Shneiderman</b>, khususnya:",
        body_style
    ))
    story.append(Paragraph("&bull; <b>Heuristic #5 — Error Prevention:</b> Sistem dirancang untuk mencegah terjadinya kesalahan sebelum aksi dieksekusi (misal: membatasi input tipe angka hanya menerima digit numerik, mematikan tombol 'Bayar' jika total belanja bernilai nol atau keranjang kosong).", bullet_style))
    story.append(Paragraph("&bull; <b>Heuristic #9 — Help Users Recognize, Diagnose, and Recover from Errors:</b> Pesan kesalahan harus diungkapkan dalam bahasa manusia yang santun dan mudah dipahami (bukan kode error mesin/database), menunjukkan dengan tepat letak kesalahan (<i>inline error visual cues</i>), dan memberikan petunjuk cara memperbaikinya.", bullet_style))
    story.append(Paragraph("&bull; <b>State Preservation:</b> Ketika terjadi kesalahan input, sistem tidak boleh mengosongkan seluruh formulir yang sudah diisi pengguna; data yang sudah benar harus tetap tersimpan agar pengguna tidak frustrasi.", bullet_style))

    story.append(Paragraph("<b>1.4 Taksonomi Ragam Kesalahan Data Masukan (Classification of Error Inputs)</b>", h2_style))
    story.append(Paragraph(
        "Pengujian data masukan error pada dokumen ini diklasifikasikan ke dalam 5 (lima) ragam kesalahan defensif:",
        body_style
    ))
    story.append(Paragraph("<b>1. Kosong / Null / Whitespace (Empty Input):</b> Input wajib tidak diisi atau hanya diisi spasi kosong.", bullet_style))
    story.append(Paragraph("<b>2. Ketidakcocokan Tipe Data & Format (Type Mismatch):</b> Memasukkan teks/alfabet pada kolom numerik, format tanggal salah, atau desimal pada bilangan bulat.", bullet_style))
    story.append(Paragraph("<b>3. Nilai Batas & Rentang (Boundary Value & Range):</b> Nilai bernilai negatif (-), nol (0) pada kolom yang mewajibkan positif, atau melampaui batas maksimum panjang karakter (<i>Max Length Overflow</i>).", bullet_style))
    story.append(Paragraph("<b>4. Pelanggaran Logika Bisnis & Integritas Basis Data (Business Logic):</b> Nilai yang secara format benar namun melanggar aturan POS (misal: uang bayar kurang dari total belanja, kuantitas beli melebihi sisa stok, duplikasi Primary Key).", bullet_style))
    story.append(Paragraph("<b>5. Masukan Eksploitasi & Berbahaya (Security & Injection):</b> Masukan karakter tanda petik/simbol SQL (`' OR '1'='1`) dan skrip berbahaya HTML/JavaScript (`<script>alert()</script>`).", bullet_style))

    story.append(PageBreak())

    # ==========================================
    # HALAMAN 3: BAB II - PEMILIHAN 3 FORM
    # ==========================================
    story.append(Paragraph("BAB II. PEMILIHAN 3 FORM APLIKASI TUBES SMARTKASIR", h1_style))
    story.append(HRFlowable(width="100%", thickness=1, color=accent_blue, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph(
        "Sesuai spesifikasi kebutuhan perangkat lunak (SKPL) dan dokumen perancangan (DPPL) sistem SmartKasir, "
        "tiga formulir utama dipilih sebagai subjek pengujian defensif karena memproses masukan langsung dari pengguna (kasir & admin) "
        "dan bersinggungan langsung dengan transaksi keuangan, mutasi stok, serta autentikasi keamanan sistem:",
        body_style
    ))

    forms_spec = [
        [
            Paragraph("<b>1. Form Autentikasi Pengguna (Login Form)</b><br/>"
                      "<b>Modul/File:</b> <code>Src/views/auth/login.php</code> | <b>Controller:</b> <code>AuthController.php</code><br/>"
                      "<b>Tujuan IMK:</b> Memberikan gerbang akses aman bagi kasir dan administrator ke antarmuka POS.<br/>"
                      "<b>Daftar Field & Batasan:</b><br/>"
                      "&bull; <code>username</code>: Teks alfanumerik, wajib diisi (required), panjang 3 - 50 karakter.<br/>"
                      "&bull; <code>password</code>: Teks terselubung (masked), wajib diisi, minimal 6 karakter, diverifikasi via hash BCrypt.<br/>"
                      "<b>Titik Kritis Defensif:</b> SQL Injection bypass, Cross-Site Scripting (XSS), user nonaktif, dan brute-force.", td_style)
        ],
        [
            Paragraph("<b>2. Form Transaksi Kasir & Pembayaran POS (POS Cashier Form)</b><br/>"
                      "<b>Modul/File:</b> <code>Src/views/pos/index.php</code> | <b>Service:</b> <code>TransactionService.php</code><br/>"
                      "<b>Tujuan IMK:</b> Memfasilitasi kasir dalam memindai barang, memasukkan kuantitas, dan menghitung total serta kembalian belanja.<br/>"
                      "<b>Daftar Field & Batasan:</b><br/>"
                      "&bull; <code>item_code</code>: Barcode scanner / teks alfanumerik, wajib ada di master data <code>items</code>.<br/>"
                      "&bull; <code>quantity</code>: Bilangan bulat positif (integer > 0), tidak boleh melebihi sisa <code>stock_qty</code>.<br/>"
                      "&bull; <code>paid_amount</code>: Desimal / numerik mata uang, wajib &ge; grand total belanja.<br/>"
                      "<b>Titik Kritis Defensif:</b> Kuantitas negatif, pembelian melebihi stok fisik, uang bayar kurang (underpayment), barcode fiktif.", td_style)
        ],
        [
            Paragraph("<b>3. Form Manajemen Master Data Produk (Product Management Form)</b><br/>"
                      "<b>Modul/File:</b> <code>Src/views/items/index.php</code> | <b>Service:</b> <code>ProductService.php</code><br/>"
                      "<b>Tujuan IMK:</b> Memungkinkan admin mendaftarkan produk baru, menetapkan harga, dan menentukan stok minimum.<br/>"
                      "<b>Daftar Field & Batasan:</b><br/>"
                      "&bull; <code>item_code</code>: Kode unik produk (Primary Key, VARCHAR 30), tidak boleh duplikat.<br/>"
                      "&bull; <code>item_name</code>: Nama produk, teks 3 - 150 karakter, tidak boleh kosong.<br/>"
                      "&bull; <code>unit</code>: Satuan barang (Pcs, Cup, Botol, Pack, dll).<br/>"
                      "&bull; <code>unit_price</code>: Harga jual satuan (DECIMAL > 0).<br/>"
                      "&bull; <code>stock_qty</code>: Kuantitas stok fisik awal (INTEGER &ge; 0).<br/>"
                      "&bull; <code>min_stock</code>: Batas peringatan stok menipis (INTEGER &ge; 0, default 5).<br/>"
                      "<b>Titik Kritis Defensif:</b> Duplikasi Primary Key, harga jual negatif/nol, stok awal bernilai minus, overflow nama produk.", td_style)
        ],
    ]
    t_fspec = Table(forms_spec, colWidths=[515])
    t_fspec.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor('#F8FAFC')),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor('#CBD5E1')),
        ('LINEBELOW', (0,0), (-1,-2), 0.5, colors.HexColor('#E2E8F0')),
        ('TOPPADDING', (0,0), (-1,-1), 5),
        ('BOTTOMPADDING', (0,0), (-1,-1), 5),
        ('LEFTPADDING', (0,0), (-1,-1), 10),
        ('RIGHTPADDING', (0,0), (-1,-1), 10),
    ]))
    story.append(t_fspec)

    story.append(PageBreak())

    # ==========================================
    # HALAMAN 4: TABEL UJI FORM 1 (LOGIN)
    # ==========================================
    story.append(Paragraph("BAB III. TABEL RAGAM UJI DATA MASUKAN ERROR (NEGATIVE TEST CASES)", h1_style))
    story.append(HRFlowable(width="100%", thickness=1, color=accent_blue, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph("<b>3.1 Form 1: Form Login & Autentikasi Pengguna</b>", h2_style))
    story.append(Paragraph(
        "Tabel berikut menguji ketahanan form login terhadap berbagai masukan salah, manipulasi karakter, dan percobaan eksploitasi.",
        body_style
    ))

    col_widths = [45, 55, 95, 75, 105, 140]

    header_cols = [
        Paragraph("ID Uji", th_style),
        Paragraph("Field", th_style),
        Paragraph("Data Uji Error (Input)", th_style),
        Paragraph("Kategori Error", th_style),
        Paragraph("Alasan Kesalahan / Aturan Defensif", th_style),
        Paragraph("Ekspektasi Respon & Pesan Error IMK", th_style),
    ]

    form1_cases = [
        [
            "TC-LOG-01", "Username", "<i>[Dikosongkan]</i>", "Null / Empty",
            "Field username bersifat <i>mandatory</i> (wajib isi). Sistem tidak dapat mencari record user tanpa identifier.",
            "Form ditolak sisi klien. Field username disorot merah. Pesan: <i>\"Username wajib diisi!\"</i> Focus otomatis ke field."
        ],
        [
            "TC-LOG-02", "Password", "<i>[Dikosongkan]</i>", "Null / Empty",
            "Field password wajib diisi untuk verifikasi kriptografi hash. String kosong tidak boleh diproses ke verifikasi.",
            "Form ditolak sisi klien. Field password disorot merah. Pesan: <i>\"Kata sandi wajib diisi!\"</i>"
        ],
        [
            "TC-LOG-03", "Username", "'   ' (3 Spasi)", "Whitespace Only",
            "Karakter spasi murni bukan identifier valid. Sistem defensif wajib menerapkan fungsi <code>trim()</code> sebelum evaluasi.",
            "Ditolak saat validasi. Pesan: <i>\"Username tidak boleh hanya berupa spasi kosong!\"</i> Input disanitasi."
        ],
        [
            "TC-LOG-04", "Username", "kasir_bodong_999", "Unregistered User",
            "Username tidak terdaftar di basis data toko. Sistem tidak menemukan entitas relasi akun.",
            "Autentikasi gagal. Menampilkan alert merah ramah: <i>\"Username atau kata sandi yang Anda masukkan salah.\"</i> (Pesan tidak membocorkan keberadaan user demi keamanan IMK/Security)."
        ],
        [
            "TC-LOG-05", "Password", "passSalah123", "Wrong Password",
            "Password yang diinput tidak cocok dengan hash BCrypt yang tersimpan di database untuk user yang sah.",
            "Autentikasi ditolak. Pesan: <i>\"Username atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.\"</i> Kolom password dikosongkan kembali."
        ],
        [
            "TC-LOG-06", "Username", "' OR '1'='1' --", "SQL Injection",
            "Percobaan injeksi query SQL untuk memotong autentikasi. Karakter kutip dan bypass query berbahaya.",
            "Dinetralkan sempurna melalui PDO Prepared Statements. Sistem memperlakukan input sebagai string harfiah. Pesan aman: <i>\"Username atau kata sandi salah.\"</i>"
        ],
        [
            "TC-LOG-07", "Username", "<script>alert('xss')</script>", "Cross-Site Scripting",
            "Upaya injeksi skrip berbahaya pada antarmuka login. Dapat memicu celah reflected XSS jika dirender ulang.",
            "Input disanitasi menggunakan <code>htmlspecialchars()</code> saat dirender ulang di field input. Skrip tidak tereksekusi di browser."
        ],
        [
            "TC-LOG-08", "Username", "a" * 80, "Length Overflow",
            "Panjang karakter melebihi batas kolom database <code>VARCHAR(50)</code>. Berpotensi truncation error.",
            "HTML attribute <code>maxlength=\"50\"</code> membatasi input di browser. Jika lolos ke server, dipotong dan muncul pesan: <i>\"Username maksimal 50 karakter!\"</i>"
        ],
        [
            "TC-LOG-09", "Username", "kasir_nonaktif", "Inactive Account",
            "Pengguna terdaftar namun kolom <code>is_active = 0</code> (akun dinonaktifkan/cuti/keluar).",
            "Login ditolak. Alert peringatan kuning: <i>\"Akun Anda saat ini tidak aktif. Silakan hubungi Administrator toko untuk aktivasi kembali.\"</i>"
        ]
    ]

    t1_data = [header_cols]
    for row in form1_cases:
        t1_data.append([
            Paragraph(f"<b>{row[0]}</b>", td_bold_style),
            Paragraph(row[1], td_style),
            Paragraph(row[2], td_code_style if any(c in row[2] for c in ["'", "<", "*"]) else td_style),
            Paragraph(row[3], td_style),
            Paragraph(row[4], td_style),
            Paragraph(row[5], td_style),
        ])

    t_form1 = Table(t1_data, colWidths=col_widths, repeatRows=1)
    t_form1.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), accent_blue),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 3),
        ('BOTTOMPADDING', (0,0), (-1,-1), 3),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor('#F8FAFC')]),
    ]))
    story.append(t_form1)

    story.append(PageBreak())

    # ==========================================
    # HALAMAN 5: TABEL UJI FORM 2 (TRANSAKSI POS)
    # ==========================================
    story.append(Paragraph("<b>3.2 Form 2: Form Transaksi Penjualan & Pembayaran Kasir (POS Core)</b>", h2_style))
    story.append(Paragraph(
        "Tabel berikut menguji kehandalan proses checkout kasir, kalkulasi kuantitas, validasi stok gudang, dan pembayaran tunai.",
        body_style
    ))

    form2_cases = [
        [
            "TC-POS-01", "item_code", "<i>[Dikosongkan]</i>", "Null / Empty",
            "Kasir menekan tombol 'Tambah Barang' tanpa memindai barcode atau mengetikkan kode barang.",
            "Validasi client-side mencegah request. Pesan: <i>\"Pindai atau masukkan kode barcode produk terlebih dahulu!\"</i> Cursor otomatis kembali ke input barcode."
        ],
        [
            "TC-POS-02", "item_code", "BRG-GHOUL-9999", "Not Found (FK)",
            "Barcode tidak ditemukan dalam tabel <code>items</code> (produk belum terdaftar atau salah ketik).",
            "Sistem memicu suara beep peringatan (audio cue IMK). Pesan error: <i>\"Produk dengan kode [BRG-GHOUL-9999] tidak ditemukan di katalog toko.\"</i>"
        ],
        [
            "TC-POS-03", "quantity", "0 (Nol)", "Zero Quantity",
            "Pembelian kuantitas 0 tidak memiliki substansi transaksi dan dapat mengacaukan perhitungan subtotal/stok log.",
            "Input ditolak. Pesan peringatan: <i>\"Kuantitas belanja minimal 1 pcs!\"</i> Nilai otomatis direset ke 1."
        ],
        [
            "TC-POS-04", "quantity", "-5 (Negatif)", "Negative Number",
            "Kuantitas bernilai minus dapat memanipulasi subtotal menjadi negatif atau menambah stok secara ilegal melalui transaksi penjualan.",
            "Validasi defensif ketat: <code>qty > 0</code>. Pesan error: <i>\"Kuantitas tidak boleh berupa angka negatif!\"</i> Input ditolak."
        ],
        [
            "TC-POS-05", "quantity", "2.75 (Desimal)", "Float in Integer",
            "Produk dihitung dalam satuan utuh (Pcs/Cup/Pack) yang bertipe data integer di database.",
            "Input tipe <code>step=\"1\"</code> menolak desimal. Pesan: <i>\"Kuantitas untuk produk ini harus berupa bilangan bulat utuh!\"</i>"
        ],
        [
            "TC-POS-06", "quantity", "\"tiga\" / \"abc\"", "Type Mismatch",
            "Memasukkan karakter alfabet atau teks pada kolom kuantitas.",
            "Keyboard input dibatasi hanya angka (numeric regex). Jika terkirim, sistem menolak dengan pesan: <i>\"Format kuantitas tidak valid, masukkan angka saja.\"</i>"
        ],
        [
            "TC-POS-07", "quantity", "50 (Stok = 12)", "Insufficient Stock",
            "Pelanggan meminta 50 unit, namun sisa stok fisik di sistem hanya tersedia 12 unit (Over-stock violation).",
            "Validasi bisnis di <code>TransactionService</code> menolak. Modal peringatan oranye: <i>\"Stok tidak mencukupi! Sisa stok produk hanya tersedia 12 unit.\"</i>"
        ],
        [
            "TC-POS-08", "paid_amount", "<i>[Dikosongkan]</i>", "Null / Empty",
            "Kasir menekan tombol 'Proses Pembayaran' tanpa memasukkan nominal uang yang diterima dari pembeli.",
            "Tombol bayar non-aktif atau form ditolak. Pesan inline: <i>\"Masukkan nominal uang yang diserahkan pelanggan!\"</i>"
        ],
        [
            "TC-POS-09", "paid_amount", "Rp 25.000<br/>(Total = Rp 50.000)", "Underpayment",
            "Uang tunai yang diserahkan konsumen kurang dari nilai grand total belanja (Pelanggaran logika kasir).",
            "Sistem mengunci proses transaksi. Field pembayaran disorot merah. Pesan: <i>\"Uang pembayaran kurang! Kurang Rp 25.000 lagi untuk melunasi transaksi.\"</i>"
        ],
        [
            "TC-POS-10", "paid_amount", "-100000 (Negatif)", "Negative Currency",
            "Nominal uang bernilai minus yang dapat merusak perhitungan kembalian dan mutasi kasir.",
            "Ditolak dengan pesan: <i>\"Nominal pembayaran tunai tidak boleh bernilai negatif!\"</i>"
        ]
    ]

    t2_data = [header_cols]
    for row in form2_cases:
        t2_data.append([
            Paragraph(f"<b>{row[0]}</b>", td_bold_style),
            Paragraph(row[1], td_style),
            Paragraph(row[2], td_code_style if any(c in row[2] for c in ["-", "\"", "<", "="]) else td_style),
            Paragraph(row[3], td_style),
            Paragraph(row[4], td_style),
            Paragraph(row[5], td_style),
        ])

    t_form2 = Table(t2_data, colWidths=col_widths, repeatRows=1)
    t_form2.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), accent_blue),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 3),
        ('BOTTOMPADDING', (0,0), (-1,-1), 3),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor('#F8FAFC')]),
    ]))
    story.append(t_form2)

    story.append(PageBreak())

    # ==========================================
    # HALAMAN 6: TABEL UJI FORM 3 (MASTER DATA PRODUK)
    # ==========================================
    story.append(Paragraph("<b>3.3 Form 3: Form Tambah/Ubah Master Data Produk (Product Management)</b>", h2_style))
    story.append(Paragraph(
        "Tabel berikut menguji formulir inventaris produk terhadap integritas kunci utama (Primary Key), batas harga, dan kuantitas stok gudang.",
        body_style
    ))

    form3_cases = [
        [
            "TC-ITM-01", "item_code", "<i>[Dikosongkan]</i>", "Null / Empty",
            "Kode produk merupakan Primary Key tabel <code>items</code>. Primary key tidak boleh NULL atau empty string.",
            "Validasi menolak form submit. Pesan error: <i>\"Kode produk tidak boleh kosong! Wajib diisi kode unik atau barcode.\"</i>"
        ],
        [
            "TC-ITM-02", "item_code", "BRG001 (Sudah ada)", "Duplicate Primary Key",
            "Administrator memasukkan kode produk yang telah terdaftar untuk barang lain pada database toko.",
            "Pemeriksaan defensif pra-insert mendeteksi konflik duplikasi. Pesan ramah: <i>\"Kode produk [BRG001] sudah digunakan oleh produk lain. Gunakan kode berbeda.\"</i>"
        ],
        [
            "TC-ITM-03", "item_code", "BRG/100*#@!?", "Invalid Symbols",
            "Kode produk mengandung karakter non-alfanumerik ekstrem yang berpotensi merusak kompatibilitas barcode scanner.",
            "Divalidasi menggunakan regex `^[A-Za-z0-9_-]+$`. Pesan: <i>\"Kode produk hanya boleh berisi huruf, angka, garis bawah (_), dan tanda hubung (-).\"</i>"
        ],
        [
            "TC-ITM-04", "item_name", "<i>[Dikosongkan]</i>", "Null / Empty",
            "Nama produk wajib diisi agar kasir dan konsumen dapat mengidentifikasi barang belanjaan pada struk.",
            "Pesan inline: <i>\"Nama produk wajib diisi lengkap!\"</i> Border input berwarna merah."
        ],
        [
            "TC-ITM-05", "item_name", "A" * 200, "Length Overflow",
            "Nama barang melebihi kapasitas kolom basis data `VARCHAR(150)`. Beresiko terpotong secara paksa di DB.",
            "Input dibatasi `maxlength=\"150\"`. Validasi server menampilkan: <i>\"Nama produk maksimal 150 karakter (saat ini 200 karakter).\"</i>"
        ],
        [
            "TC-ITM-06", "unit_price", "0 (Nol)", "Zero Price",
            "Menjual barang dengan harga Rp 0 berpotensi menyebabkan kerugian finansial atau ketidaksengajaan saat input master data.",
            "Peringatan konfirmasi: <i>\"Harga jual tidak boleh Rp 0! Masukkan nominal harga yang valid.\"</i>"
        ],
        [
            "TC-ITM-07", "unit_price", "-25000 (Negatif)", "Negative Price",
            "Harga jual bernilai minus yang dapat menyebabkan total transaksi berkurang saat item ditambahkan.",
            "Validasi menolak nilai kurang dari nol. Pesan error: <i>\"Harga satuan produk harus lebih besar dari Rp 0!\"</i>"
        ],
        [
            "TC-ITM-08", "unit_price", "\"dua puluh ribu\"", "Type Mismatch",
            "Mengisi teks narasi alfabet pada field harga barang.",
            "Ditolak oleh input tipe number. Pesan IMK: <i>\"Harga jual harus berupa bilangan angka tanpa huruf atau simbol mata uang.\"</i>"
        ],
        [
            "TC-ITM-09", "stock_qty", "-10 (Negatif)", "Negative Stock",
            "Kuantitas stok awal fisik tidak mungkin bernilai minus (melanggar hukum fisik inventaris gudang).",
            "Validasi di <code>ProductService</code>: <code>stock_qty >= 0</code>. Pesan: <i>\"Jumlah stok awal barang tidak boleh negatif!\"</i>"
        ],
        [
            "TC-ITM-10", "min_stock", "-1 (Negatif)", "Negative Threshold",
            "Ambang batas minimum persediaan (low-stock alert) harus bernilai nol atau lebih.",
            "Pesan error: <i>\"Batas minimum stok tidak boleh bernilai negatif! Default rekomendasi adalah 5.\"</i>"
        ]
    ]

    t3_data = [header_cols]
    for row in form3_cases:
        t3_data.append([
            Paragraph(f"<b>{row[0]}</b>", td_bold_style),
            Paragraph(row[1], td_style),
            Paragraph(row[2], td_code_style if any(c in row[2] for c in ["-", "\"", "*", "/"]) else td_style),
            Paragraph(row[3], td_style),
            Paragraph(row[4], td_style),
            Paragraph(row[5], td_style),
        ])

    t_form3 = Table(t3_data, colWidths=col_widths, repeatRows=1)
    t_form3.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), accent_blue),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 3),
        ('BOTTOMPADDING', (0,0), (-1,-1), 3),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor('#F8FAFC')]),
    ]))
    story.append(t_form3)

    # PAGE BREAK DI SINI AGAR BAB IV TIDAK TERPOTONG!
    story.append(PageBreak())

    # ==========================================
    # HALAMAN 7: BAB IV & BAB V
    # ==========================================
    story.append(Paragraph("BAB IV. IMPLEMENTASI DEFENSIVE CODING & PRINSIP DESAIN IMK", h1_style))
    story.append(HRFlowable(width="100%", thickness=1, color=accent_blue, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph("<b>4.1 Pola Validasi Berlapis (Multi-Tier Defense Pattern)</b>", h2_style))
    story.append(Paragraph(
        "Aplikasi SmartKasir menerapkan pertahanan ganda untuk menjamin integritas data dan kenyamanan pengalaman kasir:",
        body_style
    ))
    story.append(Paragraph(
        "<b>1. Layer 1 — Client-Side Validation (IMK Layer):</b> Berfokus pada pencegahan kesalahan (<i>Error Prevention</i>) dan umpan balik instan. "
        "Menggunakan atribut bawaan HTML5 (<code>required</code>, <code>min=\"1\"</code>, <code>type=\"number\"</code>, <code>maxlength</code>) "
        "serta event listener JavaScript (<code>oninput</code>, <code>onblur</code>) untuk memvalidasi data sebelum formulir dikirimkan ke server. "
        "Manfaat utamanya adalah respon sekejap (< 100 ms) tanpa membebani jaringan.",
        body_style
    ))
    story.append(Paragraph(
        "<b>2. Layer 2 — Server-Side Validation (Defensive Coding Core):</b> Berada pada Controller dan Service layer PHP "
        "(<code>AuthService</code>, <code>TransactionService</code>, <code>ProductService</code>). "
        "Lapisan ini memperlakukan seluruh data masukan HTTP sebagai data yang berpotensi membahayakan. "
        "Pemeriksaan meliputi sanitasi string (<code>htmlspecialchars</code>, <code>trim</code>), validasi tipe data dan rentang, "
        "pemeriksaan status foreign key ke basis data, dan eksekusi transaksi berbasis ACID dengan blok <code>try-catch</code>.",
        body_style
    ))

    story.append(Paragraph("<b>4.2 Karakteristik Pesan Error yang Sesuai Prinsip IMK</b>", h2_style))
    story.append(Paragraph(
        "Dalam merancang pesan error antarmuka, tim pengembang SmartKasir menerapkan kaidah heuristik IMK sebagai berikut:",
        body_style
    ))

    imk_rules_data = [
        [Paragraph("<b>Prinsip IMK</b>", th_style), Paragraph("<b>Penerapan Buruk (Anti-Pattern)</b>", th_style), Paragraph("<b>Penerapan Baik pada SmartKasir (Defensive IMK)</b>", th_style)],
        [
            Paragraph("<b>Eksplisit & Jelas (Recognizable)</b>", td_bold_style),
            Paragraph("<code>Error Code: 500. SQLSTATE[23000]: Integrity constraint violation.</code>", td_code_style),
            Paragraph("<i>\"Kode produk [BRG001] sudah digunakan oleh produk lain. Silakan masukkan barcode berbeda.\"</i>", td_style)
        ],
        [
            Paragraph("<b>Bahasa Santun & Non-Blaming</b>", td_bold_style),
            Paragraph("<i>\"Anda salah memasukkan nominal! Kasir ceroboh.\"</i>", td_style),
            Paragraph("<i>\"Uang pembayaran kurang Rp 15.000 lagi untuk melunasi transaksi.\"</i>", td_style)
        ],
        [
            Paragraph("<b>Solutif & Actionable</b>", td_bold_style),
            Paragraph("<i>\"Input tidak valid.\"</i> (Pengguna bingung apa yang salah)", td_style),
            Paragraph("<i>\"Kuantitas belanja melebihi sisa stok (tersisa 5 unit). Silakan sesuaikan jumlah pembelian.\"</i>", td_style)
        ],
        [
            Paragraph("<b>Keamanan Informasi (Security UX)</b>", td_bold_style),
            Paragraph("<i>\"Username 'stefanus' ditemukan, tapi password salah.\"</i> (Membocorkan eksistensi user)", td_style),
            Paragraph("<i>\"Username atau kata sandi yang Anda masukkan salah. Silakan coba kembali.\"</i>", td_style)
        ],
    ]
    t_imk = Table(imk_rules_data, colWidths=[110, 195, 210])
    t_imk.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), accent_blue),
        ('GRID', (0,0), (-1,-1), 0.5, colors.HexColor('#CBD5E1')),
        ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
        ('TOPPADDING', (0,0), (-1,-1), 3.5),
        ('BOTTOMPADDING', (0,0), (-1,-1), 3.5),
        ('ROWBACKGROUNDS', (0,1), (-1,-1), [colors.white, colors.HexColor('#F8FAFC')]),
    ]))
    story.append(t_imk)

    story.append(Spacer(1, 10))

    # ==========================================
    # BAB V: KESIMPULAN
    # ==========================================
    story.append(Paragraph("BAB V. KESIMPULAN", h1_style))
    story.append(HRFlowable(width="100%", thickness=1, color=accent_blue, spaceBefore=2, spaceAfter=6))

    story.append(Paragraph(
        "Berdasarkan perancangan dan analisis ragam data uji masukan error pada 3 form aplikasi SmartKasir (Login, Layar Kasir POS, dan Master Data Produk), "
        "dapat disimpulkan bahwa:",
        body_style
    ))
    story.append(Paragraph(
        "1. Pengujian terhadap masukan cacat (<i>negative testing</i>) merupakan elemen vital dalam <b>Defensive Coding</b> guna memastikan "
        "keandalan operasional kasir toko ritel, mencegah selisih stok, mencegah transaksi rugi, serta menangkal ancaman injeksi keamanan.",
        bullet_style
    ))
    story.append(Paragraph(
        "2. Pendekatan <b>Interaksi Manusia dan Komputer (IMK)</b> melengkapi sisi teknis defensif dengan memastikan bahwa setiap penolakan data "
        "disampaikan secara anggun, manusiawi, dan solutif. Kasir dipandu untuk memperbaiki kesalahannya tanpa kepanikan atau kebingungan antarmuka.",
        bullet_style
    ))
    story.append(Paragraph(
        "3. Melalui kombinasi validasi instan pada antarmuka (Layer 1) dan validasi ketat basis data ACID di backend (Layer 2), "
        "aplikasi SmartKasir siap memenuhi standar kehandalan industri sistem kasir modern.",
        bullet_style
    ))

    # Build the document
    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"Laporan PDF berhasil diperbarui: {filename}")

if __name__ == "__main__":
    build_pdf()

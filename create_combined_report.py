import docx
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT

doc = docx.Document()

# Margins 1 inch
for section in doc.sections:
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)

def add_title(text):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(12)
    run = p.add_run(text)
    run.bold = True
    run.font.size = Pt(14)
    run.font.name = 'Times New Roman'
    return p

def add_h1(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(14)
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.keep_with_next = True
    run = p.add_run(text)
    run.bold = True
    run.font.size = Pt(12)
    run.font.name = 'Times New Roman'
    return p

def add_h2(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(8)
    p.paragraph_format.space_after = Pt(3)
    p.paragraph_format.keep_with_next = True
    run = p.add_run(text)
    run.bold = True
    run.font.size = Pt(11)
    run.font.name = 'Times New Roman'
    return p

def add_p(text, bold_prefix=None, space_after=4):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(space_after)
    p.paragraph_format.line_spacing = 1.15
    if bold_prefix:
        r_pre = p.add_run(bold_prefix)
        r_pre.bold = True
        r_pre.font.size = Pt(11)
        r_pre.font.name = 'Times New Roman'
    r_txt = p.add_run(text)
    r_txt.font.size = Pt(11)
    r_txt.font.name = 'Times New Roman'
    return p

add_title("LAPORAN ANALISIS DATA & PERANCANGAN SISTEM (CBP)\nOPTIMASI KEBIASAAN PENGGUNAAN SMARTPHONE MALAM HARI DAN DEFISIT WAKTU ISTIRAHAT\nKELOMPOK: 4")

# ==================== BAGIAN I ====================
add_h1("BAGIAN I: HASIL ANALISIS DATA & USULAN METODE (TUGAS PERTAMA - FINAL)")

add_h2("1. Identifikasi Fenomena dan Relevansinya")
add_p("Penundaan waktu tidur secara sengaja (bedtime procrastination) akibat dorongan berinteraksi dengan gawai pada malam hari, serta gangguan ritme sirkadian akibat paparan cahaya layar (blue light) dan stimulasi informasi. Fenomena ini sangat relevan pada masyarakat modern karena kaburnya batas antara waktu kerja/hiburan dan waktu istirahat, yang berakibat pada penurunan durasi tidur harian, penurunan produktivitas, serta peningkatan risiko gangguan kesehatan fisik dan mental.")

add_h2("2. Kondisi Pola Tidur dan Penggambaran Data secara Objektif")
add_p("Bertambahnya durasi yang dibutuhkan untuk tertidur (sleep latency), penurunan durasi tidur efektif (di bawah 7 jam per hari), serta berkurangnya fase pemulihan fisik (deep sleep).", bold_prefix="• Kondisi Kritis: ")
add_p("Permasalahan ini dapat dibuktikan menggunakan dataset dengan mengkorelasikan variabel durasi penggunaan ponsel malam hari terhadap variabel waktu tunggu tidur (sleep latency), durasi total tidur, serta menghitung selisih antara kebutuhan tidur normal dengan realisasi tidur aktual. Dataset merekam fenomena ini secara empiris melalui metrik kuantitatif. Peningkatan durasi pada bedtime_phone_minutes (misal: 179 menit pada sampel USR-00001) terbukti menaikkan sleep_latency_min secara drastis (hingga 84–123 menit) dan menekan total_sleep_hours ke level kritis 3,2 jam, yang terklasifikasi langsung ke tingkat Severe Sleep Debt dengan skor kelelahan maksimum (10,0).", bold_prefix="• Penggambaran Objektif: ")

add_h2("3. Variasi Karakteristik Kondisi Tidur Antar-Individu")
add_p("Individu tidak menunjukkan kondisi tidur yang sama persis, melainkan terdapat variasi nyata yang dipengaruhi oleh:")
add_p("Penggunaan media sosial interaktif dan video pendek menimbulkan stimulasi otak lebih tinggi dibanding membaca teks atau mendengarkan audio.", bold_prefix="• Jenis aktivitas: ")
add_p("Individu yang menghentikan penggunaan ponsel 30–60 menit sebelum tidur mengalami latensi tidur yang lebih pendek dibanding individu yang menggunakan gawai hingga tertidur.", bold_prefix="• Waktu henti penggunaan: ")
add_p("Pengaktifan filter cahaya malam (night mode) dan tingkat kecerahan layar turut membedakan tingkat kenyamanan mata saat memulai istirahat.", bold_prefix="• Penggunaan fitur layar: ")

add_h2("4. Aspek Paling Relevan Menjelaskan Sleep Debt")
add_p("Durasi layar sebelum tidur (late-night screen time) yang berinteraksi langsung dengan batas waktu bangun pagi yang tetap (pekerjaan atau studi).", bold_prefix="• Aspek Utama: ")
add_p("Jam bangun pagi pada umumnya bersifat tetap dan mengikat, sehingga setiap penambahan menit penggunaan ponsel pada larut malam secara mekanis langsung memotong total durasi tidur malam hari dan menjadi pemicu utama terjadinya akumulasi sleep debt.", bold_prefix="• Alasan: ")

add_h2("5. Pengembangan Hasil Analisis Menjadi Kajian Ilmiah")
add_p("Hasil pengamatan empiris ini dapat dikembangkan menjadi karya ilmiah berbasis optimasi metaheuristik melalui langkah-langkah berikut:")
add_p("Memodelkan permasalahan kebiasaan malam hari sebagai constrained optimization problem, di mana variabel waktu layar, waktu jeda henti, dan jam tidur dioptimasi terhadap batasan jam bangun pagi yang tetap (fixed wake-up constraint).", bold_prefix="• Formulasi Masalah Optimasi Multivariabel: ")
add_p("Menerapkan Algoritma Genetika (Genetic Algorithm) untuk mengeksplorasi ruang pencarian kombinatorial secara efisien guna menemukan parameter kebiasaan tidur yang paling optimal dalam menekan sleep debt dan sleep latency.", bold_prefix="• Optimasi Metaheuristik Kebiasaan Tidur: ")
add_p("Mengonversi kromosom solusi optimal hasil konvergensi algoritma menjadi pedoman rekomendasi batas waktu aman penggunaan gawai dan alokasi istirahat yang realistis dan personal bagi setiap profil pengguna.", bold_prefix="• Perumusan Ambang Batas Adaptif (Sleep Hygiene): ")

add_h2("6. Batasan Kesimpulan dan Faktor yang Dikesampingkan")
add_p("Penelitian berbasis dataset ini menghasilkan rekomendasi optimasi komputasional terhadap kebiasaan tidur berdasarkan variabel terukur, bukan diagnosis atau intervensi klinis kausatif langsung.", bold_prefix="• Batas Kesimpulan: ")
add_p("Faktor yang Perlu Dikesampingkan (karena tidak tercatat dalam data):")
add_p("Beban pikiran, stres kerja, atau gangguan kecemasan sebelum tidur.", bold_prefix="  - Faktor psikologis: ")
add_p("Konsumsi kafein, tembakau, atau obat-obatan sebelum tidur.", bold_prefix="  - Faktor asupan stimulan: ")
add_p("Tingkat kebisingan, ventilasi, dan suhu ruangan istirahat.", bold_prefix="  - Faktor kenyamanan lingkungan tidur: ")
add_p("Insomnia primer bawaan atau sleep apnea.", bold_prefix="  - Kondisi klinis medis: ")

add_h2("7. Usulan Judul Penelitian dan Metode Penyelesaian")
add_p("Optimasi Durasi Penggunaan Smartphone Malam Hari dan Jadwal Istirahat untuk Meminimalkan Akumulasi Sleep Debt Menggunakan Algoritma Genetika", bold_prefix="Judul yang Diusulkan: ")
add_p("Sesuai materi Week 1–4 (Metaheuristic Search & Algoritma Genetika), metode yang paling efisien adalah Algoritma Genetika (GA) dengan tahapan perancangan sistematis:")
add_p("Kromosom merepresentasikan 4 gen variabel kebiasaan malam hari: Gen 1 = batas waktu layar malam (bedtime_phone_minutes: 10 - 180 menit); Gen 2 = jeda waktu henti layar (screen_cutoff_minutes: 15 - 90 menit); Gen 3 = target jam tidur malam (bedtime_target_hour: 21:00 s.d. 01:00); Gen 4 = aktivasi night mode (biner: 0 = nonaktif, 1 = aktif).", bold_prefix="• a. Representasi Solusi (Encoding): ")
add_p("Membangkitkan N individu secara acak (N = 50 - 100) dalam search space yang valid.", bold_prefix="• b. Inisialisasi Populasi: ")
add_p("Cost(x) = w1 * Sleep_Debt(x) + w2 * Sleep_Latency(x) + Penalty(x), dengan Fitness(x) = 1 / (1 + Cost(x)). Penalty(x) bernilai tinggi jika durasi tidur aktual < 7 jam terhadap batas jam bangun pagi.", bold_prefix="• c. Fungsi Kelayakan (Fitness Function): ")
add_p("Tournament Selection (k = 3), Single-Point Crossover (Pc = 0.8), Uniform Random Mutation (Pm = 0.05), dan Elitisme (mempertahankan 2 kromosom terbaik).", bold_prefix="• d. Operator Genetik: ")
add_p("Evolusi dihentikan jika mencapai batas generasi maksimum (100 generasi) atau fitness rata-rata konvergen selama 15 generasi.", bold_prefix="• e. Kriteria Penghentian: ")

# ==================== BAGIAN II ====================
add_h1("BAGIAN II: ALUR KERJA APLIKASI (SYSTEM WORKFLOW) & STUDI ABLASI (ABLATION STUDY)")

add_h2("8. Alur Kerja Aplikasi (System Workflow)")
add_p("Sistem dirancang sebagai aplikasi pengambil keputusan adaptif (Decision Support System) yang mengoptimalkan pola istirahat pengguna berbasis Algoritma Genetika. Alur kerja aplikasi secara komprehensif mencakup masukan (input), tahapan pengolahan data optimasi, hingga menghasilkan keluaran (output) preskriptif.")

add_h2("8.1 Diagram Alur Kerja Sistem (Flowchart System Workflow)")
add_p("Proses alur kerja sistem terbagi menjadi tiga fase utama:\n"
      "1. FASE MASUKAN (INPUT):\n"
      "   - Data Profil Pengguna (Target Jam Bangun Pagi / Fixed Wake-Up Time, misal 06:00 WIB)\n"
      "   - Estimasi Jam Selesai Aktivitas Harian (misal 21:00 WIB)\n"
      "   - Riwayat baseline durasi layar dan skor kelelahan pengguna\n"
      "2. FASE PENGOLAHAN DATA (GA OPTIMIZATION ENGINE):\n"
      "   - Preprocessing & Inisialisasi Parameter GA (Ukuran Populasi N=50, Max Generasi=100, Pc=0.8, Pm=0.05, k=3)\n"
      "   - Pembangkitan Populasi Awal (50 kromosom acak: Gen 1 s.d. Gen 4)\n"
      "   - Siklus Evaluasi Fitness & Penalti Kendala (Evaluasi Sleep Debt, Latensi, dan Penalty jika tidur < 7 jam)\n"
      "   - Pengecekan Kondisi Terminasi (Apakah generasi = 100 atau fitness konvergen?)\n"
      "     * Jika Tidak: Lakukan Seleksi Turnamen -> Crossover -> Mutasi -> Elitisme -> Kembali ke Evaluasi Fitness\n"
      "     * Jika Ya: Ekstraksi Kromosom Terbaik (Best Fitness Chromosome)\n"
      "3. FASE KELUARAN (OUTPUT):\n"
      "   - Rekomendasi Personalisasi Kebersihan Tidur (Sleep Hygiene Dashboard):\n"
      "     * Batas aman durasi layar malam (menit)\n"
      "     * Jeda waktu henti layar sebelum tidur (menit)\n"
      "     * Target jam mulai tidur malam yang ideal\n"
      "     * Status anjuran filter cahaya malam (night mode)\n"
      "   - Prediksi Kuantitatif Reduksi Sleep Debt & Estimasi Durasi Tidur Efektif.")

add_h2("8.2 Penjelasan Fungsi Setiap Tahapan")
add_p("Berfungsi menangkap batasan dunia nyata dari pengguna. Waktu bangun pagi yang bersifat tetap (fixed wake-up constraint) menjadi acuan utama dalam perhitungan batas durasi tidur total yang tersedia.", bold_prefix="1. Tahap Masukan (Input): ")
add_p("Berfungsi memvalidasi rentang input data dan mengonfigurasi parameter evolusi GA agar keseimbangan antara eksplorasi (mencari area baru) dan eksploitasi (memperhalus solusi terbaik) tercapai.", bold_prefix="2. Tahap Preprocessing & Hyperparameter Setup: ")
add_p("Berfungsi membentuk ruang solusi awal yang beragam di dalam search space yang ditentukan, menjamin algoritma tidak bias sejak awal pencarian.", bold_prefix="3. Tahap Inisialisasi Populasi: ")
add_p("Berfungsi mengukur kualitas setiap kandidat solusi secara matematis. Fungsi ini menyeimbangkan trade-off antara menit penggunaan gawai yang masih ditoleransi dengan kebutuhan biologis istirahat, serta memberikan penalti berat bagi solusi yang memicu defisit tidur parah.", bold_prefix="4. Tahap Evaluasi Fitness & Penalti Kendala: ")
add_p("Berfungsi melahirkan generasi solusi baru yang lebih adaptif melalui seleksi induk unggul, rekombinasi struktur gen terbaik (crossover), serta penambahan variasi acak (mutasi) untuk mencegah algoritma mandek pada local optima.", bold_prefix="5. Tahap Operasi Siklus Genetik (Selection, Crossover, Mutation, Elitism): ")
add_p("Berfungsi menyajikan hasil akhir optimasi dalam bentuk angka rekomendasi kebiasaan harian yang mudah dipahami dan langsung dapat diimplementasikan oleh pengguna.", bold_prefix="6. Tahap Keluaran (Output): ")

add_h2("8.3 Hubungan Antar Komponen dalam Sistem")
add_p("Komponen Input menjadi pemberi batasan (constraints boundary) langsung bagi modul Evaluasi Fitness. Modul Evaluasi Fitness menjadi penyedia umpan balik numerik bagi Operator Seleksi untuk menentukan individu mana yang berhak bereproduksi. Operator Crossover dan Mutasi bekerja saling melengkapi: Crossover mengeksploitasi kombinasi gen terbaik antar-induk, sementara Mutasi mengeksplorasi variasi gen baru. Komponen Elitisme bertindak sebagai jembatan pengaman yang memastikan bahwa solusi terbaik yang telah ditemukan tidak akan rusak oleh operasi pindah silang atau mutasi. Output akhir merupakan penerjemahan langsung dari kromosom elit hasil konvergensi.")

add_h2("9. Perencanaan Studi Ablasi (Ablation Study)")
add_p("Studi ablasi bertujuan untuk mengisolasi, menguji, dan memvalidasi kontribusi masing-masing komponen penyusun Algoritma Genetika terhadap kinerja sistem optimasi. Eksperimen dirancang dengan membandingkan sistem lengkap (baseline) terhadap varian sistem di mana salah satu komponen kuncinya dihilangkan atau dinonaktifkan.")

add_h2("9.1 Identifikasi Komponen Utama Sistem")
add_p("1. Komponen Crossover / Pindah Silang (Single-Point Crossover, Pc = 0.8)\n"
      "2. Komponen Mutasi Acak (Uniform Random Mutation, Pm = 0.05)\n"
      "3. Komponen Elitisme (Penyelamatan 2 kromosom terbaik per generasi)\n"
      "4. Komponen Fungsi Penalti Kendala (Penalty Function untuk total tidur < 7 jam)\n"
      "5. Komponen Tekanan Seleksi (Tournament Selection vs Random Selection)")

add_h2("9.2 Skenario Eksperimen Studi Ablasi")

table = doc.add_table(rows=1, cols=4)
table.style = 'Table Grid'
hdr = table.rows[0].cells
hdr[0].text = "Skenario"
hdr[1].text = "Deskripsi Konfigurasi"
hdr[2].text = "Tujuan & Alasan Pemilihan"
hdr[3].text = "Parameter / Indikator Ukur"

scenarios = [
    ("Skenario 0 (Baseline)",
     "Sistem GA Lengkap:\nTournament Selection (k=3) + Crossover (Pc=0.8) + Mutation (Pm=0.05) + Elitism (2) + Penalty Function.",
     "Menjadi tolok ukur kinerja optimal dan standar acuan komparasi bagi seluruh skenario ablasi.",
     "• Best Fitness Score\n• Generations to Convergence\n• Constraint Violation Rate (0%)\n• Nilai Sleep Debt Akhir"),
    ("Skenario 1 (Tanpa Crossover)",
     "Ablasi Crossover (Pc = 0.0):\nHanya mengandalkan seleksi dan mutasi untuk menghasilkan keturunan baru.",
     "Menguji peran pindah silang dalam menggabungkan sub-solusi unggul (building blocks) antar dua individu.",
     "• Laju peningkatan fitness per generasi\n• Rata-rata generasi konvergensi (kecepatan pencarian)"),
    ("Skenario 2 (Tanpa Mutasi)",
     "Ablasi Mutasi (Pm = 0.0):\nHanya mengandalkan crossover dan seleksi tanpa adanya variasi mutasi acak.",
     "Menilai kerentanan algoritma terhadap kehilangan keragaman populasi dan risiko terjebak di local optima.",
     "• Population Diversity Index\n• Frekuensi terjebak di local optima (Stagnation Rate)"),
    ("Skenario 3 (Tanpa Elitisme)",
     "Ablasi Elitisme (Elitism = 0):\nSeluruh generasi baru dibentuk murni dari hasil reproduksi tanpa menyimpan individu terbaik.",
     "Mengukur stabilitas peningkatan nilai fitness dan melihat apakah solusi terbaik mengalami degradasi di generasi selanjutnya.",
     "• Fluktuasi nilai best fitness antar-generasi (Fitness Stability Index)\n• Waktu komputasi mencapai solusi optimal"),
    ("Skenario 4 (Tanpa Penalty Function)",
     "Ablasi Fungsi Penalti (Penalty = 0):\nFitness hanya mengevaluasi durasi layar dan latensi tanpa menghukum solusi dengan tidur < 7 jam.",
     "Mengetahui apakah algoritma mampu menghasilkan solusi yang layak secara biologis tanpa adanya fungsi penalti batas jam bangun.",
     "• Constraint Violation Rate (% solusi tidur < 7 jam)\n• Kelayakan solusi di dunia nyata (Feasibility Rate)"),
    ("Skenario 5 (Tanpa Tekanan Seleksi)",
     "Ablasi Seleksi Turnamen:\nSeleksi turnamen diganti dengan Seleksi Acak Seragam (Random Selection).",
     "Mengukur pentingnya tekanan seleksi (selection pressure) dalam mengarahkan evolusi populasi menuju solusi optimal.",
     "• Rata-rata fitness populasi\n• Kemampuan konvergensi menuju solusi optimal")
]

for sc, desc, goal, ind in scenarios:
    row_cells = table.add_row().cells
    row_cells[0].text = sc
    row_cells[1].text = desc
    row_cells[2].text = goal
    row_cells[3].text = ind

for row in table.rows:
    for cell in row.cells:
        for p in cell.paragraphs:
            p.paragraph_format.space_before = Pt(2)
            p.paragraph_format.space_after = Pt(2)
            p.paragraph_format.line_spacing = 1.05
            for r in p.runs:
                r.font.name = 'Times New Roman'
                r.font.size = Pt(9.5)

add_h2("9.3 Analisis Komponen dengan Kontribusi Paling Besar")
add_p("Berdasarkan karakteristik optimasi pada kasus bedtime procrastination dan defisit waktu istirahat, komponen yang diperkirakan memiliki kontribusi paling besar terhadap keberhasilan aplikasi dibagi menjadi dua pilar utama:")
add_p("Komponen Fungsi Penalti Kendala (Penalty Function). Alasan: Dari perspektif pemecahan masalah dunia nyata, penghilangan penalti akan membuat algoritma menghasilkan rekomendasi yang secara komputasi tampak memiliki 'durasi ponsel 0 menit', namun dengan jam tidur yang sangat larut sehingga durasi tidur riil hanya 2–3 jam (karena jam bangun pagi yang tetap mengikat). Hal ini fatal karena bertentangan dengan tujuan mendasar aplikasi, yaitu mengeliminasi sleep debt. Oleh sebab itu, fungsi penalti memiliki kontribusi paling esensial terhadap kelayakan praktis solusi.", bold_prefix="1. Kontribusi Terbesar terhadap Kelayakan Solusi (Feasibility): ")
add_p("Komponen Tekanan Seleksi (Tournament Selection) dan Crossover. Alasan: Algoritma Genetika bekerja berdasarkan Building Block Hypothesis. Tanpa tekanan seleksi dan rekombinasi crossover, proses pencarian akan berubah menjadi random walk acak tanpa arah perbaikan fitness. Kombinasi kedua operator inilah yang memastikan pencarian ruang parameter berlangsung secara efisien dalam menemukan nilai ambang batas durasi layar yang presisi.", bold_prefix="2. Kontribusi Terbesar terhadap Efisiensi Pencarian Solusi (Search Optimality): ")

doc.save("LAPORAN_TUGAS_1_DAN_2_KELOMPOK_4.docx")
print("Report successfully generated!")

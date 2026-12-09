
<?php
require_once __DIR__ . '/../function.php';
check_auth('admin');

// PENGAMBILAN DATA PRODUK ASLI
$semua_produk = query("SELECT * FROM produk ORDER BY nama ASC");

// STATISTIK UNTUK TAMPILAN
$total_produk = count($semua_produk);
$total_aman = 0;
$total_restock = 0;
$total_tambahan = 0;

$hasil_analisis = [];

// PERHITUNGAN SMA MENGGUNAKAN FUNGSI ASLI
foreach ($semua_produk as $p) {

    $ma = hitung_forecast_moving_average_3_periode($p['id']);

    $estimasi = $ma['forecast'];

    $stok_sekarang = $p['stok'];

    $butuh_restock = ($stok_sekarang < $estimasi);

    $tambahan = max(0, $estimasi - $stok_sekarang);

    if ($butuh_restock) {
        $total_restock++;
    } else {
        $total_aman++;
    }

    $total_tambahan += $tambahan;

    $hasil_analisis[] = [
        'produk' => $p,
        'estimasi' => $estimasi,
        'stok' => $stok_sekarang,
        'tambahan' => $tambahan,
        'butuh_restock' => $butuh_restock,
        'periode' => $ma['periode_count'] ?? 0,
        'detail' => $ma['detail'] ?? ''
    ];
}

include __DIR__ . '/../components/header.php';
?>

<style>

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
    }

    /* BANNER ANALISIS */

    .analysis-hero {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        background: linear-gradient(
            120deg,
            #0f172a,
            #172554,
            #1d4ed8
        );
        color: white;
        border-radius: 20px;
        padding: 35px;
        margin-bottom: 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 25px;
        box-shadow: 0 10px 30px rgba(29,78,216,.15);
    }

    .analysis-hero::before {
        content: "";
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(#ffffff09 1px, transparent 1px),
            linear-gradient(90deg, #ffffff09 1px, transparent 1px);
        background-size: 35px 35px;
        z-index: -1;
    }

    .hero-label {
        font-size: 11px;
        font-weight: 700;
        color: #93c5fd;
        letter-spacing: 2px;
        margin-bottom: 15px;
    }

    .analysis-hero h1 {
        font-size: 33px;
        font-weight: 800;
        letter-spacing: -.7px;
        margin-bottom: 12px;
    }

    .analysis-hero p {
        font-size: 14px;
        color: #cbd5e1;
        line-height: 1.8;
        margin-bottom: 0;
    }

    .hero-icon {
        font-size: 90px;
        color: #93c5fd;
        padding: 0 20px;
    }

    /* STATISTIK */

    .stat-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 23px;
        height: 100%;
        box-shadow: 0 5px 15px rgba(15,23,42,.04);
        transition: .2s;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(15,23,42,.08);
    }

    .stat-icon {
        width: 46px;
        height: 46px;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 11px;
        font-size: 22px;
        margin-bottom: 15px;
    }

    .icon-blue {
        background: #eff6ff;
        color: #2563eb;
    }

    .icon-green {
        background: #dcfce7;
        color: #15803d;
    }

    .icon-red {
        background: #fef2f2;
        color: #dc2626;
    }

    .icon-purple {
        background: #f5f3ff;
        color: #7c3aed;
    }

    .stat-label {
        font-size: 13px;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .stat-number {
        font-size: 33px;
        font-weight: 800;
        letter-spacing: -.7px;
    }

    .stat-description {
        font-size: 11px;
        color: #64748b;
        margin-top: 8px;
    }

    /* PENJELASAN METODE SMA */

    .method-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 25px;
        margin-bottom: 28px;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
    }

    .method-card h5 {
        font-weight: 800;
        font-size: 19px;
        margin-bottom: 12px;
    }

    .method-card p {
        font-size: 14px;
        color: #64748b;
        line-height: 1.8;
    }

    .formula-box {
        background: #eff6ff;
        border: 1px solid #dbeafe;
        color: #1e40af;
        border-radius: 12px;
        padding: 24px;
        text-align: center;
        margin-top: 15px;
    }

    .formula-title {
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 15px;
    }

    .formula {
        font-size: 21px;
        font-weight: 700;
    }

    .formula-description {
        font-size: 12px;
        line-height: 1.8;
        margin-top: 15px;
    }

    /* KOTAK HASIL ANALISIS */

    .analysis-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 25px;
        margin-bottom: 35px;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
    }

    .table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 25px;
    }

    .table-heading h5 {
        font-size: 20px;
        font-weight: 800;
        margin-bottom: 7px;
    }

    .table-heading p {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 0;
    }

    /* PENCARIAN DAN FILTER */

    .filter-wrapper {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .search-wrapper {
        position: relative;
    }

    .search-wrapper i {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }

    .search-wrapper input {
        width: 230px;
        height: 44px;
        padding: 10px 15px 10px 38px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        outline: none;
    }

    .status-filter {
        height: 44px;
        width: auto;
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
    }

    .search-wrapper input:focus,
    .status-filter:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    }

    /* TABEL ANALISIS */

    .analysis-table {
        min-width: 900px;
        margin-bottom: 0;
        vertical-align: middle;
    }

    .analysis-table thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        border: none;
        padding: 16px 12px;
    }

    .analysis-table thead th:first-child {
        border-radius: 8px 0 0 8px;
    }

    .analysis-table thead th:last-child {
        border-radius: 0 8px 8px 0;
    }

    .analysis-table tbody td {
        padding: 20px 12px;
        border-bottom: 1px solid #e2e8f0;
        color: #334155;
        font-size: 13px;
    }

    .analysis-table tbody tr:last-child td {
        border-bottom: none;
    }

    .analysis-table tbody tr:hover td {
        background: #f8fafc;
    }

    /* INFORMASI PRODUK */

    .product-name {
        color: #0f172a;
        font-size: 14px;
        font-weight: 700;
        line-height: 1.5;
    }

    .product-category {
        font-size: 11px;
        color: #64748b;
        margin-top: 6px;
    }

    .stock-number {
        color: #334155;
        font-size: 15px;
        font-weight: 700;
        white-space: nowrap;
    }

    .forecast-number {
        color: #2563eb;
        font-size: 16px;
        font-weight: 800;
        white-space: nowrap;
    }

    .period-info {
        font-size: 11px;
        color: #64748b;
        margin-top: 7px;
    }

    /* GRAFIK PERBANDINGAN STOK */

    .comparison-chart {
        min-width: 140px;
        max-width: 200px;
        margin-top: 10px;
    }

    .bar-label {
        font-size: 10px;
        color: #64748b;
        margin-bottom: 4px;
    }

    .stock-track {
        width: 100%;
        height: 7px;
        background: #e2e8f0;
        border-radius: 20px;
        overflow: hidden;
        margin-bottom: 8px;
    }

    .stock-bar {
        height: 100%;
        background: #94a3b8;
        border-radius: 20px;
    }

    .forecast-bar {
        height: 100%;
        background: #2563eb;
        border-radius: 20px;
    }

    /* REKOMENDASI RESTOCK */

    .restock-number {
        color: #dc2626;
        font-size: 17px;
        font-weight: 800;
    }

    .restock-zero {
        color: #15803d;
        font-size: 14px;
        font-weight: 700;
    }

    /* STATUS KEPUTUSAN */

    .decision-label {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 12px;
        font-weight: 700;
        font-size: 12px;
        border-radius: 8px;
        white-space: nowrap;
    }

    .decision-danger {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .decision-safe {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .decision-note {
        color: #64748b;
        font-size: 11px;
        margin-top: 8px;
        line-height: 1.6;
    }

    /* TOMBOL KELOLA STOK */

    .btn-manage {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: 9px 12px;
        font-weight: 600;
        font-size: 12px;
        text-decoration: none;
        transition: .2s;
        white-space: nowrap;
    }

    .btn-manage:hover {
        background: #2563eb;
        color: white;
    }

    /* DATA KOSONG */

    .empty-state {
        text-align: center;
        padding: 50px 20px;
        color: #64748b;
    }

    .empty-state i {
        font-size: 45px;
        display: block;
        margin-bottom: 18px;
        color: #94a3b8;
    }

    .empty-state h5 {
        color: #0f172a;
        font-weight: 700;
    }

    .table-footer {
        border-top: 1px solid #e2e8f0;
        padding-top: 17px;
        margin-top: 15px;
        font-size: 12px;
        color: #64748b;
    }

    .analysis-note {
        padding: 17px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 12px;
        color: #64748b;
        line-height: 1.8;
        margin-top: 20px;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .analysis-hero {
            padding: 25px;
        }

        .analysis-hero h1 {
            font-size: 27px;
        }

        .hero-icon {
            display: none;
        }

        .stat-card {
            padding: 17px;
        }

        .stat-number {
            font-size: 26px;
        }

        .stat-label {
            font-size: 12px;
        }

        .method-card,
        .analysis-card {
            padding: 18px;
        }

        .filter-wrapper,
        .search-wrapper,
        .search-wrapper input,
        .status-filter {
            width: 100%;
        }

        .formula {
            font-size: 17px;
        }

    }

</style>

<!-- BANNER UTAMA -->

<div class="analysis-hero">

    <div>

        <div class="hero-label">
            COMPUTATIONAL ANALYSIS
        </div>

        <h1>Analisis Persediaan Barang</h1>

        <p>
            Prediksi kebutuhan persediaan produk menggunakan
            metode Simple Moving Average untuk membantu
            pengambilan keputusan restock.
        </p>

    </div>

    <div class="hero-icon">

        <i class="bi bi-graph-up-arrow"></i>

    </div>

</div>

<!-- STATISTIK ANALISIS -->

<div class="row g-3 mb-4">

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon icon-blue">

                <i class="bi bi-box-seam"></i>

            </div>

            <div class="stat-label">
                Total Produk
            </div>

            <div class="stat-number">
                <?= $total_produk; ?>
            </div>

            <div class="stat-description">
                Produk yang dianalisis
            </div>

        </div>

    </div>

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon icon-green">

                <i class="bi bi-check-circle"></i>

            </div>

            <div class="stat-label">
                Stok Cukup
            </div>

            <div class="stat-number"
                 style="color:#15803d;">

                <?= $total_aman; ?>

            </div>

            <div class="stat-description">
                Stok memenuhi hasil estimasi SMA
            </div>

        </div>

    </div>

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon icon-red">

                <i class="bi bi-exclamation-triangle"></i>

            </div>

            <div class="stat-label">
                Perlu Restock
            </div>

            <div class="stat-number"
                 style="color:#dc2626;">

                <?= $total_restock; ?>

            </div>

            <div class="stat-description">
                Stok di bawah estimasi kebutuhan
            </div>

        </div>

    </div>

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon icon-purple">

                <i class="bi bi-box-arrow-in-down"></i>

            </div>

            <div class="stat-label">
                Rekomendasi Tambahan
            </div>

            <div class="stat-number"
                 style="color:#7c3aed;">

                <?= $total_tambahan; ?>

                <small style="font-size:15px;">
                    unit
                </small>

            </div>

            <div class="stat-description">
                Total rekomendasi penambahan stok
            </div>

        </div>

    </div>

</div>

<!-- PENJELASAN METODE -->

<div class="method-card">

    <h5>

        <i class="bi bi-calculator text-primary me-2"></i>

        Simple Moving Average (SMA)

    </h5>

    <p>

        Metode Simple Moving Average digunakan untuk
        memperkirakan kebutuhan produk pada periode
        berikutnya berdasarkan rata-rata jumlah
        penjualan pada periode sebelumnya.

        Sistem menggunakan maksimal tiga periode
        penjualan terakhir yang tersedia.

    </p>

    <div class="formula-box">

        <div class="formula-title">
            RUMUS PERHITUNGAN
        </div>

        <div class="formula">

            SMA = (P1 + P2 + ... + Pn) / n

        </div>

        <div class="formula-description">

            P = Jumlah penjualan setiap periode<br>

            n = Jumlah periode penjualan yang tersedia,
            maksimal 3 periode<br>

            Hasil estimasi dibulatkan ke atas.

        </div>

    </div>

</div>

<!-- HASIL ANALISIS -->

<div class="analysis-card">

    <div class="table-heading">

        <div>

            <h5>Hasil Analisis Moving Average</h5>

            <p>
                Perbandingan stok saat ini dengan
                estimasi kebutuhan periode berikutnya.
            </p>

        </div>

        <div class="filter-wrapper">

            <div class="search-wrapper">

                <i class="bi bi-search"></i>

                <input
                    type="search"
                    id="searchStock"
                    placeholder="Cari nama produk..."
                    aria-label="Cari produk"
                >

            </div>

            <select
                id="filterStatus"
                class="form-select status-filter"
                aria-label="Filter hasil analisis"
            >

                <option value="">
                    Semua Status
                </option>

                <option value="restock">
                    Segera Restock
                </option>

                <option value="aman">
                    Stok Cukup
                </option>

            </select>

        </div>

    </div>

    <?php if (empty($hasil_analisis)): ?>

        <div class="empty-state">

            <i class="bi bi-bar-chart"></i>

            <h5>Belum ada data produk</h5>

            <p>
                Tambahkan produk untuk melakukan
                analisis persediaan.
            </p>

            <a href="produk-form.php"
               class="btn btn-primary">

                Tambah Produk

            </a>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table analysis-table">

                <thead>

                    <tr>

                        <th>Nama Produk</th>

                        <th>Stok Saat Ini</th>

                        <th>Estimasi SMA</th>

                        <th>Rekomendasi Restock</th>

                        <th>Status Keputusan</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody id="analysisTable">

                    <?php foreach ($hasil_analisis as $hasil):

                        $p = $hasil['produk'];

                        $stok = $hasil['stok'];

                        $estimasi = $hasil['estimasi'];

                        $tambahan = $hasil['tambahan'];

                        $butuh_restock =
                            $hasil['butuh_restock'];

                        // SKALA GRAFIK KHUSUS TAMPILAN
                        $nilai_max = max(
                            1,
                            $stok,
                            $estimasi
                        );

                        $persen_stok = max(
                            0,
                            min(100, ($stok / $nilai_max) * 100)
                        );

                        $persen_estimasi = max(
                            0,
                            min(100, ($estimasi / $nilai_max) * 100)
                        );

                    ?>

                        <tr data-status="<?= $butuh_restock
                            ? 'restock' : 'aman'; ?>">

                            <!-- NAMA PRODUK -->

                            <td>

                                <div class="product-name">

                                    <?= htmlspecialchars(
                                        $p['nama']
                                    ); ?>

                                </div>

                                <div class="product-category">

                                    <?= htmlspecialchars(
                                        $p['kategori']
                                    ); ?>

                                    ·

                                    <?= htmlspecialchars(
                                        $p['brand'] ?? '-'
                                    ); ?>

                                </div>

                            </td>

                            <!-- STOK SAAT INI -->

                            <td>

                                <span class="stock-number">

                                    <?= $stok; ?> unit

                                </span>

                            </td>

                            <!-- HASIL ESTIMASI SMA -->

                            <td>

                                <div class="forecast-number">

                                    <?= $estimasi; ?> unit

                                </div>

                                <div class="period-info">

                                    <?= htmlspecialchars(
                                        $hasil['detail']
                                    ); ?>

                                </div>

                                <!-- GRAFIK PERBANDINGAN -->

                                <div class="comparison-chart">

                                    <div class="bar-label">
                                        Stok saat ini
                                    </div>

                                    <div class="stock-track">

                                        <div
                                            class="stock-bar"
                                            style="width:<?= $persen_stok; ?>%;"
                                        ></div>

                                    </div>

                                    <div class="bar-label">
                                        Estimasi kebutuhan
                                    </div>

                                    <div class="stock-track">

                                        <div
                                            class="forecast-bar"
                                            style="width:<?= $persen_estimasi; ?>%;"
                                        ></div>

                                    </div>

                                </div>

                            </td>

                            <!-- REKOMENDASI RESTOCK -->

                            <td>

                                <?php if ($tambahan > 0): ?>

                                    <div class="restock-number">

                                        +<?= $tambahan; ?> unit

                                    </div>

                                    <div class="period-info">
                                        Penambahan persediaan
                                    </div>

                                <?php else: ?>

                                    <div class="restock-zero">

                                        0 unit

                                    </div>

                                    <div class="period-info">
                                        Tidak ada rekomendasi tambahan
                                    </div>

                                <?php endif; ?>

                            </td>

                            <!-- STATUS KEPUTUSAN -->

                            <td>

                                <?php if ($butuh_restock): ?>

                                    <span class="decision-label decision-danger">

                                        <i class="bi bi-exclamation-triangle"></i>

                                        Segera Restock

                                    </span>

                                <?php else: ?>

                                    <span class="decision-label decision-safe">

                                        <i class="bi bi-check-circle"></i>

                                        Stok Cukup

                                    </span>

                                <?php endif; ?>

                                <?php if ($hasil['periode'] === 0): ?>

                                    <div class="decision-note">
                                        Belum ada histori penjualan.
                                        Estimasi masih 0.
                                    </div>

                                <?php elseif ($hasil['periode'] < 3): ?>

                                    <div class="decision-note">

                                        Histori baru tersedia
                                        <?= $hasil['periode']; ?>
                                        periode.

                                    </div>

                                <?php endif; ?>

                            </td>

                            <!-- TOMBOL KELOLA PRODUK -->

                            <td>

                                <a
                                    href="produk-form.php?id=<?= (int) $p['id']; ?>"
                                    class="btn-manage"
                                >

                                    <i class="bi bi-pencil-square"></i>

                                    Kelola Stok

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <!-- PENCARIAN KOSONG -->

        <div
            id="searchEmpty"
            class="empty-state"
            style="display:none;"
        >

            <i class="bi bi-search"></i>

            <h5>Produk tidak ditemukan</h5>

            <p>
                Coba kata kunci atau filter yang berbeda.
            </p>

        </div>

        <div class="table-footer">

            Menampilkan

            <strong id="visibleCount">
                <?= $total_produk; ?>
            </strong>

            dari <?= $total_produk; ?> produk.

        </div>

    <?php endif; ?>

    <div class="analysis-note">

        <i class="bi bi-info-circle text-primary"></i>

        <strong>Catatan Analisis:</strong>

        Sistem merekomendasikan restock apabila stok
        saat ini lebih kecil daripada hasil prediksi SMA.

        Perhitungan menggunakan histori pesanan
        berstatus dibayar, dikirim, dan selesai.

        Rekomendasi tidak menambah stok secara otomatis.
        Admin tetap menentukan penambahan persediaan
        melalui menu Kelola Produk.

        Produk tanpa histori penjualan memiliki estimasi 0,
        sehingga hasilnya belum cukup untuk menyimpulkan
        kebutuhan stok yang sebenarnya.

    </div>

</div>

<!-- JAVASCRIPT PENCARIAN DAN FILTER -->

<script>

    const searchStock =
        document.getElementById('searchStock');

    const filterStatus =
        document.getElementById('filterStatus');

    function filterAnalysis() {

        const keyword =
            searchStock.value.toLowerCase().trim();

        const status =
            filterStatus.value;

        const rows =
            document.querySelectorAll('#analysisTable tr');

        let visible = 0;

        rows.forEach(function(row) {

            const text =
                row.textContent.toLowerCase();

            const matchSearch =
                text.includes(keyword);

            const matchStatus =
                status === '' ||
                row.dataset.status === status;

            const show =
                matchSearch && matchStatus;

            row.style.display =
                show ? '' : 'none';

            if (show) {
                visible++;
            }

        });

        const emptyMessage =
            document.getElementById('searchEmpty');

        const visibleCount =
            document.getElementById('visibleCount');

        if (emptyMessage) {

            emptyMessage.style.display =
                visible === 0 ? 'block' : 'none';

        }

        if (visibleCount) {

            visibleCount.textContent = visible;

        }

    }

    searchStock.addEventListener(
        'input',
        filterAnalysis
    );

    filterStatus.addEventListener(
        'change',
        filterAnalysis
    );

</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

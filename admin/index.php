
<?php
require_once __DIR__ . '/../function.php';
check_auth('admin');
include __DIR__ . '/../components/header.php';

$total_produk = query("SELECT COUNT(*) AS total FROM produk")[0]['total'];
$total_user   = query("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")[0]['total'];
$produk_restock = get_peringatan_restock();
$top_produk     = get_top_5_terlaris();
?>

<?php
// DATA TAMBAHAN KHUSUS UNTUK TAMPILAN

$total_restock = count($produk_restock);
$total_top = count($top_produk);

$max_terjual = !empty($top_produk)
    ? max(array_column($top_produk, 'total_terjual'))
    : 1;

$max_terjual = max(1, $max_terjual);
?>

<style>

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
    }

    /* BANNER DASHBOARD */

    .dashboard-hero {
        position: relative;
        overflow: hidden;
        isolation: isolate;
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
        align-items: center;
        justify-content: space-between;
        gap: 25px;
        box-shadow: 0 10px 30px rgba(29,78,216,.15);
    }

    .dashboard-hero::before {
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
        color: #93c5fd;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
        margin-bottom: 15px;
    }

    .dashboard-hero h1 {
        font-size: 34px;
        font-weight: 800;
        letter-spacing: -.8px;
        margin-bottom: 12px;
    }

    .dashboard-hero p {
        color: #cbd5e1;
        font-size: 14px;
        line-height: 1.8;
        margin-bottom: 0;
    }

    .hero-icon {
        font-size: 100px;
        color: #93c5fd;
        padding: 0 25px;
        filter: drop-shadow(
            0 0 20px rgba(96,165,250,.3)
        );
    }

    /* KARTU STATISTIK */

    .dashboard-stat {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 17px;
        padding: 23px;
        height: 100%;
        box-shadow: 0 5px 15px rgba(15,23,42,.04);
        transition: .25s;
    }

    .dashboard-stat:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(15,23,42,.09);
    }

    .stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 18px;
    }

    .stat-icon {
        width: 47px;
        height: 47px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
    }

    .icon-blue {
        background: #eff6ff;
        color: #2563eb;
    }

    .icon-green {
        background: #dcfce7;
        color: #15803d;
    }

    .icon-orange {
        background: #fff7ed;
        color: #c2410c;
    }

    .icon-purple {
        background: #f5f3ff;
        color: #7c3aed;
    }

    .stat-label {
        color: #64748b;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .stat-number {
        font-size: 35px;
        font-weight: 800;
        letter-spacing: -1px;
        margin-bottom: 7px;
    }

    .stat-description {
        font-size: 12px;
        color: #64748b;
    }

    /* JUDUL BAGIAN */

    .section-title {
        font-size: 23px;
        font-weight: 800;
        letter-spacing: -.5px;
        margin-bottom: 7px;
    }

    .section-description {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 22px;
    }

    /* KOTAK ANALISIS */

    .analysis-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 25px;
        height: 100%;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
    }

    .analysis-heading {
        display: flex;
        align-items: center;
        gap: 13px;
        margin-bottom: 25px;
    }

    .analysis-heading h5 {
        font-size: 18px;
        font-weight: 800;
        margin-bottom: 5px;
    }

    .analysis-heading p {
        color: #64748b;
        font-size: 12px;
        margin-bottom: 0;
    }

    .method-label {
        display: inline-block;
        padding: 6px 10px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 10px;
        font-weight: 700;
        border-radius: 6px;
        margin-bottom: 18px;
    }

    /* PERINGATAN RESTOCK */

    .restock-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 16px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .restock-item:last-child {
        border-bottom: none;
    }

    .restock-name {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .restock-category {
        color: #64748b;
        font-size: 12px;
        margin-top: 5px;
    }

    .stock-label {
        display: inline-block;
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        border-radius: 7px;
        padding: 7px 11px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .restock-info {
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 10px;
        padding: 15px;
        font-size: 12px;
        color: #9a3412;
        line-height: 1.8;
        margin-bottom: 15px;
    }

    /* GRAFIK PRODUK TERLARIS */

    .ranking-item {
        padding: 15px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .ranking-item:last-child {
        border-bottom: none;
    }

    .ranking-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }

    .ranking-product {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .rank-number {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 12px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .rank-first {
        background: #fef3c7;
        color: #b45309;
    }

    .ranking-name {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .ranking-category {
        font-size: 11px;
        color: #64748b;
        margin-top: 4px;
    }

    .ranking-value {
        color: #2563eb;
        font-size: 13px;
        font-weight: 800;
        white-space: nowrap;
    }

    .sales-progress {
        width: 100%;
        height: 10px;
        background: #f1f5f9;
        border-radius: 20px;
        overflow: hidden;
    }

    .sales-progress-bar {
        height: 100%;
        background: linear-gradient(
            90deg,
            #2563eb,
            #60a5fa
        );
        border-radius: 20px;
        transition: width .5s;
    }

    /* AKSES CEPAT */

    .quick-action {
        display: flex;
        align-items: center;
        gap: 15px;
        background: white;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        text-decoration: none;
        height: 100%;
        transition: .2s;
    }

    .quick-action:hover {
        border-color: #93c5fd;
        background: #f8fafc;
        color: #2563eb;
        transform: translateY(-3px);
    }

    .quick-action strong {
        font-size: 14px;
        display: block;
        margin-bottom: 5px;
    }

    .quick-action small {
        font-size: 11px;
        color: #64748b;
    }

    .quick-arrow {
        margin-left: auto;
        color: #94a3b8;
    }

    /* DATA KOSONG */

    .empty-state {
        text-align: center;
        padding: 40px 15px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.8;
    }

    .empty-state i {
        font-size: 42px;
        display: block;
        margin-bottom: 15px;
    }

    .empty-state h6 {
        font-size: 16px;
        color: #0f172a;
        font-weight: 700;
    }

    .dashboard-note {
        font-size: 12px;
        color: #64748b;
        margin-top: 20px;
        line-height: 1.8;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .dashboard-hero {
            padding: 25px;
        }

        .dashboard-hero h1 {
            font-size: 27px;
        }

        .hero-icon {
            display: none;
        }

        .dashboard-stat {
            padding: 17px;
        }

        .stat-number {
            font-size: 28px;
        }

        .stat-label {
            font-size: 12px;
        }

        .analysis-card {
            padding: 18px;
        }

        .section-title {
            font-size: 20px;
        }

    }

</style>

<!-- BANNER DASHBOARD -->

<div class="dashboard-hero">

    <div>

        <div class="hero-label">
            BUSINESS MANAGEMENT
        </div>

        <h1>
            Selamat datang,
            <?= htmlspecialchars(
                $_SESSION['user']['username'] ?? 'Admin'
            ); ?>!
        </h1>

        <p>
            Pantau perkembangan bisnis, kelola produk,
            dan analisis penjualan Toko Jaringan UMKM
            dalam satu dashboard.
        </p>

    </div>

    <div class="hero-icon">

        <i class="bi bi-graph-up-arrow"></i>

    </div>

</div>

<!-- STATISTIK DASHBOARD -->

<div class="row g-3 mb-4">

    <!-- TOTAL PRODUK -->

    <div class="col-6 col-lg-3">

        <div class="dashboard-stat">

            <div class="stat-top">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-box-seam"></i>
                </div>

            </div>

            <div class="stat-label">
                Total Produk
            </div>

            <div class="stat-number">
                <?= $total_produk; ?>
            </div>

            <div class="stat-description">
                Produk dalam katalog
            </div>

        </div>

    </div>

    <!-- TOTAL PELANGGAN -->

    <div class="col-6 col-lg-3">

        <div class="dashboard-stat">

            <div class="stat-top">

                <div class="stat-icon icon-green">
                    <i class="bi bi-people"></i>
                </div>

            </div>

            <div class="stat-label">
                Total Pelanggan
            </div>

            <div class="stat-number">
                <?= $total_user; ?>
            </div>

            <div class="stat-description">
                Pelanggan terdaftar
            </div>

        </div>

    </div>

    <!-- TOTAL RESTOCK -->

    <div class="col-6 col-lg-3">

        <div class="dashboard-stat">

            <div class="stat-top">

                <div class="stat-icon icon-orange">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>

            </div>

            <div class="stat-label">
                Perlu Restock
            </div>

            <div class="stat-number"
                 style="color:#c2410c;">

                <?= $total_restock; ?>

            </div>

            <div class="stat-description">
                Produk dengan stok di bawah 5
            </div>

        </div>

    </div>

    <!-- TOTAL PRODUK TERLARIS -->

    <div class="col-6 col-lg-3">

        <div class="dashboard-stat">

            <div class="stat-top">

                <div class="stat-icon icon-purple">
                    <i class="bi bi-trophy"></i>
                </div>

            </div>

            <div class="stat-label">
                Produk Terlaris
            </div>

            <div class="stat-number"
                 style="color:#7c3aed;">

                <?= $total_top; ?>

            </div>

            <div class="stat-description">
                Produk dalam peringkat
            </div>

        </div>

    </div>

</div>

<!-- AKSES CEPAT -->

<div class="mt-4 mb-4">

    <h2 class="section-title">
        Akses Cepat
    </h2>

    <p class="section-description">
        Kelola kebutuhan operasional toko Anda.
    </p>

    <div class="row g-3">

        <div class="col-md-4">

            <a href="produk-list.php"
               class="quick-action">

                <div class="stat-icon icon-blue">
                    <i class="bi bi-box-seam"></i>
                </div>

                <div>

                    <strong>Kelola Produk</strong>

                    <small>
                        Tambah, edit, dan hapus produk
                    </small>

                </div>

                <i class="bi bi-chevron-right quick-arrow"></i>

            </a>

        </div>

        <div class="col-md-4">

            <a href="pesanan-list.php"
               class="quick-action">

                <div class="stat-icon icon-green">
                    <i class="bi bi-truck"></i>
                </div>

                <div>

                    <strong>Kelola Pesanan</strong>

                    <small>
                        Status pesanan dan nomor resi
                    </small>

                </div>

                <i class="bi bi-chevron-right quick-arrow"></i>

            </a>

        </div>

        <div class="col-md-4">

            <a href="analisis-stok.php"
               class="quick-action">

                <div class="stat-icon icon-purple">
                    <i class="bi bi-bar-chart"></i>
                </div>

                <div>

                    <strong>Analisis Stok</strong>

                    <small>
                        Prediksi kebutuhan persediaan
                    </small>

                </div>

                <i class="bi bi-chevron-right quick-arrow"></i>

            </a>

        </div>

    </div>

</div>

<!-- ANALISIS BISNIS -->

<div class="mt-5 mb-4">

    <h2 class="section-title">
        Analisis &amp; Performa Bisnis
    </h2>

    <p class="section-description">
        Informasi komputasional untuk mendukung
        pengambilan keputusan pengelolaan UMKM.
    </p>

    <div class="row g-4 align-items-stretch">

        <!-- RULE-BASED RESTOCK WARNING -->

        <div class="col-lg-5">

            <div class="analysis-card">

                <div class="analysis-heading">

                    <div class="stat-icon icon-orange">

                        <i class="bi bi-exclamation-triangle"></i>

                    </div>

                    <div>

                        <h5>Peringatan Restock</h5>

                        <p>Pemantauan persediaan produk</p>

                    </div>

                </div>

                <span class="method-label">
                    RULE-BASED
                </span>

                <div class="restock-info">

                    Produk dengan stok kurang dari
                    5 unit akan ditampilkan secara
                    otomatis sebagai peringatan restock.

                </div>

                <?php if (empty($produk_restock)): ?>

                    <div class="empty-state">

                        <i class="bi bi-check-circle"
                           style="color:#16a34a;"></i>

                        <h6>Seluruh stok aman</h6>

                        Tidak ada produk dengan
                        stok di bawah 5 unit.

                    </div>

                <?php else: ?>

                    <?php foreach ($produk_restock as $r): ?>

                        <div class="restock-item">

                            <div>

                                <div class="restock-name">

                                    <?= htmlspecialchars($r['nama']); ?>

                                </div>

                                <div class="restock-category">

                                    <?= htmlspecialchars($r['kategori']); ?>

                                </div>

                            </div>

                            <span class="stock-label">

                                <?= $r['stok']; ?> unit

                            </span>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <a href="produk-list.php"
                   class="btn btn-outline-primary w-100 mt-4"
                   style="border-radius:9px;font-size:13px;padding:11px;">

                    Kelola Persediaan &rarr;

                </a>

            </div>

        </div>

        <!-- SCORING PRODUK TERLARIS -->

        <div class="col-lg-7">

            <div class="analysis-card">

                <div class="analysis-heading">

                    <div class="stat-icon icon-blue">

                        <i class="bi bi-trophy"></i>

                    </div>

                    <div>

                        <h5>5 Produk Terlaris</h5>

                        <p>Peringkat berdasarkan jumlah terjual</p>

                    </div>

                </div>

                <span class="method-label">
                    SCORING PENJUALAN
                </span>

                <?php if (empty($top_produk)): ?>

                    <div class="empty-state">

                        <i class="bi bi-bar-chart"></i>

                        <h6>Belum ada data penjualan</h6>

                        Grafik produk terlaris akan muncul
                        ketika terdapat pesanan berstatus dibayar.

                    </div>

                <?php else: ?>

                    <?php $no = 1; ?>

                    <?php foreach ($top_produk as $tp): ?>

                        <?php

                        $persentase = min(
                            100,
                            max(
                                0,
                                ($tp['total_terjual'] / $max_terjual)
                                * 100
                            )
                        );

                        ?>

                        <div class="ranking-item">

                            <div class="ranking-header">

                                <div class="ranking-product">

                                    <div class="rank-number <?= $no === 1 ? 'rank-first' : ''; ?>">

                                        #<?= $no++; ?>

                                    </div>

                                    <div>

                                        <div class="ranking-name">

                                            <?= htmlspecialchars($tp['nama']); ?>

                                        </div>

                                        <div class="ranking-category">

                                            <?= htmlspecialchars($tp['kategori']); ?>

                                        </div>

                                    </div>

                                </div>

                                <span class="ranking-value">

                                    <?= $tp['total_terjual']; ?> unit

                                </span>

                            </div>

                            <div class="sales-progress">

                                <div
                                    class="sales-progress-bar"
                                    style="width:<?= $persentase; ?>%;"
                                ></div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <div class="dashboard-note">

                    <i class="bi bi-info-circle"></i>

                    Peringkat menggunakan jumlah produk
                    terjual berdasarkan pesanan berstatus
                    dibayar, sesuai metode scoring asli.
                    Panjang grafik dibandingkan dengan
                    produk pada peringkat pertama.

                </div>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

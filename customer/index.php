
<?php
require_once __DIR__ . '/../function.php';
include __DIR__ . '/../components/header.php';

$keyword = $_GET['keyword'] ?? '';
$kategori = $_GET['kategori'] ?? '';
$produk = get_katalog($keyword, $kategori);
?>

<style>

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
    }

    .catalog-page {
        padding-bottom: 25px;
    }

    /* NAVBAR */

    .navbar {
        background: #0f172a !important;
        padding: 17px 0;
        box-shadow: 0 4px 15px rgba(15, 23, 42, .12);
    }

    .navbar-brand {
        font-weight: 800;
        letter-spacing: -.5px;
    }

    .navbar .nav-link {
        font-size: 14px;
        padding: 10px 15px !important;
        border-radius: 8px;
        transition: .2s;
    }

    .navbar .nav-link:hover {
        background: rgba(255, 255, 255, .1);
        color: white;
    }

    /* BANNER UTAMA */

    .catalog-hero {
        background: linear-gradient(
            120deg,
            #0f172a,
            #172554,
            #1d4ed8
        );
        border-radius: 22px;
        padding: 45px;
        min-height: 260px;
        color: white;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 25px;
        margin-bottom: 28px;
        box-shadow: 0 12px 30px rgba(29, 78, 216, .15);
        isolation: isolate;
    }

    .catalog-hero::before {
        content: "";
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(#ffffff09 1px, transparent 1px),
            linear-gradient(90deg, #ffffff09 1px, transparent 1px);
        background-size: 35px 35px;
        z-index: -1;
    }

    .hero-content {
        max-width: 650px;
    }

    .hero-label {
        display: inline-block;
        color: #93c5fd;
        font-weight: 700;
        letter-spacing: 2px;
        font-size: 12px;
        margin-bottom: 18px;
    }

    .hero-content h1 {
        font-size: clamp(30px, 4vw, 42px);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -1px;
        margin-bottom: 15px;
        color: white;
    }

    .hero-content h1 span {
        color: #93c5fd;
    }

    .hero-content p {
        font-size: 15px;
        color: #cbd5e1;
        line-height: 1.8;
        margin-bottom: 0;
    }

    .hero-illustration {
        width: 230px;
        flex-shrink: 0;
    }

    .hero-illustration svg {
        width: 100%;
        filter: drop-shadow(
            0 0 20px rgba(96, 165, 250, .35)
        );
    }

    /* PENCARIAN DAN FILTER */

    .filter-box {
        background: white;
        padding: 22px;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 15px rgba(15, 23, 42, .04);
        margin-bottom: 32px;
    }

    .filter-box label {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
    }

    .filter-box .form-control,
    .filter-box .form-select {
        height: 48px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background-color: #f8fafc;
        font-size: 14px;
        padding-left: 15px;
    }

    .filter-box .form-control:focus,
    .filter-box .form-select:focus {
        background-color: white;
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, .1);
    }

    .btn-search {
        height: 48px;
        border: none;
        border-radius: 10px;
        background: #2563eb;
        color: white;
        font-weight: 600;
        transition: .2s;
    }

    .btn-search:hover {
        background: #1d4ed8;
        color: white;
    }

    /* JUDUL PRODUK */

    .section-heading {
        margin-bottom: 23px;
    }

    .section-heading h2 {
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -.6px;
        margin-bottom: 6px;
    }

    .section-heading p {
        font-size: 14px;
        color: #64748b;
        margin-bottom: 0;
    }

    /* KARTU PRODUK */

    .product-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 12px;
        height: 100%;
        display: flex;
        flex-direction: column;
        box-shadow: 0 4px 15px rgba(15, 23, 42, .04);
        transition: .25s ease;
    }

    .product-card:hover {
        transform: translateY(-5px);
        border-color: #bfdbfe;
        box-shadow: 0 15px 30px rgba(15, 23, 42, .09);
    }

    .product-image {
        height: 220px;
        background: #f8fafc;
        border-radius: 12px;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
        position: relative;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 20px;
        transition: .3s;
    }

    .product-card:hover .product-image img {
        transform: scale(1.05);
    }

    /* TAMPILAN JIKA FOTO BELUM TERSEDIA */

    .image-placeholder {
        display: none;
        text-align: center;
        color: #94a3b8;
        font-size: 12px;
    }

    .image-placeholder svg {
        display: block;
        margin: 0 auto 10px;
    }

    .product-content {
        padding: 18px 7px 7px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .product-category {
        align-self: flex-start;
        background: #eff6ff;
        color: #2563eb;
        font-size: 11px;
        font-weight: 700;
        border-radius: 6px;
        padding: 5px 10px;
        margin-bottom: 12px;
        text-transform: uppercase;
    }

    .product-name {
        font-size: 18px;
        font-weight: 700;
        line-height: 1.5;
        color: #0f172a;
        margin-bottom: 5px;
    }

    .product-brand {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 18px;
    }

    .product-price {
        color: #2563eb;
        font-size: 23px;
        font-weight: 800;
        letter-spacing: -.5px;
        margin-top: auto;
        margin-bottom: 18px;
    }

    /* TOMBOL PRODUK */

    .product-actions {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 8px;
        border-top: 1px solid #f1f5f9;
        padding-top: 15px;
    }

    .btn-detail,
    .btn-cart {
        min-height: 42px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none;
        transition: .2s;
        text-align: center;
        padding: 8px;
    }

    .btn-detail {
        background: white;
        border: 1px solid #cbd5e1;
        color: #334155;
    }

    .btn-detail:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .btn-cart {
        background: #2563eb;
        color: white;
        border: 1px solid #2563eb;
    }

    .btn-cart:hover {
        background: #1d4ed8;
        color: white;
    }

    /* PRODUK TIDAK DITEMUKAN */

    .empty-state {
        background: white;
        border: 1px dashed #cbd5e1;
        border-radius: 18px;
        padding: 60px 20px;
        text-align: center;
    }

    .empty-state h4 {
        font-weight: 700;
        margin: 15px 0 10px;
    }

    .empty-state p {
        color: #64748b;
        font-size: 14px;
    }

    .reset-link {
        display: inline-block;
        margin-top: 10px;
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
    }

    /* FOOTER */

    footer {
        background: white;
        padding: 25px !important;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .catalog-hero {
            padding: 30px;
            min-height: auto;
        }

        .hero-content h1 {
            font-size: 30px;
        }

        .hero-illustration {
            display: none;
        }

        .filter-box {
            padding: 17px;
        }

        .product-image {
            height: 200px;
        }

        .product-name {
            font-size: 16px;
        }

        .product-price {
            font-size: 20px;
        }

    }

</style>

<div class="catalog-page">

    <!-- BANNER UTAMA -->

    <section class="catalog-hero">

        <div class="hero-content">

            <span class="hero-label">
                NETWORK &amp; TECHNOLOGY
            </span>

            <h1>
                Solusi jaringan untuk<br>
                <span>setiap kebutuhan.</span>
            </h1>

            <p>
                Temukan berbagai perangkat jaringan
                untuk kebutuhan rumah, bisnis,
                dan pengembangan usaha Anda.
            </p>

        </div>

        <div class="hero-illustration">

            <svg viewBox="0 0 220 220"
                 fill="none"
                 stroke="#93c5fd"
                 stroke-width="3"
                 stroke-linecap="round">

                <circle cx="110" cy="110" r="100"
                        opacity=".12"/>

                <circle cx="110" cy="110" r="80"
                        opacity=".2"/>

                <path d="M50 70 Q110 20 170 70"/>
                <path d="M70 90 Q110 55 150 90"/>
                <path d="M90 110 Q110 92 130 110"/>

                <circle cx="110" cy="127"
                        r="5" fill="#93c5fd"/>

                <rect x="40" y="151"
                      width="140" height="35"
                      rx="9" fill="#1e40af"/>

                <path d="M53 151V120"/>
                <path d="M167 151V120"/>

                <circle cx="58" cy="169"
                        r="2" fill="#93c5fd"/>

                <circle cx="70" cy="169"
                        r="2" fill="#93c5fd"/>

                <circle cx="82" cy="169"
                        r="2" fill="#93c5fd"/>

                <path d="M137 169H163"/>

            </svg>

        </div>

    </section>

    <!-- FORM PENCARIAN DAN FILTER -->

    <div class="filter-box">

        <form method="get"
              class="row g-3 align-items-end">

            <div class="col-md-5">

                <label for="keyword">
                    Cari Produk
                </label>

                <input
                    type="text"
                    name="keyword"
                    id="keyword"
                    class="form-control"
                    placeholder="Cari nama produk atau brand..."
                    value="<?= htmlspecialchars($keyword); ?>"
                >

            </div>

            <div class="col-md-4">

                <label for="kategori">
                    Kategori Produk
                </label>

                <select
                    name="kategori"
                    id="kategori"
                    class="form-select"
                >

                    <option value="">
                        Semua Kategori
                    </option>

                    <option value="Router"
                        <?= $kategori === 'Router' ? 'selected' : ''; ?>>
                        Router
                    </option>

                    <option value="Kabel UTP"
                        <?= $kategori === 'Kabel UTP' ? 'selected' : ''; ?>>
                        Kabel UTP
                    </option>

                    <option value="Switch"
                        <?= $kategori === 'Switch' ? 'selected' : ''; ?>>
                        Switch
                    </option>

                    <option value="Access Point"
                        <?= $kategori === 'Access Point' ? 'selected' : ''; ?>>
                        Access Point
                    </option>

                    <option value="Aksesoris"
                        <?= $kategori === 'Aksesoris' ? 'selected' : ''; ?>>
                        Aksesoris
                    </option>

                </select>

            </div>

            <div class="col-md-3">

                <button type="submit"
                        class="btn btn-search w-100">

                    Cari Produk

                </button>

            </div>

        </form>

    </div>

    <!-- JUDUL KATALOG -->

    <div class="section-heading">

        <h2>Katalog Produk</h2>

        <p>
            Pilih perangkat jaringan yang sesuai
            dengan kebutuhan Anda.
        </p>

    </div>

    <!-- DAFTAR PRODUK -->

    <div class="row g-4">

        <?php if (empty($produk)): ?>

            <div class="col-12">

                <div class="empty-state">

                    <svg width="65" height="65"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="#94a3b8"
                         stroke-width="1.5"
                         stroke-linecap="round">

                        <circle cx="10" cy="10" r="7"/>
                        <path d="M15 15L21 21"/>

                    </svg>

                    <h4>Produk tidak ditemukan</h4>

                    <p>
                        Coba gunakan kata kunci
                        atau kategori yang berbeda.
                    </p>

                    <a href="index.php"
                       class="reset-link">

                        Lihat semua produk

                    </a>

                </div>

            </div>

        <?php else: ?>

            <?php foreach ($produk as $p): ?>

                <div class="col-12 col-sm-6 col-lg-4">

                    <div class="product-card">

                        <?php
                            $gambar_path = (!empty($p['gambar']) && file_exists(__DIR__ . '/../assets/img/' . $p['gambar']))
                                ? $base_url . 'assets/img/' . htmlspecialchars($p['gambar'])
                                : $base_url . 'assets/img/default.jpg';
                        ?>

                        <!-- FOTO PRODUK -->

                        <div class="product-image">

                            <img
                                src="<?= $gambar_path; ?>"
                                alt="<?= htmlspecialchars($p['nama']); ?>"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >

                            <div class="image-placeholder">

                                <svg width="55" height="55"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="#94a3b8"
                                     stroke-width="1.3">

                                    <rect x="3" y="3"
                                          width="18" height="18"
                                          rx="3"/>

                                    <circle cx="8" cy="8" r="2"/>

                                    <path d="M3 17L9 11L14 16L17 13L21 17"/>

                                </svg>

                                Foto belum tersedia

                            </div>

                        </div>

                        <!-- INFORMASI PRODUK -->

                        <div class="product-content">

                            <span class="product-category">

                                <?= htmlspecialchars($p['kategori']); ?>

                            </span>

                            <h5 class="product-name">

                                <?= htmlspecialchars($p['nama']); ?>

                            </h5>

                            <p class="product-brand">

                                Brand:
                                <?= htmlspecialchars($p['brand']); ?>

                            </p>

                            <div class="product-price">

                                Rp <?= number_format($p['harga'], 0, ',', '.'); ?>

                            </div>

                            <!-- TOMBOL AKSI -->

                            <div class="product-actions">

                                <a
                                    href="detail-produk.php?id=<?= $p['id']; ?>"
                                    class="btn-detail"
                                >

                                    Detail

                                </a>

                                <a
                                    href="keranjang.php?action=add&id=<?= $p['id']; ?>"
                                    class="btn-cart"
                                >

                                    <svg width="16"
                                         height="16"
                                         viewBox="0 0 24 24"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.8"
                                         stroke-linecap="round"
                                         stroke-linejoin="round">

                                        <path d="M2 3H5L8 16H19L22 7H6"/>

                                        <circle cx="9" cy="21" r="1"/>

                                        <circle cx="19" cy="21" r="1"/>

                                    </svg>

                                    Keranjang

                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

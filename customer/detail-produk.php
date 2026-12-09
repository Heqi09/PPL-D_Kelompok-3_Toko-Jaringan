
<?php
require_once __DIR__ . '/../function.php';
include __DIR__ . '/../components/header.php';

$id = intval($_GET['id'] ?? 0);
$data = query("SELECT * FROM produk WHERE id = $id");

if (empty($data)) {
    echo "<div class='alert alert-danger py-4 text-center mt-3'>Produk tidak ditemukan! <a href='index.php'>Kembali ke katalog</a></div>";
    include __DIR__ . '/../components/footer.php';
    exit();
}

$p = $data[0];

$gambar_path = (!empty($p['gambar']) && file_exists(__DIR__ . '/../assets/img/' . $p['gambar']))
    ? $base_url . 'assets/img/' . htmlspecialchars($p['gambar'])
    : $base_url . 'assets/img/default.jpg';
?>

<style>

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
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

    /* NAVIGASI HALAMAN */

    .product-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        font-size: 14px;
        margin: 25px 0;
        color: #64748b;
    }

    .product-breadcrumb a {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
    }

    .product-breadcrumb a:hover {
        text-decoration: underline;
    }

    /* KOTAK DETAIL PRODUK */

    .detail-container {
        background: white;
        padding: 28px;
        border: 1px solid #e2e8f0;
        border-radius: 22px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
        margin-bottom: 40px;
    }

    /* BAGIAN FOTO PRODUK */

    .product-photo {
        min-height: 440px;
        height: 100%;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        padding: 30px;
    }

    .product-photo img {
        width: 100%;
        max-height: 420px;
        object-fit: contain;
        transition: transform .4s ease;
    }

    .product-photo:hover img {
        transform: scale(1.06);
    }

    /* JIKA FOTO TIDAK TERSEDIA */

    .photo-placeholder {
        display: none;
        text-align: center;
        color: #94a3b8;
    }

    .photo-placeholder svg {
        display: block;
        margin: 0 auto 15px;
    }

    .photo-placeholder p {
        margin-bottom: 0;
        font-size: 14px;
    }

    /* INFORMASI PRODUK */

    .product-info {
        padding: 15px;
    }

    .product-labels {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
    }

    .category-label {
        background: #eff6ff;
        color: #2563eb;
        padding: 7px 13px;
        font-size: 12px;
        font-weight: 700;
        border-radius: 7px;
        text-transform: uppercase;
    }

    .brand-label {
        background: #f1f5f9;
        color: #475569;
        padding: 7px 13px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 7px;
    }

    .product-title {
        font-size: 32px;
        font-weight: 800;
        line-height: 1.3;
        letter-spacing: -.7px;
        margin-bottom: 18px;
        overflow-wrap: anywhere;
    }

    .product-price {
        color: #2563eb;
        font-size: 34px;
        font-weight: 800;
        letter-spacing: -1px;
        margin-bottom: 20px;
    }

    /* INFORMASI STOK */

    .stock-info {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        background: #f1f5f9;
        color: #334155;
        padding: 10px 15px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 25px;
    }

    .stock-info svg {
        flex-shrink: 0;
    }

    /* DESKRIPSI PRODUK */

    .product-description {
        border-top: 1px solid #e2e8f0;
        padding-top: 23px;
        margin-bottom: 28px;
    }

    .product-description h5 {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 15px;
    }

    .product-description p {
        color: #64748b;
        font-size: 15px;
        line-height: 1.9;
        margin-bottom: 0;
        overflow-wrap: anywhere;
    }

    /* TOMBOL AKSI */

    .product-buttons {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .btn-add-cart,
    .btn-back {
        min-height: 51px;
        padding: 12px 18px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        text-decoration: none;
        transition: .2s ease;
        text-align: center;
    }

    .btn-add-cart {
        background: linear-gradient(
            135deg,
            #2563eb,
            #1d4ed8
        );
        color: white;
        border: 1px solid #2563eb;
        box-shadow: 0 6px 15px rgba(37, 99, 235, .2);
    }

    .btn-add-cart:hover {
        background: #1e40af;
        color: white;
        transform: translateY(-2px);
    }

    .btn-back {
        background: white;
        color: #475569;
        border: 1px solid #cbd5e1;
    }

    .btn-back:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .btn-add-cart:focus-visible,
    .btn-back:focus-visible {
        outline: 3px solid #93c5fd;
        outline-offset: 3px;
    }

    /* FOOTER */

    footer {
        background: white;
        padding: 25px !important;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .detail-container {
            padding: 15px;
            border-radius: 15px;
        }

        .product-photo {
            min-height: 280px;
            padding: 20px;
        }

        .product-photo img {
            max-height: 300px;
        }

        .product-info {
            padding: 10px 5px;
        }

        .product-title {
            font-size: 26px;
        }

        .product-price {
            font-size: 28px;
        }

        .product-breadcrumb {
            font-size: 12px;
        }

    }

</style>

<!-- NAVIGASI HALAMAN -->

<div class="product-breadcrumb">

    <a href="index.php">Katalog Produk</a>

    <span>/</span>

    <span>Detail Produk</span>

</div>

<!-- KOTAK DETAIL PRODUK -->

<div class="detail-container">

    <div class="row g-4">

        <!-- BAGIAN FOTO -->

        <div class="col-md-6">

            <div class="product-photo">

                <img
                    src="<?= $gambar_path; ?>"
                    alt="<?= htmlspecialchars($p['nama']); ?>"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                >

                <div class="photo-placeholder">

                    <svg width="85"
                         height="85"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="#94a3b8"
                         stroke-width="1.2">

                        <rect x="3" y="3"
                              width="18"
                              height="18"
                              rx="3"/>

                        <circle cx="8" cy="8" r="2"/>

                        <path d="M3 17L9 11L14 16L17 13L21 17"/>

                    </svg>

                    <p>Foto produk belum tersedia</p>

                </div>

            </div>

        </div>

        <!-- BAGIAN INFORMASI -->

        <div class="col-md-6">

            <div class="product-info">

                <!-- KATEGORI DAN BRAND -->

                <div class="product-labels">

                    <span class="category-label">

                        <?= htmlspecialchars($p['kategori']); ?>

                    </span>

                    <span class="brand-label">

                        <?= htmlspecialchars($p['brand']); ?>

                    </span>

                </div>

                <!-- NAMA PRODUK -->

                <h1 class="product-title">

                    <?= htmlspecialchars($p['nama']); ?>

                </h1>

                <!-- HARGA PRODUK -->

                <div class="product-price">

                    Rp <?= number_format($p['harga'], 0, ',', '.'); ?>

                </div>

                <!-- STOK PRODUK -->

                <div class="stock-info">

                    <svg width="17"
                         height="17"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linejoin="round">

                        <path d="M3 7L12 3L21 7V17L12 21L3 17Z"/>

                        <path d="M3 7L12 12L21 7M12 12V21"/>

                    </svg>

                    Stok tersedia:
                    <strong><?= $p['stok']; ?> unit</strong>

                </div>

                <!-- DESKRIPSI PRODUK -->

                <div class="product-description">

                    <h5>Deskripsi Produk</h5>

                    <p>

                        <?= nl2br(htmlspecialchars($p['deskripsi'])); ?>

                    </p>

                </div>

                <!-- TOMBOL AKSI -->

                <div class="product-buttons">

                    <a
                        href="keranjang.php?action=add&id=<?= $p['id']; ?>"
                        class="btn-add-cart"
                    >

                        <svg width="20"
                             height="20"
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

                        Tambah ke Keranjang

                    </a>

                    <a href="index.php"
                       class="btn-back">

                        <svg width="19"
                             height="19"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">

                            <path d="M19 12H5M12 19L5 12L12 5"/>

                        </svg>

                        Kembali ke Katalog

                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

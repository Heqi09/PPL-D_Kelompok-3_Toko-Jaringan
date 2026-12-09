
<?php
require_once __DIR__ . '/../function.php';
check_auth('customer');

$user_id = $_SESSION['user']['id'];
$action = $_GET['action'] ?? '';
$produk_id = intval($_GET['id'] ?? 0);

if ($action === 'add' && $produk_id > 0) {
    tambah_keranjang($user_id, $produk_id, 1);
    header("Location: keranjang.php");
    exit();
}

if ($action === 'delete' && $produk_id > 0) {
    mysqli_query($conn, "DELETE FROM keranjang WHERE user_id = $user_id AND produk_id = $produk_id");
    header("Location: keranjang.php");
    exit();
}

$cart_items = query("SELECT k.id as cart_id, k.qty, p.* FROM keranjang k JOIN produk p ON k.produk_id = p.id WHERE k.user_id = $user_id");
$total_harga = 0;

include __DIR__ . '/../components/header.php';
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

    /* BREADCRUMB */

    .cart-breadcrumb {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
        color: #64748b;
        margin: 25px 0;
    }

    .cart-breadcrumb a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
    }

    /* JUDUL HALAMAN */

    .cart-heading {
        margin-bottom: 30px;
    }

    .cart-heading h1 {
        font-size: 32px;
        font-weight: 800;
        letter-spacing: -.8px;
        margin-bottom: 8px;
    }

    .cart-heading p {
        font-size: 14px;
        color: #64748b;
        margin-bottom: 0;
    }

    /* KOTAK KERANJANG */

    .cart-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 20px;
        box-shadow: 0 5px 20px rgba(15, 23, 42, .04);
    }

    .cart-card-title {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 20px;
    }

    /* TABEL PRODUK */

    .cart-table {
        margin-bottom: 0;
        min-width: 620px;
        vertical-align: middle;
    }

    .cart-table thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        border: none;
        padding: 16px 12px;
        white-space: nowrap;
    }

    .cart-table thead th:first-child {
        border-radius: 8px 0 0 8px;
    }

    .cart-table thead th:last-child {
        border-radius: 0 8px 8px 0;
    }

    .cart-table tbody td {
        padding: 22px 12px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13px;
        color: #334155;
    }

    .cart-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* INFORMASI PRODUK */

    .cart-product {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 175px;
    }

    .cart-product-image {
        width: 65px;
        height: 65px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .cart-product-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 5px;
    }

    .image-placeholder {
        display: none;
        color: #94a3b8;
    }

    .cart-product-name {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.5;
        color: #0f172a;
        overflow-wrap: anywhere;
    }

    .cart-product-brand {
        font-size: 12px;
        color: #64748b;
        margin-top: 4px;
    }

    .cart-price {
        white-space: nowrap;
    }

    .cart-subtotal {
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
    }

    /* JUMLAH PRODUK */

    .quantity-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 40px;
        height: 35px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        font-weight: 600;
        color: #334155;
    }

    /* TOMBOL HAPUS */

    .btn-delete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: .2s;
    }

    .btn-delete:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: white;
    }

    /* RINGKASAN BELANJA */

    .summary-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 25px;
        box-shadow: 0 5px 20px rgba(15, 23, 42, .04);
    }

    .summary-card h4 {
        font-size: 19px;
        font-weight: 800;
        letter-spacing: -.3px;
        margin-bottom: 25px;
    }

    .summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 14px;
        color: #64748b;
        margin-bottom: 17px;
    }

    .summary-row strong {
        color: #334155;
        font-size: 14px;
    }

    .summary-divider {
        height: 1px;
        background: #e2e8f0;
        margin: 20px 0;
    }

    .total-label {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 6px;
    }

    .total-price {
        color: #2563eb;
        font-size: 30px;
        font-weight: 800;
        letter-spacing: -.8px;
        margin-bottom: 20px;
        overflow-wrap: anywhere;
    }

    .shipping-note {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px;
        font-size: 12px;
        color: #64748b;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    /* TOMBOL CHECKOUT */

    .btn-checkout {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        min-height: 49px;
        background: linear-gradient(
            135deg,
            #2563eb,
            #1d4ed8
        );
        border: none;
        border-radius: 10px;
        color: white;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 7px 18px rgba(37, 99, 235, .2);
        transition: .2s;
    }

    .btn-checkout:hover {
        background: #1e40af;
        color: white;
        transform: translateY(-2px);
    }

    /* TOMBOL LANJUT BELANJA */

    .btn-continue {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        background: white;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        color: #334155;
        padding: 13px 20px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        margin-top: 22px;
        transition: .2s;
    }

    .btn-continue:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #2563eb;
    }

    /* KERANJANG KOSONG */

    .empty-cart {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        text-align: center;
        padding: 70px 25px;
        box-shadow: 0 5px 20px rgba(15, 23, 42, .04);
    }

    .empty-icon {
        width: 110px;
        height: 110px;
        background: #eff6ff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2563eb;
        margin: 0 auto 25px;
    }

    .empty-cart h3 {
        font-size: 25px;
        font-weight: 800;
        margin-bottom: 12px;
    }

    .empty-cart p {
        color: #64748b;
        font-size: 14px;
        line-height: 1.8;
        margin-bottom: 25px;
    }

    .btn-shop {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: #2563eb;
        color: white;
        text-decoration: none;
        padding: 14px 25px;
        font-weight: 600;
        font-size: 14px;
        border-radius: 10px;
        transition: .2s;
    }

    .btn-shop:hover {
        background: #1d4ed8;
        color: white;
    }

    footer {
        background: white;
        padding: 25px !important;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .cart-heading h1 {
            font-size: 26px;
        }

        .cart-card {
            padding: 14px;
        }

        .summary-card {
            padding: 20px;
        }

        .total-price {
            font-size: 27px;
        }

        .cart-breadcrumb {
            font-size: 12px;
        }

        .btn-continue {
            width: 100%;
        }

    }

</style>

<!-- NAVIGASI HALAMAN -->

<div class="cart-breadcrumb">

    <a href="index.php">Katalog Produk</a>

    <span>/</span>

    <span>Keranjang Belanja</span>

</div>

<!-- JUDUL HALAMAN -->

<div class="cart-heading">

    <h1>Keranjang Belanja</h1>

    <p>
        Periksa kembali produk pilihan Anda
        sebelum melanjutkan pembayaran.
    </p>

</div>

<?php if (empty($cart_items)): ?>

    <!-- TAMPILAN KERANJANG KOSONG -->

    <div class="empty-cart">

        <div class="empty-icon">

            <svg width="55"
                 height="55"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.5"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <path d="M2 3H5L8 16H19L22 7H6"/>

                <circle cx="9" cy="21" r="1"/>

                <circle cx="19" cy="21" r="1"/>

            </svg>

        </div>

        <h3>Keranjang Anda masih kosong</h3>

        <p>
            Belum ada produk yang ditambahkan.
            <br>
            Temukan perangkat jaringan yang Anda butuhkan.
        </p>

        <a href="index.php" class="btn-shop">

            Belanja Sekarang &rarr;

        </a>

    </div>

<?php else: ?>

    <div class="row g-4 align-items-start">

        <!-- DAFTAR PRODUK -->

        <div class="col-lg-8">

            <div class="cart-card">

                <div class="cart-card-title">
                    Daftar Produk
                </div>

                <div class="table-responsive">

                    <table class="table cart-table">

                        <thead>

                            <tr>

                                <th>Produk</th>

                                <th>Harga</th>

                                <th>Jumlah</th>

                                <th>Subtotal</th>

                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($cart_items as $item):

                                $subtotal = $item['harga'] * $item['qty'];

                                $total_harga += $subtotal;

                                $gambar_path = (
                                    !empty($item['gambar']) &&
                                    file_exists(
                                        __DIR__ . '/../assets/img/' .
                                        $item['gambar']
                                    )
                                )
                                    ? $base_url . 'assets/img/' . htmlspecialchars($item['gambar'])
                                    : $base_url . 'assets/img/default.jpg';

                            ?>

                            <tr>

                                <!-- PRODUK -->

                                <td>

                                    <div class="cart-product">

                                        <div class="cart-product-image">

                                            <img
                                                src="<?= $gambar_path; ?>"
                                                alt="<?= htmlspecialchars($item['nama']); ?>"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                            >

                                            <div class="image-placeholder">

                                                <svg width="28"
                                                     height="28"
                                                     viewBox="0 0 24 24"
                                                     fill="none"
                                                     stroke="currentColor"
                                                     stroke-width="1.5">

                                                    <rect x="3" y="3"
                                                          width="18" height="18"
                                                          rx="3"/>

                                                    <circle cx="8" cy="8" r="2"/>

                                                    <path d="M3 17L9 11L14 16L17 13L21 17"/>

                                                </svg>

                                            </div>

                                        </div>

                                        <div>

                                            <div class="cart-product-name">

                                                <?= htmlspecialchars($item['nama']); ?>

                                            </div>

                                            <div class="cart-product-brand">

                                                <?= htmlspecialchars($item['brand']); ?>

                                            </div>

                                        </div>

                                    </div>

                                </td>

                                <!-- HARGA -->

                                <td class="cart-price">

                                    Rp <?= number_format($item['harga'], 0, ',', '.'); ?>

                                </td>

                                <!-- JUMLAH -->

                                <td>

                                    <span class="quantity-box">

                                        <?= $item['qty']; ?>

                                    </span>

                                </td>

                                <!-- SUBTOTAL -->

                                <td>

                                    <span class="cart-subtotal">

                                        Rp <?= number_format($subtotal, 0, ',', '.'); ?>

                                    </span>

                                </td>

                                <!-- HAPUS PRODUK -->

                                <td>

                                    <a
                                        href="keranjang.php?action=delete&id=<?= $item['id']; ?>"
                                        class="btn-delete"
                                        onclick="return confirm('Hapus item ini?')"
                                    >

                                        <svg width="14"
                                             height="14"
                                             viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.8"
                                             stroke-linecap="round"
                                             stroke-linejoin="round">

                                            <path d="M3 6H21M8 6V3H16V6"/>

                                            <path d="M5 6L6 21H18L19 6"/>

                                            <path d="M10 10V17M14 10V17"/>

                                        </svg>

                                        Hapus

                                    </a>

                                </td>

                            </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <!-- LANJUT BELANJA -->

            <a href="index.php" class="btn-continue">

                <svg width="18"
                     height="18"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M19 12H5M12 19L5 12L12 5"/>

                </svg>

                Lanjut Belanja

            </a>

        </div>

        <!-- RINGKASAN BELANJA -->

        <div class="col-lg-4">

            <div class="summary-card">

                <h4>Ringkasan Belanja</h4>

                <div class="summary-row">

                    <span>Jenis produk</span>

                    <strong>
                        <?= count($cart_items); ?> produk
                    </strong>

                </div>

                <div class="summary-row">

                    <span>Total barang</span>

                    <strong>
                        <?= array_sum(array_column($cart_items, 'qty')); ?> unit
                    </strong>

                </div>

                <div class="summary-row">

                    <span>Subtotal</span>

                    <strong>

                        Rp <?= number_format($total_harga, 0, ',', '.'); ?>

                    </strong>

                </div>

                <div class="summary-divider"></div>

                <div class="total-label">
                    Total Pembayaran
                </div>

                <div class="total-price">

                    Rp <?= number_format($total_harga, 0, ',', '.'); ?>

                </div>

                <div class="shipping-note">

                    Biaya pengiriman belum termasuk
                    dan akan dihitung pada halaman checkout.

                </div>

                <!-- TOMBOL CHECKOUT -->

                <a href="chekout.php" class="btn-checkout">

                    Checkout

                    <svg width="18"
                         height="18"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="M5 12H19M12 5L19 12L12 19"/>

                    </svg>

                </a>

            </div>

        </div>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>

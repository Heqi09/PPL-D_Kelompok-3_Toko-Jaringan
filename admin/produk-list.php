
<?php
require_once __DIR__ . '/../function.php';
check_auth('admin');

// FUNGSI HAPUS PRODUK ASLI
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    hapus_produk($_GET['id']);
    header("Location: produk-list.php");
    exit();
}

// AMBIL DATA PRODUK
$produk = query("SELECT * FROM produk ORDER BY id DESC");

// STATISTIK UNTUK TAMPILAN
$total_produk = count($produk);
$stok_aman = 0;
$stok_menipis = 0;
$stok_habis = 0;

foreach ($produk as $p) {
    if ($p['stok'] <= 0) {
        $stok_habis++;
    } elseif ($p['stok'] < 5) {
        $stok_menipis++;
    } else {
        $stok_aman++;
    }
}

include __DIR__ . '/../components/header.php';
?>

<style>

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
    }

    /* NAVIGASI HALAMAN */

    .product-breadcrumb {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 13px;
        color: #64748b;
        margin: 25px 0;
    }

    .product-breadcrumb a {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
    }

    /* JUDUL HALAMAN */

    .page-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 30px;
    }

    .page-heading h1 {
        font-size: 34px;
        font-weight: 800;
        letter-spacing: -.8px;
        margin-bottom: 8px;
    }

    .page-heading p {
        color: #64748b;
        font-size: 14px;
        margin-bottom: 0;
    }

    /* TOMBOL TAMBAH PRODUK */

    .btn-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px 20px;
        background: linear-gradient(
            135deg,
            #2563eb,
            #1d4ed8
        );
        color: white;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(37,99,235,.2);
        transition: .2s;
    }

    .btn-add:hover {
        background: #1e40af;
        color: white;
        transform: translateY(-2px);
    }

    /* KARTU STATISTIK */

    .stat-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 4px 15px rgba(15,23,42,.04);
        transition: .2s;
    }

    .stat-card:hover {
        transform: translateY(-3px);
    }

    .stat-label {
        color: #64748b;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .stat-number {
        font-size: 32px;
        font-weight: 800;
        letter-spacing: -.5px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
        flex-shrink: 0;
    }

    .icon-blue {
        background: #eff6ff;
        color: #2563eb;
    }

    .icon-green {
        background: #dcfce7;
        color: #15803d;
    }

    .icon-yellow {
        background: #fef3c7;
        color: #b45309;
    }

    .icon-red {
        background: #fef2f2;
        color: #dc2626;
    }

    /* KOTAK DAFTAR PRODUK */

    .products-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 25px;
        margin-bottom: 35px;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
    }

    .table-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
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
        width: 240px;
        height: 44px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #f8fafc;
        padding: 10px 15px 10px 38px;
        font-size: 13px;
        outline: none;
    }

    .stock-filter {
        height: 44px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background-color: #f8fafc;
        font-size: 13px;
    }

    .search-wrapper input:focus,
    .stock-filter:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    }

    /* TABEL PRODUK */

    .products-table {
        min-width: 850px;
        vertical-align: middle;
        margin-bottom: 0;
    }

    .products-table thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        border: none;
        padding: 16px 12px;
        white-space: nowrap;
    }

    .products-table thead th:first-child {
        border-radius: 8px 0 0 8px;
    }

    .products-table thead th:last-child {
        border-radius: 0 8px 8px 0;
    }

    .products-table tbody td {
        padding: 18px 12px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13px;
        color: #334155;
    }

    .products-table tbody tr:last-child td {
        border-bottom: none;
    }

    .products-table tbody tr:hover td {
        background: #f8fafc;
    }

    .product-id {
        color: #94a3b8;
        font-size: 12px;
        font-weight: 600;
    }

    /* FOTO DAN NAMA PRODUK */

    .product-info {
        display: flex;
        align-items: center;
        gap: 13px;
        min-width: 220px;
    }

    .product-photo {
        width: 65px;
        height: 65px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .product-photo img {
        width: 100%;
        height: 100%;
        padding: 6px;
        object-fit: contain;
    }

    .photo-placeholder {
        display: none;
        font-size: 25px;
        color: #94a3b8;
    }

    .product-name {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .product-brand {
        font-size: 12px;
        color: #64748b;
        margin-top: 5px;
    }

    /* KATEGORI DAN HARGA */

    .category-label {
        display: inline-block;
        background: #eff6ff;
        color: #2563eb;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }

    .product-price {
        color: #2563eb;
        font-size: 14px;
        font-weight: 800;
        white-space: nowrap;
    }

    /* INDIKATOR STOK */

    .stock-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 7px;
        padding: 7px 10px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .stock-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .stock-safe {
        background: #dcfce7;
        color: #15803d;
    }

    .stock-low {
        background: #fef3c7;
        color: #b45309;
    }

    .stock-empty {
        background: #fef2f2;
        color: #dc2626;
    }

    /* TOMBOL EDIT DAN HAPUS */

    .product-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .btn-edit,
    .btn-delete {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        padding: 9px 13px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: .2s;
        white-space: nowrap;
    }

    .btn-edit {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #2563eb;
    }

    .btn-edit:hover {
        background: #2563eb;
        color: white;
    }

    .btn-delete {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
    }

    .btn-delete:hover {
        background: #dc2626;
        color: white;
    }

    /* DATA PRODUK KOSONG */

    .empty-products {
        text-align: center;
        padding: 55px 20px;
        color: #64748b;
    }

    .empty-products i {
        font-size: 45px;
        display: block;
        color: #94a3b8;
        margin-bottom: 18px;
    }

    .empty-products h5 {
        color: #0f172a;
        font-weight: 700;
    }

    .empty-products p {
        font-size: 13px;
    }

    .table-footer {
        font-size: 12px;
        color: #64748b;
        padding-top: 18px;
        border-top: 1px solid #e2e8f0;
        margin-top: 15px;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .page-heading h1 {
            font-size: 27px;
        }

        .stat-card {
            padding: 15px;
        }

        .stat-number {
            font-size: 25px;
        }

        .stat-label {
            font-size: 11px;
        }

        .stat-icon {
            width: 36px;
            height: 36px;
            font-size: 18px;
        }

        .products-card {
            padding: 15px;
        }

        .filter-wrapper,
        .search-wrapper,
        .search-wrapper input,
        .stock-filter {
            width: 100%;
        }

    }

</style>

<!-- NAVIGASI -->

<div class="product-breadcrumb">

    <a href="index.php">Dashboard</a>

    <span>/</span>

    <span>Kelola Produk</span>

</div>

<!-- JUDUL HALAMAN -->

<div class="page-heading">

    <div>

        <h1>Kelola Produk</h1>

        <p>
            Kelola katalog, harga, dan persediaan
            produk Toko Jaringan UMKM.
        </p>

    </div>

    <a href="produk-form.php" class="btn-add">

        <i class="bi bi-plus-lg"></i>

        Tambah Produk

    </a>

</div>

<!-- STATISTIK PRODUK -->

<div class="row g-3 mb-4">

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div>

                <div class="stat-label">
                    Total Produk
                </div>

                <div class="stat-number">
                    <?= $total_produk; ?>
                </div>

            </div>

            <div class="stat-icon icon-blue">
                <i class="bi bi-box-seam"></i>
            </div>

        </div>

    </div>

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div>

                <div class="stat-label">
                    Stok Aman
                </div>

                <div class="stat-number">
                    <?= $stok_aman; ?>
                </div>

            </div>

            <div class="stat-icon icon-green">
                <i class="bi bi-check-circle"></i>
            </div>

        </div>

    </div>

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div>

                <div class="stat-label">
                    Stok Menipis
                </div>

                <div class="stat-number">
                    <?= $stok_menipis; ?>
                </div>

            </div>

            <div class="stat-icon icon-yellow">
                <i class="bi bi-exclamation-triangle"></i>
            </div>

        </div>

    </div>

    <div class="col-6 col-lg-3">

        <div class="stat-card">

            <div>

                <div class="stat-label">
                    Stok Habis
                </div>

                <div class="stat-number">
                    <?= $stok_habis; ?>
                </div>

            </div>

            <div class="stat-icon icon-red">
                <i class="bi bi-x-circle"></i>
            </div>

        </div>

    </div>

</div>

<!-- DAFTAR PRODUK -->

<div class="products-card">

    <div class="table-heading">

        <div>

            <h5>Daftar Produk</h5>

            <p>
                Informasi seluruh produk yang tersedia.
            </p>

        </div>

        <div class="filter-wrapper">

            <div class="search-wrapper">

                <i class="bi bi-search"></i>

                <input
                    type="search"
                    id="searchProduct"
                    placeholder="Cari produk atau brand..."
                    aria-label="Cari produk"
                >

            </div>

            <select
                id="filterStock"
                class="form-select stock-filter"
                aria-label="Filter stok produk"
            >

                <option value="">Semua Stok</option>
                <option value="safe">Stok Aman</option>
                <option value="low">Stok Menipis</option>
                <option value="empty">Stok Habis</option>

            </select>

        </div>

    </div>

    <?php if (empty($produk)): ?>

        <div class="empty-products">

            <i class="bi bi-box-seam"></i>

            <h5>Belum ada produk</h5>

            <p>
                Tambahkan produk pertama ke katalog Anda.
            </p>

            <a href="produk-form.php" class="btn-add">

                Tambah Produk

            </a>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table products-table">

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody id="productTable">

                    <?php foreach ($produk as $p): ?>

                        <?php

                        $gambar_path = (
                            !empty($p['gambar']) &&
                            file_exists(
                                __DIR__ . '/../assets/img/' .
                                $p['gambar']
                            )
                        )
                            ? $base_url . 'assets/img/' .
                              rawurlencode($p['gambar'])
                            : $base_url . 'assets/img/default.jpg';

                        if ($p['stok'] <= 0) {

                            $stock_status = 'empty';

                        } elseif ($p['stok'] < 5) {

                            $stock_status = 'low';

                        } else {

                            $stock_status = 'safe';

                        }

                        ?>

                        <tr data-stock="<?= $stock_status; ?>">

                            <!-- ID PRODUK -->

                            <td>

                                <span class="product-id">

                                    #<?= $p['id']; ?>

                                </span>

                            </td>

                            <!-- FOTO DAN NAMA PRODUK -->

                            <td>

                                <div class="product-info">

                                    <div class="product-photo">

                                        <img
                                            src="<?= htmlspecialchars($gambar_path); ?>"
                                            alt="<?= htmlspecialchars($p['nama']); ?>"
                                            loading="lazy"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                        >

                                        <div class="photo-placeholder">

                                            <i class="bi bi-image"></i>

                                        </div>

                                    </div>

                                    <div>

                                        <div class="product-name">

                                            <?= htmlspecialchars($p['nama']); ?>

                                        </div>

                                        <div class="product-brand">

                                            <?= htmlspecialchars($p['brand'] ?? '-'); ?>

                                        </div>

                                    </div>

                                </div>

                            </td>

                            <!-- KATEGORI -->

                            <td>

                                <span class="category-label">

                                    <?= htmlspecialchars($p['kategori']); ?>

                                </span>

                            </td>

                            <!-- HARGA -->

                            <td>

                                <span class="product-price">

                                    Rp <?= number_format(
                                        $p['harga'], 0, ',', '.'
                                    ); ?>

                                </span>

                            </td>

                            <!-- STOK -->

                            <td>

                                <span class="stock-label stock-<?= $stock_status; ?>">

                                    <span class="stock-dot"></span>

                                    <?= $p['stok']; ?> unit

                                </span>

                            </td>

                            <!-- AKSI ADMIN -->

                            <td>

                                <div class="product-actions">

                                    <!-- EDIT PRODUK -->

                                    <a
                                        href="produk-form.php?id=<?= $p['id']; ?>"
                                        class="btn-edit"
                                    >

                                        <i class="bi bi-pencil-square"></i>

                                        Edit

                                    </a>

                                    <!-- HAPUS PRODUK -->

                                    <a
                                        href="produk-list.php?action=delete&id=<?= $p['id']; ?>"
                                        class="btn-delete"
                                        onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')"
                                    >

                                        <i class="bi bi-trash"></i>

                                        Hapus

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <!-- HASIL PENCARIAN KOSONG -->

        <div
            id="searchEmpty"
            class="empty-products"
            style="display:none;"
        >

            <i class="bi bi-search"></i>

            <h5>Produk tidak ditemukan</h5>

            <p>
                Coba gunakan kata kunci atau filter berbeda.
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

</div>

<!-- JAVASCRIPT PENCARIAN DAN FILTER -->

<script>

    const searchProduct =
        document.getElementById('searchProduct');

    const filterStock =
        document.getElementById('filterStock');

    function filterProducts() {

        const keyword =
            searchProduct.value.toLowerCase().trim();

        const stock =
            filterStock.value;

        const rows =
            document.querySelectorAll('#productTable tr');

        let visible = 0;

        rows.forEach(function(row) {

            const text =
                row.textContent.toLowerCase();

            const matchSearch =
                text.includes(keyword);

            const matchStock =
                stock === '' ||
                row.dataset.stock === stock;

            const show =
                matchSearch && matchStock;

            row.style.display = show ? '' : 'none';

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

    searchProduct.addEventListener(
        'input',
        filterProducts
    );

    filterStock.addEventListener(
        'change',
        filterProducts
    );

</script>

<?php include __DIR__ . '/../components/footer.php'; ?>

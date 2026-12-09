<?php
require_once __DIR__ . '/../function.php';
check_auth('admin');

// 1. KONFIRMASI LUNAS OLEH ADMIN
if (isset($_POST['konfirmasi_lunas'])) {
    $ord_id = mysqli_real_escape_string($conn, $_POST['order_id']);

    mysqli_query($conn, "UPDATE orders SET
        status = 'dibayar'
        WHERE order_id = '$ord_id'");

    echo "<script>
        alert('Pembayaran berhasil dikonfirmasi LUNAS. Status pesanan diubah menjadi Siap Dikirim.');
        window.location='pesanan-list.php';
    </script>";

    exit();
}

// 2. AKSI UPDATE RESI DAN STATUS PENGIRIMAN
if (isset($_POST['kirim_pesanan'])) {
    $ord_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $no_resi = mysqli_real_escape_string($conn, $_POST['no_resi']);

    mysqli_query($conn, "UPDATE orders SET
        status = 'dikirim',
        no_resi = '$no_resi'
        WHERE order_id = '$ord_id'");

    echo "<script>
        alert('Nomor resi berhasil diinput. Status pesanan diubah ke DIKIRIM.');
        window.location='pesanan-list.php';
    </script>";

    exit();
}

// 3. UPDATE STATUS MANUAL
if (isset($_POST['update_status_manual'])) {
    update_order_status(
        $_POST['order_id'],
        $_POST['status']
    );

    header("Location: pesanan-list.php");
    exit();
}

// AMBIL DATA PESANAN
$orders = query("SELECT o.*, u.nama as nama_pembeli
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.id DESC");

// STATISTIK PESANAN
$total_pesanan = count($orders);
$total_pending = 0;
$total_dibayar = 0;
$total_dikirim = 0;
$total_selesai = 0;

foreach ($orders as $o) {
    if ($o['status'] === 'pending' || $o['status'] === 'menunggu_verifikasi') {
        $total_pending++;
    }

    if ($o['status'] === 'dibayar') {
        $total_dibayar++;
    }

    if ($o['status'] === 'dikirim') {
        $total_dikirim++;
    }

    if ($o['status'] === 'selesai') {
        $total_selesai++;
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

    /* NAVIGASI */
    .admin-breadcrumb {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 13px;
        color: #64748b;
        margin: 25px 0;
    }

    .admin-breadcrumb a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
    }

    /* JUDUL HALAMAN */
    .page-heading {
        margin-bottom: 30px;
    }

    .page-heading h1 {
        font-size: 34px;
        font-weight: 800;
        letter-spacing: -.8px;
        margin-bottom: 8px;
    }

    .page-heading p {
        font-size: 14px;
        color: #64748b;
        margin-bottom: 0;
    }

    /* STATISTIK PESANAN */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(15,23,42,.04);
        transition: .2s;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(15,23,42,.08);
    }

    .stat-icon {
        width: 43px;
        height: 43px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        margin-bottom: 15px;
    }

    .icon-blue {
        background: #eff6ff;
        color: #2563eb;
    }

    .icon-yellow {
        background: #fef3c7;
        color: #b45309;
    }

    .icon-green {
        background: #dcfce7;
        color: #15803d;
    }

    .stat-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .stat-number {
        font-size: 30px;
        font-weight: 800;
        letter-spacing: -.5px;
    }

    /* KOTAK TABEL */
    .orders-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 25px;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
        margin-bottom: 30px;
    }

    .table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
    }

    .table-heading h5 {
        font-size: 19px;
        font-weight: 800;
        margin-bottom: 6px;
    }

    .table-heading p {
        color: #64748b;
        font-size: 12px;
        margin-bottom: 0;
    }

    /* PENCARIAN PESANAN */
    .search-wrapper {
        position: relative;
        width: 280px;
        max-width: 100%;
    }

    .search-wrapper i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }

    .search-wrapper input {
        width: 100%;
        height: 43px;
        padding: 10px 15px 10px 40px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #f8fafc;
        font-size: 13px;
        outline: none;
    }

    .search-wrapper input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37,99,235,.1);
    }

    /* TABEL PESANAN */
    .orders-table {
        min-width: 1050px;
        margin-bottom: 0;
        vertical-align: middle;
    }

    .orders-table thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        border: none;
        padding: 16px 12px;
        white-space: nowrap;
    }

    .orders-table thead th:first-child {
        border-radius: 8px 0 0 8px;
    }

    .orders-table thead th:last-child {
        border-radius: 0 8px 8px 0;
    }

    .orders-table tbody td {
        padding: 20px 12px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13px;
        color: #334155;
    }

    .orders-table tbody tr:last-child td {
        border-bottom: none;
    }

    .orders-table tbody tr:hover {
        background: #f8fafc;
    }

    .order-id {
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .order-date {
        color: #94a3b8;
        font-size: 11px;
        margin-top: 5px;
    }

    .buyer-name {
        color: #0f172a;
        font-weight: 600;
    }

    .buyer-city {
        color: #64748b;
        font-size: 11px;
        margin-top: 5px;
    }

    .courier-label {
        background: #f1f5f9;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        padding: 6px 10px;
        border-radius: 6px;
        white-space: nowrap;
    }

    .order-price {
        color: #2563eb;
        font-size: 14px;
        font-weight: 800;
        white-space: nowrap;
    }

    .shipping-price {
        color: #64748b;
        font-size: 11px;
        margin-top: 6px;
        white-space: nowrap;
    }

    /* STATUS PESANAN */
    .order-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 11px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-menunggu_verifikasi {
        background: #e0f2fe;
        color: #0369a1;
    }

    .status-dibayar {
        background: #dcfce7;
        color: #15803d;
    }

    .status-dikirim {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-selesai {
        background: #d1fae5;
        color: #047857;
    }

    .status-batal,
    .status-expired {
        background: #fef2f2;
        color: #dc2626;
    }

    /* NOMOR RESI */
    .resi-number {
        background: #eff6ff;
        color: #1d4ed8;
        border-radius: 6px;
        padding: 6px 9px;
        font-size: 12px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .resi-empty {
        color: #94a3b8;
        font-size: 12px;
    }

    /* FORM AKSI ADMIN */
    .action-form {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 220px;
    }

    .action-form .form-control,
    .action-form .form-select {
        min-height: 39px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background-color: #f8fafc;
        font-size: 12px;
    }

    .action-form .form-control:focus,
    .action-form .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    }

    .btn-action {
        border: none;
        border-radius: 7px;
        min-height: 39px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: .2s;
    }

    .btn-confirm-paid {
        background: #16a34a;
        color: white;
        width: 100%;
        margin-bottom: 8px;
    }

    .btn-confirm-paid:hover {
        background: #15803d;
    }

    .btn-send {
        background: #2563eb;
        color: white;
    }

    .btn-send:hover {
        background: #1d4ed8;
    }

    .btn-update {
        background: #0f172a;
        color: white;
    }

    .btn-update:hover {
        background: #334155;
    }

    .btn-detail {
        background: white;
        color: #2563eb;
        border: 1px solid #bfdbfe;
        padding: 7px 12px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 9px;
    }

    .btn-detail:hover {
        background: #eff6ff;
    }

    .btn-proof {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
        padding: 6px 10px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 7px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .btn-proof:hover {
        background: #bae6fd;
        color: #0c4a6e;
    }

    /* MODAL INFORMASI PENGIRIMAN */
    .modal-content {
        border: none;
        border-radius: 18px;
        overflow: hidden;
    }

    .modal-header {
        background: #0f172a;
        color: white;
        padding: 22px;
    }

    .modal-header .btn-close {
        filter: invert(1);
    }

    .modal-body {
        padding: 25px;
    }

    .detail-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 18px;
        margin-bottom: 15px;
        overflow-wrap: anywhere;
    }

    .detail-label {
        color: #64748b;
        font-size: 12px;
        margin-bottom: 6px;
    }

    .detail-value {
        color: #0f172a;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.7;
    }

    .detail-total {
        color: #2563eb;
        font-size: 25px;
        font-weight: 800;
    }

    /* PESANAN KOSONG */
    .empty-orders {
        text-align: center;
        padding: 50px 20px;
        color: #64748b;
    }

    .empty-orders i {
        font-size: 45px;
        color: #94a3b8;
        display: block;
        margin-bottom: 17px;
    }

    .empty-orders h5 {
        color: #0f172a;
        font-weight: 700;
    }

    /* RESPONSIF */
    @media (max-width: 992px) {
        .stats-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .stat-card {
            padding: 15px;
        }

        .stat-number {
            font-size: 25px;
        }

        .page-heading h1 {
            font-size: 27px;
        }

        .orders-card {
            padding: 15px;
        }

        .search-wrapper {
            width: 100%;
        }
    }
</style>

<!-- NAVIGASI HALAMAN -->
<div class="admin-breadcrumb">
    <a href="index.php">Dashboard Admin</a>
    <span>/</span>
    <span>Kelola Pesanan</span>
</div>

<!-- JUDUL HALAMAN -->
<div class="page-heading">
    <h1>Kelola Pesanan</h1>
    <p>
        Verifikasi bukti pembayaran pelanggan, konfirmasi pelunasan,
        dan kelola pengiriman pesanan.
    </p>
</div>

<!-- STATISTIK PESANAN -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon icon-blue">
            <i class="bi bi-bag-check"></i>
        </div>
        <div class="stat-label">Total Pesanan</div>
        <div class="stat-number"><?= $total_pesanan; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon icon-yellow">
            <i class="bi bi-clock-history"></i>
        </div>
        <div class="stat-label">Menunggu Bayar / Cek</div>
        <div class="stat-number"><?= $total_pending; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon icon-green">
            <i class="bi bi-box-seam"></i>
        </div>
        <div class="stat-label">Siap Dikirim</div>
        <div class="stat-number"><?= $total_dibayar; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon icon-blue">
            <i class="bi bi-truck"></i>
        </div>
        <div class="stat-label">Dalam Pengiriman</div>
        <div class="stat-number"><?= $total_dikirim; ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon icon-green">
            <i class="bi bi-check-circle"></i>
        </div>
        <div class="stat-label">Pesanan Selesai</div>
        <div class="stat-number"><?= $total_selesai; ?></div>
    </div>
</div>

<!-- DAFTAR PESANAN -->
<div class="orders-card">
    <div class="table-heading">
        <div>
            <h5>Daftar Pesanan Pelanggan</h5>
            <p>Pantau dan kelola seluruh pesanan yang masuk.</p>
        </div>

        <div class="search-wrapper">
            <i class="bi bi-search"></i>
            <input
                type="search"
                id="searchOrder"
                placeholder="Cari pesanan, pembeli, resi..."
                aria-label="Cari pesanan"
            >
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-orders">
            <i class="bi bi-inbox"></i>
            <h5>Belum ada pesanan</h5>
            <p>Pesanan pelanggan akan muncul di halaman ini.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Pembeli</th>
                        <th>Ekspedisi</th>
                        <th>Total Tagihan</th>
                        <th>Status &amp; Bukti</th>
                        <th>Nomor Resi</th>
                        <th>Aksi Admin</th>
                    </tr>
                </thead>

                <tbody id="orderTable">
                    <?php foreach ($orders as $o):
                        $status_labels = [
                            'pending'             => 'Pending',
                            'menunggu_verifikasi' => 'Perlu Verifikasi',
                            'dibayar'             => 'Lunas (Siap Dikirim)',
                            'dikirim'             => 'Dikirim',
                            'selesai'             => 'Selesai',
                            'batal'               => 'Dibatalkan',
                            'expired'             => 'Kedaluwarsa'
                        ];

                        $status = $o['status'];
                        $status_class = isset($status_labels[$status]) ? $status : 'batal';
                    ?>

                    <tr>
                        <!-- ORDER ID -->
                        <td>
                            <div class="order-id"><?= htmlspecialchars($o['order_id']); ?></div>
                            <div class="order-date"><?= date('d M Y H:i', strtotime($o['created_at'])); ?></div>
                        </td>

                        <!-- PEMBELI -->
                        <td>
                            <div class="buyer-name"><?= htmlspecialchars($o['nama_pembeli']); ?></div>
                            <div class="buyer-city"><?= htmlspecialchars($o['kota_tujuan'] ?: '-'); ?></div>
                        </td>

                        <!-- EKSPEDISI -->
                        <td>
                            <span class="courier-label">
                                <i class="bi bi-truck"></i>
                                <?= htmlspecialchars($o['kurir'] ?: 'JNE'); ?>
                            </span>
                        </td>

                        <!-- TOTAL TAGIHAN -->
                        <td>
                            <div class="order-price">
                                Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?>
                            </div>
                            <div class="shipping-price">
                                Ongkir: Rp <?= number_format($o['ongkir'] ?? 0, 0, ',', '.'); ?>
                            </div>
                        </td>

                        <!-- STATUS PESANAN & BUKTI BAYAR -->
                        <td>
                            <div>
                                <span class="order-status status-<?= $status_class; ?>">
                                    <span class="status-dot"></span>
                                    <?= htmlspecialchars($status_labels[$status] ?? ucfirst($status)); ?>
                                </span>
                            </div>

                            <?php if (!empty($o['bukti_pembayaran'])): ?>
                                <button
                                    type="button"
                                    class="btn-proof"
                                    data-bs-toggle="modal"
                                    data-bs-target="#buktiModal<?= (int) $o['id']; ?>"
                                >
                                    <i class="bi bi-receipt"></i>
                                    Lihat Bukti Bayar
                                </button>
                            <?php else: ?>
                                <div class="resi-empty mt-1">Belum upload bukti</div>
                            <?php endif; ?>
                        </td>

                        <!-- NOMOR RESI -->
                        <td>
                            <?php if ($o['no_resi']): ?>
                                <span class="resi-number"><?= htmlspecialchars($o['no_resi']); ?></span>
                            <?php else: ?>
                                <span class="resi-empty">Belum tersedia</span>
                            <?php endif; ?>
                        </td>

                        <!-- AKSI ADMIN -->
                        <td>
                            <?php if ($status === 'pending' || $status === 'menunggu_verifikasi'): ?>
                                <!-- TOMBOL KONFIRMASI LUNAS -->
                                <form method="post" onsubmit="return confirm('Konfirmasi bahwa pembayaran pesanan ini sudah LUNAS?')">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_id']); ?>">
                                    <button type="submit" name="konfirmasi_lunas" class="btn-action btn-confirm-paid">
                                        <i class="bi bi-check-circle"></i> Konfirmasi Lunas
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($o['status'] === 'dibayar'): ?>
                                <!-- FORM INPUT RESI -->
                                <form method="post" class="action-form">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_id']); ?>">
                                    <input
                                        type="text"
                                        name="no_resi"
                                        class="form-control"
                                        placeholder="Masukkan no. resi"
                                        aria-label="Nomor resi"
                                        required
                                    >
                                    <button type="submit" name="kirim_pesanan" class="btn-action btn-send">
                                        <i class="bi bi-send"></i> Kirim
                                    </button>
                                </form>
                            <?php else: ?>
                                <!-- FORM UPDATE STATUS -->
                                <form method="post" class="action-form">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_id']); ?>">
                                    <select name="status" class="form-select" aria-label="Status pesanan">
                                        <option value="pending" <?= $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="menunggu_verifikasi" <?= $status === 'menunggu_verifikasi' ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
                                        <option value="dibayar" <?= $status === 'dibayar' ? 'selected' : ''; ?>>Dibayar (Siap Dikirim)</option>
                                        <option value="dikirim" <?= $status === 'dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                                        <option value="selesai" <?= $status === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                        <option value="batal" <?= $status === 'batal' ? 'selected' : ''; ?>>Batal</option>
                                    </select>
                                    <button type="submit" name="update_status_manual" class="btn-action btn-update">Ubah</button>
                                </form>
                            <?php endif; ?>

                            <!-- TOMBOL DETAIL -->
                            <button
                                type="button"
                                class="btn-detail"
                                data-bs-toggle="modal"
                                data-bs-target="#detail<?= (int) $o['id']; ?>"
                            >
                                <i class="bi bi-eye"></i> Detail Pengiriman
                            </button>
                        </td>
                    </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="searchEmpty" class="empty-orders" style="display:none;">
            <i class="bi bi-search"></i>
            <h5>Pesanan tidak ditemukan</h5>
            <p>Coba gunakan kata kunci yang berbeda.</p>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL BUKTI PEMBAYARAN & MODAL DETAIL PENGIRIMAN -->
<?php foreach ($orders as $o):
    $ord_id_esc = mysqli_real_escape_string($conn, $o['order_id']);
    $order_items = query("SELECT * FROM order_details WHERE order_id = '$ord_id_esc'");
    $subtotal_produk_adm = array_sum(array_column($order_items, 'subtotal'));
    $total_unit_adm = array_sum(array_column($order_items, 'qty'));
    $jarak_adm = (float) ($o['jarak_km'] ?? 0);
    $tarif_kg_adm = (float) ($o['tarif_per_kg'] ?? 0);
    $biaya_layanan_adm = (float) ($o['biaya_layanan'] ?? 0);
    $berat_gram_adm = (int) ($o['total_berat'] ?? 0);
    $berat_kg_adm = ($berat_gram_adm > 0) ? (int) max(1, ceil($berat_gram_adm / 1000)) : 0;
?>

    <!-- MODAL PREVIEW BUKTI PEMBAYARAN -->
    <?php if (!empty($o['bukti_pembayaran'])): ?>
        <div class="modal fade" id="buktiModal<?= (int) $o['id']; ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Bukti Pembayaran<br>
                            <small style="font-size:12px;color:#93c5fd;">
                                <?= htmlspecialchars($o['order_id']); ?> &bull; <?= htmlspecialchars($o['nama_pembeli']); ?>
                            </small>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body text-center">
                        <div class="detail-box mb-3 text-start">
                            <div class="d-flex justify-content-between">
                                <span>Total Tagihan:</span>
                                <strong class="text-primary">Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?></strong>
                            </div>
                        </div>
                        <img
                            src="../assets/img/bukti_bayar/<?= htmlspecialchars($o['bukti_pembayaran']); ?>"
                            alt="Bukti Pembayaran"
                            class="img-fluid rounded border"
                            style="max-height: 420px;"
                        >
                    </div>
                    <div class="modal-footer">
                        <?php if ($o['status'] === 'pending' || $o['status'] === 'menunggu_verifikasi'): ?>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_id']); ?>">
                                <button type="submit" name="konfirmasi_lunas" class="btn btn-success fw-semibold">
                                    <i class="bi bi-check-circle"></i> Konfirmasi Lunas
                                </button>
                            </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- MODAL DETAIL PENGIRIMAN -->
    <div
        class="modal fade"
        id="detail<?= (int) $o['id']; ?>"
        tabindex="-1"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        Detail Pengiriman<br>
                        <small style="font-size:12px;color:#93c5fd;">
                            <?= htmlspecialchars($o['order_id']); ?>
                        </small>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Nama Pembeli</div>
                                <div class="detail-value"><?= htmlspecialchars($o['nama_pembeli']); ?></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Kota Tujuan</div>
                                <div class="detail-value">
                                    <?= htmlspecialchars($o['kota_tujuan'] ?: '-'); ?>
                                    <?php if ($jarak_adm > 0): ?>
                                        <span class="badge bg-primary ms-1">
                                            <?= number_format($jarak_adm, 1, ',', '.'); ?> km
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($o['latitude']) && !empty($o['longitude'])): ?>
                        <div class="detail-box">
                            <div class="detail-label">Titik Koordinat Peta Pengiriman</div>
                            <div class="detail-value d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span><?= htmlspecialchars($o['latitude']); ?>, <?= htmlspecialchars($o['longitude']); ?></span>
                                <a
                                    href="https://www.google.com/maps?q=<?= rawurlencode($o['latitude'] . ',' . $o['longitude']); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    <i class="bi bi-geo-alt"></i> Buka di Google Maps
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="detail-box">
                        <div class="detail-label">Alamat Lengkap Pengiriman</div>
                        <div class="detail-value"><?= nl2br(htmlspecialchars($o['alamat_pengiriman'])); ?></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Ekspedisi</div>
                                <div class="detail-value"><?= htmlspecialchars($o['kurir'] ?: '-'); ?></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Nomor Resi</div>
                                <div class="detail-value"><?= htmlspecialchars($o['no_resi'] ?: 'Belum tersedia'); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="detail-box">
                        <div class="detail-label">Catatan Customer</div>
                        <div class="detail-value"><?= nl2br(htmlspecialchars($o['catatan'] ?: '-')); ?></div>
                    </div>

                    <?php if (!empty($o['bukti_pembayaran'])): ?>
                        <div class="detail-box text-center">
                            <div class="detail-label text-start mb-2">Bukti Pembayaran Pelanggan</div>
                            <img
                                src="../assets/img/bukti_bayar/<?= htmlspecialchars($o['bukti_pembayaran']); ?>"
                                alt="Bukti Pembayaran"
                                class="img-fluid rounded border"
                                style="max-height: 260px;"
                            >
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order_items)): ?>
                        <div class="detail-box">
                            <div class="detail-label mb-2">Daftar Produk Dipesan (<?= count($order_items); ?> jenis, <?= $total_unit_adm; ?> unit)</div>
                            <div class="table-responsive mb-0">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Produk</th>
                                            <th>Harga</th>
                                            <th>Qty</th>
                                            <th class="text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order_items as $oit): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($oit['nama_produk']); ?></td>
                                                <td>Rp <?= number_format($oit['harga'], 0, ',', '.'); ?></td>
                                                <td><?= (int) $oit['qty']; ?></td>
                                                <td class="text-end">Rp <?= number_format($oit['subtotal'], 0, ',', '.'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="detail-box">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal Produk</span>
                            <strong>Rp <?= number_format($subtotal_produk_adm, 0, ',', '.'); ?></strong>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Berat Pengiriman</span>
                            <strong>
                                <?= number_format($berat_gram_adm, 0, ',', '.'); ?> gr
                                <?php if ($berat_kg_adm > 0): ?>
                                    (Ditagihkan <?= $berat_kg_adm; ?> kg)
                                <?php endif; ?>
                            </strong>
                        </div>

                        <?php if ($jarak_adm > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Jarak Pengiriman</span>
                                <strong><?= number_format($jarak_adm, 1, ',', '.'); ?> km</strong>
                            </div>
                        <?php endif; ?>

                        <?php if ($tarif_kg_adm > 0 && $berat_kg_adm > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Kalkulasi Tarif Ongkir</span>
                                <strong><?= $berat_kg_adm; ?> kg &times; Rp <?= number_format($tarif_kg_adm, 0, ',', '.'); ?>/kg</strong>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Ongkos Pengiriman</span>
                            <strong>Rp <?= number_format($o['ongkir'] ?? 0, 0, ',', '.'); ?></strong>
                        </div>

                        <?php if ($biaya_layanan_adm > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Biaya Layanan &amp; Penanganan</span>
                                <strong>Rp <?= number_format($biaya_layanan_adm, 0, ',', '.'); ?></strong>
                            </div>
                        <?php endif; ?>

                        <hr>

                        <div class="detail-label">Total Tagihan Pembayaran</div>
                        <div class="detail-total">Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?></div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

<?php endforeach; ?>

<!-- JAVASCRIPT PENCARIAN PESANAN -->
<script>
    const searchInput = document.getElementById('searchOrder');

    searchInput.addEventListener('input', function() {
        const keyword = this.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#orderTable tr');
        let jumlahTampil = 0;

        rows.forEach(function(row) {
            const text = row.textContent.toLowerCase();
            const cocok = text.includes(keyword);
            row.style.display = cocok ? '' : 'none';
            if (cocok) {
                jumlahTampil++;
            }
        });

        const emptyMessage = document.getElementById('searchEmpty');
        if (emptyMessage) {
            emptyMessage.style.display = jumlahTampil === 0 ? 'block' : 'none';
        }
    });
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
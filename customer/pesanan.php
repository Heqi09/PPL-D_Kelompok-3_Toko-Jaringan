<?php
require_once __DIR__ . '/../function.php';
check_auth('customer');

$user_id = $_SESSION['user']['id'];

// 1. BATAL PESANAN DAN PENGEMBALIAN STOK
if (isset($_GET['action']) && $_GET['action'] === 'cancel') {
    $ord_id = $_GET['order_id'] ?? '';

    if (batalkan_pesanan($ord_id, $user_id)) {
        echo "<script>alert('Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.'); window.location='pesanan.php';</script>";
    } else {
        echo "<script>alert('Gagal membatalkan pesanan.'); window.location='pesanan.php';</script>";
    }

    exit();
}

// 2. UPLOAD BUKTI PEMBAYARAN OLEH CUSTOMER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bukti'])) {
    $ord_id = mysqli_real_escape_string($conn, $_POST['order_id'] ?? '');

    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] === UPLOAD_ERR_OK) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name   = $_FILES['bukti_bayar']['name'];
        $file_size   = $_FILES['bukti_bayar']['size'];
        $file_tmp    = $_FILES['bukti_bayar']['tmp_name'];
        $ext         = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext)) {
            echo "<script>alert('Format gambar harus JPG, JPEG, PNG, atau WEBP.'); window.location='pesanan.php';</script>";
            exit();
        }

        if ($file_size > 2 * 1024 * 1024) {
            echo "<script>alert('Ukuran gambar maksimal 2 MB.'); window.location='pesanan.php';</script>";
            exit();
        }

        $upload_dir = __DIR__ . '/../assets/img/bukti_bayar/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $safe_ord = preg_replace('/[^A-Za-z0-9\-]/', '', $_POST['order_id'] ?? 'ORD');
        $new_filename = 'bukti_' . $safe_ord . '_' . time() . '.' . $ext;

        if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
            $file_esc = mysqli_real_escape_string($conn, $new_filename);
            mysqli_query($conn, "UPDATE orders SET 
                bukti_pembayaran = '$file_esc', 
                status = 'menunggu_verifikasi' 
                WHERE order_id = '$ord_id' AND user_id = $user_id");

            echo "<script>alert('Bukti pembayaran berhasil dikirim! Menunggu konfirmasi lunas dari Admin.'); window.location='pesanan.php';</script>";
            exit();
        } else {
            echo "<script>alert('Gagal menyimpan file bukti pembayaran.'); window.location='pesanan.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Silakan pilih file foto/screenshot bukti pembayaran terlebih dahulu.'); window.location='pesanan.php';</script>";
        exit();
    }
}

// 3. KONFIRMASI TERIMA BARANG
if (isset($_GET['action']) && $_GET['action'] === 'confirm_received') {
    $ord_id = mysqli_real_escape_string($conn, $_GET['order_id']);

    mysqli_query($conn, "UPDATE orders SET status = 'selesai'
        WHERE order_id = '$ord_id' AND user_id = $user_id");

    echo "<script>alert('Terima kasih! Pesanan Anda telah dikonfirmasi SELESAI.'); window.location='pesanan.php';</script>";

    exit();
}

// AMBIL DATA PESANAN
$orders = query("SELECT * FROM orders
    WHERE user_id = $user_id ORDER BY id DESC");

// STATISTIK TAMPILAN
$total_pesanan = count($orders);
$menunggu_bayar = 0;
$sedang_dikirim = 0;
$pesanan_selesai = 0;

foreach ($orders as $o) {
    if ($o['status'] === 'pending' || $o['status'] === 'menunggu_verifikasi') {
        $menunggu_bayar++;
    }

    if ($o['status'] === 'dikirim') {
        $sedang_dikirim++;
    }

    if ($o['status'] === 'selesai') {
        $pesanan_selesai++;
    }
}

include __DIR__ . '/../components/header.php';
?>

<script
    type="text/javascript"
    src="<?= MIDTRANS_SNAP_JS_URL; ?>"
    data-client-key="<?= MIDTRANS_CLIENT_KEY; ?>">
</script>

<style>
    /* PENUTUP VISUAL PITA "TEST" MIDTRANS SANDBOX DI POJOK KANAN ATAS */
    #mask-midtrans-ribbon {
        display: none;
        position: fixed;
        top: 0;
        right: 0;
        width: 115px;
        height: 115px;
        background: #070b14;
        clip-path: polygon(0 0, 100% 0, 100% 100%);
        z-index: 2147483647;
        pointer-events: none;
    }

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
    }

    /* NAVBAR */
    .navbar {
        background: #0f172a !important;
        padding: 17px 0;
        box-shadow: 0 4px 15px rgba(15,23,42,.12);
    }

    .navbar-brand {
        font-weight: 800;
    }

    .navbar .nav-link {
        font-size: 14px;
        padding: 10px 15px !important;
        border-radius: 8px;
        transition: .2s;
    }

    .navbar .nav-link:hover {
        background: rgba(255,255,255,.1);
        color: white;
    }

    /* NAVIGASI HALAMAN */
    .order-breadcrumb {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
        color: #64748b;
        margin: 25px 0;
    }

    .order-breadcrumb a {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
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
        color: #64748b;
        font-size: 14px;
        margin-bottom: 0;
    }

    /* KARTU STATISTIK */
    .stat-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 23px;
        height: 100%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 15px rgba(15,23,42,.04);
    }

    .stat-label {
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 8px;
    }

    .stat-number {
        font-size: 30px;
        font-weight: 800;
        color: #0f172a;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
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

    /* KARTU PESANAN */
    .order-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 17px;
        margin-bottom: 22px;
        overflow: hidden;
        box-shadow: 0 5px 18px rgba(15,23,42,.04);
        transition: box-shadow .2s;
    }

    .order-card:hover {
        box-shadow: 0 8px 25px rgba(15,23,42,.08);
    }

    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        padding: 22px 25px;
        border-bottom: 1px solid #e2e8f0;
    }

    .order-id {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .order-date {
        color: #64748b;
        font-size: 12px;
    }

    /* STATUS PESANAN */
    .order-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 8px;
        padding: 9px 13px;
        font-weight: 700;
        font-size: 12px;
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

    /* INFORMASI PESANAN */
    .order-body {
        padding: 25px;
    }

    .info-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 7px;
    }

    .info-value {
        font-size: 14px;
        color: #334155;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .order-total {
        font-size: 23px;
        font-weight: 800;
        color: #2563eb;
        overflow-wrap: anywhere;
    }

    .resi-number {
        color: #2563eb;
        font-size: 15px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .resi-empty {
        font-size: 13px;
        color: #94a3b8;
    }

    /* TOMBOL AKSI */
    .order-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 17px 25px;
    }

    .order-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
    }

    .order-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: 1px solid transparent;
        border-radius: 8px;
        padding: 11px 16px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }

    .btn-detail {
        background: white;
        border-color: #cbd5e1;
        color: #334155;
    }

    .btn-detail:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #2563eb;
    }

    .btn-payment {
        background: #2563eb;
        color: white;
    }

    .btn-payment:hover {
        background: #1d4ed8;
        color: white;
    }

    .btn-upload-proof {
        background: #059669;
        color: white;
    }

    .btn-upload-proof:hover {
        background: #047857;
        color: white;
    }

    .btn-view-proof {
        background: #e0f2fe;
        color: #0369a1;
        border-color: #bae6fd;
    }

    .btn-view-proof:hover {
        background: #bae6fd;
        color: #0c4a6e;
    }

    .btn-cancel {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fecaca;
    }

    .btn-cancel:hover {
        background: #dc2626;
        color: white;
    }

    .btn-received {
        background: #16a34a;
        color: white;
    }

    .btn-received:hover {
        background: #15803d;
        color: white;
    }

    .btn-finished {
        background: #e2e8f0;
        color: #64748b;
        cursor: default;
    }

    /* MODAL DETAIL PESANAN */
    .modal-content {
        border: none;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 20px 50px rgba(15,23,42,.18);
    }

    .modal-header {
        background: #0f172a;
        color: white;
        padding: 23px 28px;
        border: none;
    }

    .modal-title {
        font-size: 19px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .modal-header .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }

    .modal-body {
        padding: 28px;
    }

    .shipping-detail {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 25px;
    }

    .shipping-detail p {
        font-size: 14px;
        color: #475569;
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    .shipping-detail strong {
        color: #0f172a;
    }

    .detail-title {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 17px;
    }

    .detail-table thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 12px;
        padding: 15px 10px;
        border: none;
        white-space: nowrap;
    }

    .detail-table tbody td {
        padding: 15px 10px;
        font-size: 13px;
        color: #334155;
        vertical-align: middle;
    }

    /* RINCIAN PEMBAYARAN */
    .payment-summary {
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 12px;
        padding: 22px;
        margin-top: 22px;
    }

    .payment-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        color: #475569;
        font-size: 14px;
        margin-bottom: 13px;
    }

    .payment-row strong {
        color: #334155;
        text-align: right;
    }

    .payment-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        border-top: 1px solid #bfdbfe;
        padding-top: 17px;
        margin-top: 17px;
        font-weight: 700;
    }

    .payment-total strong {
        color: #2563eb;
        font-size: 25px;
    }

    .modal-footer {
        padding: 17px 28px;
        border-color: #e2e8f0;
    }

    /* PESANAN KOSONG */
    .empty-orders {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 65px 25px;
        text-align: center;
    }

    .empty-icon {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: #eff6ff;
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
    }

    .empty-orders h3 {
        font-size: 24px;
        font-weight: 800;
    }

    .empty-orders p {
        color: #64748b;
        font-size: 14px;
        margin: 14px 0 25px;
    }

    footer {
        background: white;
        padding: 25px !important;
    }

    /* RESPONSIF */
    @media (max-width: 768px) {
        .page-heading h1 {
            font-size: 27px;
        }

        .stat-card {
            padding: 15px;
        }

        .stat-icon {
            width: 38px;
            height: 38px;
        }

        .stat-label {
            font-size: 11px;
        }

        .stat-number {
            font-size: 24px;
        }

        .order-header,
        .order-body,
        .order-footer {
            padding: 18px;
        }

        .order-actions {
            width: 100%;
        }

        .order-btn {
            flex-grow: 1;
        }

        .modal-body {
            padding: 18px;
        }

        .payment-total strong {
            font-size: 21px;
        }
    }
</style>

<!-- PENUTUP PITA SANDBOX MIDTRANS -->
<div id="mask-midtrans-ribbon"></div>

<!-- NAVIGASI -->
<div class="order-breadcrumb">
    <a href="index.php">Katalog Produk</a>
    <span>/</span>
    <span>Riwayat Pesanan</span>
</div>

<!-- JUDUL HALAMAN -->
<div class="page-heading">
    <h1>Pesanan Saya</h1>
    <p>
        Pantau status pembayaran, unggah bukti pembayaran,
        dan lacak pengiriman pesanan Anda.
    </p>
</div>

<!-- STATISTIK PESANAN -->
<div class="row g-3 mb-4">
    <!-- TOTAL PESANAN -->
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Pesanan</div>
                <div class="stat-number"><?= $total_pesanan; ?></div>
            </div>
            <div class="stat-icon icon-blue">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M3 7L12 3L21 7V17L12 21L3 17Z"/>
                    <path d="M3 7L12 12L21 7M12 12V21"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- MENUNGGU PEMBAYARAN -->
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Menunggu Bayar / Verifikasi</div>
                <div class="stat-number"><?= $menunggu_bayar; ?></div>
            </div>
            <div class="stat-icon icon-yellow">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7V12L16 14"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- DALAM PENGIRIMAN -->
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Dalam Pengiriman</div>
                <div class="stat-number"><?= $sedang_dikirim; ?></div>
            </div>
            <div class="stat-icon icon-blue">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M2 5H15V17H2Z"/>
                    <path d="M15 9H19L22 13V17H15"/>
                    <circle cx="6" cy="18" r="2"/>
                    <circle cx="18" cy="18" r="2"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- PESANAN SELESAI -->
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Selesai</div>
                <div class="stat-number"><?= $pesanan_selesai; ?></div>
            </div>
            <div class="stat-icon icon-green">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M8 12L11 15L16 9"/>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- JIKA BELUM ADA PESANAN -->
<?php if (empty($orders)): ?>
    <div class="empty-orders">
        <div class="empty-icon">
            <svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <rect x="5" y="4" width="14" height="17" rx="2"/>
                <path d="M9 4V2H15V4M8 10H16M8 14H16M8 18H13"/>
            </svg>
        </div>
        <h3>Belum ada pesanan</h3>
        <p>Riwayat pesanan Anda akan muncul di sini setelah melakukan checkout.</p>
        <a href="index.php" class="order-btn btn-payment">Mulai Belanja &rarr;</a>
    </div>
<?php else: ?>

    <!-- DAFTAR PESANAN -->
    <?php foreach ($orders as $o):
        $ord_id = mysqli_real_escape_string($conn, $o['order_id']);
        $items = query("SELECT * FROM order_details WHERE order_id = '$ord_id'");

        $status = $o['status'];

        $status_labels = [
            'pending'             => 'Menunggu Pembayaran',
            'menunggu_verifikasi' => 'Menunggu Verifikasi Admin',
            'dibayar'             => 'Lunas (Siap Dikirim)',
            'dikirim'             => 'Dalam Pengiriman',
            'selesai'             => 'Selesai',
            'batal'               => 'Dibatalkan',
            'expired'             => 'Kedaluwarsa'
        ];

        $status_text = $status_labels[$status] ?? ucfirst($status);
        $status_class = isset($status_labels[$status]) ? $status : 'batal';

        $ongkir = (float) ($o['ongkir'] ?? 0);
        $biaya_layanan = (float) ($o['biaya_layanan'] ?? 0);
        $jarak_km = (float) ($o['jarak_km'] ?? 0);
        $tarif_per_kg = (float) ($o['tarif_per_kg'] ?? 0);
        $berat_gram = (int) ($o['total_berat'] ?? 0);
        $berat_kg = ($berat_gram > 0) ? (int) max(1, ceil($berat_gram / 1000)) : 0;
        $total_jenis = count($items);
        $total_unit = array_sum(array_column($items, 'qty'));
        $subtotal_produk = array_sum(array_column($items, 'subtotal'));
        $order_url = rawurlencode($o['order_id']);
    ?>

        <div class="order-card">
            <!-- HEADER PESANAN -->
            <div class="order-header">
                <div>
                    <div class="order-id"><?= htmlspecialchars($o['order_id']); ?></div>
                    <div class="order-date"><?= date('d M Y H:i', strtotime($o['created_at'])); ?></div>
                </div>
                <div class="order-status status-<?= $status_class; ?>">
                    <span class="status-dot"></span>
                    <?= htmlspecialchars($status_text); ?>
                </div>
            </div>

            <!-- INFORMASI PESANAN -->
            <div class="order-body">
                <div class="row g-4">
                    <div class="col-6 col-md-3">
                        <div class="info-label">Total Pembayaran</div>
                        <div class="order-total">
                            Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?>
                        </div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="info-label">Ekspedisi</div>
                        <div class="info-value"><?= htmlspecialchars($o['kurir'] ?: '-'); ?></div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="info-label">Kota Tujuan</div>
                        <div class="info-value"><?= htmlspecialchars($o['kota_tujuan'] ?: '-'); ?></div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="info-label">Nomor Resi Pengiriman</div>
                        <?php if (!empty($o['no_resi'])): ?>
                            <div class="resi-number"><?= htmlspecialchars($o['no_resi']); ?></div>
                        <?php else: ?>
                            <div class="resi-empty">Belum tersedia</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="order-footer">
                <button
                    type="button"
                    class="order-btn btn-detail"
                    data-bs-toggle="modal"
                    data-bs-target="#modalDetail<?= (int) $o['id']; ?>"
                >
                    Lihat Detail Pesanan
                </button>

                <div class="order-actions">
                    <?php if ($status === 'pending' || $status === 'menunggu_verifikasi'): ?>

                        <?php if ($status === 'pending' && !empty($o['snap_token'])): ?>
                            <button
                                type="button"
                                class="order-btn btn-payment"
                                data-token="<?= htmlspecialchars($o['snap_token'], ENT_QUOTES, 'UTF-8'); ?>"
                                onclick="bukaPembayaranMidtrans(this.dataset.token)"
                            >
                                Bayar Sekarang
                            </button>
                        <?php endif; ?>

                        <!-- UPLOAD BUKTI PEMBAYARAN -->
                        <button
                            type="button"
                            class="order-btn btn-upload-proof"
                            data-bs-toggle="modal"
                            data-bs-target="#modalUploadBukti<?= (int) $o['id']; ?>"
                        >
                            <i class="bi bi-upload"></i>
                            <?= !empty($o['bukti_pembayaran']) ? 'Upload Ulang Bukti' : 'Upload Bukti Pembayaran'; ?>
                        </button>

                        <?php if (!empty($o['bukti_pembayaran'])): ?>
                            <a
                                href="../assets/img/bukti_bayar/<?= rawurlencode($o['bukti_pembayaran']); ?>"
                                target="_blank"
                                class="order-btn btn-view-proof"
                            >
                                <i class="bi bi-image"></i>
                                Lihat Bukti
                            </a>
                        <?php endif; ?>

                        <?php if ($status === 'pending'): ?>
                            <a
                                href="pesanan.php?action=cancel&amp;order_id=<?= $order_url; ?>"
                                class="order-btn btn-cancel"
                                onclick="return confirm('Yakin ingin membatalkan pesanan ini? Stok akan dikembalikan.')"
                            >
                                Batalkan Pesanan
                            </a>
                        <?php endif; ?>

                    <?php elseif ($status === 'dikirim'): ?>

                        <a
                            href="pesanan.php?action=confirm_received&amp;order_id=<?= $order_url; ?>"
                            class="order-btn btn-received"
                            onclick="return confirm('Apakah Anda yakin sudah menerima paket barang ini?')"
                        >
                            Konfirmasi Terima Barang
                        </a>

                    <?php elseif ($status === 'dibayar'): ?>

                        <span class="order-btn btn-finished">
                            Lunas &bull; Menunggu Pengiriman Admin
                        </span>

                    <?php else: ?>

                        <button type="button" class="order-btn btn-finished" disabled>
                            <?= htmlspecialchars($status_text); ?>
                        </button>

                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- MODAL UPLOAD BUKTI PEMBAYARAN -->
        <div
            class="modal fade"
            id="modalUploadBukti<?= (int) $o['id']; ?>"
            tabindex="-1"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" enctype="multipart/form-data" class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Upload Bukti Pembayaran<br>
                            <small style="font-size:12px;color:#93c5fd;">
                                <?= htmlspecialchars($o['order_id']); ?>
                            </small>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_id']); ?>">

                        <div class="shipping-detail mb-3">
                            <div class="info-label">Total Tagihan yang Dibayarkan</div>
                            <div class="order-total">
                                Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Setelah melakukan pembayaran melalui metode yang dipilih, unggah foto atau screenshot bukti pembayaran agar Admin dapat mengonfirmasi status lunas dan memproses pengiriman.
                            </small>
                        </div>

                        <?php if (!empty($o['bukti_pembayaran'])): ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Bukti Pembayaran Saat Ini:</label>
                                <div class="text-center p-2 border rounded bg-light">
                                    <img
                                        src="../assets/img/bukti_bayar/<?= htmlspecialchars($o['bukti_pembayaran']); ?>"
                                        alt="Bukti Pembayaran"
                                        class="img-fluid rounded"
                                        style="max-height: 200px;"
                                    >
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-2">
                            <label class="form-label fw-semibold">Pilih Foto / Screenshot Bukti Pembayaran</label>
                            <input
                                type="file"
                                name="bukti_bayar"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                                required
                            >
                            <div class="form-text">Format: JPG, JPEG, PNG, atau WEBP (Maksimal 2 MB).</div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="order-btn btn-detail" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="upload_bukti" class="order-btn btn-upload-proof">
                            <i class="bi bi-send"></i> Kirim Bukti Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL DETAIL PESANAN -->
        <div
            class="modal fade"
            id="modalDetail<?= (int) $o['id']; ?>"
            tabindex="-1"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Detail Pesanan<br>
                            <small style="font-size:12px;color:#93c5fd;">
                                <?= htmlspecialchars($o['order_id']); ?>
                            </small>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <h5 class="detail-title">Informasi Pengiriman</h5>

                        <div class="shipping-detail">
                            <p class="mb-2">
                                <strong>Alamat:</strong><br>
                                <?= nl2br(htmlspecialchars($o['alamat_pengiriman'])); ?>
                            </p>

                            <p class="mb-2">
                                <strong>Kota Tujuan:</strong>
                                <?= htmlspecialchars($o['kota_tujuan'] ?: '-'); ?>
                                <?php if ($jarak_km > 0): ?>
                                    <span class="badge bg-primary ms-1">
                                        <?= number_format($jarak_km, 1, ',', '.'); ?> km
                                    </span>
                                <?php endif; ?>
                            </p>

                            <?php if (!empty($o['latitude']) && !empty($o['longitude'])): ?>
                                <p class="mb-2">
                                    <strong>Titik Lokasi Peta:</strong>
                                    <code><?= htmlspecialchars($o['latitude']); ?>, <?= htmlspecialchars($o['longitude']); ?></code>
                                    <a
                                        href="https://www.google.com/maps?q=<?= rawurlencode($o['latitude'] . ',' . $o['longitude']); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="ms-2 fw-semibold"
                                    >
                                        Buka di Google Maps &rarr;
                                    </a>
                                </p>
                            <?php endif; ?>

                            <p class="mb-2">
                                <strong>Ekspedisi:</strong>
                                <?= htmlspecialchars(trim(($o['kurir'] ?: '-') . (!empty($o['layanan_ekspedisi']) ? ' (' . $o['layanan_ekspedisi'] . ')' : ''))); ?>
                            </p>

                            <p class="mb-2">
                                <strong>Nomor Resi:</strong>
                                <?= htmlspecialchars($o['no_resi'] ?: 'Belum tersedia'); ?>
                            </p>

                            <p class="mb-0">
                                <strong>Catatan:</strong>
                                <?= htmlspecialchars($o['catatan'] ?: '-'); ?>
                            </p>
                        </div>

                        <?php if (!empty($o['bukti_pembayaran'])): ?>
                            <h5 class="detail-title">Bukti Pembayaran Terunggah</h5>
                            <div class="shipping-detail text-center">
                                <img
                                    src="../assets/img/bukti_bayar/<?= htmlspecialchars($o['bukti_pembayaran']); ?>"
                                    alt="Bukti Pembayaran"
                                    class="img-fluid rounded border"
                                    style="max-height: 280px;"
                                >
                            </div>
                        <?php endif; ?>

                        <h5 class="detail-title">Daftar Produk</h5>

                        <div class="table-responsive">
                            <table class="table detail-table">
                                <thead>
                                    <tr>
                                        <th>Nama Produk</th>
                                        <th>Harga</th>
                                        <th>Jumlah</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($it['nama_produk']); ?></td>
                                            <td>Rp <?= number_format($it['harga'], 0, ',', '.'); ?></td>
                                            <td><?= $it['qty']; ?></td>
                                            <td>Rp <?= number_format($it['subtotal'], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- RINCIAN PEMBAYARAN -->
                        <div class="payment-summary">
                            <div class="payment-row">
                                <span>Subtotal Produk (<?= $total_jenis; ?> jenis, <?= $total_unit; ?> unit)</span>
                                <strong>Rp <?= number_format($subtotal_produk, 0, ',', '.'); ?></strong>
                            </div>

                            <div class="payment-row">
                                <span>Berat Pengiriman</span>
                                <strong>
                                    <?= number_format($berat_gram, 0, ',', '.'); ?> gr
                                    <?php if ($berat_kg > 0): ?>
                                        (Ditagihkan <?= $berat_kg; ?> kg)
                                    <?php endif; ?>
                                </strong>
                            </div>

                            <?php if ($jarak_km > 0): ?>
                                <div class="payment-row">
                                    <span>Jarak Pengiriman (dari Bangkalan)</span>
                                    <strong><?= number_format($jarak_km, 1, ',', '.'); ?> km</strong>
                                </div>
                            <?php endif; ?>

                            <?php if ($tarif_per_kg > 0 && $berat_kg > 0): ?>
                                <div class="payment-row">
                                    <span>Tarif Ongkir (<?= htmlspecialchars($o['kurir'] ?: '-'); ?>)</span>
                                    <strong><?= $berat_kg; ?> kg &times; Rp <?= number_format($tarif_per_kg, 0, ',', '.'); ?>/kg</strong>
                                </div>
                            <?php endif; ?>

                            <div class="payment-row">
                                <span>Subtotal Ongkos Pengiriman</span>
                                <strong>Rp <?= number_format($ongkir, 0, ',', '.'); ?></strong>
                            </div>

                            <?php if ($biaya_layanan > 0): ?>
                                <div class="payment-row">
                                    <span>Biaya Layanan &amp; Penanganan</span>
                                    <strong>Rp <?= number_format($biaya_layanan, 0, ',', '.'); ?></strong>
                                </div>
                            <?php endif; ?>

                            <div class="payment-row">
                                <span>Status Pembayaran</span>
                                <strong><?= htmlspecialchars($status_text); ?></strong>
                            </div>

                            <div class="payment-total">
                                <span>Total Tagihan</span>
                                <strong>Rp <?= number_format($o['total_harga'], 0, ',', '.'); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="order-btn btn-detail" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

    <?php endforeach; ?>
<?php endif; ?>

<script>
    const maskRibbonPesanan = document.getElementById('mask-midtrans-ribbon');

    function bukaPembayaranMidtrans(token) {
        if (!token) return;
        maskRibbonPesanan.style.display = 'block';
        snap.pay(token, {
            onSuccess: function () {
                maskRibbonPesanan.style.display = 'none';
                window.location.reload();
            },
            onPending: function () {
                maskRibbonPesanan.style.display = 'none';
            },
            onError: function () {
                maskRibbonPesanan.style.display = 'none';
                alert('Pembayaran Gagal!');
            },
            onClose: function () {
                maskRibbonPesanan.style.display = 'none';
            }
        });
    }

    // Pantau otomatis visibilitas iframe Snap Midtrans
    setInterval(function () {
        const snapFrame = document.getElementById('snap-midtrans') || document.querySelector('iframe[src*="midtrans"]');
        const isOpen = snapFrame && snapFrame.style.display !== 'none' && snapFrame.style.visibility !== 'hidden';
        maskRibbonPesanan.style.display = isOpen ? 'block' : 'none';
    }, 150);
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
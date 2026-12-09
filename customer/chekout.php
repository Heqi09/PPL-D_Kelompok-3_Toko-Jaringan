<?php
require_once __DIR__ . '/../function.php';
check_auth('customer');

$user_id = $_SESSION['user']['id'];

$cart_items = query("SELECT k.qty, p.* 
    FROM keranjang k 
    JOIN produk p ON k.produk_id = p.id 
    WHERE k.user_id = $user_id");

$subtotal_barang = 0;
$total_berat = 0;
$total_unit = 0;

foreach ($cart_items as $item) {
    $subtotal_barang += $item['harga'] * $item['qty'];
    $total_unit += (int) $item['qty'];

    $berat_item = (!empty($item['berat']) && $item['berat'] > 0)
        ? $item['berat'] : 500;

    $total_berat += $berat_item * $item['qty'];
}

$total_item = count($cart_items);
$daftar_kurir = get_daftar_kurir();
$biaya_layanan = BIAYA_LAYANAN_TRANSAKSI;

// HITUNG ESTIMASI ONGKIR BERDASARKAN LOKASI PETA SECARA OTOMATIS
if (isset($_GET['cek_ongkir'])) {
    header('Content-Type: application/json; charset=utf-8');

    $kota = trim($_GET['kota'] ?? '');
    $kurir = strtoupper(trim($_GET['kurir'] ?? 'JNE'));
    $lat = (isset($_GET['lat']) && $_GET['lat'] !== '' && is_numeric($_GET['lat']))
        ? (float) $_GET['lat'] : null;
    $lng = (isset($_GET['lng']) && $_GET['lng'] !== '' && is_numeric($_GET['lng']))
        ? (float) $_GET['lng'] : null;

    if (empty($cart_items) || !isset($daftar_kurir[$kurir])) {
        http_response_code(400);
        echo json_encode(['status' => false]);
        exit();
    }

    $detail = hitung_ongkir_detail($kota, $total_berat, $kurir, $lat, $lng);

    // Hitung juga opsi seluruh kurir untuk kartu pilihan ala Shopee
    $kurir_options = [];
    foreach ($daftar_kurir as $kode => $info) {
        $opt = hitung_ongkir_detail($kota, $total_berat, $kode, $lat, $lng);
        $kurir_options[$kode] = [
            'kode'         => $kode,
            'nama'         => $opt['nama_kurir'],
            'layanan'      => $opt['layanan'],
            'ongkir'       => $opt['ongkir'],
            'tarif_per_kg' => $opt['tarif_per_kg'],
            'estimasi'     => $opt['estimasi']
        ];
    }

    echo json_encode([
        'status'        => true,
        'subtotal'      => $subtotal_barang,
        'ongkir'        => $detail['ongkir'],
        'biaya_layanan' => $biaya_layanan,
        'total'         => $subtotal_barang + $detail['ongkir'] + $biaya_layanan,
        'jarak_km'      => $detail['jarak_km'],
        'berat_gram'    => $detail['berat_gram'],
        'berat_kg'      => $detail['berat_kg'],
        'tarif_per_kg'  => $detail['tarif_per_kg'],
        'kurir'         => $detail['kurir'],
        'nama_kurir'    => $detail['nama_kurir'],
        'layanan'       => $detail['layanan'],
        'estimasi'      => $detail['estimasi'],
        'zona'          => $detail['zona'],
        'asal'          => $detail['asal'],
        'kurir_options' => $kurir_options
    ]);
    exit();
}

// CEK KERANJANG KOSONG
if (empty($cart_items)) {
    header("Location: index.php");
    exit();
}

// PROSES CHECKOUT ASLI
$checkout_result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alamat  = $_POST['alamat_pengiriman'] ?? '';
    $kota    = $_POST['kota_tujuan'] ?? '';
    $kurir   = $_POST['kurir'] ?? 'JNE';
    $catatan = $_POST['catatan'] ?? '';
    $lat     = $_POST['latitude'] ?? null;
    $lng     = $_POST['longitude'] ?? null;

    $checkout_result = proses_checkout_pesanan_v2(
        $user_id,
        $alamat,
        $kota,
        $kurir,
        $catatan,
        $lat,
        $lng
    );
}

$has_gmaps_key = (
    defined('GOOGLE_MAPS_API_KEY')
    && GOOGLE_MAPS_API_KEY !== 'YOUR_GOOGLE_MAPS_API_KEY_HERE'
    && !empty(GOOGLE_MAPS_API_KEY)
);

// MENGAMBIL ALAMAT DARI PROFIL PENGGUNA
$stmt = $conn->prepare(
    "SELECT no_hp, alamat, kota, latitude, longitude
     FROM users WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$profil = $stmt->get_result()->fetch_assoc() ?? [];

$stmt->close();

// CEK APAKAH PENGGUNA SUDAH MENYIMPAN LOKASI
$punya_lokasi = isset(
    $profil['latitude'],
    $profil['longitude']
) && is_numeric($profil['latitude'])
  && is_numeric($profil['longitude']);

// LOKASI AWAL PETA CHECKOUT
$init_lat = $_POST['latitude'] ??
    ($punya_lokasi
        ? $profil['latitude']
        : '-7.257472');

$init_lng = $_POST['longitude'] ??
    ($punya_lokasi
        ? $profil['longitude']
        : '112.752090');

// KOTA TUJUAN DARI PROFIL
$init_kota = $_POST['kota_tujuan'] ??
    (!empty($profil['kota'])
        ? $profil['kota']
        : 'Kota Surabaya, Jawa Timur');

// ALAMAT LENGKAP DARI PROFIL
$init_alamat = $_POST['alamat_pengiriman'] ??
    ($profil['alamat'] ?? '');
$init_kurir = strtoupper($_POST['kurir'] ?? 'JNE');
if (!isset($daftar_kurir[$init_kurir])) {
    $init_kurir = 'JNE';
}

include __DIR__ . '/../components/header.php';
?>

<script
    type="text/javascript"
    src="<?= MIDTRANS_SNAP_JS_URL; ?>"
    data-client-key="<?= MIDTRANS_CLIENT_KEY; ?>">
</script>

<?php if (!$has_gmaps_key): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>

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

    /* NAVIGASI */
    .checkout-breadcrumb {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        margin: 25px 0;
        font-size: 14px;
        color: #64748b;
    }

    .checkout-breadcrumb a {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
    }

    /* JUDUL */
    .checkout-heading {
        margin-bottom: 30px;
    }

    .checkout-heading h1 {
        font-size: 34px;
        font-weight: 800;
        letter-spacing: -1px;
        margin-bottom: 8px;
    }

    .checkout-heading p {
        color: #64748b;
        font-size: 14px;
    }

    /* TAHAPAN CHECKOUT */
    .checkout-steps {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        background: white;
        padding: 22px 30px;
        border: 1px solid #e2e8f0;
        border-radius: 15px;
        margin-bottom: 28px;
    }

    .step-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
        font-size: 14px;
        color: #94a3b8;
    }

    .step-number {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .step-item.active,
    .step-item.completed {
        color: #2563eb;
    }

    .step-item.active .step-number,
    .step-item.completed .step-number {
        background: #2563eb;
        color: white;
    }

    .step-line {
        flex: 1;
        height: 1px;
        background: #cbd5e1;
    }

    /* CARD CHECKOUT */
    .checkout-card {
        background: white;
        padding: 28px;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
        margin-bottom: 25px;
    }

    .card-title {
        font-size: 20px;
        font-weight: 800;
        margin-bottom: 8px;
    }

    .card-description {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 24px;
    }

    /* FORM PENGIRIMAN */
    .form-label {
        font-size: 14px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
    }

    .checkout-card .form-control {
        min-height: 48px;
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 14px;
        padding: 12px 15px;
    }

    .checkout-card .form-control:focus {
        border-color: #2563eb;
        background-color: white;
        box-shadow: 0 0 0 4px rgba(37,99,235,.1);
    }

    .checkout-card textarea {
        min-height: 98px;
        resize: vertical;
    }

    /* PETA LOKASI ALA SHOPEE */
    .map-picker-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 22px;
    }

    .map-picker-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .map-picker-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }

    .map-picker-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-map-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: white;
        border: 1px solid #cbd5e1;
        color: #1e293b;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }

    .btn-map-action:hover {
        border-color: #2563eb;
        color: #2563eb;
        background: #eff6ff;
    }

    .map-search-wrap {
        position: relative;
        margin-bottom: 12px;
    }

    .map-search-bar {
        display: flex;
        gap: 8px;
    }

    .map-search-bar input {
        flex: 1;
        min-height: 44px !important;
        background: white !important;
    }

    .btn-map-search {
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 10px;
        padding: 0 18px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: .2s;
    }

    .btn-map-search:hover {
        background: #1d4ed8;
    }

    .map-search-results {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15,23,42,.14);
        z-index: 1050;
        max-height: 240px;
        overflow-y: auto;
        display: none;
    }

    .map-search-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 14px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        font-size: 13px;
        color: #334155;
        transition: .15s;
    }

    .map-search-item:last-child {
        border-bottom: none;
    }

    .map-search-item:hover {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .map-canvas-wrap {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #cbd5e1;
        background: #e2e8f0;
    }

    #shippingMap {
        width: 100%;
        height: 310px;
        z-index: 1;
    }

    .map-distance-pill {
        position: absolute;
        bottom: 12px;
        left: 12px;
        z-index: 500;
        background: rgba(15, 23, 42, 0.9);
        color: white;
        padding: 7px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 7px;
        box-shadow: 0 4px 12px rgba(15,23,42,.25);
        pointer-events: none;
    }

    .map-pin-status {
        margin-top: 11px;
        background: white;
        border: 1px solid #dbeafe;
        border-radius: 10px;
        padding: 11px 14px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 12.5px;
    }

    .pin-coords {
        font-family: Consolas, monospace;
        font-size: 11.5px;
        color: #64748b;
    }

    /* PILIHAN EKSPEDISI ALA SHOPEE */
    .courier-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .courier-card {
        position: relative;
        display: block;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 13px 14px;
        background: #f8fafc;
        cursor: pointer;
        transition: .2s;
        margin: 0;
    }

    .courier-card:hover {
        border-color: #93c5fd;
        background: #eff6ff;
    }

    .courier-card input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .courier-card.selected {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .courier-name {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 2px;
    }

    .courier-service {
        font-size: 11.5px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .courier-price {
        font-size: 14px;
        font-weight: 800;
        color: #2563eb;
    }

    .courier-eta {
        font-size: 11px;
        color: #475569;
        margin-top: 2px;
    }

    /* INFORMASI PENGIRIMAN */
    .shipping-info {
        margin-top: 20px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 12px;
        padding: 15px 17px;
        color: #1e40af;
        font-size: 13px;
        line-height: 1.7;
    }

    .shipping-info strong {
        display: block;
        margin-bottom: 4px;
    }

    /* RINCIAN TAGIHAN */
    .invoice-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        margin-bottom: 10px;
    }

    .order-item {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .order-item h6 {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.45;
        margin-bottom: 4px;
        overflow-wrap: anywhere;
    }

    .order-item small {
        display: block;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .item-meta-tag {
        display: inline-block;
        background: #f1f5f9;
        color: #475569;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 6px;
        margin-bottom: 4px;
    }

    .item-price {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        text-align: right;
    }

    .shipping-breakdown-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-top: 18px;
    }

    .breakdown-title {
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: #475569;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .breakdown-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 7px;
    }

    .breakdown-row:last-child {
        margin-bottom: 0;
    }

    .breakdown-row strong {
        color: #1e293b;
        text-align: right;
        font-weight: 600;
    }

    /* RINGKASAN PEMBAYARAN */
    .summary-details {
        padding: 18px 0 4px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 13px;
        color: #475569;
        font-size: 13.5px;
    }

    .summary-row strong {
        color: #0f172a;
        text-align: right;
    }

    .shipping-cost {
        color: #2563eb !important;
    }

    .summary-divider {
        height: 1px;
        background: #e2e8f0;
        margin: 14px 0 18px;
    }

    .total-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        padding: 18px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
    }

    .total-label {
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .total-price {
        font-size: 29px;
        font-weight: 800;
        color: #2563eb;
        letter-spacing: -.7px;
        overflow-wrap: anywhere;
    }

    .total-subnote {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 4px;
    }

    /* TOMBOL PEMBAYARAN */
    .btn-pay {
        width: 100%;
        min-height: 52px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: white;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s;
        box-shadow: 0 7px 18px rgba(37,99,235,.2);
    }

    .btn-pay:hover:not(:disabled) {
        background: #1e40af;
        transform: translateY(-2px);
    }

    .btn-pay:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    .payment-info {
        text-align: center;
        font-size: 12px;
        color: #64748b;
        margin-top: 15px;
        line-height: 1.7;
    }

    .btn-back {
        display: block;
        text-align: center;
        padding: 13px;
        margin-top: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        color: #475569;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    .btn-back:hover {
        background: #f1f5f9;
        color: #2563eb;
    }

    footer {
        background: white;
        padding: 25px !important;
    }

    /* RESPONSIF */
    @media (max-width: 768px) {
        .checkout-heading h1 {
            font-size: 27px;
        }

        .checkout-card {
            padding: 20px;
        }

        .checkout-steps {
            padding: 15px;
            gap: 8px;
        }

        .step-item {
            flex-direction: column;
            font-size: 10px;
            text-align: center;
        }

        .step-number {
            width: 29px;
            height: 29px;
        }

        .courier-grid {
            grid-template-columns: 1fr;
        }

        .total-price {
            font-size: 25px;
        }
    }
</style>

<!-- PENUTUP PITA SANDBOX MIDTRANS -->
<div id="mask-midtrans-ribbon"></div>

<!-- NAVIGASI -->
<div class="checkout-breadcrumb">
    <a href="index.php">Katalog</a>
    <span>/</span>
    <a href="keranjang.php">Keranjang</a>
    <span>/</span>
    <span>Checkout</span>
</div>

<!-- JUDUL -->
<div class="checkout-heading">
    <h1>Checkout &amp; Pengiriman</h1>
    <p>
        Tentukan titik lokasi pengiriman melalui peta seperti Shopee
        dan periksa rincian tagihan Anda secara lengkap.
    </p>
</div>

<!-- TAHAPAN CHECKOUT -->
<div class="checkout-steps">
    <div class="step-item completed">
        <div class="step-number">&#10003;</div>
        Keranjang
    </div>
    <div class="step-line"></div>
    <div class="step-item active">
        <div class="step-number">2</div>
        Pengiriman
    </div>
    <div class="step-line"></div>
    <div class="step-item">
        <div class="step-number">3</div>
        Pembayaran
    </div>
</div>

<form method="post" id="formCheckout">
    <input type="hidden" name="latitude" id="latitude" value="<?= htmlspecialchars($init_lat); ?>">
    <input type="hidden" name="longitude" id="longitude" value="<?= htmlspecialchars($init_lng); ?>">

    <div class="row g-4 align-items-start">

        <!-- INFORMASI PENGIRIMAN & PETA -->
        <div class="col-lg-7">
            <div class="checkout-card">
                <h5 class="card-title">Informasi &amp; Titik Lokasi Pengiriman</h5>
                <p class="card-description">
                    Cari alamat atau geser pin di peta untuk menentukan kota tujuan dan ongkos kirim otomatis dari <?= htmlspecialchars(TOKO_NAMA_ASAL); ?>.
                </p>

                <!-- PIN LOKASI PETA ALA SHOPEE -->
                <div class="map-picker-box">
                    <div class="map-picker-header">
                        <div class="map-picker-title">
                            <i class="bi bi-geo-alt-fill text-danger"></i>
                            Pin Lokasi Pengiriman (Peta)
                        </div>

                        <div class="map-picker-actions">
                            <button type="button" id="btnMyLocation" class="btn-map-action">
                                <i class="bi bi-crosshair"></i>
                                Gunakan Lokasi Saya
                            </button>

                            <a
                                id="linkGoogleMaps"
                                href="https://www.google.com/maps/dir/?api=1&origin=<?= TOKO_LAT; ?>,<?= TOKO_LNG; ?>&destination=<?= htmlspecialchars($init_lat); ?>,<?= htmlspecialchars($init_lng); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn-map-action"
                            >
                                <i class="bi bi-map"></i>
                                Lihat di Google Maps
                            </a>
                        </div>
                    </div>

                    <!-- CARI LOKASI -->
                    <div class="map-search-wrap">
                        <div class="map-search-bar">
                            <input
                                type="text"
                                id="mapSearchInput"
                                class="form-control"
                                placeholder="Cari nama jalan, kecamatan, kota, atau kode pos..."
                                autocomplete="off"
                            >
                            <button type="button" id="btnSearchMap" class="btn-map-search">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                        <div id="mapSearchResults" class="map-search-results"></div>
                    </div>

                    <!-- KONTAINER PETA -->
                    <div class="map-canvas-wrap">
                        <div id="shippingMap"></div>
                        <div class="map-distance-pill">
                            <i class="bi bi-sign-turn-right"></i>
                            <span id="mapDistanceBadge">Jarak: menghitung...</span>
                        </div>
                    </div>

                    <!-- STATUS PIN -->
                    <div class="map-pin-status">
                        <div>
                            <div class="fw-bold text-dark" id="pinAddressPreview">
                                Klik peta atau geser pin merah untuk memilih titik pengantaran
                            </div>
                            <div class="pin-coords" id="pinCoordsText">
                                Koordinat: <?= htmlspecialchars($init_lat); ?>, <?= htmlspecialchars($init_lng); ?>
                            </div>
                        </div>
                        <span class="badge bg-primary" id="pinSourceBadge">
                            <?= $has_gmaps_key ? 'Google Maps Aktif' : 'Peta Interaktif'; ?>
                        </span>
                    </div>
                </div>

                <!-- KOTA / KABUPATEN TUJUAN -->
                <div class="mb-4">
                    <label class="form-label" for="kota_tujuan">
                        Kota / Kabupaten Tujuan
                    </label>
                    <input
                        type="text"
                        name="kota_tujuan"
                        id="kota_tujuan"
                        class="form-control"
                        required
                        placeholder="Otomatis terisi dari pin peta (misal: Kota Surabaya, Jawa Timur)"
                        value="<?= htmlspecialchars($init_kota); ?>"
                    >
                    <small class="text-muted d-block mt-1">
                        Otomatis terdeteksi dari lokasi pin Google Maps / peta (dapat disesuaikan manual bila perlu).
                    </small>
                </div>

                <!-- ALAMAT LENGKAP -->
                <div class="mb-4">
                    <label class="form-label" for="alamat">
                        Alamat Lengkap Pengiriman (Detail Jalan / Rumah / Patokan)
                    </label>
                    <textarea
                        id="alamat"
                        name="alamat_pengiriman"
                        class="form-control"
                        rows="3"
                        required
                        placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, dan kode pos..."
                    ><?= htmlspecialchars($init_alamat); ?></textarea>
                </div>

                <!-- PILIH EKSPEDISI -->
                <div class="mb-4">
                    <label class="form-label">
                        Pilih Layanan Ekspedisi
                    </label>

                    <div class="courier-grid" id="courierGrid">
                        <?php foreach ($daftar_kurir as $kode => $info): ?>
                            <label
                                class="courier-card <?= ($init_kurir === $kode) ? 'selected' : ''; ?>"
                                data-kurir="<?= htmlspecialchars($kode); ?>"
                            >
                                <input
                                    type="radio"
                                    name="kurir"
                                    value="<?= htmlspecialchars($kode); ?>"
                                    <?= ($init_kurir === $kode) ? 'checked' : ''; ?>
                                    required
                                >
                                <div class="courier-name"><?= htmlspecialchars($info['nama']); ?></div>
                                <div class="courier-service"><?= htmlspecialchars($info['layanan']); ?></div>
                                <div class="courier-price" id="price-<?= htmlspecialchars($kode); ?>">Menghitung...</div>
                                <div class="courier-eta" id="eta-<?= htmlspecialchars($kode); ?>">Est. -</div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- CATATAN -->
                <div class="mb-3">
                    <label class="form-label" for="catatan">
                        Catatan Tambahan untuk Kurir (Opsional)
                    </label>
                    <input
                        type="text"
                        id="catatan"
                        name="catatan"
                        class="form-control"
                        placeholder="Contoh: Titipkan di pos satpam / pagar warna hitam"
                        value="<?= htmlspecialchars($_POST['catatan'] ?? ''); ?>"
                    >
                </div>

                <div class="shipping-info">
                    <strong><i class="bi bi-info-circle"></i> Cara Perhitungan Ongkos Kirim</strong>
                    Ongkos kirim dihitung otomatis berdasarkan jarak koordinat pin peta dari
                    <strong><?= htmlspecialchars(TOKO_NAMA_ASAL); ?></strong>, total berat paket
                    (dibulatkan ke atas per kg), dan tarif ekspedisi yang dipilih.
                </div>
            </div>
        </div>

        <!-- RINCIAN TAGIHAN TERPERINCI -->
        <div class="col-lg-5">
            <div class="checkout-card">
                <div class="invoice-badge">
                    <i class="bi bi-receipt"></i>
                    INVOICE CHECKOUT
                </div>

                <h5 class="card-title">Rincian Tagihan</h5>
                <p class="card-description">
                    Detail produk, berat pengiriman, tarif ekspedisi, dan total biaya yang harus dibayar.
                </p>

                <!-- DAFTAR PRODUK -->
                <?php foreach ($cart_items as $item):
                    $berat_satuan = (!empty($item['berat']) && $item['berat'] > 0)
                        ? (int) $item['berat'] : 500;
                    $berat_item_total = $berat_satuan * (int) $item['qty'];
                    $subtotal_item = $item['harga'] * $item['qty'];
                ?>
                    <div class="order-item">
                        <div>
                            <span class="item-meta-tag">
                                <?= htmlspecialchars($item['kategori'] ?? 'Produk'); ?>
                                <?php if (!empty($item['brand'])): ?>
                                    &bull; <?= htmlspecialchars($item['brand']); ?>
                                <?php endif; ?>
                            </span>
                            <h6><?= htmlspecialchars($item['nama']); ?></h6>
                            <small>
                                <?= (int) $item['qty']; ?> unit &times;
                                Rp <?= number_format($item['harga'], 0, ',', '.'); ?>
                            </small>
                            <small>
                                Berat: <?= number_format($berat_satuan, 0, ',', '.'); ?> gr/unit
                                (Total <?= number_format($berat_item_total, 0, ',', '.'); ?> gr)
                            </small>
                        </div>

                        <span class="item-price">
                            Rp <?= number_format($subtotal_item, 0, ',', '.'); ?>
                        </span>
                    </div>
                <?php endforeach; ?>

                <!-- RINCIAN KALKULASI PENGIRIMAN -->
                <div class="shipping-breakdown-box">
                    <div class="breakdown-title">
                        <i class="bi bi-truck"></i>
                        Rincian Pengiriman
                    </div>

                    <div class="breakdown-row">
                        <span>Asal Pengiriman</span>
                        <strong><?= htmlspecialchars(TOKO_NAMA_ASAL); ?></strong>
                    </div>

                    <div class="breakdown-row">
                        <span>Tujuan Pengiriman</span>
                        <strong id="summaryKota"><?= htmlspecialchars($init_kota); ?></strong>
                    </div>

                    <div class="breakdown-row">
                        <span>Jarak Pengiriman</span>
                        <strong id="summaryJarak">Menghitung...</strong>
                    </div>

                    <div class="breakdown-row">
                        <span>Zona &amp; Estimasi</span>
                        <strong id="summaryZonaEstimasi">-</strong>
                    </div>

                    <div class="breakdown-row">
                        <span>Berat Paket</span>
                        <strong>
                            <?= number_format($total_berat, 0, ',', '.'); ?> gr
                            (<span id="summaryBeratKg">-</span> kg)
                        </strong>
                    </div>

                    <div class="breakdown-row">
                        <span>Kalkulasi Tarif</span>
                        <strong id="summaryRumusOngkir">-</strong>
                    </div>
                </div>

                <!-- RINCIAN BIAYA TAGIHAN -->
                <div class="summary-details">
                    <div class="summary-row">
                        <span>Subtotal Produk (<?= $total_item; ?> jenis, <?= $total_unit; ?> unit)</span>
                        <strong id="subtotal">
                            Rp <?= number_format($subtotal_barang, 0, ',', '.'); ?>
                        </strong>
                    </div>

                    <div class="summary-row">
                        <span>Ekspedisi Terpilih</span>
                        <strong id="namaKurir">-</strong>
                    </div>

                    <div class="summary-row">
                        <span>Total Ongkos Kirim</span>
                        <strong id="ongkir" class="shipping-cost" aria-live="polite">
                            Menghitung...
                        </strong>
                    </div>

                    <div class="summary-row">
                        <span>Biaya Layanan &amp; Penanganan</span>
                        <strong id="biayaLayanan">
                            Rp <?= number_format($biaya_layanan, 0, ',', '.'); ?>
                        </strong>
                    </div>
                </div>

                <div class="summary-divider"></div>

                <!-- TOTAL PEMBAYARAN -->
                <div class="total-box">
                    <div class="total-label">Total Tagihan Pembayaran</div>
                    <div class="total-price" id="totalPembayaran" aria-live="polite">-</div>
                    <div class="total-subnote">
                        Sudah termasuk subtotal produk, ongkos kirim berbasis lokasi, dan biaya layanan.
                    </div>
                </div>

                <!-- TOMBOL BAYAR -->
                <button
                    type="submit"
                    id="btnBayar"
                    class="btn-pay"
                    disabled
                >
                    Lanjut ke Pembayaran &rarr;
                </button>

                <div class="payment-info">
                    Pembayaran Non-Tunai Otomatis (QRIS, Virtual Account, Kartu)
                </div>

                <a href="keranjang.php" class="btn-back">
                    &larr; Kembali ke Keranjang
                </a>
            </div>
        </div>

    </div>
</form>

<!-- JAVASCRIPT PETA LOKASI & HITUNG ONGKIR OTOMATIS -->
<script>
    const maskRibbon = document.getElementById('mask-midtrans-ribbon');

    // Pantau otomatis visibilitas iframe Snap Midtrans
    setInterval(function () {
        const snapFrame = document.getElementById('snap-midtrans') || document.querySelector('iframe[src*="midtrans"]');
        const isOpen = snapFrame && snapFrame.style.display !== 'none' && snapFrame.style.visibility !== 'hidden';
        maskRibbon.style.display = isOpen ? 'block' : 'none';
    }, 150);

    const TOKO_LAT = <?= json_encode(TOKO_LAT); ?>;
    const TOKO_LNG = <?= json_encode(TOKO_LNG); ?>;
    const HAS_GMAPS_KEY = <?= json_encode($has_gmaps_key); ?>;

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const kotaInput = document.getElementById('kota_tujuan');
    const alamatInput = document.getElementById('alamat');
    const searchInput = document.getElementById('mapSearchInput');
    const searchResultsBox = document.getElementById('mapSearchResults');
    const btnSearchMap = document.getElementById('btnSearchMap');
    const btnMyLocation = document.getElementById('btnMyLocation');
    const linkGoogleMaps = document.getElementById('linkGoogleMaps');
    const btnBayar = document.getElementById('btnBayar');

    let nomorRequest = 0;
    let searchTimer = null;
    let alamatDieditManual = alamatInput.value.trim().length > 0;

    alamatInput.addEventListener('input', function () {
        alamatDieditManual = this.value.trim().length > 0;
    });

    const FALLBACK_CITIES = [
        { name: 'Kabupaten Bangkalan, Jawa Timur', lat: -7.0455, lng: 112.7351 },
        { name: 'Kota Surabaya, Jawa Timur', lat: -7.2575, lng: 112.7521 },
        { name: 'Kabupaten Sidoarjo, Jawa Timur', lat: -7.4478, lng: 112.7183 },
        { name: 'Kabupaten Gresik, Jawa Timur', lat: -7.1567, lng: 112.6555 },
        { name: 'Kota Malang, Jawa Timur', lat: -7.9666, lng: 112.6326 },
        { name: 'Kabupaten Sampang, Jawa Timur', lat: -7.1872, lng: 113.2394 },
        { name: 'Kabupaten Pamekasan, Jawa Timur', lat: -7.1568, lng: 113.4746 },
        { name: 'Kabupaten Sumenep, Jawa Timur', lat: -7.0086, lng: 113.8586 },
        { name: 'Kota Mojokerto, Jawa Timur', lat: -7.4726, lng: 112.4381 },
        { name: 'Kota Kediri, Jawa Timur', lat: -7.8480, lng: 112.0178 },
        { name: 'Kota Semarang, Jawa Tengah', lat: -6.9667, lng: 110.4167 },
        { name: 'Kota Yogyakarta, DI Yogyakarta', lat: -7.7956, lng: 110.3695 },
        { name: 'Kota Surakarta (Solo), Jawa Tengah', lat: -7.5755, lng: 110.8243 },
        { name: 'Kota Bandung, Jawa Barat', lat: -6.9175, lng: 107.6191 },
        { name: 'DKI Jakarta, Indonesia', lat: -6.2088, lng: 106.8456 },
        { name: 'Kota Bekasi, Jawa Barat', lat: -6.2383, lng: 106.9756 },
        { name: 'Kota Tangerang, Banten', lat: -6.1783, lng: 106.6319 },
        { name: 'Kota Depok, Jawa Barat', lat: -6.4025, lng: 106.7942 },
        { name: 'Kota Bogor, Jawa Barat', lat: -6.5971, lng: 106.8060 },
        { name: 'Kota Denpasar, Bali', lat: -8.6705, lng: 115.2126 },
        { name: 'Kota Makassar, Sulawesi Selatan', lat: -5.1477, lng: 119.4327 },
        { name: 'Kota Medan, Sumatera Utara', lat: 3.5952, lng: 98.6722 }
    ];

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka).toLocaleString('id-ID');
    }

    function getSelectedKurir() {
        const checked = document.querySelector('input[name="kurir"]:checked');
        return checked ? checked.value : 'JNE';
    }

    function updateGoogleMapsLink(lat, lng) {
        linkGoogleMaps.href =
            'https://www.google.com/maps/dir/?api=1&origin='
            + TOKO_LAT + ',' + TOKO_LNG
            + '&destination=' + Number(lat).toFixed(6) + ',' + Number(lng).toFixed(6);
    }

    function updatePinUI(lat, lng, labelText) {
        const latFixed = Number(lat).toFixed(6);
        const lngFixed = Number(lng).toFixed(6);
        latInput.value = latFixed;
        lngInput.value = lngFixed;
        document.getElementById('pinCoordsText').textContent =
            'Koordinat: ' + latFixed + ', ' + lngFixed;
        if (labelText) {
            document.getElementById('pinAddressPreview').textContent = labelText;
        }
        updateGoogleMapsLink(lat, lng);
    }

    async function hitungOngkir() {
        const requestSaatIni = ++nomorRequest;
        const kota = kotaInput.value.trim();
        const kurir = getSelectedKurir();
        const lat = latInput.value;
        const lng = lngInput.value;

        document.getElementById('ongkir').textContent = 'Menghitung...';
        document.getElementById('totalPembayaran').textContent = '-';
        btnBayar.disabled = true;

        try {
            const url = 'chekout.php?cek_ongkir=1'
                + '&kota=' + encodeURIComponent(kota)
                + '&kurir=' + encodeURIComponent(kurir)
                + '&lat=' + encodeURIComponent(lat)
                + '&lng=' + encodeURIComponent(lng);

            const response = await fetch(url, { cache: 'no-store' });
            if (!response.ok) {
                throw new Error('Gagal menghitung ongkir');
            }

            const data = await response.json();
            if (requestSaatIni !== nomorRequest) return;
            if (!data.status) throw new Error('Ongkir tidak tersedia');

            document.getElementById('subtotal').textContent = formatRupiah(data.subtotal);
            document.getElementById('namaKurir').textContent = data.nama_kurir + ' (' + data.layanan + ')';
            document.getElementById('ongkir').textContent = formatRupiah(data.ongkir);
            document.getElementById('biayaLayanan').textContent = formatRupiah(data.biaya_layanan);
            document.getElementById('totalPembayaran').textContent = formatRupiah(data.total);

            document.getElementById('summaryKota').textContent = kota || '-';
            document.getElementById('summaryJarak').textContent =
                Number(data.jarak_km).toLocaleString('id-ID') + ' km';
            document.getElementById('summaryZonaEstimasi').textContent =
                data.zona + ' (' + data.estimasi + ')';
            document.getElementById('summaryBeratKg').textContent = data.berat_kg;
            document.getElementById('summaryRumusOngkir').textContent =
                data.berat_kg + ' kg × ' + formatRupiah(data.tarif_per_kg) + '/kg';

            document.getElementById('mapDistanceBadge').textContent =
                'Jarak: ' + Number(data.jarak_km).toLocaleString('id-ID') + ' km • ' + data.zona;

            if (data.kurir_options) {
                Object.keys(data.kurir_options).forEach(function (kode) {
                    const opt = data.kurir_options[kode];
                    const priceEl = document.getElementById('price-' + kode);
                    const etaEl = document.getElementById('eta-' + kode);
                    if (priceEl) priceEl.textContent = formatRupiah(opt.ongkir);
                    if (etaEl) etaEl.textContent = 'Est. ' + opt.estimasi;
                });
            }

            btnBayar.disabled = false;
        } catch (error) {
            if (requestSaatIni !== nomorRequest) return;
            document.getElementById('ongkir').textContent = 'Gagal menghitung';
            document.getElementById('totalPembayaran').textContent = '-';
            btnBayar.disabled = true;
        }
    }

    document.querySelectorAll('.courier-card').forEach(function (card) {
        card.addEventListener('click', function () {
            document.querySelectorAll('.courier-card').forEach(function (c) {
                c.classList.remove('selected');
            });
            card.classList.add('selected');
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
            hitungOngkir();
        });
    });

    kotaInput.addEventListener('input', function () {
        document.getElementById('summaryKota').textContent = this.value.trim() || '-';
    });

    let setMapLocation = function (lat, lng, cityLabel, fullAddress, shouldPan) {
        updatePinUI(lat, lng, fullAddress || cityLabel);
        if (cityLabel) {
            kotaInput.value = cityLabel;
            document.getElementById('summaryKota').textContent = cityLabel;
        }
        if (fullAddress && !alamatDieditManual) {
            alamatInput.value = fullAddress;
        }
        hitungOngkir();
    };

    function parseNominatimAddress(addr, displayName) {
        if (!addr) return displayName || '';
        const city = addr.city || addr.town || addr.municipality || addr.county || addr.regency || addr.state_district || '';
        const state = addr.state || '';
        if (city && state) return city + ', ' + state;
        if (city) return city;
        if (state) return state;
        return (displayName || '').split(',').slice(0, 2).join(',').trim();
    }

    function renderSearchDropdown(items, onSelect) {
        searchResultsBox.innerHTML = '';
        if (!items || items.length === 0) {
            searchResultsBox.style.display = 'none';
            return;
        }
        items.forEach(function (item) {
            const row = document.createElement('div');
            row.className = 'map-search-item';
            row.innerHTML = '<i class="bi bi-geo-alt text-primary mt-1"></i><div></div>';
            row.querySelector('div').textContent = item.label;
            row.addEventListener('click', function () {
                searchResultsBox.style.display = 'none';
                searchInput.value = item.label;
                onSelect(item);
            });
            searchResultsBox.appendChild(row);
        });
        searchResultsBox.style.display = 'block';
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.map-search-wrap')) {
            searchResultsBox.style.display = 'none';
        }
    });

    function initLeafletMap() {
        if (typeof L === 'undefined') {
            document.getElementById('shippingMap').innerHTML =
                '<div class="d-flex align-items-center justify-content-center h-100 p-3 text-center text-muted">'
                + 'Peta tidak dapat dimuat (periksa koneksi internet). Anda tetap dapat mengisi kota tujuan secara manual.'
                + '</div>';
            updatePinUI(latInput.value, lngInput.value, kotaInput.value);
            hitungOngkir();
            return;
        }

        const startLat = parseFloat(latInput.value) || -7.257472;
        const startLng = parseFloat(lngInput.value) || 112.752090;

        const map = L.map('shippingMap').setView(
            [startLat, startLng],
            <?= $punya_lokasi ? 16 : 11; ?>
        );

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const storeMarker = L.circleMarker([TOKO_LAT, TOKO_LNG], {
            radius: 9,
            fillColor: '#2563eb',
            color: '#ffffff',
            weight: 3,
            opacity: 1,
            fillOpacity: 1
        }).addTo(map);
        storeMarker.bindPopup('<strong>Lokasi Toko:</strong><br><?= htmlspecialchars(TOKO_NAMA_ASAL); ?>');

        const destMarker = L.marker([startLat, startLng], { draggable: true }).addTo(map);
        destMarker.bindPopup('<strong>Titik Tujuan Pengiriman</strong><br>Geser pin atau klik peta untuk mengubah lokasi.');

        const routeLine = L.polyline(
            [[TOKO_LAT, TOKO_LNG], [startLat, startLng]],
            { color: '#2563eb', weight: 3, dashArray: '7, 7', opacity: 0.75 }
        ).addTo(map);

        async function reverseGeocode(lat, lng) {
            updatePinUI(lat, lng, 'Mengambil detail alamat dari peta...');
            hitungOngkir();

            try {
                const res = await fetch(
                    'https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&zoom=18&lat='
                    + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng),
                    { headers: { 'Accept-Language': 'id' } }
                );
                if (!res.ok) throw new Error('Reverse geocode error');
                const data = await res.json();
                const cityLabel = parseNominatimAddress(data.address, data.display_name);
                const fullAddr = data.display_name || cityLabel;

                updatePinUI(lat, lng, fullAddr);
                if (cityLabel) {
                    kotaInput.value = cityLabel;
                    document.getElementById('summaryKota').textContent = cityLabel;
                }
                if (fullAddr && !alamatDieditManual) {
                    alamatInput.value = fullAddr;
                }
                hitungOngkir();
            } catch (err) {
                updatePinUI(lat, lng, kotaInput.value || 'Titik koordinat dipilih');
            }
        }

        setMapLocation = function (lat, lng, cityLabel, fullAddress, shouldPan) {
            destMarker.setLatLng([lat, lng]);
            routeLine.setLatLngs([[TOKO_LAT, TOKO_LNG], [lat, lng]]);
            if (shouldPan) {
                map.setView([lat, lng], 14, { animate: true });
            }
            updatePinUI(lat, lng, fullAddress || cityLabel);
            if (cityLabel) {
                kotaInput.value = cityLabel;
                document.getElementById('summaryKota').textContent = cityLabel;
            }
            if (fullAddress && !alamatDieditManual) {
                alamatInput.value = fullAddress;
            }
            hitungOngkir();
        };

        map.on('click', function (e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            destMarker.setLatLng([lat, lng]);
            routeLine.setLatLngs([[TOKO_LAT, TOKO_LNG], [lat, lng]]);
            alamatDieditManual = false;
            reverseGeocode(lat, lng);
        });

        destMarker.on('dragend', function () {
            const pos = destMarker.getLatLng();
            routeLine.setLatLngs([[TOKO_LAT, TOKO_LNG], [pos.lat, pos.lng]]);
            alamatDieditManual = false;
            reverseGeocode(pos.lat, pos.lng);
        });

        async function searchLocations(queryText, autoPickFirst) {
            const q = queryText.trim();
            if (q.length < 2) {
                searchResultsBox.style.display = 'none';
                return;
            }

            try {
                const res = await fetch(
                    'https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&countrycodes=id&limit=6&q='
                    + encodeURIComponent(q),
                    { headers: { 'Accept-Language': 'id' } }
                );
                if (!res.ok) throw new Error('Search failed');
                const rows = await res.json();

                if (rows.length > 0) {
                    const mapped = rows.map(function (r) {
                        return {
                            lat: parseFloat(r.lat),
                            lng: parseFloat(r.lon),
                            city: parseNominatimAddress(r.address, r.display_name),
                            label: r.display_name
                        };
                    });

                    if (autoPickFirst) {
                        alamatDieditManual = false;
                        setMapLocation(mapped[0].lat, mapped[0].lng, mapped[0].city, mapped[0].label, true);
                        searchResultsBox.style.display = 'none';
                        return;
                    }

                    renderSearchDropdown(mapped, function (picked) {
                        alamatDieditManual = false;
                        setMapLocation(picked.lat, picked.lng, picked.city, picked.label, true);
                    });
                    return;
                }
            } catch (err) {
                // Lanjut ke fallback preset lokal
            }

            const qLower = q.toLowerCase();
            const fallbackMatches = FALLBACK_CITIES
                .filter(function (c) { return c.name.toLowerCase().includes(qLower); })
                .map(function (c) {
                    return { lat: c.lat, lng: c.lng, city: c.name, label: c.name };
                });

            if (autoPickFirst && fallbackMatches.length > 0) {
                alamatDieditManual = false;
                setMapLocation(fallbackMatches[0].lat, fallbackMatches[0].lng, fallbackMatches[0].city, fallbackMatches[0].label, true);
                searchResultsBox.style.display = 'none';
                return;
            }

            renderSearchDropdown(fallbackMatches, function (picked) {
                alamatDieditManual = false;
                setMapLocation(picked.lat, picked.lng, picked.city, picked.label, true);
            });
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const val = this.value;
            searchTimer = setTimeout(function () {
                searchLocations(val, false);
            }, 400);
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchLocations(this.value, true);
            }
        });

        btnSearchMap.addEventListener('click', function () {
            searchLocations(searchInput.value, true);
        });

        btnMyLocation.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
                return;
            }
            btnMyLocation.disabled = true;
            btnMyLocation.innerHTML = '<i class="bi bi-hourglass-split"></i> Mendeteksi...';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btnMyLocation.disabled = false;
                    btnMyLocation.innerHTML = '<i class="bi bi-crosshair"></i> Gunakan Lokasi Saya';
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    destMarker.setLatLng([lat, lng]);
                    routeLine.setLatLngs([[TOKO_LAT, TOKO_LNG], [lat, lng]]);
                    map.setView([lat, lng], 15, { animate: true });
                    alamatDieditManual = false;
                    reverseGeocode(lat, lng);
                },
                function () {
                    btnMyLocation.disabled = false;
                    btnMyLocation.innerHTML = '<i class="bi bi-crosshair"></i> Gunakan Lokasi Saya';
                    alert('Tidak dapat mengakses lokasi GPS. Pastikan izin lokasi diaktifkan atau pilih titik langsung pada peta.');
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        updatePinUI(startLat, startLng, kotaInput.value);
        hitungOngkir();
    }

    window.initGoogleCheckoutMap = function () {
        if (typeof google === 'undefined' || !google.maps) {
            initLeafletMap();
            return;
        }

        const startPos = {
            lat: parseFloat(latInput.value) || -7.257472,
            lng: parseFloat(lngInput.value) || 112.752090
        };
        const storePos = { lat: TOKO_LAT, lng: TOKO_LNG };

        const map = new google.maps.Map(document.getElementById('shippingMap'), {
            center: startPos,
            zoom: 12,
            streetViewControl: false,
            mapTypeControl: false
        });

        new google.maps.Marker({
            position: storePos,
            map: map,
            title: <?= json_encode(TOKO_NAMA_ASAL); ?>,
            icon: 'https://maps.google.com/mapfiles/ms/icons/blue-dot.png'
        });

        const destMarker = new google.maps.Marker({
            position: startPos,
            map: map,
            draggable: true,
            title: 'Titik Tujuan Pengiriman'
        });

        const routeLine = new google.maps.Polyline({
            path: [storePos, startPos],
            geodesic: true,
            strokeColor: '#2563eb',
            strokeOpacity: 0.8,
            strokeWeight: 3,
            map: map
        });

        const geocoder = new google.maps.Geocoder();

        function extractGoogleCity(components) {
            let city = '';
            let province = '';
            (components || []).forEach(function (c) {
                if (c.types.includes('administrative_area_level_2') || c.types.includes('locality')) {
                    if (!city) city = c.long_name;
                }
                if (c.types.includes('administrative_area_level_1')) {
                    province = c.long_name;
                }
            });
            if (city && province) return city + ', ' + province;
            return city || province || '';
        }

        function updateFromGooglePos(latLng) {
            const lat = latLng.lat();
            const lng = latLng.lng();
            destMarker.setPosition(latLng);
            routeLine.setPath([storePos, { lat: lat, lng: lng }]);
            updatePinUI(lat, lng, 'Mengambil alamat dari Google Maps...');
            hitungOngkir();

            geocoder.geocode({ location: { lat: lat, lng: lng } }, function (results, status) {
                if (status === 'OK' && results[0]) {
                    const cityLabel = extractGoogleCity(results[0].address_components);
                    const fullAddr = results[0].formatted_address;
                    updatePinUI(lat, lng, fullAddr);
                    if (cityLabel) {
                        kotaInput.value = cityLabel;
                        document.getElementById('summaryKota').textContent = cityLabel;
                    }
                    if (fullAddr && !alamatDieditManual) {
                        alamatInput.value = fullAddr;
                    }
                    hitungOngkir();
                }
            });
        }

        map.addListener('click', function (e) {
            alamatDieditManual = false;
            updateFromGooglePos(e.latLng);
        });

        destMarker.addListener('dragend', function (e) {
            alamatDieditManual = false;
            updateFromGooglePos(e.latLng);
        });

        if (google.maps.places) {
            const autocomplete = new google.maps.places.Autocomplete(searchInput, {
                componentRestrictions: { country: 'id' }
            });
            autocomplete.addListener('place_changed', function () {
                const place = autocomplete.getPlace();
                if (!place.geometry || !place.geometry.location) return;
                alamatDieditManual = false;
                map.setCenter(place.geometry.location);
                map.setZoom(15);
                updateFromGooglePos(place.geometry.location);
            });
        }

        btnSearchMap.addEventListener('click', function () {
            const q = searchInput.value.trim();
            if (!q) return;
            geocoder.geocode({ address: q, region: 'ID' }, function (results, status) {
                if (status === 'OK' && results[0]) {
                    alamatDieditManual = false;
                    map.setCenter(results[0].geometry.location);
                    map.setZoom(15);
                    updateFromGooglePos(results[0].geometry.location);
                }
            });
        });

        btnMyLocation.addEventListener('click', function () {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(function (pos) {
                alamatDieditManual = false;
                const latLng = new google.maps.LatLng(pos.coords.latitude, pos.coords.longitude);
                map.setCenter(latLng);
                map.setZoom(15);
                updateFromGooglePos(latLng);
            });
        });

        updatePinUI(startPos.lat, startPos.lng, kotaInput.value);
        hitungOngkir();
    };

    if (!HAS_GMAPS_KEY) {
        initLeafletMap();
    }
</script>

<?php if ($has_gmaps_key): ?>
    <script async defer
        src="https://maps.googleapis.com/maps/api/js?key=<?= urlencode(GOOGLE_MAPS_API_KEY); ?>&libraries=places&callback=initGoogleCheckoutMap">
    </script>
<?php endif; ?>

<!-- PEMBAYARAN MIDTRANS -->
<?php if ($checkout_result): ?>
    <?php if ($checkout_result['status']): ?>
        <?php if (!empty($checkout_result['snap_token'])): ?>
            <script>
                maskRibbon.style.display = 'block';
                snap.pay(
                    <?= json_encode(
                        $checkout_result['snap_token'],
                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                    ); ?>,
                    {
                        onSuccess: function () {
                            maskRibbon.style.display = 'none';
                            window.location.href = "pesanan.php";
                        },
                        onPending: function () {
                            maskRibbon.style.display = 'none';
                            window.location.href = "pesanan.php";
                        },
                        onError: function () {
                            maskRibbon.style.display = 'none';
                            alert("Pembayaran Gagal!");
                            window.location.href = "pesanan.php";
                        },
                        onClose: function () {
                            maskRibbon.style.display = 'none';
                            window.location.href = "pesanan.php";
                        }
                    }
                );
            </script>
        <?php else: ?>
            <script>
                alert("Token pembayaran tidak tersedia. Periksa pesanan Anda.");
                window.location.href = "pesanan.php";
            </script>
        <?php endif; ?>
    <?php else: ?>
        <script>
            alert(
                <?= json_encode(
                    'Gagal Checkout: ' . $checkout_result['message'],
                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                ); ?>
            );
        </script>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../components/footer.php'; ?>

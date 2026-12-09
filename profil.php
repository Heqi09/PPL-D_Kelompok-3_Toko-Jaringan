<?php
require_once __DIR__ . '/session.php';
check_auth();
require_once __DIR__ . '/conn.php';

$id = (int) $_SESSION['user']['id'];
$pesan = '';
$folder = __DIR__ . '/assets/img/profil/';

if (empty($_SESSION['csrf_profil'])) {
    $_SESSION['csrf_profil'] = bin2hex(random_bytes(32));
}

// ==========================================
// PROSES SIMPAN ALAMAT DAN UPLOAD FOTO
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(
        $_SESSION['csrf_profil'],
        $token
    )) {
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';

    // ======================================
    // SIMPAN ALAMAT PENGIRIMAN
    // ======================================

    if ($aksi === 'simpan_alamat') {

        $no_hp = trim($_POST['no_hp'] ?? '');
        $kota = trim($_POST['kota'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        $latitude = filter_var(
            $_POST['latitude'] ?? '',
            FILTER_VALIDATE_FLOAT
        );

        $longitude = filter_var(
            $_POST['longitude'] ?? '',
            FILTER_VALIDATE_FLOAT
        );

        if (
            $no_hp === '' ||
            $kota === '' ||
            $alamat === '' ||
            strlen($no_hp) > 20 ||
            strlen($kota) > 150 ||
            strlen($alamat) > 2000 ||
            $latitude === false ||
            $longitude === false ||
            $latitude < -90 ||
            $latitude > 90 ||
            $longitude < -180 ||
            $longitude > 180
        ) {

            $pesan = 'Lengkapi alamat dan pilih titik lokasi pada peta.';

        } else {

            try {

                $stmt = $conn->prepare(
                    "UPDATE users SET
                        no_hp = ?,
                        kota = ?,
                        alamat = ?,
                        latitude = ?,
                        longitude = ?
                    WHERE id = ?"
                );

                $stmt->bind_param(
                    "sssddi",
                    $no_hp,
                    $kota,
                    $alamat,
                    $latitude,
                    $longitude,
                    $id
                );

                $berhasil = $stmt->execute();
                $stmt->close();

                if ($berhasil) {

                    $_SESSION['user']['no_hp'] = $no_hp;
                    $_SESSION['user']['kota'] = $kota;
                    $_SESSION['user']['alamat'] = $alamat;
                    $_SESSION['user']['latitude'] = $latitude;
                    $_SESSION['user']['longitude'] = $longitude;

                    header("Location: profil.php?alamat_sukses=1");
                    exit;
                }

                $pesan = 'Alamat gagal disimpan.';

            } catch (mysqli_sql_exception $e) {

                $pesan = 'Alamat gagal disimpan ke database.';

            }
        }
    }

    // ======================================
    // UPLOAD FOTO PROFIL
    // ======================================

    elseif ($aksi === 'upload_foto') {

        $foto = $_FILES['foto_profil'] ?? null;

        $format = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!$foto || $foto['error'] !== UPLOAD_ERR_OK) {

            $pesan = 'Silakan pilih foto yang valid.';

        } elseif ($foto['size'] > 2 * 1024 * 1024) {

            $pesan = 'Ukuran foto maksimal 2 MB.';

        } else {

            $info = @getimagesize($foto['tmp_name']);
            $mime = $info['mime'] ?? '';

            if (!isset($format[$mime])) {

                $pesan = 'Format foto harus JPG, PNG, atau WEBP.';

            } else {

                $nama_foto = $id . '_' .
                    bin2hex(random_bytes(16)) . '.' .
                    $format[$mime];

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                if (move_uploaded_file(
                    $foto['tmp_name'],
                    $folder . $nama_foto
                )) {

                    try {

                        $stmt = $conn->prepare(
                            "UPDATE users
                             SET foto_profil = ?
                             WHERE id = ?"
                        );

                        $stmt->bind_param(
                            "si",
                            $nama_foto,
                            $id
                        );

                        $berhasil = $stmt->execute();
                        $stmt->close();

                        if ($berhasil) {

                            $_SESSION['user']['foto_profil'] =
                                $nama_foto;

                            header("Location: profil.php?success=1");
                            exit;
                        }

                    } catch (mysqli_sql_exception $e) {
                        $berhasil = false;
                    }

                    @unlink($folder . $nama_foto);

                    $pesan = 'Gagal menyimpan foto ke database.';

                } else {

                    $pesan = 'Foto gagal diunggah.';

                }
            }
        }
    }
}

// ==========================================
// MENGAMBIL DATA PENGGUNA
// ==========================================

$stmt = $conn->prepare(
    "SELECT * FROM users WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$user) {
    exit('Akun tidak ditemukan.');
}

// Memperbarui foto profil pada session
$_SESSION['user']['foto_profil'] =
    $user['foto_profil'] ?? null;

include __DIR__ . '/components/header.php';
?>

<!-- LEAFLET CSS -->

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

<style>

    .profile-card {
        max-width: 1000px;
        margin: 40px auto;
        padding: 30px;
        background: white;
        border-radius: 20px;
        box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    }

    .profile-avatar {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #2563eb;
    }

    .default-avatar {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        background: #e0e7ff;
        color: #2563eb;
        font-size: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: auto;
    }

    .profile-info {
        background: #f1f5f9;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 15px;
    }

    .btn-upload {
        background: #2563eb;
        color: white;
        padding: 12px 20px;
        border: none;
        border-radius: 10px;
        width: 100%;
    }

    .btn-upload:hover {
        background: #1d4ed8;
    }

    .alamat-title {
        font-weight: bold;
        color: #1e293b;
        margin-bottom: 20px;
    }

    .alamat-label {
        display: block;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .form-control {
        padding: 12px;
        border-radius: 8px;
    }

    #mapProfil {
        width: 100%;
        height: 320px;
        border-radius: 12px;
        border: 1px solid #ddd;
        z-index: 1;
    }

    .status-lokasi {
        background: #eff6ff;
        color: #2563eb;
        padding: 12px;
        border-radius: 8px;
        margin-top: 10px;
        font-size: 13px;
    }

    .btn-alamat {
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 10px;
        padding: 12px;
        width: 100%;
        font-weight: 600;
    }

    .btn-alamat:hover {
        background: #1d4ed8;
    }

    @media (max-width: 768px) {

        .profile-card {
            margin: 20px auto;
            padding: 20px;
        }

        #mapProfil {
            height: 260px;
        }

    }

</style>

<div class="container">

    <div class="profile-card">

        <h3 class="fw-bold">Profil Saya</h3>

        <p class="text-muted">
            Kelola informasi, foto profil,
            dan alamat pengiriman Anda.
        </p>

        <hr>

        <!-- NOTIFIKASI -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i>
                Foto profil berhasil diperbarui!
            </div>

        <?php endif; ?>

        <?php if (isset($_GET['alamat_sukses'])): ?>

            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i>
                Alamat pengiriman berhasil disimpan!
            </div>

        <?php endif; ?>

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($pesan); ?>
            </div>

        <?php endif; ?>

        <div class="row g-4">

            <!-- =========================== -->
            <!-- BAGIAN FOTO PROFIL         -->
            <!-- =========================== -->

            <div class="col-md-5 text-center">

                <?php if (
                    !empty($user['foto_profil']) &&
                    is_file(
                        $folder .
                        basename($user['foto_profil'])
                    )
                ): ?>

                    <img
                        id="preview"
                        src="<?= $base_url; ?>assets/img/profil/<?= rawurlencode(basename($user['foto_profil'])); ?>"
                        class="profile-avatar"
                        alt="Foto profil"
                    >

                <?php else: ?>

                    <div
                        class="default-avatar"
                        id="defaultAvatar"
                    >

                        <i class="bi bi-person-fill"></i>

                    </div>

                    <img
                        id="preview"
                        class="profile-avatar"
                        style="display:none;"
                        alt="Pratinjau foto"
                    >

                <?php endif; ?>

                <h5 class="mt-3 fw-bold">

                    <?= htmlspecialchars($user['nama']); ?>

                </h5>

                <p class="text-muted">

                    @<?= htmlspecialchars($user['username']); ?>

                </p>

                <!-- FORM UPLOAD FOTO -->

                <form
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="aksi"
                        value="upload_foto"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_profil']); ?>"
                    >

                    <input
                        type="file"
                        name="foto_profil"
                        id="foto_profil"
                        class="form-control mb-3"
                        accept="image/jpeg,image/png,image/webp"
                        onchange="previewFoto(event)"
                        required
                    >

                    <button
                        type="submit"
                        class="btn-upload"
                    >

                        <i class="bi bi-camera-fill"></i>

                        Simpan Foto

                    </button>

                    <small class="text-muted d-block mt-2">

                        JPG, PNG, WEBP. Maksimal 2 MB.

                    </small>

                </form>

            </div>

            <!-- =========================== -->
            <!-- BAGIAN INFORMASI AKUN      -->
            <!-- =========================== -->

            <div class="col-md-7">

                <label class="fw-bold">
                    Nama Lengkap
                </label>

                <div class="profile-info">

                    <?= htmlspecialchars($user['nama']); ?>

                </div>

                <label class="fw-bold">
                    Username
                </label>

                <div class="profile-info">

                    <?= htmlspecialchars($user['username']); ?>

                </div>

                <label class="fw-bold">
                    Jenis Akun
                </label>

                <div class="profile-info">

                    <?= htmlspecialchars(ucfirst($user['role'])); ?>

                </div>

                <!-- ======================= -->
                <!-- ALAMAT PENGIRIMAN       -->
                <!-- ======================= -->

                <hr class="my-4">

                <h5 class="alamat-title">

                    <i class="bi bi-geo-alt-fill text-primary"></i>

                    Alamat Pengiriman

                </h5>

                <form method="POST" id="formAlamat">

                    <input
                        type="hidden"
                        name="aksi"
                        value="simpan_alamat"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_profil']); ?>"
                    >

                    <!-- NOMOR HP -->

                    <label class="alamat-label">
                        Nomor HP
                    </label>

                    <input
                        type="tel"
                        name="no_hp"
                        class="form-control mb-3"
                        placeholder="Contoh: 081234567890"
                        maxlength="20"
                        value="<?= htmlspecialchars($user['no_hp'] ?? ''); ?>"
                        required
                    >

                    <!-- KABUPATEN ATAU KOTA -->

                    <label class="alamat-label">
                        Kabupaten / Kota
                    </label>

                    <div class="input-group mb-3">

                        <input
                            type="text"
                            name="kota"
                            id="kota"
                            class="form-control"
                            placeholder="Contoh: Kabupaten Sumenep"
                            maxlength="150"
                            value="<?= htmlspecialchars($user['kota'] ?? ''); ?>"
                            required
                        >

                        <button
                            type="button"
                            id="btnCariKota"
                            class="btn btn-outline-primary"
                            onclick="cariKota()"
                        >

                            <i class="bi bi-search"></i>

                            Cari

                        </button>

                    </div>

                    <!-- ALAMAT LENGKAP -->

                    <label class="alamat-label">
                        Alamat Lengkap
                    </label>

                    <textarea
                        name="alamat"
                        class="form-control mb-3"
                        rows="4"
                        maxlength="2000"
                        placeholder="Nama jalan, desa, kecamatan, nomor rumah, dan patokan"
                        required
                    ><?= htmlspecialchars($user['alamat'] ?? ''); ?></textarea>

                    <!-- PETA LOKASI -->

                    <label class="alamat-label">

                        <i class="bi bi-map"></i>

                        Tentukan Titik Lokasi

                    </label>

                    <div id="mapProfil"></div>

                    <div
                        class="status-lokasi"
                        id="statusLokasi"
                    >

                        Cari kabupaten atau kota,
                        kemudian klik titik lokasi rumah pada peta.

                    </div>

                    <!-- KOORDINAT LOKASI -->

                    <input
                        type="hidden"
                        name="latitude"
                        id="latitude"
                        value="<?= htmlspecialchars($user['latitude'] ?? ''); ?>"
                    >

                    <input
                        type="hidden"
                        name="longitude"
                        id="longitude"
                        value="<?= htmlspecialchars($user['longitude'] ?? ''); ?>"
                    >

                    <button
                        type="submit"
                        class="btn-alamat mt-3"
                    >

                        <i class="bi bi-floppy"></i>

                        Simpan Alamat

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- LEAFLET JAVASCRIPT -->

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// ==========================================
// PREVIEW FOTO PROFIL
// ==========================================

function previewFoto(event) {

    const file = event.target.files[0];

    if (!file) return;

    const format = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!format.includes(file.type)) {

        alert('Format foto harus JPG, PNG, atau WEBP!');

        event.target.value = '';

        return;
    }

    if (file.size > 2 * 1024 * 1024) {

        alert('Ukuran foto maksimal 2 MB!');

        event.target.value = '';

        return;
    }

    const reader = new FileReader();

    reader.onload = function(e) {

        const preview =
            document.getElementById('preview');

        const defaultAvatar =
            document.getElementById('defaultAvatar');

        preview.src = e.target.result;

        preview.style.display = 'inline-block';

        if (defaultAvatar) {

            defaultAvatar.style.display = 'none';

        }

    };

    reader.readAsDataURL(file);

}

// ==========================================
// INISIALISASI PETA
// ==========================================

const latInput =
    document.getElementById('latitude');

const lngInput =
    document.getElementById('longitude');

const kotaInput =
    document.getElementById('kota');

const statusLokasi =
    document.getElementById('statusLokasi');

const btnCariKota =
    document.getElementById('btnCariKota');

const punyaLokasi =
    latInput.value !== '' &&
    lngInput.value !== '' &&
    Number.isFinite(Number(latInput.value)) &&
    Number.isFinite(Number(lngInput.value));

// Jika sudah menyimpan alamat,
// gunakan koordinat dari database.

// Jika belum, lokasi awal Surabaya.

const latAwal = punyaLokasi
    ? Number(latInput.value)
    : -7.2575;

const lngAwal = punyaLokasi
    ? Number(lngInput.value)
    : 112.7521;

const mapProfil = L.map('mapProfil').setView(

    [latAwal, lngAwal],

    punyaLokasi ? 16 : 10

);

L.tileLayer(

    'https://tile.openstreetmap.org/{z}/{x}/{y}.png',

    {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }

).addTo(mapProfil);

let markerProfil = null;

// ==========================================
// MENENTUKAN TITIK LOKASI
// ==========================================

function pilihLokasi(lat, lng) {

    if (markerProfil) {

        markerProfil.setLatLng([lat, lng]);

    } else {

        markerProfil = L.marker(

            [lat, lng],

            {
                draggable: true
            }

        ).addTo(mapProfil);

        markerProfil.on('dragend', function() {

            const posisi =
                markerProfil.getLatLng();

            pilihLokasi(
                posisi.lat,
                posisi.lng
            );

        });

    }

    latInput.value = lat.toFixed(8);

    lngInput.value = lng.toFixed(8);

    markerProfil.bindPopup(

        'Titik lokasi pengiriman Anda'

    );

    statusLokasi.textContent =

        'Lokasi berhasil dipilih. Klik Simpan Alamat untuk menyimpan perubahan.';

}

// ==========================================
// MENAMPILKAN ALAMAT YANG SUDAH TERSIMPAN
// ==========================================

if (punyaLokasi) {

    pilihLokasi(latAwal, lngAwal);

    statusLokasi.textContent =

        'Lokasi pengiriman yang tersimpan. Geser marker jika ingin mengubahnya.';

}

// ==========================================
// PILIH LOKASI DENGAN KLIK PETA
// ==========================================

mapProfil.on('click', function(e) {

    pilihLokasi(

        e.latlng.lat,

        e.latlng.lng

    );

});

// ==========================================
// RESET LOKASI JIKA KOTA DIUBAH
// ==========================================

kotaInput.addEventListener('input', function() {

    latInput.value = '';

    lngInput.value = '';

    if (markerProfil) {

        mapProfil.removeLayer(markerProfil);

        markerProfil = null;

    }

    statusLokasi.textContent =

        'Cari kota dan pilih kembali titik lokasi rumah.';

});

// ==========================================
// PENCARIAN KABUPATEN / KOTA
// ==========================================

async function cariKota() {

    const kota = kotaInput.value.trim();

    if (!kota) {

        alert('Masukkan nama kabupaten atau kota.');

        return;
    }

    btnCariKota.disabled = true;

    statusLokasi.textContent =

        'Sedang mencari lokasi...';

    try {

        const response = await fetch(

            'https://nominatim.openstreetmap.org/search' +

            '?format=json&countrycodes=id&limit=1&q=' +

            encodeURIComponent(kota)

        );

        if (!response.ok) {

            throw new Error('Pencarian gagal');

        }

        const data = await response.json();

        if (kotaInput.value.trim() !== kota) {
            return;
        }

        if (data.length === 0) {

            statusLokasi.textContent =

                'Lokasi tidak ditemukan. Coba gunakan nama kota yang lebih lengkap.';

            return;

        }

        const lat = Number(data[0].lat);

        const lng = Number(data[0].lon);

        latInput.value = '';
        lngInput.value = '';

        if (markerProfil) {

            mapProfil.removeLayer(markerProfil);

            markerProfil = null;

        }

        mapProfil.setView(

            [lat, lng],

            13

        );

        statusLokasi.textContent =

            'Kota ditemukan. Silakan klik titik lokasi rumah pada peta.';

    } catch (error) {

        statusLokasi.textContent =

            'Pencarian gagal. Periksa koneksi internet atau pilih lokasi secara manual.';

    } finally {

        setTimeout(function() {

            btnCariKota.disabled = false;

        }, 1000);

    }

}

// ==========================================
// VALIDASI SEBELUM MENYIMPAN ALAMAT
// ==========================================

document.getElementById('formAlamat')
    .addEventListener('submit', function(e) {

        if (

            latInput.value === '' ||

            lngInput.value === ''

        ) {

            e.preventDefault();

            alert(

                'Silakan pilih titik lokasi rumah pada peta terlebih dahulu!'

            );

        }

    });

</script>

<?php
include __DIR__ . '/components/footer.php';
?>
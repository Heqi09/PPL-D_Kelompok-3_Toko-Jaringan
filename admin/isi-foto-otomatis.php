
<?php
require_once __DIR__ . '/../function.php';
check_auth('admin');

$folder = __DIR__ . '/../assets/img/';
$produk = query("SELECT id, nama, gambar FROM produk");

$_SESSION['csrf_foto'] ??= bin2hex(random_bytes(32));

$berhasil = 0;
$dilewati = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_foto'],
        $_POST['csrf'] ?? ''
    )) {
        exit('Permintaan tidak valid.');
    }

    $stmt = $conn->prepare(
        "UPDATE produk SET gambar = ? WHERE id = ?"
    );

    foreach ($produk as $p) {

        $id = (int) $p['id'];
        $gambarLama = basename($p['gambar'] ?? '');

        // Jangan mengganti foto yang sudah tersedia
        if (
            $gambarLama !== '' &&
            $gambarLama !== 'default.jpg' &&
            is_file($folder . $gambarLama)
        ) {
            $dilewati++;
            continue;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {

            $namaFile = 'produk-' . $id . '.' . $ext;
            $lokasi = $folder . $namaFile;

            if (!is_file($lokasi)) {
                continue;
            }

            $info = @getimagesize($lokasi);

            if (!$info || !in_array(
                $info[2],
                [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP],
                true
            )) {
                continue;
            }

            $stmt->bind_param("si", $namaFile, $id);

            if ($stmt->execute()) {
                $berhasil++;
            }

            break;
        }
    }

    $stmt->close();
}

include __DIR__ . '/../components/header.php';
?>

<div class="card border-0 shadow-sm p-4 mt-4">

    <h3>Isi Foto Produk Otomatis</h3>

    <p class="text-muted">
        Hubungkan foto produk berdasarkan ID
        tanpa mengedit produk satu per satu.
    </p>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>

        <div class="alert alert-info">
            Berhasil dihubungkan: <?= $berhasil; ?> produk.
            <br>
            Foto lama dipertahankan: <?= $dilewati; ?> produk.
        </div>

    <?php endif; ?>

    <form method="post">

        <input type="hidden" name="csrf"
            value="<?= htmlspecialchars($_SESSION['csrf_foto']); ?>">

        <button type="submit" class="btn btn-primary">
            Proses Semua Foto
        </button>

        <a href="produk-list.php" class="btn btn-secondary">
            Kembali
        </a>

    </form>

</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

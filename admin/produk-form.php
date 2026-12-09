
<?php
require_once __DIR__ . '/../function.php';
check_auth('admin');

$id = $_GET['id'] ?? null;

$produk = [
    'nama' => '',
    'kategori' => 'Router',
    'harga' => '',
    'stok' => '',
    'brand' => '',
    'deskripsi' => '',
    'gambar' => 'default.jpg'
];

$is_edit = false;

if ($id) {
    $data = query(
        "SELECT * FROM produk WHERE id = " . intval($id)
    );

    if (!empty($data)) {
        $produk = $data[0];
        $is_edit = true;
    }
}

// PROSES PENYIMPANAN PRODUK ASLI

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = mysqli_real_escape_string(
        $conn, $_POST['nama']
    );

    $kategori = mysqli_real_escape_string(
        $conn, $_POST['kategori']
    );

    $harga = intval($_POST['harga']);

    $stok = intval($_POST['stok']);

    $brand = mysqli_real_escape_string(
        $conn, $_POST['brand']
    );

    $deskripsi = mysqli_real_escape_string(
        $conn, $_POST['deskripsi']
    );

    $gambarLama = $_POST['gambarLama'] ?? 'default.jpg';

    // CEK APAKAH ADMIN MENGUNGGAH GAMBAR BARU

    if ($_FILES['gambar']['error'] === 4) {

        $gambar = $gambarLama;

    } else {

        $gambar = upload_gambar();

    }

    if ($gambar !== false) {

        if ($is_edit) {

            $sql = "UPDATE produk SET
                    nama='$nama',
                    kategori='$kategori',
                    harga=$harga,
                    stok=$stok,
                    brand='$brand',
                    deskripsi='$deskripsi',
                    gambar='$gambar'
                    WHERE id = " . intval($id);

            mysqli_query($conn, $sql);

        } else {

            $sql = "INSERT INTO produk
                    (nama, kategori, harga, stok, brand, deskripsi, gambar)
                    VALUES
                    ('$nama', '$kategori', $harga, $stok, '$brand', '$deskripsi', '$gambar')";

            mysqli_query($conn, $sql);

        }

        header("Location: produk-list.php");
        exit();

    }

}

// CEK KETERSEDIAAN FOTO PRODUK

$gambar_tersedia = !empty($produk['gambar'])
    && file_exists(
        __DIR__ . '/../assets/img/' . $produk['gambar']
    );

$gambar_url = $gambar_tersedia
    ? $base_url . 'assets/img/' . rawurlencode($produk['gambar'])
    : '';

// HEADER DIPANGGIL SETELAH PROSES PHP

include __DIR__ . '/../components/header.php';
?>

<style>

    body {
        background: #f1f5f9;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a;
    }

    /* NAVIGASI */

    .form-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 13px;
        color: #64748b;
        margin: 25px 0;
    }

    .form-breadcrumb a {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
    }

    .form-breadcrumb a:hover {
        text-decoration: underline;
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

    /* KOTAK FORM */

    .product-form-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 28px;
        box-shadow: 0 5px 20px rgba(15,23,42,.04);
        height: 100%;
    }

    .card-heading {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 30px;
    }

    .heading-icon {
        width: 48px;
        height: 48px;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }

    .card-heading h5 {
        font-size: 19px;
        font-weight: 800;
        margin-bottom: 5px;
    }

    .card-heading p {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 0;
    }

    /* INPUT FORM */

    .product-form-card .form-label {
        font-size: 14px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 9px;
    }

    .required-label {
        color: #dc2626;
    }

    .product-form-card .form-control,
    .product-form-card .form-select {
        min-height: 49px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background-color: #f8fafc;
        padding: 12px 15px;
        font-size: 14px;
        transition: .2s;
    }

    .product-form-card .form-select {
        padding-right: 36px;
    }

    .product-form-card .form-control:focus,
    .product-form-card .form-select:focus {
        background-color: white;
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37,99,235,.1);
    }

    .product-form-card input::placeholder,
    .product-form-card textarea::placeholder {
        color: #94a3b8;
        font-size: 13px;
    }

    .product-form-card textarea {
        min-height: 150px;
        resize: vertical;
        line-height: 1.7;
    }

    .field-description {
        font-size: 11px;
        color: #64748b;
        margin-top: 7px;
    }

    /* INPUT HARGA */

    .price-input {
        display: flex;
        align-items: stretch;
    }

    .price-prefix {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #cbd5e1;
        border-right: none;
        border-radius: 10px 0 0 10px;
        padding: 0 17px;
        font-size: 14px;
        font-weight: 700;
    }

    .price-input .form-control {
        border-radius: 0 10px 10px 0;
        min-width: 0;
    }

    /* PREVIEW FOTO */

    .image-preview {
        width: 100%;
        height: 290px;
        background: #f8fafc;
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        margin-bottom: 20px;
        transition: .2s;
    }

    .image-preview:hover {
        border-color: #93c5fd;
    }

    .image-preview img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .image-placeholder {
        text-align: center;
        color: #94a3b8;
    }

    .image-placeholder i {
        display: block;
        font-size: 65px;
        margin-bottom: 15px;
    }

    .image-placeholder h6 {
        color: #475569;
        font-size: 15px;
        font-weight: 600;
    }

    .image-placeholder p {
        color: #94a3b8;
        font-size: 12px;
        margin-bottom: 0;
    }

    /* TOMBOL UPLOAD */

    .upload-button {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        width: 100%;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #2563eb;
        border-radius: 10px;
        padding: 13px 15px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }

    .upload-button:hover {
        background: #dbeafe;
        border-color: #93c5fd;
    }

    #gambar:focus-visible + .upload-button {
        outline: 3px solid #93c5fd;
        outline-offset: 3px;
    }

    .file-name {
        color: #475569;
        font-size: 12px;
        text-align: center;
        margin-top: 12px;
        overflow-wrap: anywhere;
    }

    .upload-info {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px;
        margin-top: 20px;
        font-size: 12px;
        color: #64748b;
        line-height: 1.8;
    }

    .upload-info strong {
        display: block;
        color: #334155;
        margin-bottom: 6px;
    }

    .upload-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
        padding: 12px;
        border-radius: 8px;
        font-size: 12px;
        margin-top: 15px;
        display: none;
    }

    /* TOMBOL RESET FOTO */

    .reset-image {
        width: 100%;
        border: none;
        background: transparent;
        color: #dc2626;
        font-weight: 600;
        font-size: 12px;
        padding: 10px;
        margin-top: 10px;
        cursor: pointer;
        display: none;
    }

    .reset-image:hover {
        text-decoration: underline;
    }

    /* TOMBOL AKSI */

    .form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        margin: 25px 0 40px;
    }

    .btn-save,
    .btn-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 48px;
        padding: 12px 24px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }

    .btn-save {
        background: linear-gradient(
            135deg,
            #2563eb,
            #1d4ed8
        );
        color: white;
        border: none;
        box-shadow: 0 7px 18px rgba(37,99,235,.2);
    }

    .btn-save:hover {
        background: #1e40af;
        transform: translateY(-2px);
    }

    .btn-cancel {
        background: white;
        border: 1px solid #cbd5e1;
        color: #475569;
    }

    .btn-cancel:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    /* RESPONSIF */

    @media (max-width: 768px) {

        .page-heading h1 {
            font-size: 27px;
        }

        .product-form-card {
            padding: 20px;
        }

        .image-preview {
            height: 240px;
        }

        .form-actions {
            flex-direction: column-reverse;
        }

        .btn-save,
        .btn-cancel {
            width: 100%;
        }

    }

</style>

<!-- NAVIGASI HALAMAN -->

<div class="form-breadcrumb">

    <a href="index.php">Dashboard</a>

    <span>/</span>

    <a href="produk-list.php">Kelola Produk</a>

    <span>/</span>

    <span>
        <?= $is_edit ? 'Edit Produk' : 'Tambah Produk'; ?>
    </span>

</div>

<!-- JUDUL HALAMAN -->

<div class="page-heading">

    <h1>

        <?= $is_edit
            ? 'Edit Produk'
            : 'Tambah Produk Baru'; ?>

    </h1>

    <p>

        <?= $is_edit
            ? 'Perbarui informasi produk dalam katalog toko Anda.'
            : 'Tambahkan produk baru ke katalog Toko Jaringan UMKM.'; ?>

    </p>

</div>

<!-- FORM PRODUK -->

<form method="post"
      enctype="multipart/form-data"
      id="productForm">

    <input
        type="hidden"
        name="gambarLama"
        value="<?= htmlspecialchars($produk['gambar']); ?>"
    >

    <div class="row g-4">

        <!-- INFORMASI PRODUK -->

        <div class="col-lg-7">

            <div class="product-form-card">

                <div class="card-heading">

                    <div class="heading-icon">

                        <i class="bi bi-box-seam"></i>

                    </div>

                    <div>

                        <h5>Informasi Produk</h5>

                        <p>
                            Lengkapi data produk dengan benar.
                        </p>

                    </div>

                </div>

                <!-- NAMA PRODUK -->

                <div class="mb-4">

                    <label
                        for="nama"
                        class="form-label"
                    >

                        Nama Produk

                        <span class="required-label">*</span>

                    </label>

                    <input
                        type="text"
                        name="nama"
                        id="nama"
                        class="form-control"
                        value="<?= htmlspecialchars($produk['nama']); ?>"
                        placeholder="Contoh: Wireless Router TP-Link"
                        required
                    >

                </div>

                <div class="row">

                    <!-- KATEGORI -->

                    <div class="col-md-6 mb-4">

                        <label
                            for="kategori"
                            class="form-label"
                        >

                            Kategori Produk

                        </label>

                        <select
                            name="kategori"
                            id="kategori"
                            class="form-select"
                        >

                            <?php

                            $kategori_list = [
                                'Router',
                                'Kabel UTP',
                                'Switch',
                                'Access Point',
                                'Aksesori'
                            ];

                            foreach ($kategori_list as $kat):

                            ?>

                                <option
                                    value="<?= htmlspecialchars($kat); ?>"
                                    <?= $produk['kategori'] === $kat
                                        ? 'selected' : ''; ?>
                                >

                                    <?= htmlspecialchars($kat); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- BRAND -->

                    <div class="col-md-6 mb-4">

                        <label
                            for="brand"
                            class="form-label"
                        >

                            Brand

                            <span class="required-label">*</span>

                        </label>

                        <input
                            type="text"
                            name="brand"
                            id="brand"
                            class="form-control"
                            value="<?= htmlspecialchars($produk['brand']); ?>"
                            placeholder="Contoh: TP-Link"
                            required
                        >

                    </div>

                </div>

                <div class="row">

                    <!-- HARGA -->

                    <div class="col-md-6 mb-4">

                        <label
                            for="harga"
                            class="form-label"
                        >

                            Harga Produk

                            <span class="required-label">*</span>

                        </label>

                        <div class="price-input">

                            <span class="price-prefix">
                                Rp
                            </span>

                            <input
                                type="number"
                                name="harga"
                                id="harga"
                                class="form-control"
                                value="<?= htmlspecialchars((string) $produk['harga']); ?>"
                                placeholder="350000"
                                required
                            >

                        </div>

                        <div class="field-description">
                            Masukkan harga dalam rupiah.
                        </div>

                    </div>

                    <!-- STOK -->

                    <div class="col-md-6 mb-4">

                        <label
                            for="stok"
                            class="form-label"
                        >

                            Jumlah Stok

                            <span class="required-label">*</span>

                        </label>

                        <input
                            type="number"
                            name="stok"
                            id="stok"
                            class="form-control"
                            value="<?= htmlspecialchars((string) $produk['stok']); ?>"
                            placeholder="Contoh: 15"
                            required
                        >

                        <div class="field-description">
                            Jumlah persediaan dalam unit.
                        </div>

                    </div>

                </div>

                <!-- DESKRIPSI -->

                <div class="mb-2">

                    <label
                        for="deskripsi"
                        class="form-label"
                    >

                        Deskripsi Produk

                    </label>

                    <textarea
                        name="deskripsi"
                        id="deskripsi"
                        class="form-control"
                        rows="5"
                        placeholder="Tuliskan spesifikasi, keunggulan, dan informasi mengenai produk..."
                    ><?= htmlspecialchars($produk['deskripsi']); ?></textarea>

                </div>

            </div>

        </div>

        <!-- FOTO PRODUK -->

        <div class="col-lg-5">

            <div class="product-form-card">

                <div class="card-heading">

                    <div class="heading-icon">

                        <i class="bi bi-image"></i>

                    </div>

                    <div>

                        <h5>Foto Produk</h5>

                        <p>
                            Unggah gambar produk yang jelas.
                        </p>

                    </div>

                </div>

                <!-- PREVIEW GAMBAR -->

                <div class="image-preview">

                    <img
                        id="previewImage"
                        <?php if ($gambar_tersedia): ?>
                            src="<?= htmlspecialchars($gambar_url); ?>"
                        <?php endif; ?>
                        alt="Preview foto produk"
                        style="display:<?= $gambar_tersedia ? 'block' : 'none'; ?>;"
                    >

                    <div
                        id="imagePlaceholder"
                        class="image-placeholder"
                        style="display:<?= $gambar_tersedia ? 'none' : 'block'; ?>;"
                    >

                        <i class="bi bi-image"></i>

                        <h6>Belum ada foto produk</h6>

                        <p>
                            Pilih gambar untuk melihat preview.
                        </p>

                    </div>

                </div>

                <!-- INPUT FILE -->

                <input
                    type="file"
                    name="gambar"
                    id="gambar"
                    class="visually-hidden"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <label
                    for="gambar"
                    class="upload-button"
                >

                    <i class="bi bi-cloud-arrow-up"></i>

                    <?= $gambar_tersedia
                        ? 'Ganti Foto Produk'
                        : 'Pilih Foto Produk'; ?>

                </label>

                <div class="file-name" id="fileName">

                    <?= $gambar_tersedia
                        ? htmlspecialchars($produk['gambar'])
                        : 'Belum ada file yang dipilih'; ?>

                </div>

                <button
                    type="button"
                    id="resetImage"
                    class="reset-image"
                >

                    <i class="bi bi-x-circle"></i>

                    Batalkan pilihan foto baru

                </button>

                <div
                    class="upload-error"
                    id="uploadError"
                    role="alert"
                ></div>

                <!-- INFORMASI UPLOAD -->

                <div class="upload-info">

                    <strong>

                        <i class="bi bi-info-circle"></i>

                        Ketentuan Foto Produk

                    </strong>

                    Format: JPG, JPEG, PNG, dan WEBP.

                    <br>

                    Ukuran maksimal: 2 MB.

                    <br>

                    Gunakan gambar produk yang jelas.

                    <?php if ($is_edit): ?>

                        <br><br>

                        Biarkan kosong apabila tidak ingin
                        mengganti foto produk sebelumnya.

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

    <!-- TOMBOL SIMPAN DAN BATAL -->

    <div class="form-actions">

        <a
            href="produk-list.php"
            class="btn-cancel"
        >

            <i class="bi bi-arrow-left"></i>

            Batal

        </a>

        <button
            type="submit"
            class="btn-save"
        >

            <i class="bi bi-check-lg"></i>

            <?= $is_edit
                ? 'Simpan Perubahan'
                : 'Simpan Produk'; ?>

        </button>

    </div>

</form>

<!-- JAVASCRIPT PREVIEW GAMBAR -->

<script>

    const gambarInput =
        document.getElementById('gambar');

    const previewImage =
        document.getElementById('previewImage');

    const imagePlaceholder =
        document.getElementById('imagePlaceholder');

    const fileName =
        document.getElementById('fileName');

    const uploadError =
        document.getElementById('uploadError');

    const resetImage =
        document.getElementById('resetImage');

    const originalImage = <?= json_encode(
        $gambar_url,
        JSON_HEX_TAG | JSON_HEX_APOS |
        JSON_HEX_QUOT | JSON_HEX_AMP
    ); ?>;

    const originalFileName = fileName.textContent.trim();

    let previewUrl = null;

    // KEMBALIKAN FOTO SEBELUMNYA

    function restoreOriginalImage() {

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        if (originalImage) {

            previewImage.src = originalImage;

            previewImage.style.display = 'block';

            imagePlaceholder.style.display = 'none';

        } else {

            previewImage.removeAttribute('src');

            previewImage.style.display = 'none';

            imagePlaceholder.style.display = 'block';

        }

        fileName.textContent = originalFileName;

        resetImage.style.display = 'none';

    }

    // PREVIEW FOTO BARU

    gambarInput.addEventListener('change', function() {

        const file = this.files[0];

        uploadError.style.display = 'none';

        if (!file) {

            restoreOriginalImage();

            return;

        }

        const allowedExtensions = [
            'jpg',
            'jpeg',
            'png',
            'webp'
        ];

        const extension = file.name
            .split('.')
            .pop()
            .toLowerCase();

        // VALIDASI FORMAT FILE

        if (!allowedExtensions.includes(extension)) {

            uploadError.textContent =
                'Format gambar harus JPG, JPEG, PNG, atau WEBP.';

            uploadError.style.display = 'block';

            this.value = '';

            restoreOriginalImage();

            return;

        }

        // VALIDASI UKURAN FILE
        // SESUAI FUNGSI UPLOAD ASLI

        if (file.size > 2000000) {

            uploadError.textContent =
                'Ukuran gambar terlalu besar. Maksimal 2 MB.';

            uploadError.style.display = 'block';

            this.value = '';

            restoreOriginalImage();

            return;

        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);

        previewImage.src = previewUrl;

        previewImage.style.display = 'block';

        imagePlaceholder.style.display = 'none';

        fileName.textContent = file.name;

        resetImage.style.display = 'block';

    });

    // JIKA GAMBAR GAGAL DITAMPILKAN

    previewImage.addEventListener('error', function() {

        previewImage.style.display = 'none';

        imagePlaceholder.style.display = 'block';

    });

    // BATALKAN FOTO BARU

    resetImage.addEventListener('click', function() {

        gambarInput.value = '';

        uploadError.style.display = 'none';

        restoreOriginalImage();

    });

</script>

<?php include __DIR__ . '/../components/footer.php'; ?>


<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../base.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Vortex.Net - Toko Jaringan UMKM</title>

    <link rel="icon" type="image/png" href="<?= $base_url; ?>assets/img/logo_ppl.png">

    <!-- BOOTSTRAP -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <!-- BOOTSTRAP ICONS -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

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
            box-shadow: 0 5px 20px rgba(15,23,42,.12);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white !important;
            text-decoration: none;
        }

        /* LOGO */

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white !important;
            text-decoration: none;
            transition: transform .2s ease;
        }

        .navbar-brand:hover {
            transform: translateY(-1px);
        }

        .navbar-logo-wrap {
            display: flex;
            align-items: center;
            padding: 4px 10px 4px 2px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.18), rgba(15, 23, 42, 0.35));
            border: 1px solid rgba(147, 197, 253, 0.18);
        }

        .navbar-logo-img {
            height: 36px;
            width: auto;
            display: block;
            object-fit: contain;
            filter: drop-shadow(0 2px 8px rgba(59, 130, 246, 0.45));
        }

        .brand-divider {
            width: 1px;
            height: 24px;
            background: rgba(148, 163, 184, 0.35);
        }

        .brand-subtitle {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.8px;
            color: #93c5fd;
            background: rgba(37, 99, 235, 0.22);
            border: 1px solid rgba(96, 165, 250, 0.3);
            padding: 4px 9px;
            border-radius: 999px;
            line-height: 1;
        }

        /* MENU NAVBAR */

        .navbar-nav {
            align-items: center;
            gap: 5px;
        }

        .navbar .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #cbd5e1 !important;
            font-size: 13px;
            font-weight: 600;
            padding: 11px 13px !important;
            border-radius: 8px;
            transition: .2s;
            white-space: nowrap;
        }

        .navbar .nav-link i {
            font-size: 16px;
        }

        .navbar .nav-link:hover {
            background: rgba(255,255,255,.1);
            color: white !important;
        }

        .navbar .nav-link.active {
            background: #2563eb;
            color: white !important;
        }

        /* LOGOUT */

        .navbar .logout-link {
            margin-left: 10px;
            background: rgba(239,68,68,.08);
            border: 1px solid rgba(239,68,68,.2);
            color: #fca5a5 !important;
        }

        .navbar .logout-link:hover {
            background: #dc2626;
            color: white !important;
        }

        /* MENU MOBILE */

        .navbar-toggler {
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 8px;
            color: white;
        }

        @media (max-width: 991px) {

            .navbar-nav {
                align-items: stretch;
                padding-top: 20px;
                gap: 7px;
            }

            .navbar .logout-link {
                margin-left: 0;
                margin-top: 7px;
            }

        }

    </style>

</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark mb-4">

    <div class="container">

        <!-- LOGO WEBSITE -->

        <a class="navbar-brand"
           href="<?= $base_url; ?>">

            <div class="navbar-logo-wrap">

                <img
                    src="<?= $base_url; ?>assets/img/logo_ppl.png"
                    alt="Vortex.Net - Toko Jaringan"
                    class="navbar-logo-img"
                >

            </div>

            <span class="brand-divider d-none d-sm-inline-block"></span>

            <div class="brand-subtitle">

                <?php if (
                    isset($_SESSION['user']) &&
                    $_SESSION['user']['role'] === 'admin'
                ): ?>

                    ADMIN

                <?php else: ?>

                    UMKM STORE

                <?php endif; ?>

            </div>

        </a>

        <!-- TOMBOL MENU HP -->

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu"
            aria-controls="navbarMenu"
            aria-expanded="false"
            aria-label="Buka menu navigasi"
        >

            <span class="navbar-toggler-icon"></span>

        </button>

        <!-- MENU NAVIGASI -->

        <div class="collapse navbar-collapse"
             id="navbarMenu">

            <div class="navbar-nav ms-auto">

                <?php

                $current_page = basename(
                    $_SERVER['PHP_SELF']
                );

                ?>

                <?php if (isset($_SESSION['user'])): ?>

                    <?php if (
                        $_SESSION['user']['role'] === 'admin'
                    ): ?>

                        <!-- MENU ADMIN -->

                        <a
                            class="nav-link <?= $current_page === 'index.php' ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>admin/index.php"
                        >

                            <i class="bi bi-grid"></i>

                            Dashboard

                        </a>

                        <a
                            class="nav-link <?= in_array($current_page, ['produk-list.php', 'produk-form.php']) ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>admin/produk-list.php"
                        >

                            <i class="bi bi-box-seam"></i>

                            Kelola Produk

                        </a>

                        <!-- MENU KELOLA PESANAN -->

                        <a
                            class="nav-link <?= $current_page === 'pesanan-list.php' ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>admin/pesanan-list.php"
                        >

                            <i class="bi bi-truck"></i>

                            Kelola Pesanan

                        </a>

                        <!-- MENU ANALISIS STOK -->

                        <a
                            class="nav-link <?= $current_page === 'analisis-stok.php' ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>admin/analisis-stok.php"
                        >

                            <i class="bi bi-bar-chart"></i>

                            Analisis Stok

                        </a>

                    <?php else: ?>

                        <!-- MENU CUSTOMER -->

                        <a
                            class="nav-link <?= in_array($current_page, ['index.php', 'detail-produk.php']) ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>customer/index.php"
                        >

                            <i class="bi bi-shop"></i>

                            Katalog

                        </a>

                        <a
                            class="nav-link <?= in_array($current_page, ['keranjang.php', 'chekout.php']) ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>customer/keranjang.php"
                        >

                            <i class="bi bi-cart3"></i>

                            Keranjang

                        </a>

                        <!-- MENU PESANAN CUSTOMER -->

                        <a
                            class="nav-link <?= $current_page === 'pesanan.php' ? 'active' : ''; ?>"
                            href="<?= $base_url; ?>customer/pesanan.php"
                        >

                            <i class="bi bi-bag-check"></i>

                            Pesanan Saya

                        </a>

                    <?php endif; ?>
                                            <!-- FOTO PROFIL -->
                    <?php
                    $foto_nav = basename($_SESSION['user']['foto_profil'] ?? '');

                    $lokasi_foto = __DIR__ . '/../assets/img/profil/' . $foto_nav;
                    ?>

                    <a class="nav-link <?= $current_page === 'profil.php' ? 'active' : ''; ?>"
                    href="<?= $base_url; ?>profil.php"
                    style="display:flex; align-items:center; gap:10px;">

                        <?php if ($foto_nav !== '' && is_file($lokasi_foto)): ?>

                            <img
                                src="<?= $base_url; ?>assets/img/profil/<?= rawurlencode($foto_nav); ?>"
                                alt="Foto Profil"
                                style="
                                    width:38px;
                                    height:38px;
                                    border-radius:50%;
                                    object-fit:cover;
                                    border:2px solid #60a5fa;
                                "
                            >

                        <?php else: ?>

                            <div style="
                                width:38px;
                                height:38px;
                                border-radius:50%;
                                background:#2563eb;
                                color:white;
                                display:flex;
                                align-items:center;
                                justify-content:center;
                            ">
                                <i class="bi bi-person-fill"
                                style="font-size:22px;"></i>
                            </div>

                        <?php endif; ?>

                        <span>
                            <?= htmlspecialchars($_SESSION['user']['username']); ?>
                        </span>

                    </a>
                    <!-- LOGOUT -->

                    <a
                        class="nav-link logout-link"
                        href="<?= $base_url; ?>logout.php"
                    >

                        <i class="bi bi-box-arrow-right"></i>

                        Logout
                        (<?= htmlspecialchars($_SESSION['user']['username']); ?>)

                    </a>

                <?php else: ?>

                    <a
                        class="nav-link"
                        href="<?= $base_url; ?>login/index.php"
                    >

                        <i class="bi bi-person"></i>

                        Login

                    </a>

                    <a
                        class="nav-link"
                        href="<?= $base_url; ?>login/registrasi.php"
                    >

                        <i class="bi bi-person-plus"></i>

                        Registrasi

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>

<div class="container">

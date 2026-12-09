
<?php
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../function.php';

$error = '';

if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header("Location: " . $base_url . "admin/index.php");
    } else {
        header("Location: " . $base_url . "customer/index.php");
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = login($username, $password);
    if ($user) {
        $_SESSION['user'] = $user;

        // Pengarahan halaman sesuai role user
        if ($user['role'] === 'admin') {
            header("Location: " . $base_url . "admin/index.php");
        } else {
            header("Location: " . $base_url . "customer/index.php");
        }
        exit();
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Toko Jaringan UMKM</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: radial-gradient(
                circle at top left,
                #dbeafe,
                #f1f5f9 65%
            );
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            color: #0f172a;
        }

        .login-container {
            width: 100%;
            max-width: 1050px;
            min-height: 600px;
            display: flex;
            background: #ffffff;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 25px 70px rgba(15, 23, 42, 0.13);
        }

        /* Bagian kiri */

        .brand-panel {
            width: 50%;
            padding: 45px;
            background: linear-gradient(
                145deg,
                #0f172a,
                #172554,
                #1d4ed8
            );
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            isolation: isolate;
            overflow: hidden;
        }

        .brand-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(#ffffff0a 1px, transparent 1px),
                linear-gradient(90deg, #ffffff0a 1px, transparent 1px);
            background-size: 35px 35px;
            z-index: -1;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .logo-img {
            height: 44px;
            width: auto;
            display: block;
            object-fit: contain;
            filter: drop-shadow(0 4px 12px rgba(59, 130, 246, 0.45));
        }

        .logo-badge {
            color: #bfdbfe;
            background: rgba(59, 130, 246, 0.25);
            border: 1px solid rgba(147, 197, 253, 0.35);
            padding: 5px 10px;
            border-radius: 999px;
            letter-spacing: 2px;
            font-size: 10px;
            font-weight: 700;
        }

        .brand-content {
            margin: 35px 0;
        }

        .brand-label {
            color: #93c5fd;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 2px;
        }

        .brand-content h1 {
            margin-top: 18px;
            font-size: 38px;
            line-height: 1.25;
            letter-spacing: -1px;
        }

        .brand-content h1 span {
            color: #93c5fd;
        }

        .brand-content p {
            color: #cbd5e1;
            line-height: 1.8;
            font-size: 15px;
        }

        .network-icon {
            display: flex;
            justify-content: center;
            margin: 25px 0;
        }

        .network-icon svg {
            width: 160px;
            height: 160px;
            filter: drop-shadow(
                0 0 20px rgba(96, 165, 250, 0.4)
            );
        }

        .brand-footer {
            color: #93c5fd;
            font-size: 11px;
            letter-spacing: 1px;
        }

        /* Bagian kanan */

        .form-panel {
            width: 50%;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-label-top {
            color: #2563eb;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 14px;
        }

        .form-panel h2 {
            font-size: 34px;
            letter-spacing: -1px;
            margin-bottom: 10px;
        }

        .description {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 35px;
        }

        .input-group {
            margin-bottom: 22px;
        }

        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 9px;
            color: #334155;
        }

        .input-group input {
            width: 100%;
            height: 52px;
            padding: 0 15px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        .input-group input:focus {
            border-color: #2563eb;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        .input-group input::placeholder {
            color: #94a3b8;
        }

        /* Password */

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
        }

        /* Tombol masuk */

        .btn-login {
            width: 100%;
            height: 53px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(
                135deg,
                #2563eb,
                #1d4ed8
            );
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.23);
        }

        .btn-login:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .register-link {
            margin-top: 25px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
        }

        .register-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 700;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        /* Notifikasi error */

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 13px;
            font-size: 14px;
            margin-bottom: 20px;
        }

        /* Responsif untuk HP */

        @media (max-width: 850px) {
            .brand-panel {
                padding: 30px;
            }

            .form-panel {
                padding: 35px;
            }

            .brand-content h1 {
                font-size: 30px;
            }
        }

        @media (max-width: 650px) {
            .login-container {
                flex-direction: column;
                min-height: auto;
                max-width: 450px;
            }

            .brand-panel {
                width: 100%;
                padding: 25px;
            }

            .brand-content,
            .brand-footer {
                display: none;
            }

            .form-panel {
                width: 100%;
                padding: 35px 25px;
            }

            .form-panel h2 {
                font-size: 28px;
            }

            body {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <!-- Bagian kiri -->
    <div class="brand-panel">

        <div class="logo">
            <img src="../assets/img/logo_ppl.png" alt="Vortex.Net - Toko Jaringan" class="logo-img">
            <span class="logo-badge">UMKM STORE</span>
        </div>

        <div class="brand-content">

            <div class="brand-label">
                NETWORK &amp; TECHNOLOGY
            </div>

            <h1>
                Koneksi tanpa batas.<br>
                <span>Solusi tanpa henti.</span>
            </h1>

            <div class="network-icon">
                <svg viewBox="0 0 100 100"
                     fill="none"
                     stroke="#bfdbfe"
                     stroke-width="4"
                     stroke-linecap="round">

                    <path d="M8 32 Q50 -4 92 32"/>
                    <path d="M20 48 Q50 22 80 48"/>
                    <path d="M33 64 Q50 48 67 64"/>

                    <circle cx="50"
                            cy="81"
                            r="5"
                            fill="#bfdbfe"/>
                </svg>
            </div>

            <p>
                Temukan berbagai perangkat jaringan
                untuk kebutuhan rumah, bisnis,
                dan usaha Anda.
            </p>

        </div>

        <div class="brand-footer">
            &copy; 2026 TOKO JARINGAN UMKM
        </div>

    </div>

    <!-- Bagian kanan -->
    <div class="form-panel">

        <div class="form-label-top">
            PORTAL AKUN
        </div>

        <h2>Selamat datang!</h2>

        <p class="description">
            Silakan masuk ke akun Anda untuk
            melanjutkan ke Toko Jaringan UMKM.
        </p>

        <?php if ($error): ?>
            <div class="alert-error" role="alert">
                <?= $error; ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <div class="input-group">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="input-group">

                <label for="password">Password</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        id="passwordToggle"
                    >
                        <svg width="21" height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8">

                            <path d="M2 12s4-7 10-7
                                     10 7 10 7-4 7-10 7
                                     -10-7-10-7Z"/>

                            <circle cx="12"
                                    cy="12"
                                    r="3"/>
                        </svg>
                    </button>

                </div>

            </div>

            <button type="submit" class="btn-login">
                Masuk &rarr;
            </button>

        </form>

        <div class="register-link">
            Belum punya akun?
            <a href="registrasi.php">Daftar akun</a>
        </div>

    </div>

</div>

<script>
    function togglePassword() {
        const password = document.getElementById("password");
        const button = document.getElementById("passwordToggle");
        const show = password.type === "password";

        password.type = show ? "text" : "password";

        button.setAttribute("aria-pressed", String(show));
        button.setAttribute(
            "aria-label",
            show ? "Sembunyikan password" : "Tampilkan password"
        );
    }
</script>

</body>
</html>

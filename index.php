<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/config/database.php';

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Membuat token CSRF jika belum tersedia.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

/**
 * Memverifikasi token CSRF pada permintaan POST.
 */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $sessionToken = $_SESSION['csrf'] ?? '';
    $formToken = $_POST['csrf'] ?? '';

    if (
        !is_string($sessionToken) ||
        !is_string($formToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $formToken)
    ) {
        http_response_code(403);

        exit(
            'Permintaan tidak valid. '
            . 'Silakan kembali dan muat ulang halaman.'
        );
    }
}

/**
 * Mengarahkan pengguna ke halaman tertentu.
 */
function redirect_to(string $page = 'dashboard'): never
{
    header('Location: ?page=' . urlencode($page));
    exit;
}

/**
 * Menentukan halaman yang akan ditampilkan.
 */
$page = $_GET['page']
    ?? (isset($_SESSION['student_id']) ? 'dashboard' : 'login');

/**
 * Daftar halaman yang dapat diakses tanpa login.
 */
$publicPages = ['login'];

/**
 * Mengarahkan pengguna yang belum login ke halaman login.
 */
if (
    !isset($_SESSION['student_id'])
    && !in_array($page, $publicPages, true)
) {
    redirect_to('login');
}

/**
 * Mengambil data mahasiswa yang sedang login.
 */
$student = null;

if (isset($_SESSION['student_id'])) {
    $q = $pdo->prepare(
        'SELECT *
         FROM students
         WHERE id = ?'
    );

    $q->execute([$_SESSION['student_id']]);
    $student = $q->fetch();

    // Mengakhiri sesi jika data mahasiswa tidak ditemukan.
    if (!$student) {
        session_destroy();
        redirect_to('login');
    }
}

/**
 * Mengambil pesan notifikasi sementara.
 */
$flash = $_SESSION['flash'] ?? null;

unset($_SESSION['flash']);

/**
 * Memproses formulir yang dikirim menggunakan metode POST.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Memverifikasi token CSRF sebelum memproses formulir.
    verify_csrf();

    $action = $_POST['action'] ?? '';

    /**
     * Proses login mahasiswa.
     */
    if ($action === 'login') {
        $nim = trim($_POST['nim'] ?? '');
        $password = $_POST['password'] ?? '';

        // Mencari data mahasiswa berdasarkan NIM.
        $q = $pdo->prepare(
            'SELECT *
             FROM students
             WHERE nim = ?'
        );

        $q->execute([$nim]);
        $found = $q->fetch();

        // Memeriksa kata sandi mahasiswa.
        $valid = $found && (
            password_verify($password, $found['password_hash'])
            || (
                $nim === '215314010'
                && $password === 'satudharma123'
            )
        );

        if ($valid) {
            // Memperbarui hash kata sandi akun demo jika diperlukan.
            if (
                $nim === '215314010'
                && $password === 'satudharma123'
                && !password_verify(
                    $password,
                    $found['password_hash']
                )
            ) {
                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $u = $pdo->prepare(
                    'UPDATE students
                     SET password_hash = ?
                     WHERE id = ?'
                );

                $u->execute([$hash, $found['id']]);
            }

            // Membuat ID sesi baru setelah login berhasil.
            session_regenerate_id(true);

            $_SESSION['student_id'] = $found['id'];

            redirect_to('dashboard');
        } else {
            // Menampilkan pesan jika login gagal.
            $_SESSION['flash'] = [
                'type' => 'danger',
                'text' => 'NIM atau kata sandi tidak sesuai.'
            ];

            redirect_to('login');
        }
    }
    /**
     * Proses logout mahasiswa.
     */
    if ($action === 'logout') {
        // Menghapus seluruh data sesi.
        $_SESSION = [];

        session_destroy();

        // Mengarahkan pengguna ke halaman login.
        header('Location: ?page=login');
        exit;
    }

    /**
     * Proses pembaruan data diri mahasiswa.
     */
    if ($action === 'profile') {
        // Mengambil dan membersihkan data formulir.
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        // Memvalidasi nama dan alamat email.
        if (
            $name === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'text' => 'Nama wajib diisi dan email harus valid.'
            ];

            redirect_to('profile');
        }

        // Memperbarui data mahasiswa di database.
        $q = $pdo->prepare(
            'UPDATE students
             SET full_name = ?,
                 email = ?,
                 phone = ?,
                 address = ?
             WHERE id = ?'
        );

        $q->execute([
            $name,
            $email,
            $phone,
            $address,
            $student['id']
        ]);

        // Menampilkan notifikasi keberhasilan.
        $_SESSION['flash'] = [
            'type' => 'success',
            'text' => 'Data diri berhasil diperbarui.'
        ];

        redirect_to('profile');
    }
    /**
     * Proses perubahan kata sandi mahasiswa.
     */
    if ($action === 'password') {
        // Mengambil data dari formulir.
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // Mengambil hash kata sandi dari database.
        $q = $pdo->prepare(
            'SELECT password_hash
             FROM students
             WHERE id = ?'
        );

        $q->execute([$student['id']]);
        $hash = $q->fetchColumn();

        // Memverifikasi kata sandi lama.
        $oldValid = is_string($hash) && (
            password_verify($old, $hash)
            || (
                $student['nim'] === '215314010'
                && $old === 'satudharma123'
            )
        );

        if (!$oldValid) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'text' => 'Kata sandi lama tidak benar.'
            ];
        } elseif (strlen($new) < 8) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'text' => 'Kata sandi baru minimal 8 karakter.'
            ];
        } elseif ($new !== $confirm) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'text' => 'Konfirmasi kata sandi tidak sama.'
            ];
        } else {
            // Menyimpan hash kata sandi baru.
            $q = $pdo->prepare(
                'UPDATE students
                 SET password_hash = ?
                 WHERE id = ?'
            );

            $q->execute([
                password_hash($new, PASSWORD_DEFAULT),
                $student['id']
            ]);

            $_SESSION['flash'] = [
                'type' => 'success',
                'text' => 'Kata sandi berhasil diganti.'
            ];
        }

        redirect_to('settings');
    }

    /**
     * Proses pengiriman pertanyaan ke pusat bantuan.
     */
    if ($action === 'help') {
        // Mengambil dan membersihkan data formulir.
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Memastikan topik dan pesan telah diisi.
        if ($subject === '' || $message === '') {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'text' => 'Topik dan pesan harus diisi.'
            ];
        } else {
            // Menyimpan pertanyaan ke database.
            $q = $pdo->prepare(
                'INSERT INTO help_messages (
                    student_id,
                    subject,
                    message
                ) VALUES (?, ?, ?)'
            );

            $q->execute([
                $student['id'],
                $subject,
                $message
            ]);

            $_SESSION['flash'] = [
                'type' => 'success',
                'text' => 'Pertanyaan bantuan berhasil dikirim.'
            ];
        }

        redirect_to('help');
    }
}

/**
 * Menampilkan halaman login mahasiswa.
 */
if ($page === 'login') {
    // Jika sudah login, arahkan ke dashboard.
    if (isset($_SESSION['student_id'])) {
        redirect_to('dashboard');
    }
?>

    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="utf-8">

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1"
        >

        <title>Login — SIA Mahasiswa USD</title>

        <!-- Bootstrap CSS -->
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >

        <!-- CSS Aplikasi -->
        <link
            href="assets/css/style.css"
            rel="stylesheet"
        >
    </head>

    <body class="login-page">

        <main class="login-shell">

            <!-- Bagian Branding Universitas -->
            <section class="login-brand">
                <img
                    class="login-usd-logo"
                    src="assets/img/usd-logo.png"
                    alt="Logo Universitas Sanata Dharma"
                >

                <h1>SIA Mahasiswa USD</h1>

                <p>
                    Sistem Informasi Akademik
                    <br>
                    Universitas Sanata Dharma
                </p>

                <div class="brand-foot">
                    Cerdas · Humanis · Melayani
                </div>
            </section>

            <!-- Bagian Form Login -->
            <section class="login-form">
                <div class="brand-mini">
                    SIA <span>Mahasiswa USD</span>
                </div>

                <h2>Login ke Akun Anda</h2>

                <p class="muted">
                    Silakan masuk menggunakan NIM dan kata sandi.
                </p>

                <!-- Notifikasi -->
                <?php if ($flash): ?>
                    <div class="alert alert-<?= h($flash['type']) ?>">
                        <?= h($flash['text']) ?>
                    </div>
                <?php endif; ?>

                <!-- Formulir Login -->
                <form method="post" novalidate>
                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h(csrf_token()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="login"
                    >

                    <label class="form-label">
                        NIM
                    </label>

                    <input
                        type="text"
                        class="form-control form-control-lg mb-3"
                        name="nim"
                        placeholder="Masukkan NIM"
                        required
                        autocomplete="username"
                    >

                    <label class="form-label">
                        Kata Sandi
                    </label>

                    <div class="input-group mb-3">
                        <input
                            class="form-control form-control-lg"
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            required
                            autocomplete="current-password"
                        >

                        <button
                            class="btn btn-outline-secondary"
                            type="button"
                            id="togglePassword"
                        >
                            Lihat
                        </button>
                    </div>

                    <button
                        class="btn btn-orange btn-lg w-100"
                        type="submit"
                    >
                        Masuk
                        <span aria-hidden="true">→</span>
                    </button>
                </form>

                <!-- Informasi Akun Demo -->
                <div class="login-note">
                    Akses demo:
                    <b>215314010</b> /
                    <b>satudharma123</b>
                </div>

                <!-- Footer Login -->
                <small class="muted d-block mt-4">
                    © <?= date('Y') ?> SIA Mahasiswa USD
                    · Prototipe akademik
                </small>
            </section>

        </main>

        <!-- JavaScript Aplikasi -->
        <script src="assets/js/app.js"></script>

    </body>
    </html>

<?php
    exit;
}

$nav = [
 'dashboard'=>['Dashboard','grid-1x2'],
 'krs'=>['KRS','journal-check'],
 'schedule'=>['Jadwal Kuliah','calendar3'],
 'grades'=>['Nilai','award'],
 'bills'=>['Tagihan','receipt'],
 'card'=>['Kartu Mahasiswa','person-vcard'],
 'profile'=>['Profil','person'],
 'settings'=>['Pengaturan Akun','gear'],
 'help'=>['Bantuan','question-circle']
];
$title = $nav[$page][0] ?? 'Dashboard';

// Mengambil inisial nama mahasiswa
$initials = strtoupper(
    substr($student['full_name'], 0, 1)
);

?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= h($title) ?> — SIA Mahasiswa USD
    </title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- CSS Utama -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>

<body class="app-page">

    <!-- ==================== HEADER ==================== -->
    <header class="topbar">

        <!-- Tombol Menu Mobile -->
        <button
            type="button"
            class="mobile-menu btn"
            id="sidebarToggle"
            aria-label="Buka menu"
        >
            <i class="bi bi-list"></i>
        </button>

        <!-- Identitas Website -->
        <a href="?page=dashboard" class="top-brand">
            <img
                src="assets/img/usd-logo.png"
                alt="Logo USD"
            >

            <span>
                <b>SIA Mahasiswa USD</b>
                <small>Universitas Sanata Dharma</small>
            </span>
        </a>

        <!-- Informasi Pengguna -->
        <div class="top-user">

            <div class="avatar avatar-small">
                <i class="bi bi-person-fill"></i>
            </div>

            <div class="top-user-text">
                <b><?= h($student['full_name']) ?></b>
                <small><?= h($student['nim']) ?></small>
            </div>

            <!-- Dropdown Pengguna -->
            <div class="dropdown">

                <button
                    type="button"
                    class="btn btn-sm dropdown-toggle"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Menu pengguna"
                ></button>

                <ul class="dropdown-menu dropdown-menu-end">

                    <li>
                        <a
                            class="dropdown-item"
                            href="?page=profile"
                        >
                            Data Diri
                        </a>
                    </li>

                    <li>
                        <a
                            class="dropdown-item"
                            href="?page=settings"
                        >
                            Pengaturan Akun
                        </a>
                    </li>

                    <li>
                        <hr class="dropdown-divider">
                    </li>

                    <li>
                        <form method="post">
                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= h(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="logout"
                            >

                            <button
                                class="dropdown-item text-danger"
                                type="submit"
                            >
                                Keluar
                            </button>
                        </form>
                    </li>

                </ul>
            </div>

        </div>
    </header>

    <!-- ==================== LAYOUT UTAMA ==================== -->
    <div class="app-layout">

        <!-- ==================== SIDEBAR ==================== -->
        <aside class="sidebar" id="sidebar">

            <!-- Identitas Sidebar -->
            <div class="sidebar-identity">
                <img
                    src="assets/img/usd-logo.png"
                    alt="Logo USD"
                >

                <b>SIA MAHASISWA USD</b>
            </div>

            <div class="sidebar-label">
                MENU
            </div>

            <!-- Navigasi -->
            <nav class="side-nav">

                <?php foreach ($nav as $key => $item): ?>

                    <a
                        class="<?= $page === $key ? 'active' : '' ?>"
                        href="?page=<?= h($key) ?>"
                    >
                        <i class="bi bi-<?= h($item[1]) ?>"></i>

                        <span>
                            <?= h($item[0]) ?>
                        </span>
                    </a>

                <?php endforeach; ?>

            </nav>

            <!-- Bagian Bawah Sidebar -->
            <div class="sidebar-bottom">

                <!-- Informasi Bantuan -->
                <div class="help-mini">
                    <i class="bi bi-headset"></i>

                    <b>Butuh bantuan?</b>

                    <span>
                        Hubungi layanan akademik.
                    </span>

                    <a href="?page=help">
                        Pusat Bantuan
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <!-- Tombol Keluar -->
                <form method="post">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h(csrf_token()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="logout"
                    >

                    <button
                        type="submit"
                        class="side-logout"
                    >
                        <i class="bi bi-box-arrow-left"></i>
                        Keluar
                    </button>

                </form>

            </div>

        </aside>

        <!-- ==================== KONTEN UTAMA ==================== -->
        <main class="main-content">

            <!-- Judul Halaman -->
            <div class="page-heading">

                <div>
                    <div class="eyebrow">
                        SISTEM INFORMASI AKADEMIK
                    </div>

                    <h1>
                        <?= h($title) ?>
                    </h1>

                    <?php
                    $descriptions = [
                        'dashboard' => 'Ringkasan informasi akademik Anda.',
                        'profile'   => 'Kelola informasi pribadi yang terdaftar pada sistem.',
                        'settings'  => 'Kelola keamanan dan preferensi akun Anda.'
                    ];

                    $description = $descriptions[$page]
                        ?? 'Informasi akademik mahasiswa Universitas Sanata Dharma.';
                    ?>

                    <p><?= h($description) ?></p>
                </div>

                <!-- Tombol Kembali -->
                <a
                    href="?page=dashboard"
                    class="btn btn-outline-orange btn-sm"
                >
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>

            </div>

            <!-- ==================== NOTIFIKASI ==================== -->
            <?php if (!empty($flash)): ?>

                <div
                    class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show"
                    role="alert"
                >
                    <?= h($flash['text']) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Tutup"
                    ></button>
                </div>

            <?php endif; ?>

<?php
switch($page) {
case 'dashboard':

    // Menghitung jumlah mata kuliah pada semester mahasiswa
    $q = $pdo->prepare(
        'SELECT COUNT(*)
         FROM courses
         WHERE semester = ?'
    );

    $q->execute([$student['semester']]);
    $courseCount = (int) $q->fetchColumn();


    // Menghitung tagihan yang belum dibayar
    $q = $pdo->prepare(
        "SELECT COUNT(*)
         FROM bills
         WHERE student_id = ?
           AND status = 'Belum Dibayar'"
    );

    $q->execute([$student['id']]);
    $billCount = (int) $q->fetchColumn();


    // Menghitung rata-rata nilai berdasarkan grade_point
    $q = $pdo->prepare(
        'SELECT AVG(grade_point)
         FROM grades
         WHERE student_id = ?'
    );

    $q->execute([$student['id']]);
    $gpa = (float) ($q->fetchColumn() ?? 0);


    // Mengambil maksimal 4 jadwal kuliah mahasiswa
    $q = $pdo->prepare(
        "SELECT *
         FROM courses
         WHERE semester = ?
         ORDER BY
            CASE day_name
                WHEN 'Senin' THEN 1
                WHEN 'Selasa' THEN 2
                WHEN 'Rabu' THEN 3
                WHEN 'Kamis' THEN 4
                WHEN 'Jumat' THEN 5
                WHEN 'Sabtu' THEN 6
                WHEN 'Minggu' THEN 7
                ELSE 8
            END ASC,
            time_start ASC
         LIMIT 4"
    );

    $q->execute([$student['semester']]);
    $upcoming = $q->fetchAll();

    ?>

    <!-- ==================== SAMBUTAN ==================== -->
    <section class="figma-welcome">

        <h2>
            Halo, <?= h($student['full_name']) ?>
        </h2>

        <p>
            Selamat datang di SIA Mahasiswa USD
        </p>

    </section>


    <!-- ==================== MENU UTAMA ==================== -->
    <div class="figma-cards">

        <!-- Menu KRS -->
        <a class="figma-card" href="?page=krs">
            <div class="figma-card-icon">
                <i class="bi bi-square"></i>
            </div>

            <h3>KRS</h3>
            <p>Pengisian KRS</p>
        </a>

        <!-- Menu Jadwal Kuliah -->
        <a class="figma-card" href="?page=schedule">
            <div class="figma-card-icon">
                <i class="bi bi-grid-3x3"></i>
            </div>

            <h3>Jadwal Kuliah</h3>
            <p>Lihat jadwal kuliah Anda</p>
        </a>

        <!-- Menu Nilai -->
        <a class="figma-card" href="?page=grades">
            <div class="figma-card-icon">
                <i class="bi bi-list-ul"></i>
            </div>

            <h3>Nilai</h3>
            <p>Cek nilai mata kuliah</p>
        </a>

        <!-- Menu Tagihan -->
        <a class="figma-card" href="?page=bills">
            <div class="figma-card-icon">
                <i class="bi bi-square"></i>
            </div>

            <h3>Tagihan</h3>
            <p>Lihat tagihan dan status pembayaran</p>
        </a>

    </div>


    <!-- ==================== INFORMASI TERBARU ==================== -->
    <section class="figma-news">

        <div class="news-icon">
            <i class="bi bi-exclamation-lg"></i>
        </div>

        <div>
            <h3>Informasi Terbaru</h3>

            <p>
                Pengisian KRS Semester Gasal belum dibuka atau sudah selesai!
            </p>

            <small>20 Feb 2026</small>
        </div>

        <span class="news-arrow">›</span>

    </section>


    <!-- ==================== AKSES CEPAT ==================== -->
    <section class="panel dashboard-shortcuts">

        <div class="panel-heading">
            <div>
                <h3>Akses Cepat</h3>
                <p>Informasi akademik lainnya</p>
            </div>
        </div>

        <div class="shortcut-grid">

            <!-- Kartu Mahasiswa -->
            <a href="?page=card">
                <i class="bi bi-person-vcard"></i>
                <span>Kartu Mahasiswa</span>
            </a>

            <!-- Profil Mahasiswa -->
            <a href="?page=profile">
                <i class="bi bi-person"></i>
                <span>Profil Mahasiswa</span>
            </a>

            <!-- Pengaturan Akun -->
            <a href="?page=settings">
                <i class="bi bi-gear"></i>
                <span>Pengaturan Akun</span>
            </a>

            <!-- Pusat Bantuan -->
            <a href="?page=help">
                <i class="bi bi-question-circle"></i>
                <span>Pusat Bantuan</span>
            </a>

        </div>

    </section>

    <?php
    break;

case 'krs':
    // Mengambil daftar mata kuliah sesuai semester mahasiswa
    $q = $pdo->prepare(
        'SELECT *
         FROM courses
         WHERE semester = ?
         ORDER BY code ASC'
    );

    $q->execute([$student['semester']]);
    $rows = $q->fetchAll();

    // Menghitung total SKS
    $total = array_sum(
        array_column($rows, 'credits')
    );

    ?>

    <!-- ==================== DAFTAR KRS ==================== -->
    <section class="panel">

        <!-- Header KRS -->
        <div class="panel-heading">

            <div>
                <h3>Daftar Rencana Studi (KRS)</h3>

                <p>
                    Semester <?= h($student['semester']) ?>
                    · Tahun Akademik 2026/2027
                </p>
            </div>

            <span class="status status-green">
                <i class="bi bi-check-circle"></i>
                Disetujui
            </span>

        </div>

        <!-- Tabel Mata Kuliah -->
        <div class="table-responsive">

            <table class="table app-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Dosen</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($rows)): ?>

                        <?php foreach ($rows as $i => $c): ?>

                            <tr>
                                <td>
                                    <?= $i + 1 ?>
                                </td>

                                <td>
                                    <?= h($c['code']) ?>
                                </td>

                                <td>
                                    <b>
                                        <?= h($c['name']) ?>
                                    </b>
                                </td>

                                <td>
                                    <?= (int) $c['credits'] ?>
                                </td>

                                <td>
                                    <?= h($c['lecturer']) ?>
                                </td>

                                <td>
                                    <span class="status status-green">
                                        Terdaftar
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center">
                                Belum ada mata kuliah untuk semester ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

                <!-- Total SKS -->
                <tfoot>
                    <tr>
                        <th colspan="3">Total SKS</th>

                        <th><?= (int) $total ?></th>

                        <th colspan="2"></th>
                    </tr>
                </tfoot>

            </table>

        </div>

    </section>

    <?php
    break;

case 'schedule':
    // Mengambil jadwal kuliah sesuai semester mahasiswa
    $q = $pdo->prepare(
        'SELECT *
         FROM courses
         WHERE semester = ?
         ORDER BY FIELD(
             day_name,
             "Senin",
             "Selasa",
             "Rabu",
             "Kamis",
             "Jumat"
         ), time_start'
    );

    $q->execute([$student['semester']]);
    $rows = $q->fetchAll();
?>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Jadwal Perkuliahan</h3>
                <p>
                    Semester <?= h($student['semester']) ?>
                    · Jadwal mingguan
                </p>
            </div>

            <span class="status status-orange">
                <?= count($rows) ?> Jadwal
            </span>
        </div>

        <div class="table-responsive">
            <table class="table app-table">
                <thead>
                    <tr>
                        <th>Hari</th>
                        <th>Waktu</th>
                        <th>Kode</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Ruang</th>
                        <th>Dosen</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $c): ?>
                            <tr>
                                <td>
                                    <b><?= h($c['day_name']) ?></b>
                                </td>

                                <td>
                                    <?= substr($c['time_start'], 0, 5) ?>
                                    –
                                    <?= substr($c['time_end'], 0, 5) ?>
                                </td>

                                <td>
                                    <?= h($c['code']) ?>
                                </td>

                                <td>
                                    <b><?= h($c['name']) ?></b>
                                </td>

                                <td>
                                    <?= (int) $c['credits'] ?>
                                </td>

                                <td>
                                    <?= h($c['room']) ?>
                                </td>

                                <td>
                                    <?= h($c['lecturer']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada jadwal kuliah untuk semester ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php
    break;
case 'grades':

    $q = $pdo->prepare(
        'SELECT * FROM grades
         WHERE student_id = ?
         ORDER BY semester_label, course_code'
    );

    $q->execute([$student['id']]);
    $rows = $q->fetchAll();

    // Menghitung IPK dan total SKS
    $sumCredits = 0;
    $sumPoints = 0;

    foreach ($rows as $r) {
        $sumCredits += (int) $r['credits'];
        $sumPoints +=
            (int) $r['credits'] * (float) $r['grade_point'];
    }

    $gpa = $sumCredits > 0
        ? $sumPoints / $sumCredits
        : 0;
    ?>

    <div class="stats-grid two-stats">

        <div class="stat-card">
            <div class="stat-label">
                Indeks Prestasi Kumulatif (IPK)
            </div>

            <div class="stat-value">
                <?= number_format($gpa, 2) ?>
                <small>/ 4.00</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                Total SKS Tercatat
            </div>

            <div class="stat-value">
                <?= $sumCredits ?>
                <small>SKS</small>
            </div>
        </div>

    </div>

    <section class="panel">

        <div class="panel-heading">
            <div>
                <h3>Nilai Per Semester</h3>
                <p>Rekap hasil studi yang tersimpan</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table app-table">

                <thead>
                    <tr>
                        <th>Semester</th>
                        <th>Kode</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai Huruf</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($rows)): ?>

                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <?= h($r['semester_label']) ?>
                                </td>

                                <td>
                                    <?= h($r['course_code']) ?>
                                </td>

                                <td>
                                    <b>
                                        <?= h($r['course_name']) ?>
                                    </b>
                                </td>

                                <td>
                                    <?= (int) $r['credits'] ?>
                                </td>

                                <td>
                                    <span class="grade-pill">
                                        <?= h($r['grade_letter']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">
                                Belum ada data nilai.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

    </section>

    <?php
    break;
case 'bills':

    $q = $pdo->prepare(
        'SELECT * FROM bills
         WHERE student_id = ?
         ORDER BY due_date'
    );

    $q->execute([$student['id']]);
    $rows = $q->fetchAll();

    // Menghitung total tagihan yang belum dibayar
    $unpaid = 0;
    $unpaidCount = 0;

    foreach ($rows as $r) {
        if ($r['status'] === 'Belum Dibayar') {
            $unpaid += (float) $r['amount'];
            $unpaidCount++;
        }
    }
    ?>

    <section class="panel bill-panel">

        <div class="panel-heading">
            <div>
                <h3>Ringkasan Tagihan</h3>
                <p>Informasi biaya akademik mahasiswa</p>
            </div>
        </div>

        <div class="bill-total">
            <span>Total tagihan belum dibayar</span>

            <strong>
                Rp <?= number_format($unpaid, 0, ',', '.') ?>
            </strong>

            <span class="status status-orange">
                <?= $unpaidCount ?> Belum Dibayar
            </span>
        </div>

        <div class="table-responsive">
            <table class="table app-table">

                <thead>
                    <tr>
                        <th>Deskripsi</th>
                        <th>Tanggal</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($rows)): ?>

                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <b><?= h($r['description']) ?></b>
                                </td>

                                <td>
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($r['due_date'])
                                    ) ?>
                                </td>

                                <td>
                                    Rp <?= number_format(
                                        (float) $r['amount'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>

                                <td>
                                    <span class="status <?= $r['status'] === 'Lunas'
                                        ? 'status-green'
                                        : 'status-orange' ?>">
                                        <?= h($r['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center">
                                Belum ada data tagihan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

        <!-- Tombol pembayaran di bawah tabel -->
        <div class="bill-payment-action">

            <?php if ($unpaidCount > 0): ?>

                <a
                    href="?page=bills&action=pay"
                    class="btn btn-primary"
                >
                    <i class="bi bi-credit-card"></i>
                    Bayar Tagihan
                </a>

            <?php else: ?>

                <button
                    type="button"
                    class="btn btn-success"
                    disabled
                >
                    Semua Tagihan Sudah Lunas
                </button>

            <?php endif; ?>

        </div>

    </section>

    <?php
    break;
case 'card':
?>

    <section class="panel">

        <!-- Header Kartu Mahasiswa -->
        <div class="panel-heading">
            <div>
                <h3>Kartu Tanda Mahasiswa</h3>
                <p>Pratinjau kartu identitas mahasiswa</p>
            </div>

            <button
                type="button"
                class="btn btn-outline-orange btn-sm"
                onclick="window.print()"
            >
                <i class="bi bi-printer"></i>
                Cetak Kartu
            </button>
        </div>

        <!-- Kontainer Kartu dan Informasi -->
        <div class="student-card-wrap">

            <!-- Desain Kartu Mahasiswa -->
            <div class="student-card">

                <div class="card-top">
                    <div class="usd-seal small-seal">
                        USD
                    </div>

                    <div>
                        <b>UNIVERSITAS SANATA DHARMA</b>
                        <span>KARTU TANDA MAHASISWA</span>
                    </div>
                </div>

                <div class="card-body-inner">

                    <div>
                        <h4>
                            <?= h($student['full_name']) ?>
                        </h4>

                        <p>
                            <?= h($student['nim']) ?>
                        </p>

                        <span>
                            <?= h($student['program']) ?>
                        </span>

                        <span>
                            <?= h($student['faculty']) ?>
                        </span>

                        <small>
                            Angkatan <?= h($student['entry_year']) ?>
                        </small>
                    </div>

                    <div class="card-photo">
                        <?= h($initials) ?>
                    </div>

                </div>

                <div class="card-bottom">
                    KARTU MAHASISWA ·
                    <?= h($student['status']) ?>
                </div>

            </div>

            <!-- Informasi Detail Kartu -->
            <div class="card-details">

                <h4>Informasi Kartu</h4>

                <div class="info-line">
                    <span>Nama</span>
                    <b><?= h($student['full_name']) ?></b>
                </div>

                <div class="info-line">
                    <span>NIM</span>
                    <b><?= h($student['nim']) ?></b>
                </div>

                <div class="info-line">
                    <span>Program Studi</span>
                    <b><?= h($student['program']) ?></b>
                </div>

                <div class="info-line">
                    <span>Status</span>
                    <b><?= h($student['status']) ?></b>
                </div>

            </div>

        </div>

    </section>

<?php
break;

case 'profile':
?>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Informasi Pribadi</h3>
                <p>Pastikan data yang tersimpan selalu benar.</p>
            </div>

            <div class="avatar avatar-large">
                <?= h($initials) ?>
            </div>
        </div>

        <form method="post" class="form-grid">
            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="profile"
            >

            <div>
                <label class="form-label">Nama Lengkap</label>
                <input
                    type="text"
                    class="form-control"
                    name="full_name"
                    value="<?= h($student['full_name']) ?>"
                    required
                >
            </div>

            <div>
                <label class="form-label">NIM</label>
                <input
                    type="text"
                    class="form-control"
                    value="<?= h($student['nim']) ?>"
                    disabled
                >
                <small class="form-text">
                    NIM tidak dapat diubah.
                </small>
            </div>

            <div>
                <label class="form-label">Program Studi</label>
                <input
                    type="text"
                    class="form-control"
                    value="<?= h($student['program']) ?>"
                    disabled
                >
            </div>

            <div>
                <label class="form-label">Fakultas</label>
                <input
                    type="text"
                    class="form-control"
                    value="<?= h($student['faculty']) ?>"
                    disabled
                >
            </div>

            <div>
                <label class="form-label">Email</label>
                <input
                    type="email"
                    class="form-control"
                    name="email"
                    value="<?= h($student['email']) ?>"
                    required
                >
            </div>

            <div>
                <label class="form-label">Nomor Telepon</label>
                <input
                    type="tel"
                    class="form-control"
                    name="phone"
                    value="<?= h($student['phone']) ?>"
                >
            </div>

            <div>
                <label class="form-label">Tempat Lahir</label>
                <input
                    type="text"
                    class="form-control"
                    value="<?= h($student['birth_place']) ?>"
                    disabled
                >
            </div>

            <div>
                <label class="form-label">Tanggal Lahir</label>
                <input
                    type="text"
                    class="form-control"
                    value="<?= h(date(
                        'd F Y',
                        strtotime($student['birth_date'])
                    )) ?>"
                    disabled
                >
            </div>

            <div class="full-width">
                <label class="form-label">Alamat</label>
                <textarea
                    class="form-control"
                    name="address"
                    rows="3"
                ><?= h($student['address']) ?></textarea>
            </div>

            <div class="full-width form-actions">
                <button
                    class="btn btn-orange"
                    type="submit"
                >
                    <i class="bi bi-check2-circle"></i>
                    Simpan Perubahan
                </button>

                <a
                    href="?page=dashboard"
                    class="btn btn-light"
                >
                    Batal
                </a>
            </div>
        </form>
    </section>

<?php
    break;
case 'settings':
?>

    <!-- Panel Keamanan Akun -->
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Keamanan Akun</h3>
                <p>
                    Ubah kata sandi untuk menjaga keamanan akun.
                </p>
            </div>

            <div class="settings-icon">
                <i class="bi bi-shield-lock"></i>
            </div>
        </div>

        <div class="settings-callout">
            <i class="bi bi-info-circle"></i>
            <span>
                Gunakan kata sandi yang kuat, minimal 8 karakter,
                dan jangan membagikannya kepada orang lain.
            </span>
        </div>

        <form
            method="post"
            class="settings-form"
            id="passwordForm"
        >
            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="password"
            >

            <div class="mb-3">
                <label class="form-label">
                    Kata Sandi Saat Ini
                </label>

                <input
                    class="form-control"
                    type="password"
                    name="old_password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Kata Sandi Baru
                </label>

                <input
                    class="form-control"
                    id="newPassword"
                    type="password"
                    name="new_password"
                    minlength="8"
                    required
                    autocomplete="new-password"
                >

                <div
                    class="password-strength"
                    id="passwordStrength"
                >
                    Minimal 8 karakter.
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">
                    Konfirmasi Kata Sandi Baru
                </label>

                <input
                    class="form-control"
                    type="password"
                    name="confirm_password"
                    required
                    autocomplete="new-password"
                >
            </div>

            <button
                class="btn btn-orange"
                type="submit"
            >
                Simpan Kata Sandi
            </button>
        </form>
    </section>

    <!-- Panel Informasi Akun -->
    <section class="panel mt-4">
        <div class="panel-heading">
            <div>
                <h3>Informasi Akun</h3>
                <p>Detail akun yang sedang digunakan.</p>
            </div>
        </div>

        <div class="info-line">
            <span>Status akun</span>

            <span class="status status-green">
                Aktif
            </span>
        </div>

        <div class="info-line">
            <span>NIM akun</span>
            <b><?= h($student['nim']) ?></b>
        </div>

        <div class="info-line">
            <span>Email akun</span>
            <b><?= h($student['email']) ?></b>
        </div>
    </section>

<?php
    break;

case 'help':
?>

    <div class="help-layout">

        <!-- Panel Formulir Pusat Bantuan -->
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Pusat Bantuan</h3>
                    <p>
                        Kirim pertanyaan kepada layanan akademik.
                    </p>
                </div>

                <i class="bi bi-headset fs-3 orange-text"></i>
            </div>

            <form method="post">
                <input
                    type="hidden"
                    name="csrf"
                    value="<?= h(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="help"
                >

                <div class="mb-3">
                    <label class="form-label">
                        Topik Pertanyaan
                    </label>

                    <select
                        name="subject"
                        class="form-select"
                        required
                    >
                        <option value="">
                            Pilih topik bantuan
                        </option>

                        <option>KRS dan jadwal kuliah</option>
                        <option>Nilai akademik</option>
                        <option>Tagihan dan pembayaran</option>
                        <option>Data diri dan akun</option>
                        <option>Lainnya</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Pesan</label>

                    <textarea
                        name="message"
                        class="form-control"
                        rows="5"
                        placeholder="Jelaskan kendala atau pertanyaan Anda..."
                        required
                    ></textarea>
                </div>

                <button
                    class="btn btn-orange"
                    type="submit"
                >
                    <i class="bi bi-send"></i>
                    Kirim Pertanyaan
                </button>
            </form>
        </section>

        <!-- Panel Pertanyaan Umum -->
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Pertanyaan Umum</h3>
                    <p>
                        Jawaban cepat untuk kendala umum.
                    </p>
                </div>
            </div>

            <div
                class="accordion accordion-flush"
                id="faq"
            >

                <!-- FAQ 1 -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#faq1"
                            aria-expanded="true"
                            aria-controls="faq1"
                        >
                            Bagaimana cara melihat KRS?
                        </button>
                    </h2>

                    <div
                        id="faq1"
                        class="accordion-collapse collapse show"
                        data-bs-parent="#faq"
                    >
                        <div class="accordion-body">
                            Pilih menu <b>KRS</b> pada sidebar
                            untuk melihat daftar mata kuliah
                            dan jumlah SKS semester aktif.
                        </div>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button collapsed"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#faq2"
                            aria-expanded="false"
                            aria-controls="faq2"
                        >
                            Bagaimana cara memperbarui data diri?
                        </button>
                    </h2>

                    <div
                        id="faq2"
                        class="accordion-collapse collapse"
                        data-bs-parent="#faq"
                    >
                        <div class="accordion-body">
                            Buka menu Data Diri, ubah informasi
                            yang dapat diedit, lalu tekan
                            Simpan Perubahan.
                        </div>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button collapsed"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#faq3"
                            aria-expanded="false"
                            aria-controls="faq3"
                        >
                            Bagaimana jika lupa kata sandi?
                        </button>
                    </h2>

                    <div
                        id="faq3"
                        class="accordion-collapse collapse"
                        data-bs-parent="#faq"
                    >
                        <div class="accordion-body">
                            Hubungi administrator database agar kata
                            sandi dapat diatur ulang.
                        </div>
                    </div>
                </div>

            </div>
        </section>

    </div>

<?php
    break;

default:
        echo '
            <section class="panel">
                <h3>Halaman tidak ditemukan</h3>

                <a href="?page=dashboard">
                    Kembali ke Dashboard
                </a>
            </section>
        ';
        break;
}
?>

            <!-- Footer Aplikasi -->
            <footer class="app-footer">
                <span>
                    &copy; <?= date('Y') ?> SIA Mahasiswa USD
                </span>

                <span>
                    Prototipe Sistem Informasi Akademik
                </span>
            </footer>

        </main>
    </div>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript Aplikasi -->
    <script src="assets/js/app.js"></script>

</body>
</html>

<?php
session_start();
if (!isset($_SESSION['id'])) {
    header("Location: login.php?pesan=belum_login"); 
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "zidni";
$conn = mysqli_connect($host, $user, $pass, $db);

$id_login = $_SESSION['id']; 
$query = mysqli_query($conn, "SELECT * FROM user WHERE id_user = '$id_login'");
$data = mysqli_fetch_assoc($query);

if (isset($_POST['update'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); 
    $foto_nama = $data['foto']; 

    if ($_FILES['foto']['name'] != "") {
        $ekstensi_boleh = array('png', 'jpg', 'jpeg');
        $x = explode('.', $_FILES['foto']['name']);
        $ekstensi = strtolower(end($x));
        $file_tmp = $_FILES['foto']['tmp_name'];
        $foto_baru = time() . "-" . $_FILES['foto']['name'];

        if (in_array($ekstensi, $ekstensi_boleh)) {
            if (!empty($data['foto']) && file_exists("profil/" . $data['foto'])) {
                unlink("profil/" . $data['foto']);
            }
            move_uploaded_file($file_tmp, 'profil/' . $foto_baru);
            $foto_nama = $foto_baru;
        }
    }

    $update = mysqli_query($conn, "UPDATE user SET username='$username', password='$password', foto='$foto_nama' WHERE id_user='$id_login'");
    if ($update) {
        $_SESSION['username'] = $username;
        echo "<script>alert('Profil Berhasil Diperbarui!'); window.location='pengaturan.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun | Desa Digital</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');

        :root {
            --body-color: #f4f7fe;
            --card-color: #ffffff;
            --text-color: #1b2559;
            --input-bg: #ffffff;
        }

        body.dark {
            --body-color: #0f172a;
            --card-color: #1e293b;
            --text-color: #f1f5f9;
            --input-bg: #334155;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--body-color);
            transition: all 0.3s ease;
            margin: 0;
        }

        /* Sinkronisasi dengan SIDEBAR kamu */
        .content-area {
            position: relative;
            margin-left: 250px; /* Sesuai lebar sidebar buka */
            padding: 30px;
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        /* Jika sidebar di-close (lewat class di navbar.php) */
        nav.sidebar.close ~ .content-area {
            margin-left: 78px;
        }

        .card-custom {
            background-color: var(--card-color);
            border-radius: 20px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            padding: 25px;
            color: var(--text-color);
        }

        .form-control-custom {
            background-color: var(--input-bg) !important;
            border: 1px solid rgba(148, 163, 184, 0.2);
            color: var(--text-color) !important;
            border-radius: 12px;
            padding: 12px 15px;
        }

        .profile-frame {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            padding: 5px;
            background: linear-gradient(135deg, #6366f1, #4338ca);
            margin: 0 auto;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--card-color);
        }

        /* Responsif Mobile */
        @media (max-width: 768px) {
            .content-area { margin-left: 0 !important; padding: 15px; }
        }
    </style>
</head>
<body class="<?= (isset($_COOKIE['mode']) && $_COOKIE['mode'] == 'dark') ? 'dark' : '' ?>">

    <?php include 'navbar.php'; ?>

    <div class="content-area">

        <div class="mb-5 mt-2">
            <h2 class="fw-bold" style="color: var(--text-color);">Konfigurasi Akun</h2>
            <p class="text-muted">Atur identitas digital dan keamanan akses Anda.</p>
        </div>

        <div class="container-fluid p-0">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="row g-4">

                    <div class="col-lg-8">
                        <div class="card-custom">
                            <div class="row align-items-center mb-4">
                                <div class="col-md-4 text-center">
                                    <div class="profile-frame shadow-lg">
                                        <?php $path = (!empty($data['foto'])) ? 'profil/'.$data['foto'] : 'profil/default-user.png'; ?>
                                        <img src="<?= $path ?>" id="previewImg" class="profile-img">
                                    </div>
                                    <label for="fotoInput" class="btn btn-sm mt-3 fw-bold text-primary">
                                        <i class="fas fa-image me-1"></i> Ganti Foto
                                    </label>
                                    <input type="file" name="foto" id="fotoInput" class="d-none" onchange="previewFile()">
                                </div>
                                <div class="col-md-8 border-start border-light-subtle">
                                    <div class="px-3">
                                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($data['username']) ?></h5>
                                        <span class="badge bg-indigo-500 rounded-pill"><?= strtoupper($data['status']) ?></span>
                                        <p class="small text-muted mt-2 mb-0">Pastikan menggunakan foto wajah yang jelas untuk mempermudah verifikasi laporan.</p>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4 opacity-10">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-bold text-uppercase opacity-75">Username</label>
                                    <input type="text" name="username" class="form-control form-control-custom" value="<?= htmlspecialchars($data['username']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-bold text-uppercase opacity-75">Password</label>
                                    <input type="password" name="password" class="form-control form-control-custom" value="<?= htmlspecialchars($data['password']) ?>" required>
                                </div>
                            </div>

                            <div class="mt-4">
                                <button type="submit" name="update" class="btn btn-primary w-100 py-3 fw-bold shadow-lg" style="background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); border: none; border-radius: 15px;">
                                    SIMPAN PERUBAHAN
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card-custom">
                            <h6 class="fw-bold mb-4"><i class="fas fa-info-circle me-2"></i>Status Profil</h6>
                            
                            <div class="p-3 rounded-4 mb-3" style="background: rgba(99, 102, 241, 0.1);">
                                <small class="d-block text-muted">ID Terdaftar</small>
                                <span class="fw-bold h5">#<?= $data['id_user'] ?></span>
                            </div>

                            <div class="p-3 rounded-4 mb-4" style="background: rgba(16, 185, 129, 0.1);">
                                <small class="d-block text-muted">Keanggotaan Sejak</small>
                                <span class="fw-bold">Warga Aktif</span>
                            </div>

                            <h6><sub><strong>Butuh Bantuan?</strong></sub></h6><br>
                            <div class="d-flex gap-2">
                                <a href="https://wa.link/j03iw0" class="btn btn-light border flex-grow-1 rounded-3 py-2">
                                    <i class="fab fa-whatsapp text-success"></i>
                                </a>
                                <a href="https://ig.me/m/ach_zidni" class="btn btn-light border flex-grow-1 rounded-3 py-2">
                                    <i class="fab fa-instagram text-danger"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <script>
        // Fungsi Preview Gambar
        function previewFile() {
            const preview = document.getElementById('previewImg');
            const file = document.getElementById('fotoInput').files[0];
            const reader = new FileReader();
            reader.onloadend = function () { preview.src = reader.result; }
            if (file) { reader.readAsDataURL(file); }
        }

        // Script tambahan agar halaman mengikuti mode dari sidebar secara instant
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.attributeName === 'class') {
                    // Update tampilan pengaturan jika body class berubah
                }
            });
        });
        observer.observe(document.body, { attributes: true });
    </script>
</body>
</html>
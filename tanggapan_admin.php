<?php
include "koneksi.php";
session_start();

// 1. SET TIMEZONE
date_default_timezone_set('Asia/Jakarta'); 
mysqli_query($conn, "SET time_zone = '+07:00'");

// Proteksi Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php?pesan=belum_login");
    exit();
}

$id_user_session = $_SESSION['id'];
$role_session = $_SESSION['role'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tanggapan Admin | DesaDigital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        function checkTheme() {
            if (localStorage.getItem("mode") === "dark") {
                document.documentElement.classList.add("dark");
            } else {
                document.documentElement.classList.remove("dark");
            }
        }
        checkTheme();
    </script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        
        :root {
            --warna-teks-utama: #0f172a !important; 
            --warna-teks-sub: #475569 !important;   
            --bg-area: #f1f5f9;
        }

        html.dark {
            --warna-teks-utama: #ffffff !important; 
            --warna-teks-sub: #94a3b8 !important;   
            --bg-area: #0f172a;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-area); }

        .content-area { 
            margin-left: 260px; 
            padding: 40px; 
            min-height: 100vh; 
            transition: all 0.3s ease;
        }

        .force-text-main { color: var(--warna-teks-utama) !important; }
        .force-text-sub { color: var(--warna-teks-sub) !important; }

        .card-table { 
            background-color: #ffffff; 
            border-radius: 16px; 
            border: 1px solid #e2e8f0; 
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        
        html.dark .card-table { 
            background-color: #1e293b; 
            border-color: #334155; 
        }

        .judul-tabel-putih {
            color: #ffffff !important;
            text-shadow: 0px 1px 2px rgba(0,0,0,0.1);
        }

        .btn-aksi {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .btn-aksi:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        .thumb-img { width: 45px; height: 45px; object-fit: cover; border-radius: 10px; cursor: pointer; transition: 0.3s; }
        .thumb-img:hover { transform: scale(1.1); }

        /* Style Modal Pop-up */
        #mediaModal {
            display: none; 
            position: fixed; 
            z-index: 999; 
            padding-top: 50px; 
            left: 0; top: 0; 
            width: 100%; height: 100%; 
            background-color: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(8px);
        }
        #imgPreview {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 80vh;
            border-radius: 16px;
        }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        @media (max-width: 1024px) { .content-area { margin-left: 0; padding: 20px; } }
    </style>
</head>
<body class="antialiased">

    <?php include "navbar.php"; ?>

    <div class="content-area">
        <div class="mb-10">
            <h2 class="text-3xl font-extrabold force-text-main">Tanggapan Admin</h2>
            <p class="font-medium force-text-sub">Daftar laporan yang telah berstatus <span class="text-emerald-500 font-bold">Selesai</span> atau <span class="text-red-500 font-bold">Ditolak</span>.</p>
        </div>

        <div class="card-table overflow-hidden">
            <div class="overflow-x-auto no-scrollbar">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-700 dark:bg-slate-800 border-b border-slate-600">
                        <tr class="text-[11px] uppercase font-bold tracking-widest judul-tabel-putih">
                            <th class="px-6 py-4">Pelapor</th>
                            <th class="px-6 py-4">Laporan</th>
                            <th class="px-6 py-4 text-center">Media</th>
                            <th class="px-6 py-4">Tanggapan</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php
                        if ($role_session == 'admin') {
                            $q_sql = "SELECT pengaduan.*, pelapor.nama as nama_pelapor FROM pengaduan LEFT JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor WHERE status IN ('Selesai', 'Ditolak') ORDER BY id_pengaduan DESC";
                        } else {
                            $q_sql = "SELECT pengaduan.*, pelapor.nama as nama_pelapor FROM pengaduan JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor WHERE pelapor.id_user = '$id_user_session' AND status IN ('Selesai', 'Ditolak') ORDER BY id_pengaduan DESC";
                        }
                        
                        $res = mysqli_query($conn, $q_sql);
                        if (mysqli_num_rows($res) == 0) {
                            echo "<tr><td colspan='6' class='px-6 py-10 text-center force-text-sub italic'>Belum ada riwayat tanggapan.</td></tr>";
                        }

                        while($row = mysqli_fetch_assoc($res)) :
                            $status = $row['status'];
                            $badge = ($status == 'Selesai') ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white';
                            ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-6 py-5">
                                    <div class="text-sm font-bold force-text-main"><?= $row['nama_pelapor'] ?? 'Admin/Sistem' ?></div>
                                    <div class="text-[10px] text-slate-400 font-medium uppercase">ID: #<?= $row['id_pengaduan'] ?></div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="text-[10px] font-extrabold text-indigo-600 dark:text-indigo-400 uppercase mb-1"><?= $row['jenis_pengaduan'] ?></div>
                                    <div class="text-[12px] force-text-main italic line-clamp-1 w-40">"<?= $row['isi_pengaduan'] ?>"</div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <?php if($row['foto'] && file_exists("uploads/".$row['foto'])): ?>
                                        <img src="uploads/<?= $row['foto'] ?>" onclick="showMedia(this.src)" class="thumb-img border border-slate-200 mx-auto" title="Klik untuk memperbesar">
                                    <?php else: ?>
                                        <span class="text-[10px] text-slate-300 italic">No Media</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-700 w-56">
                                        <p class="text-[11px] force-text-main italic font-medium">"<?= $row['tanggapan'] ?: 'Tidak ada tanggapan tertulis.' ?>"</p>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase <?= $badge ?>"><?= $status ?></span>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="flex justify-center">
                                        <?php if ($status !== 'Ditolak') : ?>
                                            <a href="print_tanggapan.php?id=<?= $row['id_pengaduan'] ?>" target="_blank" class="btn-aksi bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                                                <i class="fa-solid fa-print text-sm"></i>
                                            </a>
                                        <?php else : ?>
                                            <span class="text-[9px] font-bold italic text-red-500 uppercase">Rejected</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="mediaModal" onclick="closeMedia()" class="flex items-center justify-center">
        <span class="absolute top-5 right-10 text-white text-4xl font-bold cursor-pointer">&times;</span>
        <img id="imgPreview" class="shadow-2xl border-4 border-white/10">
    </div>

    <script>
        function showMedia(src) {
            const modal = document.getElementById("mediaModal");
            const img = document.getElementById("imgPreview");
            modal.style.display = "flex";
            img.src = src;
        }

        function closeMedia() {
            document.getElementById("mediaModal").style.display = "none";
        }

        setInterval(() => {
            const currentMode = localStorage.getItem("mode");
            const hasDarkClass = document.documentElement.classList.contains("dark");
            if (currentMode === "dark" && !hasDarkClass) {
                document.documentElement.classList.add("dark");
            } else if (currentMode !== "dark" && hasDarkClass) {
                document.documentElement.classList.remove("dark");
            }
        }, 100);
    </script>
    <footer class="mt-12 text-center text-slate-400 text-[10px] font-bold uppercase tracking-[0.4em]">
        &copy; 2026 DesaDigital Ecosystem · Achmad Zidni
    </footer>
</body>
</html>
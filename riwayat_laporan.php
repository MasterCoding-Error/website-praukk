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
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : 'Semua';

// --- FIX ERROR: DEFINISIKAN WHERE SQL ---
$where_clause = [];
if ($role_session != 'admin') { 
    $where_clause[] = "pelapor.id_user = '$id_user_session'"; 
}
if ($filter_status != 'Semua') { 
    $where_clause[] = "pengaduan.status = '$filter_status'"; 
}
$where_sql = count($where_clause) > 0 ? "WHERE " . implode(" AND ", $where_clause) : "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Laporan | DesaDigital</title>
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

        /* Styling Judul Tabel Putih */
        .judul-tabel-putih {
            color: #ffffff !important;
            text-shadow: 0px 1px 2px rgba(0,0,0,0.1);
        }

        /* Styling Tombol Aksi */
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

        .no-scrollbar::-webkit-scrollbar { display: none; }
        @media (max-width: 1024px) { .content-area { margin-left: 0; padding: 20px; } }
    </style>
</head>
<body class="antialiased">

    <?php include "navbar.php"; ?>

    <div class="content-area">
        <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div>
                <h2 class="text-3xl font-extrabold force-text-main">Riwayat Laporan</h2>
                <p class="font-medium force-text-sub">Pantau dan cetak seluruh riwayat pengaduan warga.</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <form method="GET">
                    <select name="filter_status" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white text-sm rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-indigo-500 shadow-sm">
                        <option value="Semua" <?= $filter_status == 'Semua' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Antri" <?= $filter_status == 'Antri' ? 'selected' : '' ?>>Antri</option>
                        <option value="Proses" <?= $filter_status == 'Proses' ? 'selected' : '' ?>>Proses</option>
                        <option value="Selesai" <?= $filter_status == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                        <option value="Ditolak" <?= $filter_status == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </form>
                <a href="cetak_masal.php?status=<?= $filter_status ?>" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl transition-all shadow-md text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-print"></i> Cetak Semua
                </a>
            </div>
        </div>

        <div class="card-table overflow-hidden">
            <div class="overflow-x-auto no-scrollbar">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-700 dark:bg-slate-800 border-b border-slate-600">
                        <tr class="text-[11px] uppercase font-bold tracking-widest judul-tabel-putih">
                            <th class="px-6 py-4">Info Pelapor</th>
                            <th class="px-6 py-4">Isi Laporan</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4">Waktu</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php
                        $q_sql = "SELECT pengaduan.*, pelapor.nama as nama_pelapor FROM pengaduan LEFT JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor $where_sql ORDER BY id_pengaduan DESC";
                        $res = mysqli_query($conn, $q_sql);

                        while($row = mysqli_fetch_assoc($res)) :
                            $status = $row['status'];
                            $badge = "bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300";
                            if($status == 'Selesai') $badge = "bg-emerald-500 text-white shadow-sm";
                            if($status == 'Ditolak') $badge = "bg-red-500 text-white shadow-sm";
                            if($status == 'Antri') $badge = "bg-amber-500 text-white shadow-sm";
                            ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-6 py-5">
                                    <div class="text-sm font-bold force-text-main"><?= $row['nama_pelapor'] ?></div>
                                    <div class="text-[10px] text-slate-400 font-medium uppercase">ID: #<?= $row['id_pengaduan'] ?></div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="text-[10px] font-extrabold text-indigo-600 dark:text-indigo-400 uppercase mb-1"><?= $row['jenis_pengaduan'] ?></div>
                                    <div class="text-[13px] force-text-main italic line-clamp-1">"<?= $row['isi_pengaduan'] ?>"</div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase <?= $badge ?>"><?= $status ?></span>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="text-[11px] font-bold force-text-main"><?= date('d M Y', strtotime($row['tgl_pengaduan'])) ?></div>
                                    <div class="text-[10px] text-slate-400"><?= date('H:i', strtotime($row['tgl_pengaduan'])) ?> WIB</div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="flex justify-center">
                                        <?php if ($status == 'Selesai') : ?>
                                            <a href="cetak_masal.php?id=<?= $row['id_pengaduan'] ?>" 
                                               target="_blank" 
                                               class="btn-aksi bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                                               <i class="fa-solid fa-print text-sm"></i>
                                           </a>
                                       <?php else : ?>
                                        <div class="flex flex-col items-center gap-1">
                                            <?php if($status == 'Antri' || $status == 'Proses') : ?>
                                                <i class="fa-solid fa-clock-rotate-left text-amber-500 text-sm animate-pulse"></i>
                                                <span class="text-[8px] font-bold text-amber-600 uppercase tracking-tighter">Proses</span>
                                            <?php else : ?>
                                                <i class="fa-solid fa-circle-xmark text-red-400 text-sm"></i>
                                                <span class="text-[8px] font-bold text-red-500 uppercase tracking-tighter">Ditolak</span>
                                            <?php endif; ?>
                                        </div>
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

<script>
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
</body>
</html>
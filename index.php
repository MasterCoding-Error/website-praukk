<?php
session_start();

// Verifikasi Keamanan
if (($_SESSION['status'] ?? '') != "login") {
    header("location:login.php?pesan=belum_login");
    exit; 
}

include 'koneksi.php';

// Variabel Identitas
$role = $_SESSION['role'];
$username = $_SESSION['username'];
$user_id = $_SESSION['id_pelapor'] ?? 0;
$id_login = $_SESSION['id']; // ID dari tabel user

// --- UPDATE: AMBIL DATA USER (FOTO & NAMA) ---
$query_user = mysqli_query($conn, "SELECT foto FROM user WHERE id_user = '$id_login'");
$data_user = mysqli_fetch_assoc($query_user);
$foto_profil = $data_user['foto'] ?? '';

// Logika Nama Display
$nama_display = $username; 
if ($role == 'pelapor') {
    $query_identitas = mysqli_query($conn, "SELECT nama FROM pelapor WHERE id_pelapor = '$user_id'");
    $data_identitas = mysqli_fetch_assoc($query_identitas);
    if ($data_identitas) {
        $nama_display = $data_identitas['nama'];
    }
} else {
    $nama_display = "Administrator";
}

// Tentukan Path Foto Profil
if (!empty($foto_profil) && file_exists("profil/" . $foto_profil)) {
    $path_foto = "profil/" . $foto_profil;
} else {
    $path_foto = "https://ui-avatars.com/api/?name=" . urlencode($nama_display) . "&background=6366f1&color=fff";
}
// --------------------------------------------------

// LOGIKA DATA BERDASARKAN ROLE
if ($role == 'admin') {
    // Statistik Admin (Global)
    $q_total    = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan");
    $q_antri    = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'Antri'");
    $q_proses   = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'Proses'");
    $q_selesai  = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'Selesai'");
    $q_ditolak  = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'Ditolak'");
    $q_warga    = mysqli_query($conn, "SELECT COUNT(*) as total FROM pelapor");
    
    // Recent Reports Admin (Semua Warga)
    $query_recent = "SELECT pengaduan.*, pelapor.nama FROM pengaduan 
    JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
    ORDER BY tgl_pengaduan DESC LIMIT 5";
} else {
    // Statistik Pelapor (Hanya milik dia sendiri)
    $q_antri    = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pelapor = '$user_id' AND status = 'Antri'");
    $q_proses   = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pelapor = '$user_id' AND status = 'Proses'");
    $q_selesai  = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pelapor = '$user_id' AND status = 'Selesai'");
    $q_ditolak  = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pelapor = '$user_id' AND status = 'Ditolak'");
    
    // Recent Reports Pelapor (Hanya miliknya)
    $query_recent = "SELECT pengaduan.*, pelapor.nama FROM pengaduan 
    JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
    WHERE pengaduan.id_pelapor = '$user_id'
    ORDER BY tgl_pengaduan DESC LIMIT 5";
}

// Fetching Data
if ($role == 'admin') {
    $total   = mysqli_fetch_assoc($q_total)['total'] ?? 0;
    $warga   = mysqli_fetch_assoc($q_warga)['total'] ?? 0;
}
$antri   = mysqli_fetch_assoc($q_antri)['total'] ?? 0;
$proses  = mysqli_fetch_assoc($q_proses)['total'] ?? 0;
$selesai = mysqli_fetch_assoc($q_selesai)['total'] ?? 0;
$ditolak = mysqli_fetch_assoc($q_ditolak)['total'] ?? 0;

$recent_reports = mysqli_query($conn, $query_recent);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard <?= ucfirst($role); ?> - DesaDigital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            transition: all 0.3s ease;
        }

        .main-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            min-height: 100vh;
            padding: 40px;
        }

        body.dark { background-color: #0f172a; }
        body.dark .main-content { background-color: #0f172a; }
        body.dark .glass-card { background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.05); color: white; }
        
        .glass-card {
            background: white;
            border: 1px solid #f1f5f9;
            backdrop-filter: blur(10px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .role-badge {
            background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .hero-gradient {
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
        }

        nav.sidebar.close ~ .main-content {
            margin-left: 78px;
            width: calc(100% - 78px);
        }
    </style>
</head>
<body class="bg-[#f8fafc]">

    <?php include 'navbar.php'; ?>

    <main class="main-content transition-all duration-300">

        <header class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-3xl font-extrabold text-slate-800 tracking-tight body.dark:text-white transition-colors">
                    <?= ($role == 'admin') ? 'Dashboard' : 'Halo, ' . $nama_display . ' 👋'; ?>
                </h2>
                <p class="text-slate-400 text-sm mt-1">
                    <?= ($role == 'admin') ? 'Pantau statistik infrastruktur desa secara real-time.' : 'Selamat datang di portal layanan pengaduan warga.'; ?>
                </p>
            </div>
            
            <div class="flex items-center space-x-4 glass-card p-2 pr-5 rounded-2xl shadow-sm">
                <img src="<?= $path_foto; ?>" class="w-10 h-10 rounded-xl shadow-md border-2 border-white object-cover">
                <div class="text-left">
                    <p class="text-sm font-bold text-slate-800 leading-none"><?= $nama_display; ?></p>
                    <span class="text-[9px] text-white font-black uppercase tracking-widest role-badge px-2 py-0.5 rounded-md mt-1 inline-block">
                        <?= $role; ?>
                    </span>
                </div>
            </div>
        </header>

        <?php if ($role == 'pelapor'): ?>
            <div class="hero-gradient rounded-[32px] p-8 mb-10 relative overflow-hidden shadow-2xl shadow-indigo-900/20">
                <div class="relative z-10 flex justify-between items-center">
                    <div class="max-w-md">
                        <h1 class="text-2xl font-bold text-white mb-2">Punya keluhan di lingkungan sekitar?</h1>
                        <p class="text-indigo-200 text-sm mb-6">Laporan Anda sangat berarti untuk kemajuan desa kita. Sampaikan aspirasi Anda secara aman dan transparan.</p>
                        <a href="laporan_masuk.php?open_modal=true" class="inline-flex items-center gap-2 bg-white text-indigo-900 px-6 py-3 rounded-xl font-bold text-sm hover:bg-indigo-50 transition-all active:scale-95 shadow-lg">
                            <i class="fas fa-plus-circle"></i> Buat Laporan Baru
                        </a>
                    </div>
                    <div class="hidden md:block opacity-20">
                        <i class="fas fa-bullhorn text-[120px] text-white -rotate-12"></i>
                    </div>
                </div>
                <div class="absolute top-[-20px] right-[-20px] w-40 h-40 bg-white/5 rounded-full"></div>
                <div class="absolute bottom-[-40px] left-[20%] w-60 h-60 bg-white/5 rounded-full"></div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-<?= ($role == 'admin') ? '6' : '4'; ?> gap-4 mb-10">

            <?php if ($role == 'admin'): ?>
                <div class="glass-card p-5 rounded-[24px] hover:shadow-xl transition-all group">
                    <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center mb-3">
                        <i class="fas fa-file-alt text-sm"></i>
                    </div>
                    <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">Total Masuk</p>
                    <h3 class="text-2xl font-black text-slate-800 mt-1"><?= $total; ?></h3>
                </div>
            <?php endif; ?>

            <div class="glass-card p-5 rounded-[24px] border-b-4 border-amber-400 hover:shadow-xl transition-all">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center mb-3">
                    <i class="fas fa-clock text-sm"></i>
                </div>
                <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">Menunggu</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1"><?= $antri; ?></h3>
            </div>

            <div class="glass-card p-5 rounded-[24px] border-b-4 border-blue-400 hover:shadow-xl transition-all">
                <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center mb-3">
                    <i class="fas fa-sync text-sm"></i>
                </div>
                <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">Proses</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1"><?= $proses; ?></h3>
            </div>

            <div class="glass-card p-5 rounded-[24px] border-b-4 border-emerald-400 hover:shadow-xl transition-all">
                <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center mb-3">
                    <i class="fas fa-check-circle text-sm"></i>
                </div>
                <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">Tuntas</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1"><?= $selesai; ?></h3>
            </div>

            <div class="glass-card p-5 rounded-[24px] border-b-4 border-rose-400 hover:shadow-xl transition-all">
                <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center mb-3">
                    <i class="fas fa-times-circle text-sm"></i>
                </div>
                <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">Ditolak</p>
                <h3 class="text-2xl font-black text-slate-800 mt-1"><?= $ditolak; ?></h3>
            </div>

            <?php if ($role == 'admin'): ?>
                <div class="glass-card p-5 rounded-[24px] border-b-4 border-indigo-500 hover:shadow-xl transition-all">
                    <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center mb-3">
                        <i class="fas fa-users text-sm"></i>
                    </div>
                    <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">Total Warga</p>
                    <h3 class="text-2xl font-black text-slate-800 mt-1"><?= $warga; ?></h3>
                </div>
            <?php endif; ?>

        </div>

        <div class="glass-card rounded-[32px] shadow-sm overflow-hidden border border-slate-100">
            <div class="p-8 border-b border-slate-50 flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-slate-800 text-lg"><?= ($role == 'admin') ? 'Aktivitas Laporan Terbaru' : 'Riwayat Laporan Anda'; ?></h3>
                    <p class="text-xs text-slate-400 mt-1">Menampilkan 5 data terakhir dalam sistem.</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="flex -space-x-2">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                    </div>
                    <span class="text-[10px] text-slate-400 uppercase font-black tracking-widest">Live Monitor</span>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-black tracking-[0.2em] border-b border-slate-100">
                        <tr>
                            <th class="px-8 py-5">Identitas</th>
                            <th class="px-8 py-5">Klasifikasi</th>
                            <th class="px-8 py-5">Substansi Laporan</th>
                            <th class="px-8 py-5">Waktu Muncul</th>
                            <th class="px-8 py-5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php while($row = mysqli_fetch_assoc($recent_reports)): ?>
                            <tr class="hover:bg-indigo-50/30 transition-all cursor-default">
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center font-bold text-sm shadow-lg shadow-indigo-200">
                                            <?= strtoupper(substr($row['nama'] ?? '?', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <span class="font-bold text-slate-700 block text-sm"><?= $row['nama']; ?></span>
                                            <span class="text-[10px] text-slate-400 font-medium tracking-tight">Verified Resident</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="text-indigo-600 font-bold text-[10px] bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100 uppercase">
                                        <?= $row['kategori']; ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-xs text-slate-500 font-medium max-w-[250px] truncate leading-relaxed">
                                        <?= $row['isi_pengaduan']; ?>
                                    </p>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="text-slate-600 font-bold text-xs"><?= date('d M Y', strtotime($row['tgl_pengaduan'])); ?></div>
                                    <div class="text-[10px] text-slate-400 font-medium">Recorded at system</div>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <?php 
                                    $badge = "bg-slate-100 text-slate-500";
                                    if($row['status'] == 'Selesai') $badge = "bg-emerald-100 text-emerald-700 shadow-sm shadow-emerald-100";
                                    if($row['status'] == 'Antri') $badge = "bg-amber-100 text-amber-700 shadow-sm shadow-amber-100";
                                    if($row['status'] == 'Proses') $badge = "bg-blue-100 text-blue-700 shadow-sm shadow-blue-100";
                                    if($row['status'] == 'Ditolak') $badge = "bg-rose-100 text-rose-700 shadow-sm shadow-rose-100";
                                    ?>
                                    <span class="px-4 py-1.5 rounded-xl text-[9px] font-black uppercase tracking-widest <?= $badge; ?>">
                                        <?= $row['status']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="p-6 bg-slate-50/50 flex justify-center">
                <a href="<?= ($role == 'admin') ? 'laporan_masuk.php' : 'riwayat_laporan.php'; ?>" class="group flex items-center gap-2 text-xs font-black text-indigo-600 hover:text-indigo-800 uppercase tracking-widest transition-all">
                    Lihat Seluruh Arsip <i class="fas fa-chevron-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
                </a>
            </div>
        </div>
        
        <footer class="mt-12 text-center text-slate-400 text-[10px] font-bold uppercase tracking-[0.4em]">
            &copy; 2026 DesaDigital Ecosystem · Achmad Zidni
        </footer>
    </main>

</body>
</html>
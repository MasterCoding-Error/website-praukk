<?php
include "koneksi.php";
session_start();

// 1. SET TIMEZONE & SINKRONISASI DATABASE
date_default_timezone_set('Asia/Jakarta'); 
mysqli_query($conn, "SET time_zone = '+07:00'");

// Proteksi Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php?pesan=belum_login");
    exit();
}

$id_user_session = $_SESSION['id'];
$role_session = $_SESSION['role'];

// Ambil Nama & ID Pelapor untuk auto-fill (Warga)
$q_identitas = mysqli_query($conn, "SELECT id_pelapor, nama FROM pelapor WHERE id_user = '$id_user_session'");
$data_identitas = mysqli_fetch_assoc($q_identitas);
$id_pelapor_session = $data_identitas['id_pelapor'] ?? 0;
$nama_pelapor_session = $data_identitas['nama'] ?? '';

// ==========================================
// LOGIKA BACKEND (Hanya dijalankan jika file dipanggil langsung sebagai proses)
// ==========================================
if (isset($_GET['aksi'])) {
    $aksi = $_GET['aksi'];

    if (!file_exists('uploads')) {
        mkdir('uploads', 0777, true);
    }

    switch ($aksi) {
        case 'tambah':
        $jenis = mysqli_real_escape_string($conn, $_POST['jenis_pengaduan']);
        $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
        $isi = mysqli_real_escape_string($conn, $_POST['isi_pengaduan']);
        $tgl_lapor = date('Y-m-d H:i:s'); 
        $tgl_kejadian = mysqli_real_escape_string($conn, $_POST['tgl_kejadian']);
        $id_pelapor = ($role_session == 'admin') ? 0 : $id_pelapor_session;

        $nama_file_db = ""; 
        if (!empty($_FILES['foto']['name'])) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $nama_file_db = time() . "_" . $id_user_session . "." . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], "uploads/" . $nama_file_db);
        }

        $q = "INSERT INTO pengaduan (id_pelapor, tgl_pengaduan, tgl_kejadian, jenis_pengaduan, isi_pengaduan, status, kategori, foto) 
        VALUES ('$id_pelapor', '$tgl_lapor', '$tgl_kejadian', '$jenis', '$isi', 'Antri', '$kategori', '$nama_file_db')";
        
        if (mysqli_query($conn, $q)) header("location:laporan_masuk.php?pesan=tambah_sukses");
        break;

        case 'edit':
        $id = mysqli_real_escape_string($conn, $_POST['id_pengaduan']);
        
        if ($role_session == 'admin') {
            $status = $_POST['status'];
            $tanggapan = mysqli_real_escape_string($conn, $_POST['tanggapan']);
            $q = "UPDATE pengaduan SET status='$status', tanggapan='$tanggapan', dilihat_pelapor=0 WHERE id_pengaduan='$id'";
        } else {
            $cek = mysqli_query($conn, "SELECT status, foto FROM pengaduan WHERE id_pengaduan = '$id' AND id_pelapor = '$id_pelapor_session'");
            $dt = mysqli_fetch_assoc($cek);
            
            if (!$dt || $dt['status'] != 'Antri') {
                header("location:laporan_masuk.php?pesan=akses_ditolak");
                exit();
            }

            $jenis = mysqli_real_escape_string($conn, $_POST['jenis_pengaduan']);
            $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
            $isi = mysqli_real_escape_string($conn, $_POST['isi_pengaduan']);
            $tgl_kejadian = mysqli_real_escape_string($conn, $_POST['tgl_kejadian']);

            $update_foto_sql = "";
            if (!empty($_FILES['foto']['name'])) {
                $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                $nama_file_baru = time() . "_" . $id_user_session . "." . $ext;
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], "uploads/" . $nama_file_baru)) {
                    $update_foto_sql = ", foto='$nama_file_baru'";
                    if (!empty($dt['foto']) && file_exists("uploads/" . $dt['foto'])) {
                        unlink("uploads/" . $dt['foto']);
                    }
                }
            }
            $q = "UPDATE pengaduan SET jenis_pengaduan='$jenis', kategori='$kategori', isi_pengaduan='$isi', tgl_kejadian='$tgl_kejadian' $update_foto_sql WHERE id_pengaduan='$id'";
        }

        if (mysqli_query($conn, $q)) header("location:laporan_masuk.php?pesan=update_sukses");
        break;

        case 'hapus':
        $id = mysqli_real_escape_string($conn, $_GET['id']);
        $res_foto = mysqli_query($conn, "SELECT foto FROM pengaduan WHERE id_pengaduan = '$id'");
        $data_foto = mysqli_fetch_assoc($res_foto);
        if ($data_foto && !empty($data_foto['foto'])) {
            if (file_exists("uploads/" . $data_foto['foto'])) unlink("uploads/" . $data_foto['foto']);
        }

        $where_clause = ($role_session == 'admin') ? "WHERE id_pengaduan = '$id'" : "WHERE id_pengaduan = '$id' AND id_pelapor = '$id_pelapor_session' AND status = 'Antri'";
        mysqli_query($conn, "DELETE FROM pengaduan $where_clause");
        header("location:laporan_masuk.php?pesan=hapus_sukses");
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Masuk | DesaDigital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; transition: background-color 0.3s; }
        .content-area { margin-left: 260px; padding: 40px; min-height: 100vh; }
        
        .dark body { background-color: #0f172a; color: #f8fafc; }
        .dark .card-table { background: #1e293b; border-color: #334155; }
        .dark .input-field { background: #0f172a; border-color: #334155; color: white; }
        
        .card-table { background: white; border-radius: 24px; box-shadow: 0 4px 25px rgba(0, 0, 0, 0.03); border: 1px solid #f1f5f9; transition: 0.3s; }
        .input-field { background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 16px; border-radius: 12px; width: 100%; outline: none; transition: 0.3s; }
        .input-field:focus { border-color: #6366f1; box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1); }
        .thumb-img { width: 45px; height: 45px; object-fit: cover; border-radius: 10px; cursor: pointer; transition: 0.3s; }
        .thumb-img:hover { transform: scale(1.1); }
        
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
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .close-media {
            position: absolute;
            top: 20px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        @media (max-width: 1024px) { .content-area { margin-left: 0; padding: 20px; } }
    </style>
</head>
<body class="bg-[#f8fafc] text-slate-800">

    <?php include "navbar.php"; ?>

    <div class="content-area">
        <div class="flex flex-wrap justify-between items-center mb-10 gap-4">
            <div>
                <h2 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">
                    <?php echo ($role_session === 'admin') ? 'Laporan Masuk' : 'Laporan Saya'; ?>
                </h2>
                <div class="flex items-center gap-2 mt-1">
                    <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                    <p id="realtime_clock" class="text-indigo-600 dark:text-indigo-400 font-bold text-sm tracking-widest">00:00:00 WIB</p>
                </div>
            </div>
            <button id="tombolBukaModalLaporan" onclick="openModal('modalTambahLaporan')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-xl font-bold text-sm flex items-center gap-2 transition-all shadow-lg shadow-indigo-200 dark:shadow-none btn-tambah">
                <i class="fas fa-plus"></i> Buat Laporan
            </button>
        </div>

        <div class="card-table overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-slate-400 dark:text-slate-500 text-[10px] uppercase font-black tracking-widest border-b border-slate-100 dark:border-slate-700">
                        <tr>
                            <th class="px-6 py-4">Pelapor</th>
                            <th class="px-6 py-4">Informasi Laporan</th>
                            <th class="px-6 py-4">Waktu Lapor</th>
                            <th class="px-6 py-4">Media</th>
                            <th class="px-6 py-4">Kategori</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700">
                        <?php
                        if ($role_session == 'admin') {
                            $q_sql = "SELECT pengaduan.*, pelapor.nama as nama_pelapor 
                            FROM pengaduan 
                            LEFT JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
                            WHERE status NOT IN ('Selesai', 'Ditolak') 
                            ORDER BY id_pengaduan DESC";
                        } else {
                            $q_sql = "SELECT pengaduan.*, pelapor.nama as nama_pelapor 
                            FROM pengaduan 
                            JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
                            WHERE pelapor.id_user = '$id_user_session' 
                            AND status NOT IN ('Selesai', 'Ditolak') 
                            ORDER BY id_pengaduan DESC";
                        }
                        
                        $res = mysqli_query($conn, $q_sql);
                        while($row = mysqli_fetch_assoc($res)) :
                            $status_color = match($row['status']) {
                                'Antri' => 'bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400',
                                'Proses' => 'bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400',
                                'Selesai' => 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400',
                                'Ditolak' => 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400',
                                default => 'bg-slate-50 dark:bg-slate-900/30 text-slate-600 dark:text-slate-400'
                            };
                            ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-colors group">
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-900/50 text-indigo-500 flex items-center justify-center font-bold text-xs uppercase">
                                            <?= substr($row['nama_pelapor'] ?? 'A', 0, 1) ?>
                                        </div>
                                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-300"><?= $row['nama_pelapor'] ?? 'Admin/Sistem' ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <p class="font-bold text-slate-800 dark:text-slate-200 text-sm mb-1"><?= $row['jenis_pengaduan'] ?></p>
                                    <div class="flex gap-3 text-[11px] text-slate-400 dark:text-slate-500">
                                        <span><i class="far fa-calendar-times mr-1"></i> <?= date('d/m/y', strtotime($row['tgl_kejadian'])) ?></span>
                                        <span class="line-clamp-1 w-32"><?= $row['isi_pengaduan'] ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300"><?= date('d M Y', strtotime($row['tgl_pengaduan'])) ?></span>
                                        <span class="text-[10px] text-indigo-500 dark:text-indigo-400 font-medium"><?= date('H:i', strtotime($row['tgl_pengaduan'])) ?> WIB</span>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <?php if(!empty($row['foto']) && file_exists("uploads/".$row['foto'])): ?>
                                    <img src="uploads/<?= $row['foto'] ?>" 
                                    onclick="showMedia(this.src)" 
                                    class="thumb-img border border-slate-200 dark:border-slate-700" 
                                    title="Klik untuk memperbesar"
                                    onerror="this.src='https://placehold.co/100x100?text=No+Image'">
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-300 dark:text-slate-600 italic">No Media</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-5">
                                <span class="bg-slate-100 dark:bg-slate-800 px-3 py-1 rounded-full text-[10px] font-semibold text-slate-600 dark:text-slate-400"><?= $row['kategori'] ?></span>
                            </td>
                            <td class="px-6 py-5">
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase <?= $status_color ?>"><?= $row['status'] ?></span>
                            </td>
                            <td class="px-6 py-5 text-center">
                                <div class="flex justify-center gap-2">
                                    <button onclick='openEditLaporan(<?= json_encode($row) ?>)' class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 text-slate-400 hover:bg-indigo-600 hover:text-white transition-all shadow-sm">
                                        <i class="fas <?= ($row['status'] == 'Antri' || $role_session == 'admin') ? 'fa-pencil-alt' : 'fa-eye' ?> text-xs"></i>
                                    </button>
                                    
                                    <?php if($row['status'] == 'Antri' || $role_session == 'admin'): ?>
                                        <button onclick="confirmHapus('?aksi=hapus&id=<?= $row['id_pengaduan'] ?>')" class="w-9 h-9 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 text-slate-400 hover:bg-red-500 hover:text-white transition-all shadow-sm">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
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

<div id="modalTambahLaporan" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 w-full max-w-lg rounded-[32px] p-8 shadow-2xl">
        <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white mb-6">Buat <span class="text-indigo-600 dark:text-indigo-400">Laporan</span></h2>
        <form action="laporan_masuk.php?aksi=tambah" method="POST" enctype="multipart/form-data" class="space-y-4">
            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase">Nama Pelapor</label>
                <input type="text" value="<?= ($role_session == 'admin') ? 'ADMIN' : $nama_pelapor_session ?>" class="input-field mb-1 opacity-60" readonly>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase">Tanggal Kejadian</label>
                    <input type="date" name="tgl_kejadian" max="<?= date('Y-m-d') ?>" class="input-field" required>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase">Jenis</label>
                    <select name="jenis_pengaduan" class="input-field" required>
                        <option value="Saran">Saran</option>
                        <option value="Kritik">Kritik</option>
                        <option value="Keluhan">Keluhan</option>
                        <option value="Laporan">Laporan</option>
                    </select>
                </div>
            </div>
            <select name="kategori" class="input-field" required>
                <option value="Infrastruktur">Infrastruktur</option>
                <option value="Keamanan">Keamanan</option>
                <option value="Kebersihan">Kebersihan</option>
                <option value="Sosial">Sosial</option>
            </select>
            <textarea name="isi_pengaduan" placeholder="Detail kejadian..." class="input-field h-32" required></textarea>
            <div class="p-4 border-2 border-dashed border-slate-100 dark:border-slate-700 rounded-2xl">
                <label class="block text-xs font-bold text-slate-400 mb-2 uppercase">Lampiran Foto</label>
                <input type="file" name="foto" accept="image/*" class="text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-600 dark:file:text-indigo-400 hover:file:bg-indigo-100">
            </div>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="closeModal('modalTambahLaporan')" class="px-6 py-3 font-bold text-slate-400">Batal</button>
                <button type="submit" class="bg-indigo-600 text-white px-8 py-3 rounded-2xl font-bold hover:bg-indigo-700 shadow-lg shadow-indigo-200 dark:shadow-none">Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditLaporan" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 w-full max-w-lg rounded-[32px] p-8 shadow-2xl max-h-[90vh] overflow-y-auto">
        <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white mb-6">Detail <span class="text-indigo-600 dark:text-indigo-400">Laporan</span></h2>
        <form action="laporan_masuk.php?aksi=edit" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="id_pengaduan" id="edit_id">
            <div id="user_fields">
                <label class="text-[10px] font-bold text-slate-400 uppercase">Data Laporan</label>
                <input type="date" name="tgl_kejadian" id="edit_tgl" class="input-field mb-2" required>
                <select name="jenis_pengaduan" id="edit_jenis" class="input-field mb-2">
                    <option value="Saran">Saran</option>
                    <option value="Kritik">Kritik</option>
                    <option value="Keluhan">Keluhan</option>
                    <option value="Laporan">Laporan</option>
                </select>
                <select name="kategori" id="edit_kategori" class="input-field mb-2">
                    <option value="Infrastruktur">Infrastruktur</option>
                    <option value="Keamanan">Keamanan</option>
                    <option value="Kebersihan">Kebersihan</option>
                    <option value="Sosial">Sosial</option>
                </select>
                <textarea name="isi_pengaduan" id="edit_isi" class="input-field h-24"></textarea>
                <div id="photo_edit_section">
                    <div id="photo_info" class="mt-2 text-[10px] text-amber-600 font-bold italic">* Upload ulang jika ingin ganti foto</div>
                    <input type="file" name="foto" id="edit_foto_input" accept="image/*" class="mt-2 text-xs text-slate-400">
                </div>
            </div>

            <?php if($role_session == 'admin'): ?>
                <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
                    <label class="text-[10px] font-bold text-indigo-500 uppercase">Respon Admin</label>
                    <select name="status" id="edit_status" class="input-field mb-2 mt-2">
                        <option value="Antri">Antri</option>
                        <option value="Proses">Proses</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                    <textarea name="tanggapan" id="edit_tanggapan" placeholder="Berikan tanggapan..." class="input-field h-24 border-indigo-100 dark:border-slate-700" required></textarea>
                </div>
            <?php else: ?>
                <div id="area_tanggapan" class="hidden p-4 bg-indigo-50 dark:bg-indigo-900/30 rounded-2xl">
                    <p class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 uppercase mb-1">Tanggapan Admin:</p>
                    <p id="txt_tanggapan" class="text-sm text-slate-700 dark:text-slate-300 italic"></p>
                </div>
            <?php endif; ?>

            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="closeModal('modalEditLaporan')" class="px-6 py-3 font-bold text-slate-400">Tutup</button>
                <button type="submit" id="btnSimpan" class="bg-indigo-600 text-white px-8 py-3 rounded-2xl font-bold hover:bg-indigo-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div id="mediaModal" onclick="closeMedia()">
    <span class="close-media">&times;</span>
    <img id="imgPreview">
    <div class="text-center mt-4">
        <p class="text-white font-medium text-sm">Klik di mana saja untuk menutup</p>
    </div>
</div>

<footer class="mt-12 text-center text-slate-400 text-[10px] font-bold uppercase tracking-[0.4em]">
    &copy; 2026 DesaDigital Ecosystem · Achmad Zidni
</footer>

<script>
    // 1. SCRIPT UPDATE (Deteksi Parameter URL untuk buka modal otomatis)
    window.addEventListener('DOMContentLoaded', (event) => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('open_modal')) {
            // Mencoba mencari tombol dengan ID atau class tertentu
            const btnTambah = document.querySelector('#tombolBukaModalLaporan') || document.querySelector('.btn-tambah');
            if (btnTambah) {
                btnTambah.click(); 
            }
        }
    });

    // 2. SCRIPT TEMA & CLOCK
    if (localStorage.getItem('darkMode') === 'enabled' || 
        (!('darkMode' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
} else {
    document.documentElement.classList.remove('dark');
}

function startRealtimeClock() {
    const clockElement = document.getElementById('realtime_clock');
    function update() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        clockElement.innerText = `${h}:${m}:${s} WIB`;
    }
    setInterval(update, 1000);
    update();
}
startRealtimeClock();

    // 3. LOGIKA MODAL & MEDIA
const role = "<?= $role_session ?>";

function showMedia(src) {
    const modal = document.getElementById("mediaModal");
    const img = document.getElementById("imgPreview");
    modal.style.display = "block";
    img.src = src;
}

function closeMedia() {
    const modal = document.getElementById("mediaModal");
    modal.style.display = "none";
}

function openModal(id) {
    const m = document.getElementById(id);
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeModal(id) {
    const m = document.getElementById(id);
    m.classList.add('hidden');
    m.classList.remove('flex');
}

function openEditLaporan(data) {
    document.getElementById('edit_id').value = data.id_pengaduan;
    document.getElementById('edit_tgl').value = data.tgl_kejadian;
    document.getElementById('edit_jenis').value = data.jenis_pengaduan;
    document.getElementById('edit_kategori').value = data.kategori;
    document.getElementById('edit_isi').value = data.isi_pengaduan;

    const btnSimpan = document.getElementById('btnSimpan');
    const photoSection = document.getElementById('photo_edit_section');
    const userFields = document.querySelectorAll('#user_fields input, #user_fields select, #user_fields textarea');

    if (role === 'admin') {
        userFields.forEach(el => el.disabled = true);
        if(photoSection) photoSection.classList.add('hidden');
        document.getElementById('edit_status').value = data.status;
        document.getElementById('edit_tanggapan').value = data.tanggapan || '';
        btnSimpan.innerText = "Kirim Tanggapan";
        btnSimpan.classList.remove('hidden');
    } else {
        if (data.status === 'Antri') {
            userFields.forEach(el => el.disabled = false);
            btnSimpan.innerText = "Simpan Perubahan";
            btnSimpan.classList.remove('hidden');
            if(photoSection) photoSection.classList.remove('hidden');
        } else {
            userFields.forEach(el => el.disabled = true);
            btnSimpan.classList.add('hidden');
            if(photoSection) photoSection.classList.add('hidden');
        }

        const areaTanggapan = document.getElementById('area_tanggapan');
        const txtTanggapan = document.getElementById('txt_tanggapan');
        if (data.tanggapan) {
            areaTanggapan.classList.remove('hidden');
            txtTanggapan.innerText = data.tanggapan;
        } else {
            areaTanggapan.classList.add('hidden');
        }
    }
    openModal('modalEditLaporan');
}

function confirmHapus(url) {
    Swal.fire({
        title: 'Hapus Laporan?',
        text: "File lampiran juga akan dihapus permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#fff',
        color: document.documentElement.classList.contains('dark') ? '#fff' : '#000'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'laporan_masuk.php' + url;
        }
    });
}

    // 4. NOTIFIKASI SWEETALERT
window.onload = function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('pesan')) {
        const p = urlParams.get('pesan');
        const theme = {
            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#fff',
            color: document.documentElement.classList.contains('dark') ? '#fff' : '#000'
        };
        if (p === 'tambah_sukses') Swal.fire({title:'Berhasil!', text:'Laporan telah dikirim.', icon:'success', ...theme});
        if (p === 'update_sukses') Swal.fire({title:'Berhasil!', text:'Data telah diperbarui.', icon:'success', ...theme});
        if (p === 'hapus_sukses') Swal.fire({title:'Terhapus!', text:'Laporan telah dihapus.', icon:'success', ...theme});
        if (p === 'akses_ditolak') Swal.fire({title:'Ditolak!', text:'Laporan sudah diproses.', icon:'error', ...theme});
    }
}
</script>

</body>
</html>
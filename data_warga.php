<?php
include "koneksi.php";

// ==========================================
// LOGIKA BACKEND (PROSES DATA)
// ==========================================
if (isset($_GET['aksi'])) {
    $aksi = $_GET['aksi'];

    switch ($aksi) {
        case 'tambah':
        $nama = $_POST['nama'];
        $nik = $_POST['nik'];
        $alamat = $_POST['alamat'];
        $no_hp = $_POST['no_hp'];
        $email = $_POST['email'] ?? '';
        $jk = $_POST['jk'];
        $tgl_lahir = $_POST['tgl_lahir'];
        
        $final_user = $_POST['username'];
        $final_pass = $_POST['password']; 
        // Hashing dihapus, langsung pakai $final_pass

        if (strlen($nik) !== 16) {
            header("location:data_warga.php?pesan=nik_harus_16_digit");
            exit;
        }

        // Cek duplikasi di tabel pelapor
        $stmt_cek = $conn->prepare("SELECT nik, no_hp, email, username FROM pelapor WHERE nik=? OR no_hp=? OR email=? OR username=?");
        $stmt_cek->bind_param("ssss", $nik, $no_hp, $email, $final_user);
        $stmt_cek->execute();
        $result_cek = $stmt_cek->get_result();

        if ($result_cek->num_rows > 0) {
            $data_ada = $result_cek->fetch_assoc();
            if ($data_ada['nik'] == $nik) header("location:data_warga.php?pesan=nik_sudah_terdaftar");
            else if ($data_ada['no_hp'] == $no_hp) header("location:data_warga.php?pesan=nomor_wa_sudah_digunakan");
            else if (!empty($email) && $data_ada['email'] == $email) header("location:data_warga.php?pesan=email_sudah_digunakan");
            else if ($data_ada['username'] == $final_user) header("location:data_warga.php?pesan=username_sudah_dipakai");
            exit;
        }

        // 1. Masukkan ke tabel USER (Plain Password)
        $stmt_user = $conn->prepare("INSERT INTO user (username, password, status) VALUES (?, ?, 'pelapor')");
        $stmt_user->bind_param("ss", $final_user, $final_pass);
        
        if ($stmt_user->execute()) {
            $id_user = $conn->insert_id; 
            
            // 2. Masukkan ke tabel PELAPOR (Plain Password)
            $stmt_pelapor = $conn->prepare("INSERT INTO pelapor (nama, alamat, email, nik, jk, tgl_lahir, no_hp, username, password, id_user) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_pelapor->bind_param("sssssssssi", $nama, $alamat, $email, $nik, $jk, $tgl_lahir, $no_hp, $final_user, $final_pass, $id_user);
            
            if ($stmt_pelapor->execute()) {
                header("location:data_warga.php?pesan=tambah_sukses");
            } else {
                $conn->query("DELETE FROM user WHERE id_user = $id_user");
                header("location:data_warga.php?pesan=gagal_simpan_pelapor");
            }
        }
        break;

        case 'hapus':
        $id = $_GET['id'];
        $id_user = $_GET['id_user'];
        
        $stmt1 = $conn->prepare("DELETE FROM pelapor WHERE id_pelapor = ?");
        $stmt1->bind_param("i", $id);
        $stmt2 = $conn->prepare("DELETE FROM user WHERE id_user = ?");
        $stmt2->bind_param("i", $id_user);
        
        $stmt1->execute();
        $stmt2->execute();
        header("location:data_warga.php?pesan=hapus_sukses");
        break;

        case 'edit':
        $id = $_POST['id_pelapor'];
        $id_user = $_POST['id_user'];
        $nama = $_POST['nama'];
        $nik = $_POST['nik'];
        $jk = $_POST['jk'];
        $tgl_lahir = $_POST['tgl_lahir'];
        $email = $_POST['email'];
        $alamat = $_POST['alamat'];
        $no_hp = $_POST['no_hp'];
        $username = $_POST['username'];
        $password = $_POST['password'];

        if (!empty($password)) {
            // Jika password diisi, langsung simpan (tanpa hash)
            $stmt_up_p = $conn->prepare("UPDATE pelapor SET nama=?, nik=?, jk=?, tgl_lahir=?, email=?, alamat=?, no_hp=?, username=?, password=? WHERE id_pelapor=?");
            $stmt_up_p->bind_param("sssssssssi", $nama, $nik, $jk, $tgl_lahir, $email, $alamat, $no_hp, $username, $password, $id);
            
            $stmt_up_u = $conn->prepare("UPDATE user SET username=?, password=? WHERE id_user=?");
            $stmt_up_u->bind_param("ssi", $username, $password, $id_user);
        } else {
            // Jika password kosong, tetap seperti semula
            $stmt_up_p = $conn->prepare("UPDATE pelapor SET nama=?, nik=?, jk=?, tgl_lahir=?, email=?, alamat=?, no_hp=?, username=? WHERE id_pelapor=?");
            $stmt_up_p->bind_param("ssssssssi", $nama, $nik, $jk, $tgl_lahir, $email, $alamat, $no_hp, $username, $id);
            
            $stmt_up_u = $conn->prepare("UPDATE user SET username=? WHERE id_user=?");
            $stmt_up_u->bind_param("si", $username, $id_user);
        }

        if ($stmt_up_p->execute() && $stmt_up_u->execute()) {
            header("location:data_warga.php?pesan=update_sukses");
        }
        break;
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Warga | DesaDigital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; transition: background-color 0.3s ease, color 0.3s ease; }
        .content-area { margin-left: 250px; padding: 40px; min-height: 100vh; transition: all 0.3s ease; }
        .card-table { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 24px; }
        .dark .card-table { background: #1e293b; border-color: #334155; }
        .input-field { background: #f8fafc; border: 1px solid #e2e8f0; color: #1e293b; padding: 12px 16px; border-radius: 14px; width: 100%; outline: none; transition: all 0.2s; }
        .dark .input-field { background: #334155; border-color: #475569; color: white; }
        .input-field:focus { border-color: #6366f1; box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2); }
        .input-invalid { border: 2px solid #ef4444 !important; }
        .input-valid { border: 2px solid #22c55e !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-[#0f172a] dark:text-slate-100">

    <?php include "navbar.php"; ?>

    <div class="content-area">
        <div class="flex justify-between items-center mb-10">
            <div>
                <h2 class="text-3xl font-extrabold tracking-tight dark:text-white text-slate-900">Database Warga</h2>
                <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Kelola informasi identitas penduduk desa secara terpusat.</p>
            </div>
            <div class="flex items-center gap-4 bg-white dark:bg-slate-800 p-2 pr-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm">
                <div class="w-12 h-12 bg-indigo-600 rounded-xl flex items-center justify-center text-white">
                    <i class="fas fa-user-shield text-xl"></i>
                </div>
                <div class="text-left">
                    <p class="text-sm font-bold leading-none dark:text-white text-slate-800">Administrator</p>
                    <span class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider">Super Admin</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap justify-between items-center gap-3 mb-8">
            <div class="flex flex-wrap gap-3">
                <button onclick="openModal('modalTambah')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-xl font-bold text-sm flex items-center gap-2 shadow-lg shadow-indigo-500/20 transition-all">
                    <i class="fas fa-plus-circle"></i> Registrasi Warga
                </button>
                
                <a href="ekspor_warga.php" class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-3 rounded-xl font-bold text-sm flex items-center gap-2 shadow-lg shadow-emerald-500/20 transition-all">
                    <i class="fas fa-file-export"></i> Ekspor Excel
                </a>

                <button onclick="openModal('modalImpor')" class="bg-slate-700 hover:bg-slate-800 text-white px-6 py-3 rounded-xl font-bold text-sm flex items-center gap-2 shadow-lg transition-all">
                    <i class="fas fa-file-import"></i> Impor Data
                </button>
            </div>
            <form action="" method="GET" class="flex gap-2 w-full md:w-auto">
                <div class="relative w-full md:w-64">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari data warga..." class="input-field pl-10 text-sm">
                </div>
            </form>
        </div>

        <div class="card-table overflow-hidden shadow-sm">
            <div class="p-6 border-b border-slate-100 dark:border-slate-700 flex justify-between items-center bg-white dark:bg-slate-800/50">
                <h3 class="font-bold dark:text-white text-slate-800">Daftar Penduduk Aktif</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 dark:text-slate-400 text-[10px] uppercase font-black tracking-widest border-b border-slate-100 dark:border-slate-700">
                        <tr>
                            <th class="px-6 py-4">Profil Warga</th>
                            <th class="px-6 py-4">Nomor NIK</th>
                            <th class="px-6 py-4 text-center">Gender</th>
                            <th class="px-6 py-4">Kontak</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php 
                        $sql = "SELECT * FROM pelapor";
                        if (!empty($search)) { $sql .= " WHERE nama LIKE '%$search%' OR nik LIKE '%$search%'"; }
                        $sql .= " ORDER BY id_pelapor DESC";
                        $data_warga = mysqli_query($conn, $sql);
                        while($w = mysqli_fetch_assoc($data_warga)) : 
                            ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-indigo-500/5 transition-colors group">
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-4">
                                        <div class="w-11 h-11 rounded-xl bg-indigo-100 dark:bg-slate-700 text-indigo-600 flex items-center justify-center font-bold text-sm">
                                            <?= substr($w['nama'], 0, 1) ?>
                                        </div>
                                        <p class="font-bold text-sm dark:text-white"><?= $w['nama'] ?></p>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="font-mono text-xs font-semibold text-slate-600 dark:text-slate-300"><?= $w['nik'] ?></span>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase <?= $w['jk'] == 'Laki-Laki' ? 'bg-blue-100 text-blue-600' : 'bg-pink-100 text-pink-600' ?>">
                                        <?= $w['jk'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-5">
                                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200"><?= $w['no_hp'] ?></p>
                                    <p class="text-[10px] text-slate-400"><?= $w['email'] ?></p>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex justify-center gap-2">
                                        <button onclick="openEdit('<?= $w['id_pelapor'] ?>','<?= $w['id_user'] ?>','<?= addslashes($w['nama']) ?>','<?= $w['nik'] ?>','<?= $w['jk'] ?>','<?= $w['tgl_lahir'] ?>','<?= $w['no_hp'] ?>','<?= $w['email'] ?>','<?= addslashes($w['username']) ?>','<?= addslashes($w['alamat']) ?>')" class="w-9 h-9 flex items-center justify-center rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white transition-all">
                                            <i class="fas fa-pencil-alt text-xs"></i>
                                        </button>
                                        <button onclick="confirmHapus('?aksi=hapus&id=<?= $w['id_pelapor'] ?>&id_user=<?= $w['id_user'] ?>')" class="w-9 h-9 flex items-center justify-center rounded-xl bg-red-50 text-red-600 hover:bg-red-500 hover:text-white transition-all">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="modalTambah" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[2000] items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 w-full max-w-lg rounded-[32px] p-8 shadow-2xl border border-slate-200 dark:border-slate-700">
            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mb-4">Registrasi <span class="text-indigo-600">Warga</span></h2>
            <form action="?aksi=tambah" method="POST" class="space-y-4">
                <input type="text" name="nama" placeholder="Nama Lengkap" class="input-field" required>
                <div class="grid grid-cols-2 gap-4">
                    <input type="number" name="nik" id="nik_input" placeholder="NIK (16 Digit)" class="input-field" oninput="validateNIK(this)" required>
                    <select name="jk" class="input-field">
                        <option value="Laki-Laki">Laki-Laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <input type="date" name="tgl_lahir" class="input-field" required>
                    <input type="number" name="no_hp" placeholder="WhatsApp" class="input-field" required>
                </div>
                <input type="email" name="email" placeholder="Email (Wajib untuk notifikasi)" class="input-field" required>
                
                <div class="grid grid-cols-2 gap-4 p-4 bg-slate-50 dark:bg-slate-900/50 rounded-2xl border border-dashed border-slate-200 dark:border-slate-700">
                    <div class="col-span-2 text-[10px] font-bold text-slate-400 uppercase mb-2">Akses Akun</div>
                    <input type="text" name="username" placeholder="Username" class="input-field" required>
                    <input type="password" name="password" placeholder="Password" class="input-field" required>
                </div>
                <textarea name="alamat" placeholder="Alamat Lengkap..." class="input-field h-20"></textarea>
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" onclick="closeModal('modalTambah')" class="px-6 py-3 font-bold text-slate-400">Batal</button>
                    <button type="submit" class="bg-indigo-600 text-white px-8 py-3 rounded-2xl font-bold hover:bg-indigo-700">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalEdit" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[2000] items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 w-full max-w-lg rounded-[32px] p-8 shadow-2xl border border-slate-200 dark:border-slate-700">
            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mb-4">Edit Data <span class="text-amber-600">Warga</span></h2>
            <form action="?aksi=edit" method="POST" class="space-y-4">
                <input type="hidden" name="id_pelapor" id="edit_id_pelapor">
                <input type="hidden" name="id_user" id="edit_id_user">
                <input type="text" name="nama" id="edit_nama" placeholder="Nama Lengkap" class="input-field" required>
                <div class="grid grid-cols-2 gap-4">
                    <input type="number" name="nik" id="edit_nik" placeholder="NIK" class="input-field" required>
                    <select name="jk" id="edit_jk" class="input-field">
                        <option value="Laki-Laki">Laki-Laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <input type="date" name="tgl_lahir" id="edit_tgl_lahir" class="input-field" required>
                    <input type="number" name="no_hp" id="edit_no_hp" placeholder="WhatsApp" class="input-field" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <input type="email" name="email" id="edit_email" placeholder="Email" class="input-field">
                    <input type="text" name="username" id="edit_username" placeholder="Username" class="input-field" required>
                </div>
                <input type="password" name="password" placeholder="Isi jika ingin ganti password" class="input-field">
                <textarea name="alamat" id="edit_alamat" placeholder="Alamat..." class="input-field h-20"></textarea>
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" onclick="closeModal('modalEdit')" class="px-6 py-3 font-bold text-slate-400">Batal</button>
                    <button type="submit" class="bg-amber-600 text-white px-8 py-3 rounded-2xl font-bold hover:bg-amber-700 transition-all">Update Data</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalImpor" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[2000] items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 w-full max-w-md rounded-[32px] p-8 shadow-2xl border border-slate-200 dark:border-slate-700">
            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mb-4">Impor <span class="text-indigo-600">Data Warga</span></h2>
            <p class="text-sm text-slate-500 mb-6">Unggah file CSV dengan urutan kolom: Nama, NIK, JK, Tgl Lahir, No HP, Email, Username, Alamat.</p>
            <form action="impor_warga.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <div class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-2xl p-6 text-center">
                    <input type="file" name="file_warga" accept=".csv" class="hidden" id="file_warga" required>
                    <label for="file_warga" class="cursor-pointer">
                        <i class="fas fa-cloud-upload-alt text-4xl text-indigo-500 mb-2"></i>
                        <p class="text-sm font-medium">Klik untuk pilih file .csv</p>
                    </label>
                </div>
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" onclick="closeModal('modalImpor')" class="px-6 py-3 font-bold text-slate-400">Batal</button>
                    <button type="submit" name="import" class="bg-indigo-600 text-white px-8 py-3 rounded-2xl font-bold hover:bg-indigo-700">Mulai Impor</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function validateNIK(input) {
            const length = input.value.length;
            if (length === 16) {
                input.classList.remove('input-invalid');
                input.classList.add('input-valid');
            } else {
                input.classList.remove('input-valid');
                input.classList.add('input-invalid');
            }
        }

        function openModal(id) { 
            const modal = document.getElementById(id);
            if(modal) modal.classList.replace('hidden', 'flex'); 
        }
        
        function closeModal(id) { 
            const modal = document.getElementById(id);
            if(modal) modal.classList.replace('flex', 'hidden'); 
        }

        function openEdit(id, id_u, nama, nik, jk, tgl, hp, email, user, alamat) {
            document.getElementById('edit_id_pelapor').value = id;
            document.getElementById('edit_id_user').value = id_u;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_nik').value = nik;
            document.getElementById('edit_jk').value = jk;
            document.getElementById('edit_tgl_lahir').value = tgl;
            document.getElementById('edit_no_hp').value = hp;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_username').value = user;
            document.getElementById('edit_alamat').value = alamat;
            openModal('modalEdit');
        }

        function confirmHapus(url) {
            Swal.fire({
                title: 'Hapus Data?',
                text: "User terkait juga akan dihapus!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Ya, Hapus!'
            }).then((result) => { if (result.isConfirmed) window.location.href = url; });
        }
        
        const urlParams = new URLSearchParams(window.location.search);
        const pesan = urlParams.get('pesan');
        if(pesan) {
            Swal.fire({
                icon: pesan.includes('sukses') ? 'success' : 'error',
                title: 'Informasi',
                text: pesan.replace(/_/g, ' ')
            });
        }
    </script>
</body>
</html>
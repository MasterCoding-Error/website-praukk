<?php
include "koneksi.php";
session_start();

// SET TIMEZONE
date_default_timezone_set('Asia/Jakarta'); 
mysqli_query($conn, "SET time_zone = '+07:00'");

// Proteksi Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php?pesan=belum_login");
    exit();
}

$id_user_session = $_SESSION['id'];
$role_session = $_SESSION['role'];

// Ambil ID Pelapor untuk auto-fill
$q_identitas = mysqli_query($conn, "SELECT id_pelapor FROM pelapor WHERE id_user = '$id_user_session'");
$data_identitas = mysqli_fetch_assoc($q_identitas);
$id_pelapor_session = $data_identitas['id_pelapor'] ?? 0;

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
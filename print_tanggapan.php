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

// Ambil ID dari Parameter URL
$id_pengaduan = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : null;

if (!$id_pengaduan) {
    echo "<script>alert('ID Laporan tidak ditemukan!'); window.close();</script>";
    exit();
}

// Query Data Lengkap (Pengaduan + Pelapor)
$q = mysqli_query($conn, "SELECT pengaduan.*, pelapor.nama as nama_pelapor, pelapor.nik 
    FROM pengaduan 
    LEFT JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
    WHERE pengaduan.id_pengaduan = '$id_pengaduan'");
$d = mysqli_fetch_assoc($q);

if (!$d) {
    echo "<script>alert('Data tidak ditemukan!'); window.close();</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak_Tanggapan_<?= $id_pengaduan ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* CONFIG CETAK A4 */
        @page {
            size: A4;
            margin: 0;
        }

        @media print {
            .no-print { display: none !important; }
            body { background-color: white !important; margin: 0; padding: 0; }
            .print-container { 
                box-shadow: none !important; 
                border: none !important; 
                width: 210mm; 
                height: 297mm; 
                padding: 15mm 20mm !important; 
                margin: 0 auto;
                position: relative;
            }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        /* Tampilan Browser */
        body { font-family: 'Times New Roman', Times, serif; background-color: #f1f5f9; color: #000; }
        .print-container { 
            background-color: white;
            width: 210mm; 
            height: 297mm; 
            margin: 20px auto;
            padding: 15mm 20mm;
            position: relative;
            box-shadow: 0 0 20px rgba(0,0,0,0.15);
        }

        /* Kop Surat Official */
        .kop-surat { border-bottom: 4px solid #000; display: flex; align-items: center; padding-bottom: 10px; }
        .kop-surat-double { border-bottom: 1.5px solid #000; margin-bottom: 25px; margin-top: 2px; }
        
        .watermark { 
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); 
            font-size: 5rem; opacity: 0.05; font-weight: bold; pointer-events: none; z-index: 0;
        }

        .label-field { width: 180px; font-weight: bold; vertical-align: top; }
        .content-text { line-height: 1.6; text-align: justify; font-size: 11pt; }
    </style>
</head>
<body>

    <div class="max-w-[210mm] mx-auto mt-5 mb-2 flex gap-2 no-print">
        <button onclick="window.print()" class="bg-indigo-700 hover:bg-indigo-800 text-white px-5 py-2 rounded text-sm font-bold flex items-center gap-2 shadow-md transition-all">
         <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
         CETAK DOKUMEN
     </button>
     <button onclick="window.close()" class="bg-white border border-gray-300 text-gray-700 px-5 py-2 rounded text-sm font-bold hover:bg-gray-50 transition-all">
        TUTUP
    </button>
</div>

<div class="print-container">
    <div class="watermark uppercase">ARSIP RESMI DESA</div>

    <div class="kop-surat">
        <div style="width: 15%;">
            <img src="logo.svg" 
            alt="Logo" style="width: 75px; height: auto; display: block; margin: 0 auto;">
        </div>
        <div style="width: 85%; text-align: center; padding-right: 40px;">
            <h2 class="text-xl font-bold uppercase leading-tight">Pemerintah Kabupaten DesaDigital</h2>
            <h1 class="text-2xl font-bold uppercase leading-tight text-blue-900">Kecamatan Teknologi Inovasi</h1>
            <h3 class="text-lg font-bold uppercase">Kantor Sekretariat Desa Digital</h3>
            <p class="text-[9pt] italic">Jl. Teknologi Raya No. 101, Kode Pos 12345 | Website: desadigital.id</p>
            <p class="text-[10pt] font-bold uppercase">Email: kontak@desadigital.id</p>
        </div>
    </div>
    <div class="kop-surat-double"></div>

    <div class="text-center mb-8">
        <h2 class="text-xl font-bold underline uppercase tracking-widest">Lembar Tanggapan & Hasil Laporan</h2>
        <p class="text-md font-bold mt-1">Nomor Register: REG/<?= date('Y/m', strtotime($d['tgl_pengaduan'])) ?>/<?= str_pad($d['id_pengaduan'], 4, '0', STR_PAD_LEFT) ?></p>
    </div>

    <div class="content-text relative z-10 px-4">
        <p class="mb-4">Sehubungan dengan laporan yang masuk melalui Sistem Informasi Pengaduan Masyarakat (SIPM), bersama ini kami sampaikan rincian tindak lanjut sebagai berikut:</p>

        <div class="mb-6">
            <h4 class="font-bold border-b w-fit mb-2 uppercase text-sm">I. INFORMASI PELAPOR & LAPORAN</h4>
            <table class="w-full text-[11pt]">
                <tr><td class="label-field py-1">Nama Pelapor</td><td class="w-4">:</td><td class="uppercase py-1"><?= $d['nama_pelapor'] ?></td></tr>
                <tr><td class="label-field py-1">NIK</td><td>:</td><td class="font-mono py-1"><?= $d['nik'] ?></td></tr>
                <tr><td class="label-field py-1">Tanggal Masuk</td><td>:</td><td class="py-1"><?= date('d F Y', strtotime($d['tgl_pengaduan'])) ?></td></tr>
                <tr><td class="label-field py-1">Kategori Masalah</td><td>:</td><td class="py-1 font-semibold uppercase"><?= $d['jenis_pengaduan'] ?></td></tr>
            </table>
        </div>

        <div class="mb-6">
            <h4 class="font-bold border-b w-fit mb-2 uppercase text-sm">II. URAIAN LAPORAN MASYARAKAT</h4>
            <div class="border border-black p-4 italic bg-gray-50 min-h-[80px]">
                "<?= nl2br($d['isi_pengaduan']) ?>"
            </div>
        </div>

        <div class="mb-8">
            <h4 class="font-bold border-b w-fit mb-2 uppercase text-sm">III. TANGGAPAN & HASIL TINDAK LANJUT</h4>
            <table class="mb-2">
                <tr>
                    <td class="label-field">Status Akhir</td><td class="w-4">:</td>
                    <td>
                        <span class="px-4 py-0.5 border-2 border-black font-black uppercase text-sm 
                        <?= ($d['status'] == 'Selesai') ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' ?>">
                        <?= $d['status'] ?>
                    </span>
                </td>
            </tr>
        </table>
        <div class="border-2 border-black p-4 bg-white min-h-[120px] relative">
            <span class="absolute top-[-10px] left-3 bg-white px-2 text-[8pt] font-extrabold uppercase">Tanggapan Admin/Petugas:</span>
            <p class="font-semibold text-blue-900"><?= $d['tanggapan'] ?: 'Tidak ada deskripsi tanggapan tertulis.' ?></p>
        </div>
    </div>

    <p class="text-[10pt] italic">Dokumen ini merupakan bukti sah tindak lanjut laporan dalam sistem SIPM Desa Digital dan telah diverifikasi oleh petugas berwenang.</p>
</div>

<div class="absolute bottom-[25mm] left-[20mm] right-[20mm] flex justify-between items-end">
    <div class="text-center">
        <div class="border-2 border-black p-2 bg-gray-50 flex flex-col items-center justify-center">
            <div class="text-[7pt] font-bold border-b border-black w-full mb-1 uppercase text-center">Security Hash</div>
            <div class="text-[6pt] font-mono break-all w-24">
                <?= strtoupper(sha1($d['id_pengaduan'].$d['status'].$d['tgl_pengaduan'])) ?>
            </div>
        </div>
        <p class="text-[7pt] mt-2 font-bold italic uppercase">SIPM-OFFICIAL-DOC</p>
    </div>

    <div class="text-center">
        <p class="text-[11pt]">Dicetak di: Kepanjen</p>
        <p class="text-[11pt] mb-20 font-bold uppercase">Admin Pengelola SIPM,</p>
        <p class="font-bold underline text-[12pt] uppercase tracking-wide"><?= $_SESSION['nama'] ?? 'ADMIN SISTEM' ?></p>
        <p class="text-sm mt-[-5px]">NIP. <?= rand(10000000,99999999) ?> <?= rand(100000,999999) ?> 1 001</p>
    </div>
</div>

<div class="absolute bottom-5 left-0 right-0 text-center text-[8pt] text-gray-400 italic">
    Dicetak secara otomatis melalui Sistem DesaDigital pada: <?= date('d/m/Y H:i:s') ?> WIB
</div>
</div>

</body>
</html>
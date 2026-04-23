<?php
include "koneksi.php";
session_start();

// Proteksi Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php?pesan=belum_login");
    exit();
}

$id_user_session = $_SESSION['id'];
$role_session = $_SESSION['role'];

$id_pengaduan = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : null;
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'Semua';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak_A4_<?= date('Y-m-d') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* CSS RESET UNTUK PRINT */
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
                height: 297mm; /* Kunci tinggi A4 */
                padding: 15mm 20mm !important; 
                margin: 0 auto;
                position: relative;
            }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        /* Tampilan di Browser */
        body { font-family: 'Times New Roman', Times, serif; background-color: #f1f5f9; }
        .print-container { 
            background-color: white;
            width: 210mm; 
            height: 297mm; 
            margin: 20px auto;
            padding: 15mm 20mm;
            position: relative;
            box-shadow: 0 0 20px rgba(0,0,0,0.15);
        }

        /* Styling Kop Surat */
        .kop-surat { border-bottom: 4px solid #000; display: flex; align-items: center; padding-bottom: 5px; margin-bottom: 3px; }
        .kop-surat-double { border-bottom: 1.5px solid #000; margin-bottom: 20px; }
        
        .watermark { 
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); 
            font-size: 6rem; opacity: 0.05; font-weight: bold; pointer-events: none; z-index: 0; white-space: nowrap;
        }

        table { width: 100%; border-collapse: collapse; }
        .label-identitas { width: 180px; vertical-align: top; }
        .isi-laporan-teks { line-height: 1.6; text-align: justify; font-size: 11pt; }
    </style>
</head>
<body>

    <div class="max-w-[210mm] mx-auto mt-5 mb-2 flex gap-2 no-print">
        <button onclick="window.print()" class="bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded text-sm font-bold flex items-center gap-2 transition-all shadow-md">
            CETAK KE A4
        </button>
        <button onclick="window.close()" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded text-sm font-bold hover:bg-gray-50 transition-all">
            TUTUP
        </button>
    </div>

    <div class="print-container">
        <div class="watermark uppercase"><?= $id_pengaduan ? 'DOKUMEN NEGARA' : 'ASLI - PEMKAB' ?></div>

        <div class="kop-surat">
            <div style="width: 15%;">
                <img src="logo.svg" alt="Logo" style="width: 80px; height: auto; display: block; margin: 0 auto;">
            </div>
            <div style="width: 85%; text-align: center; padding-right: 50px;">
                <h2 class="text-xl font-bold uppercase leading-tight">Pemerintah Kabupaten DesaDigital</h2>
                <h1 class="text-2xl font-bold uppercase leading-tight">Kecamatan Teknologi Inovasi</h1>
                <h3 class="text-lg font-bold uppercase leading-tight">Kantor Sekretariat Desa Digital</h3>
                <p class="text-[10pt]">Jl. Teknologi Raya No. 101, Kode Pos 12345 | Website: desadigital.id</p>
                <p class="text-[10pt] font-bold uppercase">Email: kontak@desadigital.id</p>
            </div>
        </div>
        <div class="kop-surat-double"></div>

        <div class="relative z-10">
            <?php if ($id_pengaduan) : 
                // --- MODE SINGLE: TAMPILAN BERITA ACARA ---
                $q = mysqli_query($conn, "SELECT pengaduan.*, pelapor.nama as nama_pelapor, pelapor.nik 
                 FROM pengaduan LEFT JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
                 WHERE pengaduan.id_pengaduan = '$id_pengaduan'");
                $d = mysqli_fetch_assoc($q);
                ?>
                <div class="text-center mb-8">
                    <h2 class="text-xl font-bold underline uppercase tracking-widest">Surat Bukti Laporan Pengaduan</h2>
                    <p class="text-md font-bold mt-1">Nomor: B/LP/<?= str_pad($d['id_pengaduan'], 4, '0', STR_PAD_LEFT) ?>/<?= date('m/Y', strtotime($d['tgl_pengaduan'])) ?>/SIPM</p>
                </div>

                <div class="isi-laporan-teks">
                    <p class="mb-4">Bahwa pada hari ini <strong><?= date('l', strtotime($d['tgl_pengaduan'])) ?></strong>, tanggal <strong><?= date('d F Y', strtotime($d['tgl_pengaduan'])) ?></strong>, pukul <?= date('H:i', strtotime($d['tgl_pengaduan'])) ?> WIB, telah diterima laporan pengaduan masyarakat melalui sistem digital dengan rincian sebagai berikut:</p>
                    
                    <div class="ml-6 mb-6">
                        <h4 class="font-bold border-b w-fit mb-2 text-sm uppercase">I. Identitas Pelapor</h4>
                        <table class="w-full">
                            <tr><td class="label-identitas py-1">Nama Lengkap</td><td class="w-4">:</td><td class="font-bold uppercase py-1"><?= $d['nama_pelapor'] ?></td></tr>
                            <tr><td class="label-identitas py-1">NIK</td><td>:</td><td class="font-mono py-1"><?= $d['nik'] ?></td></tr>
                        </table>
                    </div>

                    <div class="ml-6 mb-8">
                        <h4 class="font-bold border-b w-fit mb-2 text-sm uppercase">II. Uraian Laporan</h4>
                        <table class="w-full mb-3">
                            <tr><td class="label-identitas py-1">Kategori</td><td class="w-4">:</td><td class="py-1 font-bold"><?= $d['jenis_pengaduan'] ?></td></tr>
                            <tr><td class="label-identitas py-1">Status</td><td>:</td><td class="py-1 uppercase italic font-bold text-red-700"><?= $d['status'] ?></td></tr>
                        </table>
                        <div class="border border-black p-4 min-h-[150px] bg-gray-50 relative">
                            <span class="absolute top-[-10px] left-3 bg-white px-2 text-[8pt] font-bold">ISI PENGADUAN:</span>
                            <p class="italic text-[12pt]">"<?= nl2br($d['isi_pengaduan']) ?>"</p>
                        </div>
                    </div>
                    <p class="text-[10pt] italic">Demikian laporan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>
                </div>

            <?php else : 
                // --- MODE MULTIPLE: TABEL REKAPITULASI ---
                $where_clause = [];
                if ($role_session != 'admin') { $where_clause[] = "pelapor.id_user = '$id_user_session'"; }
                if ($filter_status != 'Semua') { $where_clause[] = "pengaduan.status = '$filter_status'"; }
                $where_sql = count($where_clause) > 0 ? "WHERE " . implode(" AND ", $where_clause) : "";
                
                $res = mysqli_query($conn, "SELECT pengaduan.*, pelapor.nama as nama_pelapor FROM pengaduan 
                    LEFT JOIN pelapor ON pengaduan.id_pelapor = pelapor.id_pelapor 
                    $where_sql ORDER BY id_pengaduan DESC");
                    ?>
                    <div class="text-center mb-6">
                        <h2 class="text-xl font-bold underline uppercase tracking-wider">Lembar Rekapitulasi Laporan</h2>
                        <p class="text-xs">Filter Status: <strong><?= $filter_status ?></strong></p>
                    </div>

                    <table class="border-2 border-black text-[10pt]">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-black p-2 w-10">NO</th>
                                <th class="border border-black p-2 text-left">PELAPOR</th>
                                <th class="border border-black p-2">TANGGAL</th>
                                <th class="border border-black p-2">KATEGORI</th>
                                <th class="border border-black p-2">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while($row = mysqli_fetch_assoc($res)) : ?>
                            <tr>
                                <td class="border border-black p-2 text-center"><?= $no++ ?></td>
                                <td class="border border-black p-2 font-bold uppercase"><?= $row['nama_pelapor'] ?></td>
                                <td class="border border-black p-2 text-center font-mono"><?= date('d/m/Y', strtotime($row['tgl_pengaduan'])) ?></td>
                                <td class="border border-black p-2 text-center"><?= $row['jenis_pengaduan'] ?></td>
                                <td class="border border-black p-2 text-center italic font-bold uppercase"><?= $row['status'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <p class="text-[9px] mt-2 italic font-sans text-gray-600">* Dokumen ini berisi total <?= mysqli_num_rows($res) ?> data laporan resmi.</p>
            <?php endif; ?>
        </div>

        <div class="absolute bottom-[25mm] left-[20mm] right-[20mm] flex justify-between items-end">
            <div class="text-center">
                
            </div>

            <div class="text-center">
                <p class="text-[11pt]">Kepanjen, <?= date('d F Y') ?></p>
                <p class="text-[11pt] mb-20 font-bold uppercase">Petugas Administrasi,</p>
                <p class="font-bold underline text-[12pt] uppercase tracking-wide"><?= $_SESSION['nama'] ?? 'ADMIN SISTEM' ?></p>
                <p class="text-sm mt-[-5px]">NIP. ........................................</p>
            </div>
        </div>
        
        <div class="absolute bottom-5 left-0 right-0 text-center text-[8pt] text-gray-400 italic">
            Dicetak otomatis oleh Sistem DesaDigital pada <?= date('d/m/Y H:i:s') ?>
        </div>
    </div>

</body>
</html>
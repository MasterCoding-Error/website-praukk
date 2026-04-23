<?php
include "koneksi.php";

// Header untuk mendownload file excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Data_Warga_Desa.xls");

?>
<table border="1">
    <tr>
        <th>No</th>
        <th>Nama</th>
        <th>NIK</th>
        <th>Jenis Kelamin</th>
        <th>Tanggal Lahir</th>
        <th>No. HP</th>
        <th>Email</th>
        <th>Alamat</th>
    </tr>
    <?php
    $no = 1;
    $query = mysqli_query($conn, "SELECT * FROM pelapor ORDER BY nama ASC");
    while($d = mysqli_fetch_array($query)){
        ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= $d['nama']; ?></td>
            <td>'<?= $d['nik']; ?></td> <td><?= $d['jk']; ?></td>
            <td><?= $d['tgl_lahir']; ?></td>
            <td><?= $d['no_hp']; ?></td>
            <td><?= $d['email']; ?></td>
            <td><?= $d['alamat']; ?></td>
        </tr>
    <?php } ?>
</table>
<?php
// Pastikan variabel tersedia dari create_certificate_for_alumni
// $alumni -> data alumni
// $cert_no -> nomor sertifikat
// $issued_at -> tanggal terbit
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Sertifikat UKK KURMER RPL</title>
  <style>
    body {
      font-family: 'Times New Roman', serif;
      text-align: center;
      background: #fff;
      margin: 0;
      padding: 0;
    }
    .sertifikat {
      border: 15px solid #d4af37; /* emas */
      padding: 40px;
      width: 100%;
      height: 700px;
      box-sizing: border-box;
      position: relative;
    }
    h1 {
      font-size: 42px;
      color: #2c3e50;
      margin-bottom: 0;
    }
    h2 {
      margin-top: 0;
      font-size: 28px;
      color: #555;
    }
    .school-logo {
      width: 100px;
      margin-bottom: 20px;
    }
    .info {
      margin: 30px 0;
      font-size: 22px;
      line-height: 1.6;
    }
    .highlight {
      font-size: 28px;
      font-weight: bold;
      color: #000;
      text-decoration: underline;
    }
    .footer {
      position: absolute;
      bottom: 40px;
      left: 0;
      right: 0;
      font-size: 16px;
    }
    .signature {
      margin-top: 50px;
      text-align: right;
      margin-right: 80px;
    }
    .signature img {
      width: 150px;
    }
    .cert-no {
      position: absolute;
      top: 20px;
      right: 40px;
      font-size: 14px;
      color: #555;
    }
    .kompetensi {
      margin-top: 20px;
      text-align: left;
      font-size: 18px;
    }
    .kompetensi table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }
    .kompetensi th, .kompetensi td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: left;
    }
    .kompetensi th {
      background-color: #f2f2f2;
    }
    /* Halaman kedua untuk daftar kompetensi */
    .page-break {
      page-break-before: always;
    }
    .sertifikat-belakang {
      border: 15px solid #d4af37; /* emas */
      padding: 40px;
      width: 100%;
      height: 700px;
      box-sizing: border-box;
      position: relative;
    }
    .judul-kompetensi {
      font-size: 32px;
      color: #2c3e50;
      margin-bottom: 30px;
      text-align: center;
    }
  </style>
</head>
<body>
  <!-- Halaman Depan Sertifikat -->
  <div class="sertifikat">
    <div class="cert-no">No: <?= htmlspecialchars($cert_no) ?></div>

    <img src="assets/logo.png" alt="Logo Sekolah" class="school-logo">

    <h1>SERTIFIKAT UKK KURMER RPL</h1>
    <h2>SMK Mambaul Ikhsan</h2>

    <div class="info">
      Dengan ini menyatakan bahwa:<br><br>
      <span class="highlight"><?= htmlspecialchars($alumni['nama_lengkap']); ?></span><br>
      Jurusan: <?= htmlspecialchars($alumni['jurusan']); ?><br>
      Kelas: <?= htmlspecialchars($alumni['kelas']); ?><br>
      Telah resmi dinyatakan <strong>LULUS</strong> dalam Uji Kompetensi Keahlian (UKK) Kurikulum Merdeka (KURMER) Rekayasa Perangkat Lunak (RPL) pada tahun ajaran <?= htmlspecialchars($alumni['tahun_lulus']); ?>
    </div>

    <div class="signature">
      <p>Kepala Sekolah</p>
      <img src="assets/ttd_kepsek.png" alt="Tanda Tangan">
      <p><strong>Drs. H. Nama Kepala Sekolah</strong></p>
    </div>

    <div class="footer">
      Diterbitkan pada: <?= date('d M Y', strtotime($issued_at)); ?><br>
      SMK Mambaul Ikhsan
    </div>
  </div>

  <!-- Halaman Belakang Sertifikat -->
  <div class="page-break"></div>
  <div class="sertifikat-belakang">
    <div class="judul-kompetensi">DAFTAR KOMPETENSI<br>LIST OF COMPETENCY</div>
    
    <div class="kompetensi">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Kode Kompetensi<br>Code of Competency</th>
            <th>Judul Kompetensi<br>Title of Competency</th>
          </tr>
        </thead>
        <tbody>
          <?php
          // Asumsikan $kompetensi adalah array yang berisi data kompetensi
          // Contoh: $kompetensi = [
          //   ['kode' => 'RPL.KK.01', 'judul' => 'Menerapkan teknik dasar pemrograman'],
          //   ['kode' => 'RPL.KK.02', 'judul' => 'Mengimplementasikan basis data'],
          //   // ... dan seterusnya
          // ];
          
          if (isset($kompetensi) && is_array($kompetensi)) {
            $no = 1;
            foreach ($kompetensi as $item) {
              echo "<tr>
                      <td>{$no}</td>
                      <td>" . htmlspecialchars($item['kode']) . "</td>
                      <td>" . htmlspecialchars($item['judul']) . "</td>
                    </tr>";
              $no++;
            }
          } else {
            // Jika data kompetensi tidak tersedia, tampilkan baris kosong
            for ($i = 1; $i <= 9; $i++) {
              echo "<tr>
                      <td>{$i}</td>
                      <td></td>
                      <td></td>
                    </tr>";
            }
          }
          ?>
        </tbody>
      </table>
    </div>
    
    <div class="footer">
      Diterbitkan pada: <?= date('d M Y', strtotime($issued_at)); ?><br>
      SMK Mambaul Ikhsan
    </div>
  </div>
</body>
</html>
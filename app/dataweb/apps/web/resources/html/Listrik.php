<html>
<head>
<style>
@font-face {
    font-family: 'franklin';
    src: url('/resources/fonts/Frabk.ttf');
}
body{
	padding-left: 10px;
	font-family: 'franklin';
}
#head-logo {
    background: url('/resources/images/tutwuri-polos-small.png') no-repeat left center;
    padding-left: 60px;
	height: 50px;
	margin-bottom: 20px;
}
#head-logo .title {
	font-weight: bold;
	font-size: 20px;
}
#head-logo .subtitle {
	font-weight:lighter;
	font-size: 14px;
}
#form {
	font-size: 14px;
	float: left;
}
label {
	width: 180px;
	display: block;
	float: left;
	font-size: 1em;
	font-weight:bold;
}
.fieldset {
	display: inline-block;
	width: 600;
}
.table {
    font-family: 'franklin';
	border-spacing: 0px;
    border-collapse: separate;
	font-size: 1em;
}

</style>
</head>
<body>

<div id="head-logo">
<span class="title">Pedoman Tabel Listrik</span><br>
<span class="subtitle">Data Pokok Direktorat Jenderal Pendidikan Anak Usia Dini, Pendidikan Dasar dan Menengah</span>
</div>
<div id="form">
<fieldset class="fieldset">
<legend>Listrik</legend>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Sumber Listrik</label></td>
      <td valign="top">
        <p>Pilih sumber listrik yang digunakan oleh satuan pendidikan.</p>
        <ol>
          <li><b>Tidak Ada</b>: Satuan pendidikan tidak memiliki sumber listrik.</li>
          <li><b>PLN</b>: Listrik bersumber dari jaringan PLN.</li>
          <li><b>Diesel</b>: Listrik bersumber dari genset diesel.</li>
          <li><b>Tenaga Surya</b>: Listrik bersumber dari panel surya.</li>
          <li><b>Biogas</b>: Listrik bersumber dari instalasi biogas.</li>
          <li><b>Menumpang</b>: Listrik menumpang dari pihak lain.</li>
          <li><b>Lainnya</b>: Sumber listrik selain pilihan yang tersedia.</li>
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Daya listrik (VA)</label></td>
      <td valign="top">
        <p>Isi daya listrik terpasang sesuai referensi resmi PLN (dalam VA).</p>
        <p><b>Contoh referensi setara daya genset diesel dengan PLN:</b></p>
        <ul>
          <li>10 kVA = 9.900 VA</li>
          <li>20 kVA = 19.800 VA</li>
          <li>33 kVA = 33.000 VA</li>
          <li>41 kVA = 41.500 VA</li>
          <li>66 kVA = 66.000 VA</li>
          <li>100 kVA = 105.000 VA</li>
        </ul>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Kontinuitas Listrik</label></td>
      <td valign="top">
        <p>Pilih kondisi aliran listrik di satuan pendidikan.</p>
        <ol>
          <li><b>Kontinu</b>: Listrik mengalir terus menerus tanpa pemadaman rutin.</li>
          <li><b>Pemadaman setiap malam</b>: Listrik padam secara rutin pada malam hari.</li>
          <li><b>Pemadaman setiap siang</b>: Listrik mengalami pemadaman rutin siang hari.</li>
          <li><b>Sesekali menyala dalam seminggu</b>: Listrik hanya menyala pada waktu tertentu dalam satu minggu.</li>
          <li><b>Tidak mengalir</b>: Listrik tidak mengalir sama sekali.</li>
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>ID Pelanggan</label></td>
      <td valign="top">
        <p>Isi ID Pelanggan PLN sesuai meteran atau bukti tagihan. Wajib diisi ketika memilih sumber listrik PLN</p>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Nomor Meter</label></td>
      <td valign="top">
        <p>Isi nomor meter listrik yang terpasang di satuan pendidikan.</p>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Jenis Meter</label></td>
      <td valign="top">
        <p>Pilih jenis meter listrik yang digunakan (prabayar atau pascabayar).</p>
        <ol>
          <li><b>Prabayar</b>: Listrik digunakan setelah melakukan pembelian token terlebih dahulu.</li>
          <li><b>Pascabayar</b>: Listrik digunakan terlebih dahulu dan pembayaran dilakukan setiap bulan.</li>
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Status Sambungan</label></td>
      <td valign="top">
        <p>Pilih status sambungan listrik ke satuan pendidikan.</p>
        <ol>
          <li><b>Mandiri</b>: Listrik berasal dari sambungan sendiri dan khusus untuk satuan pendidikan.</li>
          <li><b>Menumpang</b>: Listrik menumpang dari pihak lain, bukan sambungan khusus satuan pendidikan.</li>
          <li><b>Tidak Ada</b>: Satuan pendidikan tidak memiliki sambungan listrik.</li>
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Listrik Utama</label></td>
      <td valign="top">
        <p>Tandai jika listrik ini menjadi sumber listrik utama untuk kegiatan operasional satuan pendidikan.</p>
        <p><b>Pengertian Listrik Utama:</b> Listrik utama adalah sumber listrik yang paling sering digunakan dan menjadi penopang utama kegiatan operasional satuan pendidikan pada kondisi normal.</p>
        <p><b>Listrik utama digunakan untuk:</b></p>
        <ol>
          <li>Kegiatan belajar mengajar</li>
          <li>Operasional kantor dan administrasi</li>
          <li>Penggunaan perangkat TIK dan sarana pendukung lainnya</li>
        </ol>
        <p><b>Jika memiliki lebih dari satu sumber listrik (misalnya PLN dan genset), maka:</b></p>
        <ol>
          <li>PLN ditetapkan sebagai listrik utama, dan</li>
          <li>Genset dicatat sebagai listrik cadangan.</li>
        </ol>
      </td>
    </tr>
  </table>
</div>
</fieldset>
</div>
</body>
</html>

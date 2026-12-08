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
<span class="title">Pedoman Tabel Internet</span><br>
<span class="subtitle">Data Pokok Direktorat Jenderal Pendidikan Anak Usia Dini, Pendidikan Dasar dan Menengah</span>
</div>
<div id="form">
<fieldset class="fieldset">
<legend>Internet</legend>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Jenis Layanan Internet</label></td>
      <td valign="top">
        <p>Pilih jenis layanan internet yang digunakan oleh satuan pendidikan.</p>
        <ol>
          <li><b>Shared</b>: Bandwidth digunakan bersama dengan pengguna lain dalam satu jaringan atau area.</li>
		  <li><b>Dedicated</b>: Bandwidth khusus untuk satuan pendidikan dan tidak dibagi dengan pengguna lain.</li>
          <li><b>Broadband</b>: Koneksi menggunakan jaringan seluler, seperti modem atau tethering (personal hotspot).</li>
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Jenis Koneksi</label></td>
      <td valign="top">
        <p>Pilih jenis koneksi internet yang digunakan.</p>
        <ol>
          <li><b>Wireless</b>: Koneksi melalui jaringan nirkabel.</li>
		  <li><b>Fiber Optik</b>: Koneksi melalui serat optik dengan kecepatan dan stabilitas tinggi.</li>
		  <li><b>VSAT</b>: Koneksi melalui satelit, umumnya digunakan di wilayah terpencil.</li>
          <li><b>Seluler</b>: Koneksi menggunakan jaringan seluler dari operator telekomunikasi.</li>
          
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Provider</label></td>
      <td valign="top">
        <p>Isi nama penyedia layanan internet sesuai kontrak atau langganan yang digunakan.</p>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Bandwidth</label></td>
      <td valign="top">
        <p>Isi kapasitas bandwidth internet yang tersedia (dalam Mbps).</p>
        <p>
          Pengisian dapat menggunakan fitur <b>Internet Speed Test</b> yang tersedia pada formulir aplikasi ini,
          atau menggunakan cara pengukuran mandiri sebagaimana dijelaskan di sini.
        </p>
        <p><b>Contoh:</b> 20 Mbps, 50 Mbps, 100 Mbps.</p>

        <p><b>Cara pengukuran mandiri:</b></p>
        <ol>
          <li>Pastikan perangkat terhubung ke jaringan internet satuan pendidikan.</li>
          <li>Buka peramban dan akses layanan pengujian kecepatan internet (misalnya Speedtest atau Fast.com).</li>
          <li>Jalankan pengujian kecepatan.</li>
          <li>Catat hasil Download (Mbps), Upload (Mbps), dan Latency (ms).</li>
        </ol>

        <p><b>Catatan:</b></p>
        <ol>
          <li>Lakukan pengujian pada jam operasional normal.</li>
          <li>Disarankan melakukan pengujian lebih dari satu kali dan menggunakan nilai rata-rata.</li>
          <li>Pastikan tidak ada aktivitas unduhan besar saat pengujian.</li>
        </ol>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Bandwidth Up</label></td>
      <td valign="top">
        <p>Isi kecepatan unggah (upload) dalam Mbps berdasarkan hasil pengukuran.</p>
        <p>
          Pengukuran dapat menggunakan fitur <b>Test Upload</b> pada formulir aplikasi ini,
          atau menggunakan cara pengukuran mandiri sebagaimana dijelaskan di atas.
        </p>
        <p><b>Contoh:</b> Upload 10 Mbps.</p>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Bandwidth Down</label></td>
      <td valign="top">
        <p>Isi kecepatan unduh (download) dalam Mbps berdasarkan hasil pengukuran.</p>
        <p>
          Pengukuran dapat menggunakan fitur <b>Test Download</b> pada formulir aplikasi ini,
          atau menggunakan cara pengukuran mandiri sebagaimana dijelaskan di atas.
        </p>
        <p><b>Contoh:</b> Download 20 Mbps.</p>
      </td>
    </tr>
  </table>
</div>

<div>
  <table class="table">
    <tr>
      <td valign="top"><label>Latency</label></td>
      <td valign="top">
        <p>Isi rata-rata waktu tunda (latency) koneksi internet dalam milidetik (ms).</p>
        <p>
          Pengukuran dapat menggunakan fitur <b>Test Latency</b> pada formulir aplikasi ini,
          atau menggunakan cara pengukuran mandiri sebagaimana dijelaskan di atas.
        </p>
        <p><b>Contoh:</b> Latency 18 ms.</p>
      </td>
    </tr>
  </table>
</div>


</fieldset>
</div>
</body>
</html>

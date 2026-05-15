<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PREMINYUM Yonetim Paneli</title>
    <link rel="stylesheet" href="y2style.css">
    <link rel="stylesheet" href="preferences.css">
</head>
<body>
<nav>
    <img src="images/logo.png" alt="Logo">
    <div class="logo">PREMINYUM NAKLIYAT</div>
    <input type="checkbox" id="check">
    <label for="check" class="checkbtn"><span>&#9776;</span></label>
    <ul>
        <li><a href="yonetim.php" class="active">Anasayfa</a></li>
        <li><a href="personel-yonetimi.php">Personel</a></li>
        <li><a href="stok-yonetimi.php">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php">Rezervasyon</a></li>
        <li><a href="sofor-panel.php">Sofor Paneli</a></li>
        <li><a href="rapor.php">Raporlar</a></li>
        <li><a href="maliye-raporlama.php">Maliye</a></li>
        <li><a href="araclarim.php">Araclarim</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Yonetim Paneli</h1>
            <p>Operasyon, ekip, stok, rezervasyon, sofor gorevleri, maliyet ve arac takibini tek merkezden yonetin.</p>
        </div>
        <div class="action-group">
            <a href="araclarim.php" class="btn">Araclarimi Ac</a>
            <a href="sofor-panel.php" class="btn btn-secondary">Sofor Paneli</a>
            <a href="cikis.php" class="btn btn-secondary">Cikis Yap</a>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card"><span>Yonetim modulu</span><strong>7 ana alan</strong></div>
        <div class="metric-card"><span>Takip akisi</span><strong>Rezervasyon + sofor</strong></div>
        <div class="metric-card"><span>Hizli erisim</span><strong>Arac + gorev paneli</strong></div>
    </div>

    <div class="admin-grid">
        <article class="admin-card">
            <img src="images/hakkimizda_1.png" alt="Personel yonetimi" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Personel Yonetimi</h3>
            <p class="inline-note" style="margin-bottom:18px;">Calisan kayitlarini goruntuleyin, guncelleyin ve yeni personel ekleyin.</p>
            <a href="personel-yonetimi.php" class="btn">Personeli Yonet</a>
        </article>
        <article class="admin-card">
            <img src="images/depo.png" alt="Stok yonetimi" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Stok Yonetimi</h3>
            <p class="inline-note" style="margin-bottom:18px;">Malzeme ve ekipman stoklarini duzenli takip edin.</p>
            <a href="stok-yonetimi.php" class="btn">Stogu Yonet</a>
        </article>
        <article class="admin-card">
            <img src="images/iletisim.png" alt="Rezervasyon yonetimi" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Rezervasyon Yonetimi</h3>
            <p class="inline-note" style="margin-bottom:18px;">Teklifleri inceleyin, sofor atayin, arac secin ve operasyonu yonetin.</p>
            <a href="rezervasyon-yonetimi.php" class="btn">Rezervasyonlari Yonet</a>
        </article>
        <article class="admin-card">
            <img src="images/car_filo.png" alt="Sofor paneli" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Sofor Gorev Paneli</h3>
            <p class="inline-note" style="margin-bottom:18px;">Soforlerin rotalarini, araclarini ve sabah checklist durumlarini canli takip edin.</p>
            <a href="sofor-panel.php" class="btn">Paneli Ac</a>
        </article>
        <article class="admin-card">
            <img src="images/teklif_al.png" alt="Raporlar" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Raporlar</h3>
            <p class="inline-note" style="margin-bottom:18px;">Iletisim mesajlarini ve operasyon ozetlerini merkezi olarak goruntuleyin.</p>
            <a href="rapor.php" class="btn">Raporlari Ac</a>
        </article>
        <article class="admin-card">
            <img src="images/car_filo.png" alt="Maliye raporlama" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Maliye Raporlama</h3>
            <p class="inline-note" style="margin-bottom:18px;">Tahmini ciro, gider dagilimi ve net operasyon projeksiyonunu izleyin.</p>
            <a href="maliye-raporlama.php" class="btn">Maliyeyi Gor</a>
        </article>
        <article class="admin-card">
            <img src="images/car_filo.png" alt="Araclarim" style="width:100%; height:220px; object-fit:cover; border-radius:18px; margin-bottom:18px;">
            <h3 style="color:#2c3e50; margin-bottom:10px;">Araclarim</h3>
            <p class="inline-note" style="margin-bottom:18px;">Arac fotograflari, bakim takvimi, ruhsat bilgileri ve kullanim gecmisini yonetin.</p>
            <a href="araclarim.php" class="btn">Araclari Yonet</a>
        </article>
    </div>
</section>

<footer>
    <p>&copy; Preminyum Nakliyat Ltd. Sti. | Tum Haklari Saklidir.</p>
    <p>Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
</footer>
<script src="site-preferences.js"></script>
</body>
</html>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Detayi | PREMINYUM NAKLIYAT</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="blogstyle.css">
    <link rel="stylesheet" href="preferences.css">
</head>
<body>
    <nav>
        <img src="images/logo.png" alt="Logo">
        <div class="logo">PREMINYUM NAKLIYAT</div>
        <input type="checkbox" id="check">
        <label for="check" class="checkbtn">
            <span>&#9776;</span>
        </label>
        <ul>
            <li><a href="index.php">Anasayfa</a></li>
            <li><a href="kurumsal.php">Kurumsal</a></li>
            <li><a href="hizmetler.php">Hizmetlerimiz</a></li>
            <li><a href="galeri.php">Galeri</a></li>
            <li><a href="blog.php" class="active">Blog</a></li>
            <li><a href="iletisim.php">Iletisim</a></li>
            <li><a href="teklif.php" class="btn-small">Teklif Al</a></li>
        </ul>
    </nav>

    <header class="hero small-hero" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/blog.png'); background-size: cover; background-position: center;">
        <h1>Blog Detayi</h1>
        <p>Preminyum Nakliyat blog yazisi.</p>
    </header>

    <section class="blog-container">
        <article class="blog-card" style="max-width: 900px; margin: 0 auto;">
            <div class="blog-content">
                <span class="blog-date">Guncel Icerik</span>
                <h3>Tasinma surecinde planlama, paketleme ve operasyon yonetimi</h3>
                <p>Bu sayfa blog kartlarindaki detay baglantilarinin kirilmamasi icin PHP olarak eklendi. Ihtiyac halinde her yazi icin ayri detay sayfalari da ayni yapida uretilebilir.</p>
                <p>Su an sistemde tek tip uzanti kullanimi icin blog detay rotasi da <code>blog-detay.php</code> olarak calisiyor.</p>
                <a href="blog.php" class="btn">Bloga Don</a>
            </div>
        </article>
    </section>

    <footer>
        <p>&copy; Preminyum Nakliyat Ltd. Sti. | Tum Haklari Saklidir.</p>
        <p>Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
    </footer>

    <script src="site-preferences.js"></script>
</body>
</html>

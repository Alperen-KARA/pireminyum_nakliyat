<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog | PREMINYUM NAKL\u0130YAT</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="blogstyle.css">
    <link rel="stylesheet" href="preferences.css">
</head>
<body>

    <nav>
        <img src="images/logo.png" alt="Logo">
        <div class="logo">PREMÄ°NYUM NAKLÄ°YAT</div>
     
        <input type="checkbox" id="check">
    <label for="check" class="checkbtn">
        <span>&#9776;</span>
    </label>
     
        <ul>
     <li><a href="index.php">Anasayfa</a></li>
     <li><a href="kurumsal.php">Kurumsal</a></li>
     <li class="dropdown">
        <a href="hizmetler.php">Hizmetlerimiz</a>
        </li>
      <li><a href="galeri.php">Galeri</a></li>
     <li><a href="blog.php" class="active">Blog</a></li>
      <li><a href="iletisim.php">Ä°letiÅŸim</a></li>
     <li><a href="teklif.php" class="btn-small">Teklif Al</a></li>
    </ul>
    </nav>
    <header class="hero small-hero" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/blog.png'); background-size: cover; background-position: center;">
        <h1>Nakliyat Rehberi & Haberler</h1>
        <p>TaÅŸÄ±nma sÃ¼recinizi kolaylaÅŸtÄ±racak ipuÃ§larÄ± ve bizden haberler.</p>
    </header>

    <section class="blog-container">
        <div class="blog-grid">
            
            <article class="blog-card">
                <div class="blog-image">
                    <img src="images/paketleme.png" alt="EÅŸya Paketleme">
                </div>
                <div class="blog-content">
                    <span class="blog-date">15 MayÄ±s 2024</span>
                    <h3>DoÄŸru EÅŸya Paketleme Teknikleri</h3>
                    <p>KÄ±rÄ±lacak eÅŸyalarÄ±nÄ±zÄ± nasÄ±l paketlemelisiniz? TaÅŸÄ±nÄ±rken hasarÄ± Ã¶nleyen 5 altÄ±n kuralÄ± sizler iÃ§in derledik.</p>
                    <a href="blog-detay.php" class="read-more">DevamÄ±nÄ± Oku â†’</a>
                </div>
            </article>

            <article class="blog-card">
                <div class="blog-image">
                    <img src="images/Ofis.png" alt="Ofis TaÅŸÄ±ma">
                </div>
                <div class="blog-content">
                    <span class="blog-date">02 Haziran 2024</span>
                    <h3>Ofis TaÅŸÄ±ma SÃ¼recinde Ä°ÅŸ AkÄ±ÅŸÄ±</h3>
                    <p>Ä°ÅŸ yerinizi taÅŸÄ±rken zaman kaybetmeyin. Profesyonel ofis taÅŸÄ±macÄ±lÄ±ÄŸÄ±nda dikkat edilmesi gerekenler.</p>
                    <a href="blog-detay.php" class="read-more">DevamÄ±nÄ± Oku â†’</a>
                </div>
            </article>

            <article class="blog-card">
                <div class="blog-image">
                    <img src="images/Asansorlu.png" alt="AsansÃ¶rlÃ¼ Nakliyat">
                </div>
                <div class="blog-content">
                    <span class="blog-date">20 Haziran 2024</span>
                    <h3>AsansÃ¶rlÃ¼ NakliyatÄ±n AvantajlarÄ±</h3>
                    <p>Neden asansÃ¶rlÃ¼ nakliyat tercih etmelisiniz? Hem zamandan hem de eÅŸya gÃ¼venliÄŸinden kazanÄ±n.</p>
                    <a href="blog-detay.php" class="read-more">DevamÄ±nÄ± Oku â†’</a>
                </div>
            </article>

        </div>

        <aside class="blog-sidebar">
            <div class="sidebar-widget">
                <h3>Kategoriler</h3>
                <ul>
                    <li><a href="#">Evden Eve Nakliyat</a></li>
                    <li><a href="#">Ofis TaÅŸÄ±ma</a></li>
                    <li><a href="#">Paketleme Ä°puÃ§larÄ±</a></li>
                    <li><a href="#">SigortalÄ± TaÅŸÄ±macÄ±lÄ±k</a></li>
                </ul>
            </div>
            
            <div class="sidebar-widget">
                <h3>HÄ±zlÄ± Ä°letiÅŸim</h3>
                <p>SorularÄ±nÄ±z mÄ± var? Bizi hemen arayÄ±n.</p>
                <a href="tel:05550000000" class="btn-small" style="display:block; text-align:center;">TÄ±kla Ara</a>
            </div>
        </aside>
    </section>

    <footer>
        <p>&copy; Preminyum Nakliyat Ltd. Åti. | TÃ¼m HaklarÄ± SaklÄ±dÄ±r.</p>
        <p id="iletisim">Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
    </footer>

    <script src="site-preferences.js"></script>
</body>
</html>



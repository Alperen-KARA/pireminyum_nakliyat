<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ä°letiÅŸim | PREMINYUM NAKLÄ°YAT</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="iletisim.css">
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
     <li><a href="blog.php">Blog</a></li>
      <li><a href="iletisim.php" class="active">Ä°letiÅŸim</a></li>
     <li><a href="teklif.php" class="btn-small">Teklif Al</a></li>
    </ul>
    </nav>

    <header class="hero small-hero" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/iletisim.png'); background-size: cover; background-position: center;">
        <h1>Bize UlaÅŸÄ±n</h1>
        <p>Her tÃ¼rlÃ¼ soru, gÃ¶rÃ¼ÅŸ ve nakliye talepleriniz iÃ§in yanÄ±nÄ±zdayÄ±z.</p>
    </header>

    <section class="contact-page">
        <div class="container">
            <div class="contact-wrapper">
                
                <div class="contact-info">
                    <h2>Ä°letiÅŸim Bilgilerimiz</h2>
                    <p>Bizimle aÅŸaÄŸÄ±daki kanallar Ã¼zerinden 7/24 iletiÅŸime geÃ§ebilirsiniz.</p>
                    
                    <div class="info-item">
                        <span class="icon">ğŸ“</span>
                        <div>
                            <h4>Adres</h4>
                            <p>Selahaddin Eyyubi, 1596. Sk. no:6, 34517 Esenyurt/Ä°stanbul</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="icon">ğŸ“</span>
                        <div>
                            <h4>Telefon</h4>
                            <p>+90 540 523 0010<br>+90 212 523 0010</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="icon">âœ‰</span>
                        <div>
                            <h4>E-posta</h4>
                            <p>preminyumnakliyat@gmail.com</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="icon">â°</span>
                        <div>
                            <h4>Ã‡alÄ±ÅŸma Saatleri</h4>
                            <p>Pazartesi - Pazar: 08:30 - 20:00</p>
                        </div>
                    </div>
                </div>

                <div class="contact-form-container">
                    <h2>Mesaj GÃ¶nderin</h2>
                    <form action="iletisim_kaydet.php" method="post">
                        <div class="form-group">
                            <label>AdÄ±nÄ±z SoyadÄ±nÄ±z</label>
                            <input type="text" name="ad_soyad" placeholder="AdÄ±nÄ±z" required>
                        </div>
                        <div class="form-group">
                            <label>E-posta Adresiniz</label>
                            <input type="email" name="email" placeholder="E-posta" required>
                        </div>
                        <div class="form-group">
                            <label>Konu</label>
                            <input type="text" name="konu" placeholder="Mesaj Konusu" required>
                        </div>
                        <div class="form-group">
                            <label>MesajÄ±nÄ±z</label>
                            <textarea name="mesaj" rows="5" placeholder="Size nasÄ±l yardÄ±mcÄ± olabiliriz?" required></textarea>
                        </div>
                        <button type="submit" class="submit-btn">MesajÄ± GÃ¶nder</button>
                    </form>
                </div>

            </div>
        </div>

        <div class="map-container">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3694.0008592694703!2d28.653629456165!3d41.05859161151589!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14b558b93912a3a9%3A0x899d53c66d44c1ba!2sSelahaddin%20Eyyubi%2C%201596.%20Sk.%20no%3A6%2C%2034517%20Esenyurt%2F%C4%B0stanbul!5e1!3m2!1str!2str!4v1768820993238!5m2!1str!2str"
                width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy">
            </iframe>
        </div>
    </section>

    <footer>
        <p>&copy; Karasoy Nakliyat Ltd. Åti. | TÃ¼m HaklarÄ± SaklÄ±dÄ±r.</p>
        <p>Tel: +90 212 523 0010 | E-posta: karasoynakliyat@gmail.com</p>
    </footer>

    <script src="site-preferences.js"></script>
</body>
</html>




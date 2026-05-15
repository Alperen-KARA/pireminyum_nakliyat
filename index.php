<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PREM&#304;NYUM NAKL&#304;YAT | G&uuml;venilir Ta&#351;&#305;mac&#305;l&#305;k</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="teklif.css">
    <link rel="stylesheet" href="preferences.css">
</head>
<body>

    <nav>
        <img src="images/logo.png" alt="Logo">
        <div class="logo">PREM&#304;NYUM NAKL&#304;YAT</div>

        <input type="checkbox" id="check">
        <label for="check" class="checkbtn">
            <span>&#9776;</span>
        </label>

        <ul>
            <li><a href="index.php" class="active">Anasayfa</a></li>
            <li><a href="kurumsal.php">Kurumsal</a></li>
            <li class="dropdown">
                <a href="hizmetler.php">Hizmetlerimiz</a>
            </li>
            <li><a href="galeri.php">Galeri</a></li>
            <li><a href="blog.php">Blog</a></li>
            <li><a href="iletisim.php">&#304;leti&#351;im</a></li>
            <li><a href="teklif.php" class="btn-small">Teklif Al</a></li>
        </ul>
    </nav>

    <header class="hero">
        <h1>E&#351;yalar&#305;n&#305;z G&uuml;vende!</h1>
        <p>&#350;ehir i&ccedil;i ve &#351;ehirler aras&#305; profesyonel ta&#351;&#305;mac&#305;l&#305;k i&ccedil;in hemen teklif al&#305;n.</p>
        <a href="teklif.php" class="btn">Hemen Teklif Al</a>
    </header>

    <section id="hizmetler" class="services">
        <h2>Hizmetlerimiz</h2>
        <div class="service-grid">
            <div class="service-card">
                <img src="images/Evdeneve.png" alt="Ev Ta&#351;&#305;ma">
                <h3>Ev Ta&#351;&#305;mac&#305;l&#305;&#287;&#305;</h3>
                <p>E&#351;yalar&#305;n&#305;z&#305; &ouml;zenle paketliyor, yeni evinize hasars&#305;z bir &#351;ekilde ula&#351;t&#305;r&#305;yoruz.</p>
            </div>
            <div class="service-card">
                <img src="images/Ofis.png" alt="Ofis Ta&#351;&#305;ma">
                <h3>Ofis Ta&#351;&#305;mac&#305;l&#305;&#287;&#305;</h3>
                <p>&#304;&#351; yerinizi profesyonel ekipmanlarla, i&#351; ak&#305;&#351;&#305;n&#305;z&#305; bozmadan ta&#351;&#305;yoruz.</p>
            </div>
            <div class="service-card">
                <img src="images/Asansorlu.png" alt="Asans&ouml;rl&uuml; Nakliyat">
                <h3>Asans&ouml;rl&uuml; Ta&#351;&#305;ma</h3>
                <p>Y&uuml;ksek katl&#305; binalarda e&#351;yalar&#305;n&#305;z&#305; asans&ouml;r sistemimizle g&uuml;venle transfer ediyoruz.</p>
            </div>
        </div>
    </section>

    <section class="quote-page">
        <div class="container">
            <h2 style="text-align: center; font-size: 40px; margin-bottom: 20px;">&Uuml;cretsiz Teklif Al&#305;n</h2>
            <div class="quote-container">
                <form action="teklif_kaydet.php" method="POST" enctype="multipart/form-data" class="js-route-quote-form">
                    <div class="form-section">
                        <h3>1. &#304;leti&#351;im Bilgileri</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Ad&#305;n&#305;z Soyad&#305;n&#305;z</label>
                                <input type="text" name="ad_soyad" placeholder="&Ouml;rn: Ahmet Y&#305;lmaz" required>
                            </div>
                            <div class="form-group">
                                <label>Telefon Numaran&#305;z</label>
                                <input type="tel" name="telefon" placeholder="05XX XXX XX XX" required>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="form-section">
                        <h3>2. Ta&#351;&#305;ma Detaylar&#305;</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nereden (&#350;ehir/&#304;l&ccedil;e)</label>
                                <input type="text" name="nereden" placeholder="&Ccedil;&#305;k&#305;&#351; Adresi" required>
                            </div>
                            <div class="form-group">
                                <label>Nereye (&#350;ehir/&#304;l&ccedil;e)</label>
                                <input type="text" name="nereye" placeholder="Var&#305;&#351; Adresi" required>
                            </div>
                            <div class="form-group">
                                <label>Bulundu&#287;unuz Kat</label>
                                <input type="number" min="0" name="bulundugunuz_kat" placeholder="&Ouml;rn: 3">
                            </div>
                            <div class="form-group">
                                <label>Gidilecek Kat</label>
                                <input type="number" min="0" name="gidilecek_kat" placeholder="&Ouml;rn: 5">
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="form-section">
                        <h3>3. E&#351;ya ve Hizmet Se&ccedil;imi</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>E&#351;ya Miktar&#305; / Daire Tipi</label>
                                <select name="esya_tipi">
                                    <option>1+1 Daire</option>
                                    <option>2+1 Daire</option>
                                    <option>3+1 Daire</option>
                                    <option>4+1 ve &Uuml;zeri</option>
                                    <option>Ofis / B&uuml;ro</option>
                                    <option>Par&ccedil;a E&#351;ya</option>
                                </select>
                            </div>
                            <div class="form-group office-area-field" hidden>
                                <label>Ofis / B&uuml;ro Metrekare</label>
                                <input type="number" min="1" name="ofis_metrekare" placeholder="&Ouml;rn: 120">
                            </div>
                            <div class="form-group">
                                <label>Ta&#351;&#305;nma Tarihi</label>
                                <input type="date" name="tasinma_tarihi" required>
                            </div>
                        </div>

                        <div class="form-group extra-services">
                            <label>Ekstra Hizmetler</label>

                            <label class="checkbox-item">
                                <input type="checkbox" name="hizmet[]" value="asansor"> Asans&ouml;rl&uuml; Ta&#351;&#305;ma
                            </label>

                            <label class="checkbox-item">
                                <input type="checkbox" name="hizmet[]" value="koli"> Kolileme Hizmeti
                            </label>

                            <label class="checkbox-item">
                                <input type="checkbox" name="hizmet[]" value="temizlik"> Temizlik Hizmeti
                            </label>
                        </div>

                        <div class="form-group special-items">
                            <label>&Ouml;zel E&#351;yalar</label>

                            <label class="checkbox-item">
                                <input type="checkbox" name="ozel_esya[]" value="mermer"> Mermer Masa Ta&#351;&#305;ma
                            </label>

                            <label class="checkbox-item">
                                <input type="checkbox" name="ozel_esya[]" value="piyano"> Piyano Ta&#351;&#305;ma
                            </label>

                            <label class="checkbox-item">
                                <input type="checkbox" name="ozel_esya[]" value="casa"> &Ccedil;elik Kasa Ta&#351;&#305;ma
                            </label>
                        </div>
                    </div>

                    <hr>

                    <div class="form-section route-estimate-section">
                        <h3>4. Ortalama Fiyat ve G&uuml;zerg&acirc;h &Ouml;nizlemesi</h3>
                        <p class="route-helper-text">Nereden ve nereye alanlar&#305;n&#305; doldurduktan sonra hesaplama yap&#305;n. Haritada rota, tahmini mesafe, s&uuml;re ve ortalama fiyat g&ouml;sterilir.</p>
                        <button type="button" class="btn route-preview-trigger">Ortalama Fiyat&#305; ve G&uuml;zerg&acirc;h&#305; G&ouml;ster</button>

                        <div class="route-preview-card" hidden>
                            <div class="route-preview-stats">
                                <div class="route-stat-box">
                                    <span class="route-stat-label">Ortalama Fiyat</span>
                                    <strong class="route-estimated-price">-</strong>
                                </div>
                                <div class="route-stat-box">
                                    <span class="route-stat-label">Tahmini Mesafe</span>
                                    <strong class="route-distance">-</strong>
                                </div>
                                <div class="route-stat-box">
                                    <span class="route-stat-label">Tahmini S&uuml;re</span>
                                    <strong class="route-duration">-</strong>
                                </div>
                            </div>
                            <div class="route-map" aria-label="G&uuml;zerg&acirc;h haritas&#305;"></div>
                        </div>

                        <input type="hidden" name="tahmini_fiyat" class="route-hidden-price">
                        <input type="hidden" name="tahmini_mesafe" class="route-hidden-distance">
                        <input type="hidden" name="rota_ozeti" class="route-hidden-summary">
                    </div>

                    <div class="form-group">
                        <label>&Ouml;zel Notlar (Varsa Piyano, Kasa, Mermer Masa vb.)</label>
                        <textarea rows="4" name="notes" placeholder="Notlar&#305;n&#305;z&#305; sa&#287;l&#305;kl&#305; fiyat alabilmek i&ccedil;in detayl&#305;ca yaz&#305;n&#305;z." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Foto&#287;raf Ekleyin</label>
                        <input type="file" name="fotograflar[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <small class="upload-help">Birden fazla foto&#287;raf ekleyebilirsiniz. Desteklenen formatlar: JPG, PNG, WEBP.</small>
                    </div>

                    <button type="submit" class="submit-btn large">Teklif Talebini G&ouml;nder</button>
                </form>
            </div>
        </div>
    </section>

    <footer>
        <p>&copy; Preminyum Nakliyat Ltd. &#350;ti. | T&uuml;m Haklar&#305; Sakl&#305;d&#305;r.</p>
        <p id="iletisim">Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="teklif-harita.js"></script>
    <script src="site-preferences.js"></script>
</body>
</html>


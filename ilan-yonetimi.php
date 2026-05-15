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
    <title>Ilan Yonetimi - PREMINYUM</title>
    <link rel="stylesheet" href="y2style.css">
    <link rel="stylesheet" href="preferences.css">
    <style>
        .management-section { padding: 50px 20px; max-width: 1200px; margin: auto; }
        .form-container { background: white; padding: 30px; border-radius: 8px; margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f4f4f4; }
        .status { padding: 5px 10px; border-radius: 4px; color: white; }
        .active { background: #27ae60; }
        .inactive { background: gray; }
    </style>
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
        <li><a href="yonetim.php">Anasayfa</a></li>
        <li><a href="personel-yonetimi.php">Personel</a></li>
        <li><a href="stok-yonetimi.php">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php">Rezervasyon</a></li>
        <li><a href="ilan-yonetimi.php" class="active">Ilanlar</a></li>
    </ul>
</nav>

<section class="management-section">
    <h2>Ilan Yonetimi</h2>

    <div class="form-container">
        <h3>Yeni Is Ilani Yayinla</h3>
        <form>
            <div class="form-group">
                <label>Ilan Basligi</label>
                <input type="text" placeholder="Pozisyon adi" required>
            </div>
            <div class="form-group">
                <label>Departman</label>
                <select required>
                    <option>Tasimacilik</option>
                    <option>Paketleme</option>
                    <option>Yonetim</option>
                    <option>Ofis</option>
                </select>
            </div>
            <div class="form-group">
                <label>Lokasyon</label>
                <input type="text" placeholder="Istanbul" required>
            </div>
            <div class="form-group">
                <label>Aciklama</label>
                <textarea placeholder="Is tanimi ve gereklilikler" rows="5" required></textarea>
            </div>
            <div class="form-group">
                <label>Son Basvuru Tarihi</label>
                <input type="date" required>
            </div>
            <button type="submit" class="submit-btn">Ilan Yayinla</button>
        </form>
    </div>

    <h3>Mevcut Ilanlar</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Baslik</th>
                <th>Departman</th>
                <th>Lokasyon</th>
                <th>Durum</th>
                <th>Islemler</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>Tasimaci Araniyor</td>
                <td>Tasimacilik</td>
                <td>Istanbul</td>
                <td><span class="status active">Aktif</span></td>
                <td><a href="#" class="btn">Duzenle</a> <a href="#" class="btn">Kapat</a></td>
            </tr>
            <tr>
                <td>2</td>
                <td>Paketleme Uzmani</td>
                <td>Paketleme</td>
                <td>Ankara</td>
                <td><span class="status inactive">Kapali</span></td>
                <td><a href="#" class="btn">Duzenle</a> <a href="#" class="btn">Yeniden Ac</a></td>
            </tr>
        </tbody>
    </table>
</section>

<footer>
    <p>&copy; Preminyum Nakliyat Ltd. Sti. | Tum Haklari Saklidir.</p>
    <p>Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
</footer>
<script src="site-preferences.js"></script>
</body>
</html>

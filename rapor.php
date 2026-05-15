<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

$mesajlar = $conn->query("SELECT * FROM iletisimler ORDER BY id DESC");
$ozet = $conn->query("SELECT COUNT(*) AS total FROM iletisimler")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raporlar - PREMINYUM</title>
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
        <li><a href="yonetim.php">Anasayfa</a></li>
        <li><a href="personel-yonetimi.php">Personel</a></li>
        <li><a href="stok-yonetimi.php">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php">Rezervasyon</a></li>
        <li><a href="rapor.php" class="active">Raporlar</a></li>
        <li><a href="maliye-raporlama.php">Maliye</a></li>
        <li><a href="araclarim.php">Araçlarım</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>İletişim Raporları</h1>
            <p>Web sitesinden gelen mesajları takip edin ve gereksiz kayıtları temizleyin.</p>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Toplam mesaj</span>
            <strong><?php echo (int) ($ozet['total'] ?? 0); ?></strong>
        </div>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <div>
                <h3>İletişim Mesajları</h3>
                <p>Web sitesinden gelen mesajları takip edin ve gereksiz kayıtları temizleyin.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ad Soyad</th>
                        <th>E-posta</th>
                        <th>Konu</th>
                        <th>Mesaj</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($mesajlar->num_rows > 0): ?>
                        <?php while ($mesaj = $mesajlar->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($mesaj['ad_soyad'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($mesaj['email'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($mesaj['konu'] ?? ''); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($mesaj['mesaj'] ?? '')); ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="sil.php?id=<?php echo (int) $mesaj['id']; ?>&tablo=iletisimler" class="btn btn-danger" onclick="return confirm('Bu mesaj silinsin mi?');">Sil</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="empty-state">Henüz iletişim mesajı yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<footer>
    <p>&copy; Preminyum Nakliyat Ltd. Şti. | Tüm Hakları Saklıdır.</p>
    <p>Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
</footer>
    <script src="site-preferences.js"></script>
</body>
</html>






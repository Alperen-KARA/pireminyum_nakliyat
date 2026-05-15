<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

$sonuc = $conn->query("SELECT * FROM teklifler ORDER BY tarih DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teklif Listesi - PREMINYUM</title>
    <link rel="stylesheet" href="y2style.css">
    <link rel="stylesheet" href="preferences.css">
</head>
<body>

<nav>
    <img src="images/logo.png" alt="Logo">
    <div class="logo">PREM&#304;NYUM NAKL&#304;YAT</div>
    <input type="checkbox" id="check">
    <label for="check" class="checkbtn"><span>&#9776;</span></label>
    <ul>
        <li><a href="yonetim.php">Anasayfa</a></li>
        <li><a href="personel-yonetimi.php">Personel</a></li>
        <li><a href="stok-yonetimi.php">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php" class="active">Rezervasyon</a></li>
        <li><a href="rapor.php">Raporlar</a></li>
        <li><a href="maliye-raporlama.php">Maliye</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Gelen Teklifler</h1>
            <p>T&uuml;m teklif kay&#305;tlar&#305;n&#305; &ouml;zet olarak g&ouml;r&uuml;nt&uuml;leyin ve detay i&ccedil;in rezervasyon sayfas&#305;na ge&ccedil;in.</p>
        </div>
        <a href="rezervasyon-yonetimi.php" class="btn btn-secondary">Rezervasyona D&ouml;n</a>
    </div>

    <div class="table-card">
        <div class="table-wrap" style="padding-top: 24px;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ad Soyad</th>
                        <th>Nereden</th>
                        <th>Nereye</th>
                        <th>E&#351;ya Tipi</th>
                        <th>Tarih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sonuc->num_rows > 0): ?>
                        <?php while ($row = $sonuc->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo (int) ($row['id'] ?? 0); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['ad_soyad'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['nereden'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['nereye'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['esya_tipi'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['tarih'] ?? '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="empty-state">Hen&uuml;z gelen teklif yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<footer>
    <p>&copy; Preminyum Nakliyat Ltd. &#350;ti. | T&uuml;m Haklar&#305; Sakl&#305;d&#305;r.</p>
    <p>Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
</footer>
    <script src="site-preferences.js"></script>
</body>
</html>

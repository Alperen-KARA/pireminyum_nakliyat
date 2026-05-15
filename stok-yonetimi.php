<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['ekle'])) {
        $urunAdi = trim($_POST['urun_adi'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $miktar = (int) ($_POST['miktar'] ?? 0);
        $birim = trim($_POST['birim'] ?? '');

        $stmt = $conn->prepare("INSERT INTO stok (urun_adi, kategori, miktar, birim) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $urunAdi, $kategori, $miktar, $birim);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['guncelle'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $urunAdi = trim($_POST['urun_adi'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $miktar = (int) ($_POST['miktar'] ?? 0);
        $birim = trim($_POST['birim'] ?? '');

        $stmt = $conn->prepare("UPDATE stok SET urun_adi = ?, kategori = ?, miktar = ?, birim = ? WHERE id = ?");
        $stmt->bind_param("ssisi", $urunAdi, $kategori, $miktar, $birim, $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: stok-yonetimi.php");
    exit();
}

$duzenleStok = null;
if (isset($_GET['duzenle'])) {
    $id = (int) $_GET['duzenle'];
    $stmt = $conn->prepare("SELECT * FROM stok WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $duzenleStok = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$stoklar = $conn->query("SELECT * FROM stok ORDER BY kategori ASC, urun_adi ASC");
$stokSayisi = $conn->query("SELECT COUNT(*) AS total FROM stok")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Yönetimi - PREMINYUM</title>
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
        <li><a href="stok-yonetimi.php" class="active">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php">Rezervasyon</a></li>
        <li><a href="rapor.php">Raporlar</a></li>
        <li><a href="maliye-raporlama.php">Maliye</a></li>
        <li><a href="araclarim.php">Araçlarım</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Stok Yönetimi</h1>
            <p>Paketleme, ekipman ve ofis stoklarınızı tek panelden takip edin.</p>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Toplam stok kalemi</span>
            <strong><?php echo (int) $stokSayisi; ?></strong>
        </div>
    </div>

    <div class="form-container" style="margin-bottom: 24px;">
        <div class="page-header" style="margin-bottom: 18px;">
            <div>
                <h2><?php echo $duzenleStok ? 'Stok Kaydı Düzenle' : 'Yeni Stok Kalemi Ekle'; ?></h2>
                <p>Paketleme, ekipman ve ofis stoklarınızı tek panelden takip edin.</p>
            </div>
        </div>

        <form method="post" class="admin-form">
            <?php if ($duzenleStok): ?>
                <input type="hidden" name="id" value="<?php echo (int) $duzenleStok['id']; ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Ürün Adı</label>
                    <input type="text" name="urun_adi" value="<?php echo htmlspecialchars($duzenleStok['urun_adi'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" required>
                        <?php
                        $kategoriler = ['Paketleme Malzemesi', 'Taşımacılık Ekipmanı', 'Ofis Malzemesi', 'Diğer'];
                        foreach ($kategoriler as $kategori):
                        ?>
                            <option value="<?php echo $kategori; ?>" <?php echo (($duzenleStok['kategori'] ?? '') === $kategori) ? 'selected' : ''; ?>><?php echo $kategori; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Miktar</label>
                    <input type="number" name="miktar" min="0" value="<?php echo htmlspecialchars((string) ($duzenleStok['miktar'] ?? '')); ?>" required>
                </div>
                <div class="form-group">
                    <label>Birim</label>
                    <select name="birim" required>
                        <?php
                        $birimler = ['Adet', 'Kg', 'Metre', 'Rulo', 'Koli'];
                        foreach ($birimler as $birim):
                        ?>
                            <option value="<?php echo $birim; ?>" <?php echo (($duzenleStok['birim'] ?? '') === $birim) ? 'selected' : ''; ?>><?php echo $birim; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" name="<?php echo $duzenleStok ? 'guncelle' : 'ekle'; ?>" class="submit-btn">
                <?php echo $duzenleStok ? 'Stok Kaydını Güncelle' : 'Stok Kalemi Ekle'; ?>
            </button>
        </form>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <div>
                <h3>Mevcut Stok</h3>
                <p>Paketleme, ekipman ve ofis stoklarınızı tek panelden takip edin.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ürün Adı</th>
                        <th>Kategori</th>
                        <th>Miktar</th>
                        <th>Birim</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($stoklar->num_rows > 0): ?>
                        <?php while ($stok = $stoklar->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($stok['urun_adi'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($stok['kategori'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars((string) ($stok['miktar'] ?? '0')); ?></td>
                                <td><?php echo htmlspecialchars($stok['birim'] ?? ''); ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="?duzenle=<?php echo (int) $stok['id']; ?>" class="btn">Düzenle</a>
                                        <a href="sil.php?id=<?php echo (int) $stok['id']; ?>&tablo=stok" class="btn btn-danger" onclick="return confirm('Bu stok kaydı silinsin mi?');">Sil</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="empty-state">Henüz stok kaydı yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<footer>
    <p>Paketleme, ekipman ve ofis stoklarınızı tek panelden takip edin.</p>
    <p>Paketleme, ekipman ve ofis stoklarınızı tek panelden takip edin.</p>
</footer>
    <script src="site-preferences.js"></script>
</body>
</html>





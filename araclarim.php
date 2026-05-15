<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

function ensureVehicleTable(mysqli $conn): void
{
    $sql = "
        CREATE TABLE IF NOT EXISTS araclar (
            id INT AUTO_INCREMENT PRIMARY KEY,
            arac_adi VARCHAR(120) NOT NULL,
            plaka VARCHAR(30) NOT NULL,
            model_yili INT NULL,
            durum VARCHAR(60) NOT NULL DEFAULT 'Aktif',
            km INT NULL,
            son_yag_bakim_tarihi DATE NULL,
            sonraki_yag_bakim_tarihi DATE NULL,
            satin_alim_tarihi DATE NULL,
            ruhsat_bilgileri TEXT NULL,
            son_kullanan VARCHAR(120) NULL,
            notlar TEXT NULL,
            fotograf_yolu VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    $conn->query($sql);

    $requiredColumns = [
        'satin_alim_tarihi' => "ALTER TABLE araclar ADD COLUMN satin_alim_tarihi DATE NULL AFTER sonraki_yag_bakim_tarihi",
        'ruhsat_bilgileri' => "ALTER TABLE araclar ADD COLUMN ruhsat_bilgileri TEXT NULL AFTER satin_alim_tarihi",
        'son_kullanan' => "ALTER TABLE araclar ADD COLUMN son_kullanan VARCHAR(120) NULL AFTER ruhsat_bilgileri",
    ];

    $existingColumns = [];
    $result = $conn->query("SHOW COLUMNS FROM araclar");
    while ($column = $result->fetch_assoc()) {
        $existingColumns[] = $column['Field'];
    }

    foreach ($requiredColumns as $column => $alterSql) {
        if (!in_array($column, $existingColumns, true)) {
            $conn->query($alterSql);
        }
    }
}

function emptyToNull(?string $value): ?string
{
    $value = trim((string) $value);
    return $value === '' ? null : $value;
}

function uploadVehiclePhoto(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Fotograf yuklenirken hata olustu.');
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $maxSize = 5 * 1024 * 1024;
    $name = $file['name'] ?? '';
    $tmp = $file['tmp_name'] ?? '';
    $size = (int) ($file['size'] ?? 0);

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Sadece JPG, PNG veya WEBP yukleyebilirsiniz.');
    }

    if ($size <= 0 || $size > $maxSize) {
        throw new RuntimeException('Fotograf en fazla 5 MB olabilir.');
    }

    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'araclar';
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Arac fotograf klasoru olusturulamadi.');
    }

    $safe = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($name, PATHINFO_FILENAME));
    $safe = $safe !== '' ? $safe : 'arac';
    $filename = $safe . '-' . uniqid('', true) . '.' . $ext;
    $target = $dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Fotograf sunucuya kaydedilemedi.');
    }

    return 'uploads/araclar/' . $filename;
}

function maintenanceStatus(?string $date): array
{
    if (!$date) {
        return ['text' => 'Tarih girilmedi', 'class' => 'status-pending'];
    }

    $today = new DateTimeImmutable('today');
    $target = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    if (!$target) {
        return ['text' => 'Tarih hatali', 'class' => 'status-pending'];
    }

    $diff = (int) $today->diff($target)->format('%r%a');
    if ($diff < 0) {
        return ['text' => 'Bakim gecikmis', 'class' => 'status-critical'];
    }
    if ($diff <= 14) {
        return ['text' => 'Bakim yaklasiyor', 'class' => 'status-warning'];
    }

    return ['text' => 'Bakim planli', 'class' => 'status-completed'];
}

ensureVehicleTable($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['ekle'])) {
            $photo = uploadVehiclePhoto($_FILES['fotograf'] ?? []);
            $stmt = $conn->prepare("
                INSERT INTO araclar (
                    arac_adi, plaka, model_yili, durum, km,
                    son_yag_bakim_tarihi, sonraki_yag_bakim_tarihi, satin_alim_tarihi,
                    ruhsat_bilgileri, son_kullanan, notlar, fotograf_yolu
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $aracAdi = trim($_POST['arac_adi'] ?? '');
            $plaka = trim($_POST['plaka'] ?? '');
            $modelYili = (int) ($_POST['model_yili'] ?? 0);
            $durum = trim($_POST['durum'] ?? 'Aktif');
            $km = (int) ($_POST['km'] ?? 0);
            $sonBakim = emptyToNull($_POST['son_yag_bakim_tarihi'] ?? null);
            $sonrakiBakim = emptyToNull($_POST['sonraki_yag_bakim_tarihi'] ?? null);
            $satinAlimTarihi = emptyToNull($_POST['satin_alim_tarihi'] ?? null);
            $ruhsatBilgileri = emptyToNull($_POST['ruhsat_bilgileri'] ?? null);
            $sonKullanan = emptyToNull($_POST['son_kullanan'] ?? null);
            $notlar = trim($_POST['notlar'] ?? '');

            $stmt->bind_param(
                "ssiiisssssss",
                $aracAdi,
                $plaka,
                $modelYili,
                $durum,
                $km,
                $sonBakim,
                $sonrakiBakim,
                $satinAlimTarihi,
                $ruhsatBilgileri,
                $sonKullanan,
                $notlar,
                $photo
            );
            $stmt->execute();
            $stmt->close();
        }

        if (isset($_POST['guncelle'])) {
            $id = (int) ($_POST['id'] ?? 0);

            $existing = $conn->prepare("SELECT fotograf_yolu FROM araclar WHERE id = ?");
            $existing->bind_param("i", $id);
            $existing->execute();
            $old = $existing->get_result()->fetch_assoc();
            $existing->close();

            $photo = uploadVehiclePhoto($_FILES['fotograf'] ?? []);
            $photoPath = $photo ?? ($old['fotograf_yolu'] ?? null);

            $stmt = $conn->prepare("
                UPDATE araclar
                SET arac_adi = ?, plaka = ?, model_yili = ?, durum = ?, km = ?,
                    son_yag_bakim_tarihi = ?, sonraki_yag_bakim_tarihi = ?, satin_alim_tarihi = ?,
                    ruhsat_bilgileri = ?, son_kullanan = ?, notlar = ?, fotograf_yolu = ?
                WHERE id = ?
            ");

            $aracAdi = trim($_POST['arac_adi'] ?? '');
            $plaka = trim($_POST['plaka'] ?? '');
            $modelYili = (int) ($_POST['model_yili'] ?? 0);
            $durum = trim($_POST['durum'] ?? 'Aktif');
            $km = (int) ($_POST['km'] ?? 0);
            $sonBakim = emptyToNull($_POST['son_yag_bakim_tarihi'] ?? null);
            $sonrakiBakim = emptyToNull($_POST['sonraki_yag_bakim_tarihi'] ?? null);
            $satinAlimTarihi = emptyToNull($_POST['satin_alim_tarihi'] ?? null);
            $ruhsatBilgileri = emptyToNull($_POST['ruhsat_bilgileri'] ?? null);
            $sonKullanan = emptyToNull($_POST['son_kullanan'] ?? null);
            $notlar = trim($_POST['notlar'] ?? '');

            $stmt->bind_param(
                "ssiiisssssssi",
                $aracAdi,
                $plaka,
                $modelYili,
                $durum,
                $km,
                $sonBakim,
                $sonrakiBakim,
                $satinAlimTarihi,
                $ruhsatBilgileri,
                $sonKullanan,
                $notlar,
                $photoPath,
                $id
            );
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
        $_SESSION['arac_hata'] = $e->getMessage();
    }

    header("Location: araclarim.php");
    exit();
}

$duzenle = null;
if (isset($_GET['duzenle'])) {
    $id = (int) $_GET['duzenle'];
    $stmt = $conn->prepare("SELECT * FROM araclar WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $duzenle = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$detay = null;
if (isset($_GET['goruntule'])) {
    $id = (int) $_GET['goruntule'];
    $stmt = $conn->prepare("SELECT * FROM araclar WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $detay = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$araclar = $conn->query("SELECT * FROM araclar ORDER BY created_at DESC, id DESC");
$ozet = $conn->query("
    SELECT
        COUNT(*) AS toplam,
        SUM(CASE WHEN durum = 'Aktif' THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN durum = 'Serviste' THEN 1 ELSE 0 END) AS serviste
    FROM araclar
")->fetch_assoc();

$hata = $_SESSION['arac_hata'] ?? null;
unset($_SESSION['arac_hata']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Araçlarım - PREMINYUM</title>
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
        <li><a href="rapor.php">Raporlar</a></li>
        <li><a href="maliye-raporlama.php">Maliye</a></li>
        <li><a href="araclarim.php" class="active">Araclarim</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Araçlarım</h1>
            <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
        </div>
    </div>

    <?php if ($hata): ?>
        <div class="summary-card" style="margin-bottom:16px; border-color:#f1b3ad; background:#fff6f5;">
            <strong style="color:#c0392b;">Hata:</strong>
            <span><?php echo htmlspecialchars($hata); ?></span>
        </div>
    <?php endif; ?>

    <div class="admin-metrics">
        <div class="metric-card"><span>Toplam arac</span><strong><?php echo (int) ($ozet['toplam'] ?? 0); ?></strong></div>
        <div class="metric-card"><span>Aktif arac</span><strong><?php echo (int) ($ozet['aktif'] ?? 0); ?></strong></div>
        <div class="metric-card"><span>Serviste</span><strong><?php echo (int) ($ozet['serviste'] ?? 0); ?></strong></div>
    </div>

    <div class="form-container" style="margin-bottom:24px;">
        <div class="page-header" style="margin-bottom:18px;">
            <div>
                <h2><?php echo $duzenle ? 'Arac Duzenle' : 'Yeni Arac Ekle'; ?></h2>
                <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
            </div>
        </div>
        <form method="post" enctype="multipart/form-data" class="admin-form">
            <?php if ($duzenle): ?>
                <input type="hidden" name="id" value="<?php echo (int) $duzenle['id']; ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Arac Adi</label>
                    <input type="text" name="arac_adi" value="<?php echo htmlspecialchars($duzenle['arac_adi'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Plaka</label>
                    <input type="text" name="plaka" value="<?php echo htmlspecialchars($duzenle['plaka'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Model Yili</label>
                    <input type="number" name="model_yili" min="1980" max="2100" value="<?php echo htmlspecialchars((string) ($duzenle['model_yili'] ?? '')); ?>">
                </div>
                <div class="form-group">
                    <label>KM</label>
                    <input type="number" name="km" min="0" value="<?php echo htmlspecialchars((string) ($duzenle['km'] ?? '')); ?>">
                </div>
                <div class="form-group">
                    <label>Durum</label>
                    <select name="durum" required>
                        <?php $durumlar = ['Aktif', 'Serviste', 'Bakimda', 'Pasif']; ?>
                        <?php foreach ($durumlar as $d): ?>
                            <option value="<?php echo $d; ?>" <?php echo (($duzenle['durum'] ?? 'Aktif') === $d) ? 'selected' : ''; ?>><?php echo $d; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Son Yag Bakimi</label>
                    <input type="date" name="son_yag_bakim_tarihi" value="<?php echo htmlspecialchars($duzenle['son_yag_bakim_tarihi'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Sonraki Yag Bakimi</label>
                    <input type="date" name="sonraki_yag_bakim_tarihi" value="<?php echo htmlspecialchars($duzenle['sonraki_yag_bakim_tarihi'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Satin Alim Tarihi</label>
                    <input type="date" name="satin_alim_tarihi" value="<?php echo htmlspecialchars($duzenle['satin_alim_tarihi'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>En Son Kullanan</label>
                    <input type="text" name="son_kullanan" value="<?php echo htmlspecialchars($duzenle['son_kullanan'] ?? ''); ?>" placeholder="Orn: Ahmet Yilmaz">
                </div>
                <div class="form-group">
                    <label>Arac Fotografi</label>
                    <input type="file" name="fotograf" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-group full">
                    <label>Ruhsat Bilgileri</label>
                    <textarea name="ruhsat_bilgileri" placeholder="Ruhsat seri no, belge tarihi, sahibi vb."><?php echo htmlspecialchars($duzenle['ruhsat_bilgileri'] ?? ''); ?></textarea>
                </div>
                <div class="form-group full">
                    <label>Notlar</label>
                    <textarea name="notlar"><?php echo htmlspecialchars($duzenle['notlar'] ?? ''); ?></textarea>
                </div>
            </div>

            <button type="submit" name="<?php echo $duzenle ? 'guncelle' : 'ekle'; ?>" class="submit-btn">
                <?php echo $duzenle ? 'Arac Bilgisini Guncelle' : 'Arac Ekle'; ?>
            </button>
        </form>
    </div>

    <?php if ($detay): ?>
        <?php $detayBakim = maintenanceStatus($detay['sonraki_yag_bakim_tarihi'] ?? null); ?>
        <div class="detail-card" style="margin-bottom:24px;">
            <div class="page-header" style="margin-bottom:18px;">
                <div>
                    <h2><?php echo htmlspecialchars($detay['arac_adi']); ?> Detayi</h2>
                    <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
                </div>
                <div class="action-group">
                    <a href="?duzenle=<?php echo (int) $detay['id']; ?>" class="btn">Duzenle</a>
                    <a href="araclarim.php" class="btn btn-secondary">Kapat</a>
                </div>
            </div>

            <div class="vehicle-detail-layout">
                <div class="vehicle-detail-image">
                    <img src="<?php echo htmlspecialchars($detay['fotograf_yolu'] ?: 'images/car_filo.png'); ?>" alt="<?php echo htmlspecialchars($detay['arac_adi']); ?>">
                </div>

                <div class="detail-grid">
                    <div class="detail-item"><span>Plaka</span><strong><?php echo htmlspecialchars($detay['plaka'] ?: '-'); ?></strong></div>
                    <div class="detail-item"><span>Durum</span><strong><?php echo htmlspecialchars($detay['durum'] ?: '-'); ?></strong></div>
                    <div class="detail-item"><span>Model Yili</span><strong><?php echo !empty($detay['model_yili']) ? (int) $detay['model_yili'] : '-'; ?></strong></div>
                    <div class="detail-item"><span>Kilometre</span><strong><?php echo !empty($detay['km']) ? number_format((int) $detay['km'], 0, ',', '.') . ' km' : '-'; ?></strong></div>
                    <div class="detail-item"><span>Son Yag Bakimi</span><strong><?php echo htmlspecialchars($detay['son_yag_bakim_tarihi'] ?: '-'); ?></strong></div>
                    <div class="detail-item"><span>Sonraki Yag Bakimi</span><strong><?php echo htmlspecialchars($detay['sonraki_yag_bakim_tarihi'] ?: '-'); ?></strong></div>
                    <div class="detail-item"><span>Satin Alim Tarihi</span><strong><?php echo htmlspecialchars($detay['satin_alim_tarihi'] ?: '-'); ?></strong></div>
                    <div class="detail-item"><span>En Son Kullanan</span><strong><?php echo htmlspecialchars($detay['son_kullanan'] ?: '-'); ?></strong></div>
                    <div class="detail-item full">
                        <span>Bakim Durumu</span>
                        <strong class="status-badge <?php echo htmlspecialchars($detayBakim['class']); ?>"><?php echo htmlspecialchars($detayBakim['text']); ?></strong>
                    </div>
                    <div class="detail-item full">
                        <span>Ruhsat Bilgileri</span>
                        <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
                    </div>
                    <div class="detail-item full">
                        <span>Notlar</span>
                        <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="vehicle-grid">
        <?php if ($araclar->num_rows > 0): ?>
            <?php while ($arac = $araclar->fetch_assoc()): ?>
                <?php $bakim = maintenanceStatus($arac['sonraki_yag_bakim_tarihi'] ?? null); ?>
                <article class="vehicle-card">
                    <div class="vehicle-image-wrap">
                        <img src="<?php echo htmlspecialchars($arac['fotograf_yolu'] ?: 'images/car_filo.png'); ?>" alt="<?php echo htmlspecialchars($arac['arac_adi']); ?>">
                    </div>
                    <div class="vehicle-body">
                        <div class="vehicle-title-row">
                            <h3><?php echo htmlspecialchars($arac['arac_adi']); ?></h3>
                            <span class="status-badge <?php echo $arac['durum'] === 'Aktif' ? 'status-completed' : 'status-pending'; ?>"><?php echo htmlspecialchars($arac['durum']); ?></span>
                        </div>
                        <p class="inline-note">
                            <?php echo htmlspecialchars($arac['plaka']); ?>
                            <?php if (!empty($arac['model_yili'])): ?> · <?php echo (int) $arac['model_yili']; ?><?php endif; ?>
                        </p>
                        <div class="vehicle-meta">
                            <div><span>KM</span><strong><?php echo number_format((int) ($arac['km'] ?? 0), 0, ',', '.'); ?></strong></div>
                            <div><span>Son bakim</span><strong><?php echo htmlspecialchars($arac['son_yag_bakim_tarihi'] ?: '-'); ?></strong></div>
                            <div><span>Sonraki bakim</span><strong><?php echo htmlspecialchars($arac['sonraki_yag_bakim_tarihi'] ?: '-'); ?></strong></div>
                            <div><span>Son kullanan</span><strong><?php echo htmlspecialchars($arac['son_kullanan'] ?: '-'); ?></strong></div>
                        </div>
                        <div class="status-badge <?php echo htmlspecialchars($bakim['class']); ?>" style="margin-top:10px;"><?php echo htmlspecialchars($bakim['text']); ?></div>
                        <?php if (!empty($arac['notlar'])): ?>
                            <p class="vehicle-note"><?php echo nl2br(htmlspecialchars($arac['notlar'])); ?></p>
                        <?php endif; ?>
                        <div class="action-group" style="margin-top:12px;">
                            <a href="?goruntule=<?php echo (int) $arac['id']; ?>" class="btn btn-secondary">Goruntule</a>
                            <a href="?duzenle=<?php echo (int) $arac['id']; ?>" class="btn">Duzenle</a>
                            <a href="sil.php?id=<?php echo (int) $arac['id']; ?>&tablo=araclar" class="btn btn-danger" onclick="return confirm('Bu arac kaydi silinsin mi?');">Sil</a>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="summary-card">
                <p class="empty-state">Henuz arac kaydi yok. Ustteki formdan ilk araci ekleyebilirsiniz.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<footer>
    <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
    <p>Araç resimleri, kilometre, durum ve bakım takibini tek panelden yönetin.</p>
</footer>
    <script src="site-preferences.js"></script>
</body>
</html>




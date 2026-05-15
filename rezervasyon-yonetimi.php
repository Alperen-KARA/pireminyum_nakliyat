<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';
require_once __DIR__ . '/finance_helpers.php';

function ensureTeklifColumns(mysqli $conn): void
{
    $required = [
        "durum" => "ALTER TABLE teklifler ADD COLUMN durum VARCHAR(50) NOT NULL DEFAULT 'Beklemede'",
        "fotograf_yollari" => "ALTER TABLE teklifler ADD COLUMN fotograf_yollari TEXT NULL"
    ];

    foreach ($required as $column => $sql) {
        $check = $conn->query("
            SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'teklifler'
              AND COLUMN_NAME = '{$column}'
        ");

        $exists = (int) ($check->fetch_assoc()['total'] ?? 0);
        if ($exists === 0) {
            $conn->query($sql);
        }
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS teklif_fotograflari (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teklif_id INT NOT NULL,
            dosya_yolu VARCHAR(255) NOT NULL,
            orijinal_ad VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_teklif_id (teklif_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS sofor_gorevleri (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teklif_id INT NOT NULL,
            sofor_email VARCHAR(255) NOT NULL,
            arac_id INT NOT NULL,
            gorev_tarihi DATE NOT NULL,
            gorev_notu TEXT NULL,
            gorev_durumu VARCHAR(50) NOT NULL DEFAULT 'Atandi',
            yag_kontrol TINYINT(1) NOT NULL DEFAULT 0,
            su_kontrol TINYINT(1) NOT NULL DEFAULT 0,
            lastik_kontrol TINYINT(1) NOT NULL DEFAULT 0,
            evrak_kontrol TINYINT(1) NOT NULL DEFAULT 0,
            checklist_notu TEXT NULL,
            checklist_updated_at DATETIME NULL,
            ise_basladi_at DATETIME NULL,
            ise_bitti_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_teklif_id (teklif_id),
            INDEX idx_sofor_email (sofor_email),
            INDEX idx_arac_id (arac_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS tasima_personel_gorevleri (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teklif_id INT NOT NULL,
            personel_email VARCHAR(255) NOT NULL,
            sofor_email VARCHAR(255) NULL,
            arac_id INT NULL,
            gorev_tarihi DATE NOT NULL,
            gorev_notu TEXT NULL,
            gorev_durumu VARCHAR(50) NOT NULL DEFAULT 'Atandi',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_teklif_personel (teklif_id, personel_email),
            INDEX idx_personel_email (personel_email),
            INDEX idx_sofor_email (sofor_email),
            INDEX idx_arac_id (arac_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $existingTaskColumns = [];
    $taskResult = $conn->query("SHOW COLUMNS FROM sofor_gorevleri");
    while ($column = $taskResult->fetch_assoc()) {
        $existingTaskColumns[] = $column['Field'];
    }
    if (!in_array('ise_basladi_at', $existingTaskColumns, true)) {
        $conn->query("ALTER TABLE sofor_gorevleri ADD COLUMN ise_basladi_at DATETIME NULL AFTER checklist_updated_at");
    }

    if (!in_array('ise_bitti_at', $existingTaskColumns, true)) {
        $conn->query("ALTER TABLE sofor_gorevleri ADD COLUMN ise_bitti_at DATETIME NULL AFTER ise_basladi_at");
    }
}

function decodePhotoPaths(?string $raw): array
{
    if (!$raw) {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return array_values(array_filter($decoded, static fn($item) => is_string($item) && $item !== ''));
    }

    return [];
}

function loadPhotoPaths(mysqli $conn, array $rezervasyon): array
{
    $rezervasyonId = (int) ($rezervasyon['id'] ?? 0);
    $paths = [];

    if ($rezervasyonId > 0) {
        $stmt = $conn->prepare("
            SELECT dosya_yolu
            FROM teklif_fotograflari
            WHERE teklif_id = ?
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $rezervasyonId);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $path = trim((string) ($row['dosya_yolu'] ?? ''));
            if ($path !== '') {
                $paths[] = $path;
            }
        }

        $stmt->close();
    }

    if (empty($paths)) {
        $paths = decodePhotoPaths($rezervasyon['fotograf_yollari'] ?? null);
    }

    return array_values(array_unique($paths));
}

function loadAssignmentMap(mysqli $conn): array
{
    $map = [];
    $result = $conn->query("
        SELECT
            sg.*,
            p.ad_soyad AS sofor_adi,
            a.arac_adi,
            a.plaka
        FROM sofor_gorevleri sg
        LEFT JOIN personel p ON p.email = sg.sofor_email
        LEFT JOIN araclar a ON a.id = sg.arac_id
    ");

    while ($row = $result->fetch_assoc()) {
        $map[(int) $row['teklif_id']] = $row;
    }

    return $map;
}

function loadTransportAssignmentMap(mysqli $conn): array
{
    $map = [];
    $result = $conn->query("
        SELECT
            tg.*,
            p.ad_soyad AS personel_adi,
            s.ad_soyad AS sofor_adi,
            a.arac_adi,
            a.plaka
        FROM tasima_personel_gorevleri tg
        LEFT JOIN personel p ON p.email = tg.personel_email
        LEFT JOIN personel s ON s.email = tg.sofor_email
        LEFT JOIN araclar a ON a.id = tg.arac_id
        ORDER BY tg.gorev_tarihi ASC, tg.id ASC
    ");

    while ($row = $result->fetch_assoc()) {
        $teklifId = (int) ($row['teklif_id'] ?? 0);
        if (!isset($map[$teklifId])) {
            $map[$teklifId] = [];
        }
        $map[$teklifId][] = $row;
    }

    return $map;
}

function parseEstimatedPrice(?string $notes): float
{
    if (!$notes) {
        return 0.0;
    }

    if (preg_match('/Ortalama fiyat:\s*([\d\.,]+)/iu', $notes, $matches)) {
        $raw = str_replace(['.', ','], ['', '.'], $matches[1]);
        return (float) $raw;
    }

    return 0.0;
}

function statusClass(string $status): string
{
    return match ($status) {
        'Tamamlandi', 'Hazir' => 'status-completed',
        'Yolda' => 'status-critical',
        'Atandi', 'Kontrol Bekliyor' => 'status-warning',
        default => 'status-pending',
    };
}

ensureTeklifColumns($conn);
ensureFinanceTables($conn);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['guncelle'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $nereden = trim($_POST['nereden'] ?? '');
    $nereye = trim($_POST['nereye'] ?? '');
    $esyaTipi = trim($_POST['esya_tipi'] ?? '');
    $ekHizmetler = trim($_POST['ek_hizmetler'] ?? '');
    $notlar = trim($_POST['notlar'] ?? '');
    $tarih = trim($_POST['tarih'] ?? '');
    $bulundugunuzKat = trim($_POST['bulundugunuz_kat'] ?? '');
    $gidilecekKat = trim($_POST['gidilecek_kat'] ?? '');
    $durum = trim($_POST['durum'] ?? 'Beklemede');

    $stmt = $conn->prepare("
        UPDATE teklifler
        SET ad_soyad = ?, nereden = ?, nereye = ?, esya_tipi = ?, ek_hizmetler = ?, notlar = ?, tarih = ?, bulundugunuz_kat = ?, gidilecek_kat = ?, durum = ?
        WHERE id = ?
    ");
    $stmt->bind_param(
        "ssssssssssi",
        $adSoyad,
        $nereden,
        $nereye,
        $esyaTipi,
        $ekHizmetler,
        $notlar,
        $tarih,
        $bulundugunuzKat,
        $gidilecekKat,
        $durum,
        $id
    );
    $stmt->execute();
    $stmt->close();

    if ($durum === 'Tamamlandi') {
        upsertFinanceRecordForOffer($conn, $id);
    }

    header("Location: rezervasyon-yonetimi.php?durum=guncellendi");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['sofor_ata'])) {
    $teklifId = (int) ($_POST['teklif_id'] ?? 0);
    $soforEmail = trim($_POST['sofor_email'] ?? '');
    $aracId = (int) ($_POST['arac_id'] ?? 0);
    $gorevTarihi = trim($_POST['gorev_tarihi'] ?? date('Y-m-d'));
    $gorevNotu = trim($_POST['gorev_notu'] ?? '');
    $tasimaPersonelleri = array_values(array_unique(array_filter(
        array_map('trim', $_POST['tasima_personelleri'] ?? []),
        static fn(string $email): bool => $email !== ''
    )));

    $stmt = $conn->prepare("
        INSERT INTO sofor_gorevleri (teklif_id, sofor_email, arac_id, gorev_tarihi, gorev_notu, gorev_durumu)
        VALUES (?, ?, ?, ?, ?, 'Atandi')
        ON DUPLICATE KEY UPDATE
            sofor_email = VALUES(sofor_email),
            arac_id = VALUES(arac_id),
            gorev_tarihi = VALUES(gorev_tarihi),
            gorev_notu = VALUES(gorev_notu),
            gorev_durumu = 'Atandi'
    ");
    $stmt->bind_param("isiss", $teklifId, $soforEmail, $aracId, $gorevTarihi, $gorevNotu);
    $stmt->execute();
    $stmt->close();

    $update = $conn->prepare("UPDATE teklifler SET durum = 'Sofore Atandi' WHERE id = ?");
    $update->bind_param("i", $teklifId);
    $update->execute();
    $update->close();

    $vehicleUpdate = $conn->prepare("UPDATE araclar SET son_kullanan = (SELECT ad_soyad FROM personel WHERE email = ?) WHERE id = ?");
    $vehicleUpdate->bind_param("si", $soforEmail, $aracId);
    $vehicleUpdate->execute();
    $vehicleUpdate->close();

    $deleteTransport = $conn->prepare("DELETE FROM tasima_personel_gorevleri WHERE teklif_id = ?");
    $deleteTransport->bind_param("i", $teklifId);
    $deleteTransport->execute();
    $deleteTransport->close();

    if (!empty($tasimaPersonelleri)) {
        $transportInsert = $conn->prepare("
            INSERT INTO tasima_personel_gorevleri (
                teklif_id, personel_email, sofor_email, arac_id, gorev_tarihi, gorev_notu, gorev_durumu
            ) VALUES (?, ?, ?, ?, ?, ?, 'Atandi')
        ");

        foreach ($tasimaPersonelleri as $personelEmail) {
            $transportInsert->bind_param("ississ", $teklifId, $personelEmail, $soforEmail, $aracId, $gorevTarihi, $gorevNotu);
            $transportInsert->execute();
        }

        $transportInsert->close();
    }

    header("Location: rezervasyon-yonetimi.php?goruntule=" . $teklifId . "&durum=atandi");
    exit();
}

if (isset($_GET['tamamla'])) {
    $id = (int) $_GET['tamamla'];
    $stmt = $conn->prepare("UPDATE teklifler SET durum = 'Tamamlandi' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    $task = $conn->prepare("UPDATE sofor_gorevleri SET gorev_durumu = 'Tamamlandi', ise_bitti_at = NOW() WHERE teklif_id = ?");
    $task->bind_param("i", $id);
    $task->execute();
    $task->close();

    $transportTask = $conn->prepare("UPDATE tasima_personel_gorevleri SET gorev_durumu = 'Tamamlandi' WHERE teklif_id = ?");
    $transportTask->bind_param("i", $id);
    $transportTask->execute();
    $transportTask->close();

    upsertFinanceRecordForOffer($conn, $id);

    header("Location: rezervasyon-yonetimi.php?durum=tamamlandi");
    exit();
}

$duzenleRezervasyon = null;
if (isset($_GET['duzenle'])) {
    $id = (int) $_GET['duzenle'];
    $stmt = $conn->prepare("SELECT * FROM teklifler WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $duzenleRezervasyon = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$goruntuleRezervasyon = null;
if (isset($_GET['goruntule'])) {
    $id = (int) $_GET['goruntule'];
    $stmt = $conn->prepare("SELECT * FROM teklifler WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $goruntuleRezervasyon = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$ataRezervasyon = null;
if (isset($_GET['ata'])) {
    $id = (int) $_GET['ata'];
    $stmt = $conn->prepare("SELECT * FROM teklifler WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $ataRezervasyon = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$soforler = $conn->query("SELECT ad_soyad, email FROM personel WHERE pozisyon = 'Sofor' ORDER BY ad_soyad ASC");
$tasimaPersonelleri = $conn->query("SELECT ad_soyad, email, pozisyon FROM personel WHERE pozisyon IN ('Tasimaci', 'Paketleyici') ORDER BY ad_soyad ASC");
$araclarListesi = $conn->query("SELECT id, arac_adi, plaka, durum FROM araclar WHERE durum <> 'Pasif' ORDER BY arac_adi ASC");
$assignmentMap = loadAssignmentMap($conn);
$transportAssignmentMap = loadTransportAssignmentMap($conn);
$rezervasyonlar = $conn->query("SELECT * FROM teklifler ORDER BY tarih DESC, id DESC");
$ozetler = $conn->query("
    SELECT
        COUNT(*) AS toplam,
        SUM(CASE WHEN durum = 'Tamamlandi' THEN 1 ELSE 0 END) AS tamamlandi,
        SUM(CASE WHEN durum = 'Sofore Atandi' THEN 1 ELSE 0 END) AS atanan,
        SUM(CASE WHEN durum <> 'Tamamlandi' OR durum IS NULL THEN 1 ELSE 0 END) AS bekleyen
    FROM teklifler
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rezervasyon Yonetimi - PREMINYUM</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="y2style.css">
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
        <li><a href="yonetim.php">Anasayfa</a></li>
        <li><a href="personel-yonetimi.php">Personel</a></li>
        <li><a href="stok-yonetimi.php">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php" class="active">Rezervasyon</a></li>
        <li><a href="sofor-panel.php">Sofor Paneli</a></li>
        <li><a href="tasima-personel-paneli.php">Tasima Paneli</a></li>
        <li><a href="rapor.php">Raporlar</a></li>
        <li><a href="maliye-raporlama.php">Maliye</a></li>
        <li><a href="araclarim.php">Araclarim</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Rezervasyon Yonetimi</h1>
            <p>Gelen rezervasyonlari inceleyin, sofor ve arac atayin, ardindan soforlerin sabah kontrol ve guzergah takibini yonetin.</p>
        </div>
        <div class="action-group">
            <a href="listele.php" class="btn btn-secondary">Tum Teklifleri Listele</a>
            <a href="sofor-panel.php" class="btn">Sofor Paneli</a>
            <a href="tasima-personel-paneli.php" class="btn btn-secondary">Tasima Paneli</a>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Toplam kayit</span>
            <strong><?php echo (int) ($ozetler['toplam'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Bekleyen isler</span>
            <strong><?php echo (int) ($ozetler['bekleyen'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Sofore atanan</span>
            <strong><?php echo (int) ($ozetler['atanan'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Tamamlanan isler</span>
            <strong><?php echo (int) ($ozetler['tamamlandi'] ?? 0); ?></strong>
        </div>
    </div>

    <?php if ($ataRezervasyon): ?>
        <?php
        $mevcutAtama = $assignmentMap[(int) $ataRezervasyon['id']] ?? null;
        $mevcutTasimaAtamalari = $transportAssignmentMap[(int) $ataRezervasyon['id']] ?? [];
        $seciliTasimaPersonelleri = array_map(
            static fn(array $gorev): string => (string) ($gorev['personel_email'] ?? ''),
            $mevcutTasimaAtamalari
        );
        ?>
        <div class="form-container" style="margin-bottom: 24px;">
            <div class="page-header" style="margin-bottom: 18px;">
                <div>
                    <h2>Sofor ve Arac Ata</h2>
                    <p><?php echo htmlspecialchars($ataRezervasyon['ad_soyad'] ?? ''); ?> icin sofor, arac ve gorev tarihini belirleyin.</p>
                </div>
            </div>

            <form method="post" class="admin-form">
                <input type="hidden" name="teklif_id" value="<?php echo (int) $ataRezervasyon['id']; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Sofor</label>
                        <select name="sofor_email" required>
                            <option value="">Sofor secin</option>
                            <?php mysqli_data_seek($soforler, 0); ?>
                            <?php while ($sofor = $soforler->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($sofor['email']); ?>" <?php echo (($mevcutAtama['sofor_email'] ?? '') === ($sofor['email'] ?? '')) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(($sofor['ad_soyad'] ?? '') . ' - ' . ($sofor['email'] ?? '')); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Arac</label>
                        <select name="arac_id" required>
                            <option value="">Arac secin</option>
                            <?php mysqli_data_seek($araclarListesi, 0); ?>
                            <?php while ($arac = $araclarListesi->fetch_assoc()): ?>
                                <option value="<?php echo (int) ($arac['id'] ?? 0); ?>" <?php echo ((int) ($mevcutAtama['arac_id'] ?? 0) === (int) ($arac['id'] ?? 0)) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(($arac['arac_adi'] ?? '') . ' - ' . ($arac['plaka'] ?? '') . ' (' . ($arac['durum'] ?? '') . ')'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Gorev Tarihi</label>
                        <input type="date" name="gorev_tarihi" value="<?php echo htmlspecialchars($mevcutAtama['gorev_tarihi'] ?? ($ataRezervasyon['tarih'] ?? date('Y-m-d'))); ?>" required>
                    </div>
                    <div class="form-group full">
                        <label>Gorev Notu</label>
                        <textarea name="gorev_notu" placeholder="Esya durumu, bina bilgisi, ozel notlar, teslim saati vb."><?php echo htmlspecialchars($mevcutAtama['gorev_notu'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group full">
                        <label>Tasima Personeli</label>
                        <div class="driver-checklist-grid">
                            <?php mysqli_data_seek($tasimaPersonelleri, 0); ?>
                            <?php while ($tasimaPersoneli = $tasimaPersonelleri->fetch_assoc()): ?>
                                <?php $email = (string) ($tasimaPersoneli['email'] ?? ''); ?>
                                <label class="driver-check-item">
                                    <input type="checkbox" name="tasima_personelleri[]" value="<?php echo htmlspecialchars($email); ?>" <?php echo in_array($email, $seciliTasimaPersonelleri, true) ? 'checked' : ''; ?>>
                                    <span><?php echo htmlspecialchars(($tasimaPersoneli['ad_soyad'] ?? '') . ' - ' . ($tasimaPersoneli['pozisyon'] ?? '')); ?></span>
                                </label>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                <button type="submit" name="sofor_ata" class="submit-btn">Sofore Ata</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($goruntuleRezervasyon): ?>
        <?php
        $fotoPaths = loadPhotoPaths($conn, $goruntuleRezervasyon);
        $atama = $assignmentMap[(int) $goruntuleRezervasyon['id']] ?? null;
        $tasimaAtamalari = $transportAssignmentMap[(int) $goruntuleRezervasyon['id']] ?? [];
        $goruntuleTahminiFiyat = parseEstimatedPrice($goruntuleRezervasyon['notlar'] ?? '');
        ?>
        <div class="detail-card" style="margin-bottom: 24px;">
            <div class="page-header" style="margin-bottom: 20px;">
                <div>
                    <h2>Rezervasyon Detayi</h2>
                    <p>Tasima bilgileri, atanan sofor, arac ve sabah kontrol durumu tek ekranda gosterilir.</p>
                </div>
                <div class="action-group">
                    <a href="?ata=<?php echo (int) $goruntuleRezervasyon['id']; ?>" class="btn">Sofor Ata</a>
                    <a href="?duzenle=<?php echo (int) $goruntuleRezervasyon['id']; ?>" class="btn btn-secondary">Duzenle</a>
                    <a href="?tamamla=<?php echo (int) $goruntuleRezervasyon['id']; ?>" class="btn btn-success">Isi Tamamla</a>
                </div>
            </div>

            <div class="detail-grid">
                <div class="detail-item"><span>Ad Soyad</span><strong><?php echo htmlspecialchars($goruntuleRezervasyon['ad_soyad'] ?? ''); ?></strong></div>
                <div class="detail-item"><span>Durum</span><strong><?php echo htmlspecialchars($goruntuleRezervasyon['durum'] ?? 'Beklemede'); ?></strong></div>
                <div class="detail-item"><span>Nereden</span><p><?php echo nl2br(htmlspecialchars($goruntuleRezervasyon['nereden'] ?? '')); ?></p></div>
                <div class="detail-item"><span>Nereye</span><p><?php echo nl2br(htmlspecialchars($goruntuleRezervasyon['nereye'] ?? '')); ?></p></div>
                <div class="detail-item"><span>Bulundugu Kat</span><strong><?php echo htmlspecialchars($goruntuleRezervasyon['bulundugunuz_kat'] ?? '-'); ?></strong></div>
                <div class="detail-item"><span>Gidilecek Kat</span><strong><?php echo htmlspecialchars($goruntuleRezervasyon['gidilecek_kat'] ?? '-'); ?></strong></div>
                <div class="detail-item"><span>Esya Tipi</span><strong><?php echo htmlspecialchars($goruntuleRezervasyon['esya_tipi'] ?? ''); ?></strong></div>
                <div class="detail-item"><span>Tarih</span><strong><?php echo htmlspecialchars($goruntuleRezervasyon['tarih'] ?? '-'); ?></strong></div>
                <div class="detail-item"><span>Ortalama Fiyat</span><strong><?php echo $goruntuleTahminiFiyat > 0 ? number_format($goruntuleTahminiFiyat, 0, ',', '.') . ' TL' : '-'; ?></strong></div>
                <div class="detail-item full"><span>Ek Hizmetler</span><p><?php echo nl2br(htmlspecialchars($goruntuleRezervasyon['ek_hizmetler'] ?? 'Ek hizmet yok')); ?></p></div>
                <div class="detail-item full"><span>Notlar ve On Teklif Ozeti</span><p><?php echo nl2br(htmlspecialchars($goruntuleRezervasyon['notlar'] ?? '')); ?></p></div>

                <div class="detail-item full">
                    <span>Atama Bilgisi</span>
                    <?php if ($atama): ?>
                        <div class="assignment-summary-grid">
                            <div class="assignment-summary-box">
                                <small>Sofor</small>
                                <strong><?php echo htmlspecialchars($atama['sofor_adi'] ?: $atama['sofor_email']); ?></strong>
                            </div>
                            <div class="assignment-summary-box">
                                <small>Arac</small>
                                <strong><?php echo htmlspecialchars(($atama['arac_adi'] ?? '-') . ' / ' . ($atama['plaka'] ?? '-')); ?></strong>
                            </div>
                            <div class="assignment-summary-box">
                                <small>Gorev Tarihi</small>
                                <strong><?php echo htmlspecialchars($atama['gorev_tarihi'] ?? '-'); ?></strong>
                            </div>
                            <div class="assignment-summary-box">
                                <small>Kontrol Durumu</small>
                                <strong class="status-badge <?php echo statusClass($atama['gorev_durumu'] ?? 'Beklemede'); ?>"><?php echo htmlspecialchars($atama['gorev_durumu'] ?? 'Beklemede'); ?></strong>
                            </div>
                        </div>
                        <p class="inline-note" style="margin-top:12px;">
                            Yag: <?php echo !empty($atama['yag_kontrol']) ? 'Tamam' : 'Bekliyor'; ?> |
                            Su: <?php echo !empty($atama['su_kontrol']) ? 'Tamam' : 'Bekliyor'; ?> |
                            Lastik: <?php echo !empty($atama['lastik_kontrol']) ? 'Tamam' : 'Bekliyor'; ?> |
                            Evrak: <?php echo !empty($atama['evrak_kontrol']) ? 'Tamam' : 'Bekliyor'; ?>
                        </p>
                        <?php if (!empty($atama['gorev_notu'])): ?>
                            <p class="inline-note" style="margin-top:8px;"><?php echo nl2br(htmlspecialchars($atama['gorev_notu'])); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($atama['checklist_notu'])): ?>
                            <p class="inline-note" style="margin-top:8px;">Sofor notu: <?php echo nl2br(htmlspecialchars($atama['checklist_notu'])); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($atama['ise_basladi_at'])): ?>
                            <p class="inline-note" style="margin-top:8px;">Ise baslama: <?php echo htmlspecialchars($atama['ise_basladi_at']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($atama['ise_bitti_at'])): ?>
                            <p class="inline-note" style="margin-top:8px;">Ise bitis: <?php echo htmlspecialchars($atama['ise_bitti_at']); ?></p>
                        <?php endif; ?>
                        <a href="sofor-gorevlerim.php" class="btn" style="margin-top:14px;">Sofor Ozel Sayfasi</a>
                    <?php else: ?>
                        <p class="inline-note">Bu rezervasyon icin henuz sofor ve arac atamasi yapilmadi.</p>
                    <?php endif; ?>
                </div>

                <div class="detail-item full">
                    <span>Tasima Personeli</span>
                    <?php if (!empty($tasimaAtamalari)): ?>
                        <div class="assignment-summary-grid">
                            <?php foreach ($tasimaAtamalari as $tasimaAtama): ?>
                                <div class="assignment-summary-box">
                                    <small><?php echo htmlspecialchars($tasimaAtama['gorev_durumu'] ?? 'Atandi'); ?></small>
                                    <strong><?php echo htmlspecialchars($tasimaAtama['personel_adi'] ?: ($tasimaAtama['personel_email'] ?? '-')); ?></strong>
                                    <div class="inline-note" style="margin-top:8px;">
                                        Sofor: <?php echo htmlspecialchars($tasimaAtama['sofor_adi'] ?: ($tasimaAtama['sofor_email'] ?? '-')); ?><br>
                                        Arac: <?php echo htmlspecialchars(($tasimaAtama['arac_adi'] ?? '-') . ' / ' . ($tasimaAtama['plaka'] ?? '-')); ?><br>
                                        Tarih: <?php echo htmlspecialchars($tasimaAtama['gorev_tarihi'] ?? '-'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="inline-note">Bu is icin henuz tasima personeli atanmedi.</p>
                    <?php endif; ?>
                </div>

                <div class="detail-item full">
                    <span>Harita ve Guzergah</span>
                    <p class="admin-route-summary inline-note">Rota hazirlaniyor...</p>
                    <div
                        class="detail-route-map js-admin-route-map"
                        data-origin="<?php echo htmlspecialchars($goruntuleRezervasyon['nereden'] ?? '', ENT_QUOTES); ?>"
                        data-destination="<?php echo htmlspecialchars($goruntuleRezervasyon['nereye'] ?? '', ENT_QUOTES); ?>"
                    ></div>
                </div>

                <?php if (!empty($fotoPaths)): ?>
                    <div class="detail-item full">
                        <span>Yuklenen Esya Gorselleri</span>
                        <div class="photo-grid">
                            <?php foreach ($fotoPaths as $path): ?>
                                <a href="<?php echo htmlspecialchars($path); ?>" target="_blank" rel="noopener noreferrer">
                                    <img src="<?php echo htmlspecialchars($path); ?>" alt="Yuklenen esya gorseli">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($duzenleRezervasyon): ?>
        <div class="form-container" style="margin-bottom: 24px;">
            <div class="page-header" style="margin-bottom: 18px;">
                <div>
                    <h2>Rezervasyonu Duzenle</h2>
                    <p>Adres, kat, esya tipi, durum ve not bilgilerini tek ekranda guncelleyin.</p>
                </div>
            </div>

            <form method="post" class="admin-form">
                <input type="hidden" name="id" value="<?php echo (int) $duzenleRezervasyon['id']; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Ad Soyad</label>
                        <input type="text" name="ad_soyad" value="<?php echo htmlspecialchars($duzenleRezervasyon['ad_soyad'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Durum</label>
                        <select name="durum" required>
                            <?php $durumlar = ['Beklemede', 'Sofore Atandi', 'Hazir', 'Yolda', 'Tamamlandi']; ?>
                            <?php foreach ($durumlar as $durumSecenegi): ?>
                                <option value="<?php echo $durumSecenegi; ?>" <?php echo (($duzenleRezervasyon['durum'] ?? 'Beklemede') === $durumSecenegi) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($durumSecenegi); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nereden</label>
                        <input type="text" name="nereden" value="<?php echo htmlspecialchars($duzenleRezervasyon['nereden'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Nereye</label>
                        <input type="text" name="nereye" value="<?php echo htmlspecialchars($duzenleRezervasyon['nereye'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Bulundugu Kat</label>
                        <input type="text" name="bulundugunuz_kat" value="<?php echo htmlspecialchars($duzenleRezervasyon['bulundugunuz_kat'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Gidilecek Kat</label>
                        <input type="text" name="gidilecek_kat" value="<?php echo htmlspecialchars($duzenleRezervasyon['gidilecek_kat'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Esya Tipi</label>
                        <select name="esya_tipi" required>
                            <?php
                            $tipler = ['1+1 Daire', '2+1 Daire', '3+1 Daire', '4+1 ve Uzeri', 'Ofis / Buro', 'Parca Esya'];
                            foreach ($tipler as $tip):
                            ?>
                                <option value="<?php echo $tip; ?>" <?php echo (($duzenleRezervasyon['esya_tipi'] ?? '') === $tip) ? 'selected' : ''; ?>><?php echo $tip; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tarih</label>
                        <input type="date" name="tarih" value="<?php echo htmlspecialchars($duzenleRezervasyon['tarih'] ?? ''); ?>">
                    </div>
                    <div class="form-group full">
                        <label>Ek Hizmetler</label>
                        <input type="text" name="ek_hizmetler" value="<?php echo htmlspecialchars($duzenleRezervasyon['ek_hizmetler'] ?? ''); ?>">
                    </div>
                    <div class="form-group full">
                        <label>Notlar</label>
                        <textarea name="notlar"><?php echo htmlspecialchars($duzenleRezervasyon['notlar'] ?? ''); ?></textarea>
                    </div>
                </div>
                <button type="submit" name="guncelle" class="submit-btn">Rezervasyonu Guncelle</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="table-card">
        <div class="table-toolbar">
            <div>
                <h3>Mevcut Rezervasyonlar</h3>
                <p>Sofor atamasi, arac secimi, detay ve tamamlama islemlerini bu liste uzerinden yonetin.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ad Soyad</th>
                        <th>Rota</th>
                        <th>Esya Tipi</th>
                        <th>Ortalama Fiyat</th>
                        <th>Sofor / Arac</th>
                        <th>Tarih</th>
                        <th>Durum</th>
                        <th>Islemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rezervasyonlar->num_rows > 0): ?>
                        <?php while ($rezervasyon = $rezervasyonlar->fetch_assoc()): ?>
                            <?php
                            $durum = $rezervasyon['durum'] ?? 'Beklemede';
                            $atama = $assignmentMap[(int) ($rezervasyon['id'] ?? 0)] ?? null;
                            $tasimaAtamalari = $transportAssignmentMap[(int) ($rezervasyon['id'] ?? 0)] ?? [];
                            $tahminiFiyat = parseEstimatedPrice($rezervasyon['notlar'] ?? '');
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($rezervasyon['ad_soyad'] ?? ''); ?></strong><br>
                                    <span class="inline-note">Kat: <?php echo htmlspecialchars(($rezervasyon['bulundugunuz_kat'] ?? '-') . ' -> ' . ($rezervasyon['gidilecek_kat'] ?? '-')); ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($rezervasyon['nereden'] ?? ''); ?><br>
                                    <span class="inline-note"><?php echo htmlspecialchars($rezervasyon['nereye'] ?? ''); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($rezervasyon['esya_tipi'] ?? ''); ?></td>
                                <td><?php echo $tahminiFiyat > 0 ? number_format($tahminiFiyat, 0, ',', '.') . ' TL' : '-'; ?></td>
                                <td>
                                    <?php if ($atama): ?>
                                        <strong><?php echo htmlspecialchars($atama['sofor_adi'] ?: $atama['sofor_email']); ?></strong><br>
                                        <span class="inline-note"><?php echo htmlspecialchars(($atama['arac_adi'] ?? '-') . ' / ' . ($atama['plaka'] ?? '-')); ?></span>
                                        <?php if (!empty($tasimaAtamalari)): ?>
                                            <br><span class="inline-note">
                                                Ekip:
                                                <?php
                                                echo htmlspecialchars(implode(', ', array_map(
                                                    static fn(array $tasimaAtama): string => (string) ($tasimaAtama['personel_adi'] ?: ($tasimaAtama['personel_email'] ?? '-')),
                                                    $tasimaAtamalari
                                                )));
                                                ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-note">Atama yok</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($rezervasyon['tarih'] ?? '-'); ?></td>
                                <td>
                                    <span class="status-badge <?php echo statusClass($durum); ?>">
                                        <?php echo htmlspecialchars($durum); ?>
                                    </span>
                                    <?php if ($atama): ?>
                                        <br><span class="inline-note"><?php echo htmlspecialchars($atama['gorev_durumu'] ?? 'Atandi'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="?goruntule=<?php echo (int) $rezervasyon['id']; ?>" class="btn btn-secondary">Goruntule</a>
                                        <a href="?ata=<?php echo (int) $rezervasyon['id']; ?>" class="btn">Sofor Ata</a>
                                        <a href="?duzenle=<?php echo (int) $rezervasyon['id']; ?>" class="btn">Duzenle</a>
                                        <?php if ($durum !== 'Tamamlandi'): ?>
                                            <a href="?tamamla=<?php echo (int) $rezervasyon['id']; ?>" class="btn btn-success">Isi Tamamla</a>
                                        <?php endif; ?>
                                        <a href="sil.php?id=<?php echo (int) $rezervasyon['id']; ?>&tablo=teklifler" class="btn btn-danger" onclick="return confirm('Bu kaydi silmek istediginizden emin misiniz?');">Sil</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="empty-state">Henuz rezervasyon kaydi yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<footer>
    <p>&copy; Preminyum Nakliyat Ltd. Sti. | Tum Haklari Saklidir.</p>
    <p>Tel: +90 212 523 0010 | E-posta: preminyumnakliyat@gmail.com</p>
</footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="teklif-harita.js"></script>
<script src="site-preferences.js"></script>
</body>
</html>

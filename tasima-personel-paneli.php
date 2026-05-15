<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

function ensureTransportTaskTable(mysqli $conn): void
{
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
}

function statusClass(string $status): string
{
    return match ($status) {
        'Hazir', 'Tamamlandi' => 'status-completed',
        'Yolda' => 'status-critical',
        'Atandi', 'Kontrol Bekliyor' => 'status-warning',
        default => 'status-pending',
    };
}

ensureTransportTaskTable($conn);

$selectedEmail = trim($_GET['email'] ?? '');
$tasimaPersonelleri = $conn->query("
    SELECT ad_soyad, email, pozisyon
    FROM personel
    WHERE pozisyon IN ('Tasimaci', 'Paketleyici')
    ORDER BY ad_soyad ASC
");

$selectedPersonel = null;
if ($selectedEmail !== '') {
    $stmt = $conn->prepare("
        SELECT ad_soyad, email, telefon, pozisyon
        FROM personel
        WHERE email = ? AND pozisyon IN ('Tasimaci', 'Paketleyici')
    ");
    $stmt->bind_param("s", $selectedEmail);
    $stmt->execute();
    $selectedPersonel = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$gorevler = null;
$gorevOzet = ['toplam' => 0, 'tamamlandi' => 0, 'atanmis' => 0];
if ($selectedEmail !== '') {
    $stmt = $conn->prepare("
        SELECT
            tg.*,
            t.ad_soyad,
            t.nereden,
            t.nereye,
            t.bulundugunuz_kat,
            t.gidilecek_kat,
            t.esya_tipi,
            t.ek_hizmetler,
            t.notlar,
            t.tarih AS rezervasyon_tarihi,
            s.ad_soyad AS sofor_adi,
            a.arac_adi,
            a.plaka
        FROM tasima_personel_gorevleri tg
        INNER JOIN teklifler t ON t.id = tg.teklif_id
        LEFT JOIN personel s ON s.email = tg.sofor_email
        LEFT JOIN araclar a ON a.id = tg.arac_id
        WHERE tg.personel_email = ?
        ORDER BY tg.gorev_tarihi ASC, tg.id DESC
    ");
    $stmt->bind_param("s", $selectedEmail);
    $stmt->execute();
    $gorevler = $stmt->get_result();
    $stmt->close();

    $summary = $conn->prepare("
        SELECT
            COUNT(*) AS toplam,
            SUM(CASE WHEN gorev_durumu = 'Tamamlandi' THEN 1 ELSE 0 END) AS tamamlandi,
            SUM(CASE WHEN gorev_durumu <> 'Tamamlandi' OR gorev_durumu IS NULL THEN 1 ELSE 0 END) AS atanmis
        FROM tasima_personel_gorevleri
        WHERE personel_email = ?
    ");
    $summary->bind_param("s", $selectedEmail);
    $summary->execute();
    $gorevOzet = $summary->get_result()->fetch_assoc() ?: $gorevOzet;
    $summary->close();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasima Personel Paneli - PREMINYUM</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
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
        <li><a href="rezervasyon-yonetimi.php">Rezervasyon</a></li>
        <li><a href="sofor-panel.php">Sofor Paneli</a></li>
        <li><a href="tasima-personel-paneli.php" class="active">Tasima Paneli</a></li>
        <li><a href="tasima-login.php">Tasima Girisi</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Tasima Personel Paneli</h1>
            <p>Tasima ekibinin hangi ise, hangi soforle ve hangi rota uzerinde gidecegini bu ekrandan takip edin.</p>
        </div>
    </div>

    <div class="form-container" style="margin-bottom:24px;">
        <form method="get" class="admin-form">
            <div class="form-grid">
                <div class="form-group">
                    <label>Tasima personeli secin</label>
                    <select name="email" onchange="this.form.submit()">
                        <option value="">Personel secin</option>
                        <?php while ($personel = $tasimaPersonelleri->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($personel['email'] ?? ''); ?>" <?php echo $selectedEmail === ($personel['email'] ?? '') ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(($personel['ad_soyad'] ?? '') . ' - ' . ($personel['pozisyon'] ?? '')); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <?php if ($selectedPersonel): ?>
        <div class="admin-metrics">
            <div class="metric-card">
                <span>Personel</span>
                <strong><?php echo htmlspecialchars($selectedPersonel['ad_soyad'] ?? ''); ?></strong>
            </div>
            <div class="metric-card">
                <span>Pozisyon</span>
                <strong><?php echo htmlspecialchars($selectedPersonel['pozisyon'] ?? '-'); ?></strong>
            </div>
            <div class="metric-card">
                <span>Toplam gorev</span>
                <strong><?php echo (int) ($gorevOzet['toplam'] ?? 0); ?></strong>
            </div>
            <div class="metric-card">
                <span>Tamamlanan</span>
                <strong><?php echo (int) ($gorevOzet['tamamlandi'] ?? 0); ?></strong>
            </div>
        </div>

        <?php if ($gorevler && $gorevler->num_rows > 0): ?>
            <div class="driver-task-grid">
                <?php while ($gorev = $gorevler->fetch_assoc()): ?>
                    <article class="driver-task-card">
                        <div class="page-header" style="margin-bottom:16px;">
                            <div>
                                <h2 style="font-size:1.55rem;"><?php echo htmlspecialchars($gorev['ad_soyad'] ?? ''); ?></h2>
                                <p><?php echo htmlspecialchars(($gorev['nereden'] ?? '') . ' -> ' . ($gorev['nereye'] ?? '')); ?></p>
                            </div>
                            <span class="status-badge <?php echo statusClass($gorev['gorev_durumu'] ?? 'Atandi'); ?>">
                                <?php echo htmlspecialchars($gorev['gorev_durumu'] ?? 'Atandi'); ?>
                            </span>
                        </div>

                        <div class="detail-grid">
                            <div class="detail-item"><span>Gorev Tarihi</span><strong><?php echo htmlspecialchars($gorev['gorev_tarihi'] ?? '-'); ?></strong></div>
                            <div class="detail-item"><span>Sofor</span><strong><?php echo htmlspecialchars($gorev['sofor_adi'] ?: ($gorev['sofor_email'] ?? '-')); ?></strong></div>
                            <div class="detail-item"><span>Arac</span><strong><?php echo htmlspecialchars(($gorev['arac_adi'] ?? '-') . ' / ' . ($gorev['plaka'] ?? '-')); ?></strong></div>
                            <div class="detail-item"><span>Esya Tipi</span><strong><?php echo htmlspecialchars($gorev['esya_tipi'] ?? '-'); ?></strong></div>
                            <div class="detail-item"><span>Bulundugu Kat</span><strong><?php echo htmlspecialchars($gorev['bulundugunuz_kat'] ?? '-'); ?></strong></div>
                            <div class="detail-item"><span>Gidilecek Kat</span><strong><?php echo htmlspecialchars($gorev['gidilecek_kat'] ?? '-'); ?></strong></div>
                            <div class="detail-item full"><span>Ek Hizmetler</span><p><?php echo nl2br(htmlspecialchars($gorev['ek_hizmetler'] ?? 'Ek hizmet yok')); ?></p></div>
                            <div class="detail-item full"><span>Gorev Notu</span><p><?php echo nl2br(htmlspecialchars($gorev['gorev_notu'] ?? 'Not eklenmedi.')); ?></p></div>
                            <div class="detail-item full"><span>Rezervasyon Notu</span><p><?php echo nl2br(htmlspecialchars($gorev['notlar'] ?? 'Not eklenmedi.')); ?></p></div>
                            <div class="detail-item full">
                                <span>Harita ve Guzergah</span>
                                <p class="admin-route-summary inline-note">Rota hazirlaniyor...</p>
                                <div
                                    class="detail-route-map js-admin-route-map"
                                    data-origin="<?php echo htmlspecialchars($gorev['nereden'] ?? '', ENT_QUOTES); ?>"
                                    data-destination="<?php echo htmlspecialchars($gorev['nereye'] ?? '', ENT_QUOTES); ?>"
                                ></div>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="summary-card">
                <p class="empty-state">Bu personel icin atanmis gorev bulunmuyor.</p>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="summary-card">
            <p class="empty-state">Devam etmek icin bir tasima personeli secin.</p>
        </div>
    <?php endif; ?>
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

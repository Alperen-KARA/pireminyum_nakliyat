<?php
session_start();
if (!isset($_SESSION['tasima_giris'], $_SESSION['tasima_email'])) {
    header("Location: tasima-login.php");
    exit();
}

include 'baglan.php';

function ensureTransportTaskColumns(mysqli $conn): void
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

ensureTransportTaskColumns($conn);

$selectedEmail = $_SESSION['tasima_email'];
$selectedName = $_SESSION['tasima_adi'] ?? $selectedEmail;
$selectedRole = $_SESSION['tasima_pozisyon'] ?? 'Tasima Personeli';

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
        SUM(CASE WHEN gorev_durumu <> 'Tamamlandi' OR gorev_durumu IS NULL THEN 1 ELSE 0 END) AS aktif
    FROM tasima_personel_gorevleri
    WHERE personel_email = ?
");
$summary->bind_param("s", $selectedEmail);
$summary->execute();
$gorevOzet = $summary->get_result()->fetch_assoc() ?: ['toplam' => 0, 'tamamlandi' => 0, 'aktif' => 0];
$summary->close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasima Gorevlerim - PREMINYUM</title>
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
        <li><a href="tasima-gorevlerim.php" class="active">Gorevlerim</a></li>
        <li><a href="tasima-cikis.php">Cikis</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1><?php echo htmlspecialchars($selectedName); ?></h1>
            <p><?php echo htmlspecialchars($selectedRole); ?> olarak atanan isleri, birlikte gideceginiz soforu ve rotayi bu panelden takip edin.</p>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Toplam gorev</span>
            <strong><?php echo (int) ($gorevOzet['toplam'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Aktif gorev</span>
            <strong><?php echo (int) ($gorevOzet['aktif'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Tamamlanan</span>
            <strong><?php echo (int) ($gorevOzet['tamamlandi'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Pozisyon</span>
            <strong><?php echo htmlspecialchars($selectedRole); ?></strong>
        </div>
    </div>

    <?php if ($gorevler->num_rows > 0): ?>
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
            <p class="empty-state">Size atanmis aktif gorev bulunmuyor.</p>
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

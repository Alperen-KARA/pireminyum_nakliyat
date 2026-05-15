<?php
session_start();
if (!isset($_SESSION['sofor_giris'], $_SESSION['sofor_email'])) {
    header("Location: sofor-login.php");
    exit();
}

include 'baglan.php';
require_once __DIR__ . '/finance_helpers.php';

function ensureDriverTaskColumns(mysqli $conn): void
{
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

    $existingColumns = [];
    $result = $conn->query("SHOW COLUMNS FROM sofor_gorevleri");
    while ($column = $result->fetch_assoc()) {
        $existingColumns[] = $column['Field'];
    }

    if (!in_array('ise_basladi_at', $existingColumns, true)) {
        $conn->query("ALTER TABLE sofor_gorevleri ADD COLUMN ise_basladi_at DATETIME NULL AFTER checklist_updated_at");
    }

    if (!in_array('ise_bitti_at', $existingColumns, true)) {
        $conn->query("ALTER TABLE sofor_gorevleri ADD COLUMN ise_bitti_at DATETIME NULL AFTER ise_basladi_at");
    }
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

ensureDriverTaskColumns($conn);
ensureFinanceTables($conn);

$selectedEmail = $_SESSION['sofor_email'];
$selectedName = $_SESSION['sofor_adi'] ?? $selectedEmail;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checklist_guncelle'])) {
    $gorevId = (int) ($_POST['gorev_id'] ?? 0);
    $yagKontrol = isset($_POST['yag_kontrol']) ? 1 : 0;
    $suKontrol = isset($_POST['su_kontrol']) ? 1 : 0;
    $lastikKontrol = isset($_POST['lastik_kontrol']) ? 1 : 0;
    $evrakKontrol = isset($_POST['evrak_kontrol']) ? 1 : 0;
    $checklistNotu = trim($_POST['checklist_notu'] ?? '');
    $gorevDurumu = ($yagKontrol && $suKontrol && $lastikKontrol && $evrakKontrol) ? 'Hazir' : 'Kontrol Bekliyor';

    $stmt = $conn->prepare("
        UPDATE sofor_gorevleri
        SET yag_kontrol = ?, su_kontrol = ?, lastik_kontrol = ?, evrak_kontrol = ?,
            checklist_notu = ?, gorev_durumu = ?, checklist_updated_at = NOW()
        WHERE id = ? AND sofor_email = ?
    ");
    $stmt->bind_param("iiiissis", $yagKontrol, $suKontrol, $lastikKontrol, $evrakKontrol, $checklistNotu, $gorevDurumu, $gorevId, $selectedEmail);
    $stmt->execute();
    $stmt->close();

    $teklifStmt = $conn->prepare("SELECT teklif_id FROM sofor_gorevleri WHERE id = ? AND sofor_email = ?");
    $teklifStmt->bind_param("is", $gorevId, $selectedEmail);
    $teklifStmt->execute();
    $teklif = $teklifStmt->get_result()->fetch_assoc();
    $teklifStmt->close();

    if (!empty($teklif['teklif_id'])) {
        $rezervasyonDurumu = $gorevDurumu === 'Hazir' ? 'Hazir' : 'Sofore Atandi';
        $update = $conn->prepare("UPDATE teklifler SET durum = ? WHERE id = ?");
        $update->bind_param("si", $rezervasyonDurumu, $teklif['teklif_id']);
        $update->execute();
        $update->close();
    }

    header("Location: sofor-gorevlerim.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ise_basla'])) {
    $gorevId = (int) ($_POST['gorev_id'] ?? 0);

    $control = $conn->prepare("
        SELECT teklif_id, yag_kontrol, su_kontrol, lastik_kontrol, evrak_kontrol
        FROM sofor_gorevleri
        WHERE id = ? AND sofor_email = ?
    ");
    $control->bind_param("is", $gorevId, $selectedEmail);
    $control->execute();
    $gorev = $control->get_result()->fetch_assoc();
    $control->close();

    if ($gorev && !empty($gorev['yag_kontrol']) && !empty($gorev['su_kontrol']) && !empty($gorev['lastik_kontrol']) && !empty($gorev['evrak_kontrol'])) {
        $stmt = $conn->prepare("
            UPDATE sofor_gorevleri
            SET gorev_durumu = 'Yolda', ise_basladi_at = NOW()
            WHERE id = ? AND sofor_email = ?
        ");
        $stmt->bind_param("is", $gorevId, $selectedEmail);
        $stmt->execute();
        $stmt->close();

        $update = $conn->prepare("UPDATE teklifler SET durum = 'Yolda' WHERE id = ?");
        $update->bind_param("i", $gorev['teklif_id']);
        $update->execute();
        $update->close();
    }

    header("Location: sofor-gorevlerim.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ise_bitir'])) {
    $gorevId = (int) ($_POST['gorev_id'] ?? 0);

    $control = $conn->prepare("
        SELECT teklif_id, gorev_durumu
        FROM sofor_gorevleri
        WHERE id = ? AND sofor_email = ?
    ");
    $control->bind_param("is", $gorevId, $selectedEmail);
    $control->execute();
    $gorev = $control->get_result()->fetch_assoc();
    $control->close();

    if ($gorev && ($gorev['gorev_durumu'] ?? '') === 'Yolda') {
        $stmt = $conn->prepare("
            UPDATE sofor_gorevleri
            SET gorev_durumu = 'Tamamlandi', ise_bitti_at = NOW()
            WHERE id = ? AND sofor_email = ?
        ");
        $stmt->bind_param("is", $gorevId, $selectedEmail);
        $stmt->execute();
        $stmt->close();

        $update = $conn->prepare("UPDATE teklifler SET durum = 'Tamamlandi' WHERE id = ?");
        $update->bind_param("i", $gorev['teklif_id']);
        $update->execute();
        $update->close();

        upsertFinanceRecordForOffer($conn, (int) $gorev['teklif_id']);
    }

    header("Location: sofor-gorevlerim.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT
        sg.*,
        t.ad_soyad,
        t.nereden,
        t.nereye,
        t.bulundugunuz_kat,
        t.gidilecek_kat,
        t.esya_tipi,
        t.ek_hizmetler,
        t.notlar,
        t.tarih AS rezervasyon_tarihi,
        a.arac_adi,
        a.plaka,
        a.km,
        a.son_yag_bakim_tarihi,
        a.sonraki_yag_bakim_tarihi
    FROM sofor_gorevleri sg
    INNER JOIN teklifler t ON t.id = sg.teklif_id
    LEFT JOIN araclar a ON a.id = sg.arac_id
    WHERE sg.sofor_email = ?
    ORDER BY sg.gorev_tarihi ASC, sg.id DESC
");
$stmt->bind_param("s", $selectedEmail);
$stmt->execute();
$gorevler = $stmt->get_result();
$stmt->close();

$summary = $conn->prepare("
    SELECT
        COUNT(*) AS toplam,
        SUM(CASE WHEN gorev_durumu = 'Hazir' THEN 1 ELSE 0 END) AS hazir,
        SUM(CASE WHEN gorev_durumu = 'Yolda' THEN 1 ELSE 0 END) AS yolda,
        SUM(CASE WHEN gorev_durumu <> 'Hazir' OR gorev_durumu IS NULL THEN 1 ELSE 0 END) AS bekliyor
    FROM sofor_gorevleri
    WHERE sofor_email = ?
");
$summary->bind_param("s", $selectedEmail);
$summary->execute();
$gorevOzet = $summary->get_result()->fetch_assoc() ?: ['toplam' => 0, 'hazir' => 0, 'yolda' => 0, 'bekliyor' => 0];
$summary->close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sofor Gorevlerim - PREMINYUM</title>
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
        <li><a href="sofor-gorevlerim.php" class="active">Gorevlerim</a></li>
        <li><a href="sofor-cikis.php">Cikis</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1><?php echo htmlspecialchars($selectedName); ?></h1>
            <p>Atanan isleri, arac kontrol listesini ve ise basla akislarini bu ozel panelden yonetin.</p>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Toplam gorev</span>
            <strong><?php echo (int) ($gorevOzet['toplam'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Hazir gorev</span>
            <strong><?php echo (int) ($gorevOzet['hazir'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Yolda</span>
            <strong><?php echo (int) ($gorevOzet['yolda'] ?? 0); ?></strong>
        </div>
        <div class="metric-card">
            <span>Kontrol bekleyen</span>
            <strong><?php echo (int) ($gorevOzet['bekliyor'] ?? 0); ?></strong>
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
                        <div class="detail-item"><span>Esya Tipi</span><strong><?php echo htmlspecialchars($gorev['esya_tipi'] ?? '-'); ?></strong></div>
                        <div class="detail-item"><span>Arac</span><strong><?php echo htmlspecialchars(($gorev['arac_adi'] ?? '-') . ' / ' . ($gorev['plaka'] ?? '-')); ?></strong></div>
                        <div class="detail-item"><span>KM</span><strong><?php echo htmlspecialchars((string) ($gorev['km'] ?? '-')); ?></strong></div>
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

                    <form method="post" class="driver-checklist-form">
                        <input type="hidden" name="gorev_id" value="<?php echo (int) ($gorev['id'] ?? 0); ?>">
                        <h3>Sabah Arac Kontrolu</h3>
                        <div class="driver-checklist-grid">
                            <label class="driver-check-item">
                                <input type="checkbox" name="yag_kontrol" <?php echo !empty($gorev['yag_kontrol']) ? 'checked' : ''; ?>>
                                <span>Yag bakimi kontrol edildi</span>
                            </label>
                            <label class="driver-check-item">
                                <input type="checkbox" name="su_kontrol" <?php echo !empty($gorev['su_kontrol']) ? 'checked' : ''; ?>>
                                <span>Su bakimi kontrol edildi</span>
                            </label>
                            <label class="driver-check-item">
                                <input type="checkbox" name="lastik_kontrol" <?php echo !empty($gorev['lastik_kontrol']) ? 'checked' : ''; ?>>
                                <span>Lastik kontrolu yapildi</span>
                            </label>
                            <label class="driver-check-item">
                                <input type="checkbox" name="evrak_kontrol" <?php echo !empty($gorev['evrak_kontrol']) ? 'checked' : ''; ?>>
                                <span>Evrak kontrolu yapildi</span>
                            </label>
                        </div>
                        <div class="form-group" style="margin-top:16px;">
                            <label>Kontrol Notu</label>
                            <textarea name="checklist_notu" placeholder="Eksik, ariza, yakit ihtiyaci veya ek not..."><?php echo htmlspecialchars($gorev['checklist_notu'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="checklist_guncelle" class="submit-btn" style="margin-top:16px;">Kontrolu Kaydet</button>
                    </form>

                    <?php if (($gorev['gorev_durumu'] ?? '') === 'Hazir'): ?>
                        <form method="post" style="margin-top:16px;">
                            <input type="hidden" name="gorev_id" value="<?php echo (int) ($gorev['id'] ?? 0); ?>">
                            <button type="submit" name="ise_basla" class="submit-btn">Ise Basla</button>
                        </form>
                    <?php elseif (($gorev['gorev_durumu'] ?? '') === 'Yolda'): ?>
                        <div class="summary-card" style="margin-top:16px; padding:16px;">
                            <strong>Is basladi.</strong>
                            <p class="inline-note">Baslama zamani: <?php echo htmlspecialchars($gorev['ise_basladi_at'] ?? '-'); ?></p>
                        </div>
                        <form method="post" style="margin-top:12px;">
                            <input type="hidden" name="gorev_id" value="<?php echo (int) ($gorev['id'] ?? 0); ?>">
                            <button type="submit" name="ise_bitir" class="submit-btn">Isi Bitir</button>
                        </form>
                    <?php elseif (($gorev['gorev_durumu'] ?? '') === 'Tamamlandi'): ?>
                        <div class="summary-card" style="margin-top:16px; padding:16px;">
                            <strong>Is tamamlandi.</strong>
                            <p class="inline-note">Baslama zamani: <?php echo htmlspecialchars($gorev['ise_basladi_at'] ?? '-'); ?></p>
                            <p class="inline-note">Bitis zamani: <?php echo htmlspecialchars($gorev['ise_bitti_at'] ?? '-'); ?></p>
                        </div>
                    <?php endif; ?>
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

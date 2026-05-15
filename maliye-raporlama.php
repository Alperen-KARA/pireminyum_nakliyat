<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';
require_once __DIR__ . '/finance_helpers.php';

function ensureFinanceColumns(mysqli $conn): void
{
    $check = $conn->query("
        SELECT COUNT(*) AS total
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'teklifler'
          AND COLUMN_NAME = 'durum'
    ");

    if ((int) ($check->fetch_assoc()['total'] ?? 0) === 0) {
        $conn->query("ALTER TABLE teklifler ADD COLUMN durum VARCHAR(50) NOT NULL DEFAULT 'Beklemede'");
    }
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

function monthLabel(string $date): string
{
    if (!$date) {
        return 'Tarihsiz';
    }

    $months = [
        '01' => 'Ocak',
        '02' => 'Şubat',
        '03' => 'Mart',
        '04' => 'Nisan',
        '05' => 'Mayıs',
        '06' => 'Haziran',
        '07' => 'Temmuz',
        '08' => 'Ağustos',
        '09' => 'Eylül',
        '10' => 'Ekim',
        '11' => 'Kasım',
        '12' => 'Aralık'
    ];

    $ts = strtotime($date);
    if ($ts === false) {
        return 'Tarihsiz';
    }

    $month = date('m', $ts);
    $year = date('Y', $ts);
    return ($months[$month] ?? $month) . ' ' . $year;
}

ensureFinanceColumns($conn);
syncCompletedFinanceRecords($conn);

$completedRows = [];
$completedResult = $conn->query("
    SELECT
        mk.*,
        t.ad_soyad,
        t.esya_tipi,
        t.tarih,
        t.durum
    FROM mali_kayitlar mk
    INNER JOIN teklifler t ON t.id = mk.teklif_id
    ORDER BY mk.kayit_tarihi DESC, mk.id DESC
");
while ($row = $completedResult->fetch_assoc()) {
    $completedRows[] = $row;
}

$pipelineRows = [];
$pipelineResult = $conn->query("
    SELECT
        t.id,
        t.ad_soyad,
        t.tarih,
        t.durum,
        t.notlar,
        t.esya_tipi
    FROM teklifler t
    WHERE t.durum <> 'Tamamlandi' OR t.durum IS NULL
    ORDER BY t.tarih DESC, t.id DESC
");
while ($row = $pipelineResult->fetch_assoc()) {
    $row['tahmini_fiyat'] = parseEstimatedPrice($row['notlar'] ?? '');
    $pipelineRows[] = $row;
}

$stockRows = [];
$stockResult = $conn->query("SELECT kategori, miktar, birim FROM stok");
while ($row = $stockResult->fetch_assoc()) {
    $stockRows[] = $row;
}

$totalRevenue = 0.0;
$completedRevenue = 0.0;
$pendingRevenue = 0.0;
$totalExpense = 0.0;
$totalNet = 0.0;
$completedCount = 0;
$pendingCount = 0;
$monthly = [];

foreach ($completedRows as $row) {
    $revenue = (float) ($row['gelir_tutari'] ?? 0);
    $expense = (float) ($row['gider_tutari'] ?? 0);
    $net = (float) ($row['net_tutar'] ?? 0);
    $label = monthLabel($row['kayit_tarihi'] ?? ($row['tarih'] ?? ''));

    if (!isset($monthly[$label])) {
        $monthly[$label] = [
            'teklif' => 0,
            'tamamlanan' => 0,
            'gelir' => 0.0,
            'gider' => 0.0,
            'net' => 0.0
        ];
    }

    $monthly[$label]['teklif']++;
    $monthly[$label]['tamamlanan']++;
    $monthly[$label]['gelir'] += $revenue;
    $monthly[$label]['gider'] += $expense;
    $monthly[$label]['net'] += $net;

    $totalRevenue += $revenue;
    $completedRevenue += $revenue;
    $totalExpense += $expense;
    $totalNet += $net;
    $completedCount++;
}

foreach ($pipelineRows as $row) {
    $amount = (float) ($row['tahmini_fiyat'] ?? 0);
    $pendingRevenue += $amount;
    $pendingCount++;
}

$averageTicket = count($completedRows) > 0 ? $completedRevenue / count($completedRows) : 0.0;

$expenseBreakdown = [
    [
        'label' => 'Yakit gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['yakit_gideri'] ?? 0), $completedRows))
    ],
    [
        'label' => 'Personel gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['personel_gideri'] ?? 0), $completedRows))
    ],
    [
        'label' => 'Arac gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['arac_gideri'] ?? 0), $completedRows))
    ],
    [
        'label' => 'Yol gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['yol_gideri'] ?? 0), $completedRows))
    ],
    [
        'label' => 'Paketleme gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['paketleme_gideri'] ?? 0), $completedRows))
    ],
    [
        'label' => 'Ek hizmet gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['ek_hizmet_gideri'] ?? 0), $completedRows))
    ],
    [
        'label' => 'Operasyon gideri',
        'amount' => array_sum(array_map(static fn(array $row): float => (float) ($row['operasyon_gideri'] ?? 0), $completedRows))
    ]
];

$stockUnitCosts = [
    'Paketleme Malzemesi' => 180,
    'Taşımacılık Ekipmanı' => 450,
    'Ofis Malzemesi' => 120,
    'Diğer' => 150
];

$stockReserveValue = 0.0;
foreach ($stockRows as $stockRow) {
    $category = $stockRow['kategori'] ?? 'Diğer';
    $unitCost = $stockUnitCosts[$category] ?? 150;
    $stockReserveValue += ((int) ($stockRow['miktar'] ?? 0)) * $unitCost;
}

$stockReserveExpense = $stockReserveValue * 0.10;
$estimatedExpenseTotal = $totalExpense + $stockReserveExpense;
$netProjection = $completedRevenue - $estimatedExpenseTotal;
$monthlyRows = array_slice($monthly, 0, 6, true);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maliye Raporlama - PREMINYUM</title>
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
        <li><a href="maliye-raporlama.php" class="active">Maliye</a></li>
        <li><a href="araclarim.php">Araçlarım</a></li>
    </ul>
</nav>

<section class="management-section">
    <div class="page-header">
        <div>
            <h1>Maliye Raporlama</h1>
            <p>Tamamlanan islerden olusan gelir, gider ve net sonucu; bekleyen islerin potansiyelini tek ekranda izleyin.</p>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Gerceklesen toplam gelir</span>
            <strong><?php echo number_format($totalRevenue, 0, ',', '.'); ?> TL</strong>
        </div>
        <div class="metric-card">
            <span>Tamamlanan iş geliri</span>
            <strong><?php echo number_format($completedRevenue, 0, ',', '.'); ?> TL</strong>
        </div>
        <div class="metric-card">
            <span>Bekleyen iş potansiyeli</span>
            <strong><?php echo number_format($pendingRevenue, 0, ',', '.'); ?> TL</strong>
        </div>
        <div class="metric-card">
            <span>Ortalama tamamlanan is geliri</span>
            <strong><?php echo number_format($averageTicket, 0, ',', '.'); ?> TL</strong>
        </div>
    </div>

    <div class="admin-grid" style="margin-bottom: 24px;">
        <div class="summary-card">
            <h3 style="color:#2c3e50; margin-bottom:12px;">Operasyon Özeti</h3>
            <p class="inline-note" style="margin-bottom:16px;">Tamamlanan isler icin kayda alinan gelir ve gider toplamleri.</p>
            <div class="detail-grid">
                <div class="detail-item"><span>Tamamlanan iş adedi</span><strong><?php echo $completedCount; ?></strong></div>
                <div class="detail-item"><span>Bekleyen iş adedi</span><strong><?php echo $pendingCount; ?></strong></div>
                <div class="detail-item"><span>Toplam gider</span><strong><?php echo number_format($estimatedExpenseTotal, 0, ',', '.'); ?> TL</strong></div>
                <div class="detail-item"><span>Net sonuc</span><strong><?php echo number_format($netProjection, 0, ',', '.'); ?> TL</strong></div>
            </div>
        </div>

        <div class="summary-card">
            <h3 style="color:#2c3e50; margin-bottom:12px;">Stok Maliyet Etkisi</h3>
            <p class="inline-note" style="margin-bottom:16px;">Stok kalemlerinden türetilen yaklaşık sermaye bağlanma etkisi.</p>
            <div class="detail-grid">
                <div class="detail-item full">
                    <span>Stok rezerv değeri</span>
                    <strong><?php echo number_format($stockReserveValue, 0, ',', '.'); ?> TL</strong>
                </div>
                <div class="detail-item full">
                    <span>Gider projeksiyonuna eklenen stok payı</span>
                    <strong><?php echo number_format($stockReserveExpense, 0, ',', '.'); ?> TL</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-grid">
        <div class="table-card compact-table-card">
            <div class="table-toolbar">
                <div>
                    <h3>Gider Dağılımı</h3>
                    <p>Tamamlanan islerden mali kayit tablosuna yazilan giderlerin toplami.</p>
                </div>
            </div>
            <div class="table-wrap compact-table-wrap">
                <table class="compact-finance-table">
                    <thead>
                        <tr>
                            <th>Kalem</th>
                            <th>Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenseBreakdown as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['label']); ?></strong></td>
                                <td><?php echo number_format($item['amount'], 0, ',', '.'); ?> TL</td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td><strong>Stok payı</strong></td>
                            <td><?php echo number_format($stockReserveValue * 0.10, 0, ',', '.'); ?> TL</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="table-card">
            <div class="table-toolbar">
                <div>
                    <h3>Aylık Performans</h3>
                    <p>Tamamlanan islerin aya gore gelir, gider ve net dagilimi.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Dönem</th>
                            <th>Tamamlanan</th>
                            <th>Gelir</th>
                            <th>Gider</th>
                            <th>Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($monthlyRows)): ?>
                            <?php foreach ($monthlyRows as $label => $monthlyRow): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($label); ?></strong></td>
                                    <td><?php echo (int) $monthlyRow['tamamlanan']; ?></td>
                                    <td><?php echo number_format($monthlyRow['gelir'], 0, ',', '.'); ?> TL</td>
                                    <td><?php echo number_format($monthlyRow['gider'], 0, ',', '.'); ?> TL</td>
                                    <td><?php echo number_format($monthlyRow['net'], 0, ',', '.'); ?> TL</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="empty-state">Henuz mali kayda donusen tamamlanmis is yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="table-card" style="margin-top: 24px;">
        <div class="table-toolbar">
            <div>
                <h3>Is Bazli Finans Listesi</h3>
                <p>Is tamamlandiginda olusan gelir, gider ve net kayitlarini bu listede gorebilirsiniz.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Müşteri</th>
                        <th>Eşya Tipi</th>
                        <th>Tamamlanma</th>
                        <th>Gelir</th>
                        <th>Gider</th>
                        <th>Net</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($completedRows)): ?>
                        <?php foreach ($completedRows as $row): ?>
                            <tr>
                                <td><?php echo (int) ($row['teklif_id'] ?? 0); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['ad_soyad'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['esya_tipi'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['kayit_tarihi'] ?? '-'); ?></td>
                                <td><?php echo number_format((float) ($row['gelir_tutari'] ?? 0), 0, ',', '.'); ?> TL</td>
                                <td><?php echo number_format((float) ($row['gider_tutari'] ?? 0), 0, ',', '.'); ?> TL</td>
                                <td><?php echo number_format((float) ($row['net_tutar'] ?? 0), 0, ',', '.'); ?> TL</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="empty-state">Henuz tamamlanip mali kayda gecen is yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="table-card" style="margin-top: 24px;">
        <div class="table-toolbar">
            <div>
                <h3>Bekleyen Is Potansiyeli</h3>
                <p>Henuz tamamlanmamis islerin tekliften gelen gelir potansiyeli burada listelenir.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Musteri</th>
                        <th>Esya Tipi</th>
                        <th>Durum</th>
                        <th>Tarih</th>
                        <th>Potansiyel Gelir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($pipelineRows)): ?>
                        <?php foreach ($pipelineRows as $row): ?>
                            <tr>
                                <td><?php echo (int) ($row['id'] ?? 0); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['ad_soyad'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['esya_tipi'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['durum'] ?? 'Beklemede'); ?></td>
                                <td><?php echo htmlspecialchars($row['tarih'] ?? '-'); ?></td>
                                <td><?php echo number_format((float) ($row['tahmini_fiyat'] ?? 0), 0, ',', '.'); ?> TL</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="empty-state">Bekleyen is bulunmuyor.</td></tr>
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






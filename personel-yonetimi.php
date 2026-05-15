<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

function ensurePersonelColumns(mysqli $conn): void
{
    $required = [
        'sifre' => "ALTER TABLE personel ADD COLUMN sifre VARCHAR(255) NULL AFTER email"
    ];

    $existingColumns = [];
    $result = $conn->query("SHOW COLUMNS FROM personel");
    while ($column = $result->fetch_assoc()) {
        $existingColumns[] = $column['Field'];
    }

    foreach ($required as $column => $sql) {
        if (!in_array($column, $existingColumns, true)) {
            $conn->query($sql);
        }
    }
}

ensurePersonelColumns($conn);

function requiresPersonnelLogin(string $pozisyon): bool
{
    return in_array($pozisyon, ['Sofor', 'Tasimaci', 'Paketleyici'], true);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['ekle'])) {
        $adSoyad = trim($_POST['ad_soyad'] ?? '');
        $pozisyon = trim($_POST['pozisyon'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $sifre = trim($_POST['sifre'] ?? '');

        if (requiresPersonnelLogin($pozisyon) && $sifre === '') {
            $_SESSION['personel_hata'] = 'Sofor, tasimaci ve paketleyici icin giris sifresi zorunludur.';
            header("Location: personel-yonetimi.php");
            exit();
        }

        $kayitSifresi = requiresPersonnelLogin($pozisyon) ? $sifre : null;
        $stmt = $conn->prepare("INSERT INTO personel (ad_soyad, pozisyon, telefon, email, sifre) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $adSoyad, $pozisyon, $telefon, $email, $kayitSifresi);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['guncelle'])) {
        $oldEmail = trim($_POST['old_email'] ?? '');
        $adSoyad = trim($_POST['ad_soyad'] ?? '');
        $pozisyon = trim($_POST['pozisyon'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $sifre = trim($_POST['sifre'] ?? '');

        if (requiresPersonnelLogin($pozisyon)) {
            if ($sifre !== '') {
                $stmt = $conn->prepare("UPDATE personel SET ad_soyad = ?, pozisyon = ?, telefon = ?, email = ?, sifre = ? WHERE email = ?");
                $stmt->bind_param("ssssss", $adSoyad, $pozisyon, $telefon, $email, $sifre, $oldEmail);
            } else {
                $stmt = $conn->prepare("UPDATE personel SET ad_soyad = ?, pozisyon = ?, telefon = ?, email = ? WHERE email = ?");
                $stmt->bind_param("sssss", $adSoyad, $pozisyon, $telefon, $email, $oldEmail);
            }
        } else {
            $stmt = $conn->prepare("UPDATE personel SET ad_soyad = ?, pozisyon = ?, telefon = ?, email = ?, sifre = NULL WHERE email = ?");
            $stmt->bind_param("sssss", $adSoyad, $pozisyon, $telefon, $email, $oldEmail);
        }

        $stmt->execute();
        $stmt->close();
    }

    header("Location: personel-yonetimi.php");
    exit();
}

$duzenlePersonel = null;
if (isset($_GET['duzenle'])) {
    $email = $_GET['duzenle'];
    $stmt = $conn->prepare("SELECT * FROM personel WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $duzenlePersonel = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$personeller = $conn->query("SELECT * FROM personel ORDER BY ad_soyad ASC");
$personelSayisi = $conn->query("SELECT COUNT(*) AS total FROM personel")->fetch_assoc()['total'] ?? 0;
$soforSayisi = $conn->query("SELECT COUNT(*) AS total FROM personel WHERE pozisyon = 'Sofor'")->fetch_assoc()['total'] ?? 0;
$hata = $_SESSION['personel_hata'] ?? null;
unset($_SESSION['personel_hata']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personel Yonetimi - PREMINYUM</title>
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
        <li><a href="personel-yonetimi.php" class="active">Personel</a></li>
        <li><a href="stok-yonetimi.php">Stok</a></li>
        <li><a href="rezervasyon-yonetimi.php">Rezervasyon</a></li>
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
            <h1>Personel Yonetimi</h1>
            <p>Ekibinizi duzenli takip edin, yeni personel ekleyin ve sahadaki ekip icin giris sifresi tanimlayin.</p>
        </div>
        <div class="action-group">
            <a href="sofor-panel.php" class="btn">Sofor Paneli</a>
            <a href="tasima-personel-paneli.php" class="btn btn-secondary">Tasima Paneli</a>
            <a href="sofor-login.php" class="btn btn-secondary">Sofor Girisi</a>
            <a href="tasima-login.php" class="btn btn-secondary">Tasima Girisi</a>
        </div>
    </div>

    <div class="admin-metrics">
        <div class="metric-card">
            <span>Toplam personel</span>
            <strong><?php echo (int) $personelSayisi; ?></strong>
        </div>
        <div class="metric-card">
            <span>Sofor sayisi</span>
            <strong><?php echo (int) $soforSayisi; ?></strong>
        </div>
    </div>

    <?php if ($hata): ?>
        <div class="summary-card" style="margin-bottom:16px; border-color:#f1b3ad; background:#fff6f5;">
            <strong style="color:#c0392b;">Hata:</strong>
            <span><?php echo htmlspecialchars($hata); ?></span>
        </div>
    <?php endif; ?>

    <div class="form-container" style="margin-bottom: 24px;">
        <div class="page-header" style="margin-bottom: 18px;">
            <div>
                <h2><?php echo $duzenlePersonel ? 'Personel Duzenle' : 'Yeni Personel Ekle'; ?></h2>
                <p>Sofor, tasimaci ve paketleyici secildiginde giris sifresi alani acilir. Diger pozisyonlarda sifre istenmez.</p>
            </div>
        </div>

        <form method="post" class="admin-form" id="personel-form">
            <?php if ($duzenlePersonel): ?>
                <input type="hidden" name="old_email" value="<?php echo htmlspecialchars($duzenlePersonel['email'] ?? ''); ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Ad Soyad</label>
                    <input type="text" name="ad_soyad" value="<?php echo htmlspecialchars($duzenlePersonel['ad_soyad'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Pozisyon</label>
                    <select name="pozisyon" id="pozisyon-select" required>
                        <?php
                        $pozisyonlar = ['Sofor', 'Tasimaci', 'Paketleyici', 'Yonetici', 'Ofis Personeli'];
                        foreach ($pozisyonlar as $pozisyon):
                        ?>
                            <option value="<?php echo $pozisyon; ?>" <?php echo (($duzenlePersonel['pozisyon'] ?? '') === $pozisyon) ? 'selected' : ''; ?>><?php echo $pozisyon; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Telefon</label>
                    <input type="tel" name="telefon" value="<?php echo htmlspecialchars($duzenlePersonel['telefon'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>E-posta</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($duzenlePersonel['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group full" id="sofor-sifre-group">
                    <label><?php echo $duzenlePersonel ? 'Yeni Sifre (bos birakirsan degismez)' : 'Personel Giris Sifresi'; ?></label>
                    <input type="text" name="sifre" id="sofor-sifre-input" value="" placeholder="Sofor ve tasima ekibi icin giris sifresi">
                </div>
            </div>

            <button type="submit" name="<?php echo $duzenlePersonel ? 'guncelle' : 'ekle'; ?>" class="submit-btn">
                <?php echo $duzenlePersonel ? 'Personeli Guncelle' : 'Personel Ekle'; ?>
            </button>
        </form>
    </div>

    <div class="table-card">
        <div class="table-toolbar">
            <div>
                <h3>Mevcut Personeller</h3>
                <p>Soforleri buradan yonetin ve gerekirse gorev paneline veya sofor girisine yonlendirin.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ad Soyad</th>
                        <th>Pozisyon</th>
                        <th>Telefon</th>
                        <th>E-posta</th>
                        <th>Islemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($personeller->num_rows > 0): ?>
                        <?php while ($personel = $personeller->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($personel['ad_soyad'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($personel['pozisyon'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($personel['telefon'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($personel['email'] ?? ''); ?></td>
                                <td>
                                    <div class="action-group">
                                        <?php if (($personel['pozisyon'] ?? '') === 'Sofor'): ?>
                                            <a href="sofor-panel.php?email=<?php echo urlencode($personel['email'] ?? ''); ?>" class="btn btn-secondary">Panel</a>
                                            <a href="sofor-login.php" class="btn btn-secondary">Login</a>
                                        <?php elseif (in_array(($personel['pozisyon'] ?? ''), ['Tasimaci', 'Paketleyici'], true)): ?>
                                            <a href="tasima-personel-paneli.php?email=<?php echo urlencode($personel['email'] ?? ''); ?>" class="btn btn-secondary">Panel</a>
                                            <a href="tasima-login.php" class="btn btn-secondary">Login</a>
                                        <?php endif; ?>
                                        <a href="?duzenle=<?php echo urlencode($personel['email'] ?? ''); ?>" class="btn">Duzenle</a>
                                        <a href="sil.php?email=<?php echo urlencode($personel['email'] ?? ''); ?>&tablo=personel" class="btn btn-danger" onclick="return confirm('Bu personel kaydi silinsin mi?');">Sil</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="empty-state">Henuz personel kaydi yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<footer>
    <p>Ekibinizi duzenli takip edin, yeni personel ekleyin ve mevcut kayitlari guncelleyin.</p>
    <p>Sahadaki ekip icin sifre alani, sofor ve tasima personeli girislerinde kullanilir.</p>
</footer>
<script>
    const pozisyonSelect = document.getElementById('pozisyon-select');
    const soforSifreGroup = document.getElementById('sofor-sifre-group');
    const soforSifreInput = document.getElementById('sofor-sifre-input');
    const isEditMode = <?php echo $duzenlePersonel ? 'true' : 'false'; ?>;

    function updateSoforPasswordVisibility() {
        const requiresLogin = ['Sofor', 'Tasimaci', 'Paketleyici'].includes(pozisyonSelect.value);
        soforSifreGroup.style.display = requiresLogin ? 'grid' : 'none';
        soforSifreInput.required = requiresLogin && !isEditMode;

        if (!requiresLogin) {
            soforSifreInput.value = '';
        }
    }

    pozisyonSelect.addEventListener('change', updateSoforPasswordVisibility);
    updateSoforPasswordVisibility();
</script>
<script src="site-preferences.js"></script>
</body>
</html>

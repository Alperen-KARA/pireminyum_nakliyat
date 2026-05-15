<?php
include 'baglan.php';

function ensurePhotoStorage(mysqli $conn): void
{
    $tableQuery = "
        CREATE TABLE IF NOT EXISTS teklif_fotograflari (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teklif_id INT NOT NULL,
            dosya_yolu VARCHAR(255) NOT NULL,
            orijinal_ad VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_teklif_id (teklif_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    $conn->query($tableQuery);

    $columnQuery = "SELECT COUNT(*) AS total
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'teklifler'
        AND COLUMN_NAME = 'fotograf_yollari'";

    $columnResult = $conn->query($columnQuery);
    $columnData = $columnResult->fetch_assoc();

    if ((int) ($columnData['total'] ?? 0) === 0) {
        $conn->query("ALTER TABLE teklifler ADD COLUMN fotograf_yollari TEXT NULL");
    }
}

function uploadPhotos(array $files): array
{
    if (!isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $maxFileSize = 5 * 1024 * 1024;
    $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'teklifler';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Fotograf klasoru olusturulamadi.');
    }

    $savedFiles = [];
    $fileCount = count($files['name']);
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;

    for ($i = 0; $i < $fileCount; $i++) {
        $errorCode = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;

        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Fotograf yukleme sirasinda bir hata olustu.');
        }

        $tmpName = $files['tmp_name'][$i] ?? '';
        $originalName = trim((string) ($files['name'][$i] ?? 'fotograf'));
        $fileSize = (int) ($files['size'][$i] ?? 0);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('Sadece JPG, PNG ve WEBP dosyalari yuklenebilir.');
        }

        if ($fileSize <= 0 || $fileSize > $maxFileSize) {
            throw new RuntimeException('Her fotograf en fazla 5 MB olabilir.');
        }

        $mimeType = $finfo ? finfo_file($finfo, $tmpName) : mime_content_type($tmpName);
        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            throw new RuntimeException('Gecersiz fotograf formati algilandi.');
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME));
        $safeName = trim((string) $safeName, '-');
        if ($safeName === '') {
            $safeName = 'fotograf';
        }

        $fileName = $safeName . '-' . uniqid('', true) . '.' . $extension;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpName, $targetPath)) {
            throw new RuntimeException('Fotograf kaydedilemedi.');
        }

        $savedFiles[] = [
            'path' => 'uploads/teklifler/' . $fileName,
            'original_name' => $originalName
        ];
    }

    if ($finfo) {
        finfo_close($finfo);
    }

    return $savedFiles;
}

function savePhotoRecords(mysqli $conn, int $teklifId, array $photoFiles): void
{
    if ($teklifId <= 0 || empty($photoFiles)) {
        return;
    }

    $stmt = $conn->prepare("
        INSERT INTO teklif_fotograflari (teklif_id, dosya_yolu, orijinal_ad)
        VALUES (?, ?, ?)
    ");

    foreach ($photoFiles as $photoFile) {
        $path = $photoFile['path'] ?? '';
        $originalName = $photoFile['original_name'] ?? null;
        if (!is_string($path) || $path === '') {
            continue;
        }

        $stmt->bind_param("iss", $teklifId, $path, $originalName);
        $stmt->execute();
    }

    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ad = trim($_POST['ad_soyad'] ?? '');
    $nereden = trim($_POST['nereden'] ?? '');
    $nereye = trim($_POST['nereye'] ?? '');
    $esya = trim($_POST['esya_tipi'] ?? '');
    $hizmetler = isset($_POST['hizmet']) ? implode(", ", $_POST['hizmet']) : "Ek hizmet yok";
    $ozelEsyalar = isset($_POST['ozel_esya']) ? implode(", ", $_POST['ozel_esya']) : "";
    $ofisMetrekare = trim($_POST['ofis_metrekare'] ?? '');
    $bulundugunuz_kat = trim($_POST['bulundugunuz_kat'] ?? '');
    $gidilecek_kat = trim($_POST['gidilecek_kat'] ?? '');
    $notlar = trim($_POST['notes'] ?? '');
    $tahminiFiyat = trim($_POST['tahmini_fiyat'] ?? '');
    $tahminiMesafe = trim($_POST['tahmini_mesafe'] ?? '');
    $rotaOzeti = trim($_POST['rota_ozeti'] ?? '');

    if ($esya === 'Ofis / Büro' && $ofisMetrekare !== '') {
        $notlar .= ($notlar !== '' ? "\n\n" : '') . 'Ofis alani: ' . $ofisMetrekare . ' m2';
    }

    if ($ozelEsyalar !== '') {
        $notlar .= ($notlar !== '' ? "\n\n" : '') . 'Ozel esyalar: ' . $ozelEsyalar;
    }

    if ($tahminiFiyat !== '' || $tahminiMesafe !== '' || $rotaOzeti !== '') {
        $notlar .= ($notlar !== '' ? "\n\n" : '') . "On teklif ozeti:";

        if ($tahminiFiyat !== '') {
            $notlar .= "\nOrtalama fiyat: " . $tahminiFiyat . " TL";
        }

        if ($tahminiMesafe !== '') {
            $notlar .= "\nTahmini mesafe: " . $tahminiMesafe;
        }

        if ($rotaOzeti !== '') {
            $notlar .= "\nGuzergah: " . $rotaOzeti;
        }
    }

    try {
        ensurePhotoStorage($conn);
        $photoFiles = uploadPhotos($_FILES['fotograflar'] ?? []);
        $photoPaths = array_map(static fn(array $item): string => $item['path'], $photoFiles);
        $fotoJson = !empty($photoPaths) ? json_encode($photoPaths, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $sql = "INSERT INTO teklifler (ad_soyad, nereden, nereye, esya_tipi, ek_hizmetler, bulundugunuz_kat, gidilecek_kat, notlar, fotograf_yollari)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssss", $ad, $nereden, $nereye, $esya, $hizmetler, $bulundugunuz_kat, $gidilecek_kat, $notlar, $fotoJson);

        if ($stmt->execute()) {
            $teklifId = (int) $stmt->insert_id;
            $stmt->close();

            savePhotoRecords($conn, $teklifId, $photoFiles);
            echo "<script>alert('Teklifiniz basariyla alindi!'); window.location.href='index.php';</script>";
        } else {
            echo "Hata: " . $stmt->error;
            $stmt->close();
        }
    } catch (Throwable $e) {
        echo "<script>alert('Teklif gonderilirken hata olustu: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    }
}

$conn->close();
?>

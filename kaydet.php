<?php
include 'baglan.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ad_soyad = $_POST['ad_soyad'] ?? '';
    $nereden = $_POST['nereden'] ?? '';
    $nereye = $_POST['nereye'] ?? '';
    $esya_tipi = $_POST['esya_tipi'] ?? '';
    $tarih = $_POST['tarih'] ?? '';
    $hizmetler = isset($_POST['ek_hizmetler']) ? implode(", ", $_POST['ek_hizmetler']) : "Ek hizmet yok";
    $notlar = $_POST['notlar'] ?? '';

    $columns = "ad_soyad, nereden, nereye, esya_tipi, ek_hizmetler, notlar";
    $placeholders = "?, ?, ?, ?, ?, ?";
    $types = "ssssss";
    $params = [&$ad_soyad, &$nereden, &$nereye, &$esya_tipi, &$hizmetler, &$notlar];

    if (!empty($tarih)) {
        $columns .= ", tarih";
        $placeholders .= ", ?";
        $types .= "s";
        $params[] = &$tarih;
    }

    $sql = "INSERT INTO teklifler ($columns) VALUES ($placeholders)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo "<script>alert('Teklifiniz ba\\u015far\\u0131yla al\\u0131nd\\u0131!'); window.location.href='index.php';</script>";
    } else {
        echo "Hata: " . $stmt->error;
    }

    $stmt->close();
}
$conn->close();
?>

<?php
include 'baglan.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" || $_SERVER["REQUEST_METHOD"] == "GET") {
    $ad_soyad = $_REQUEST['ad_soyad'] ?? '';
    $email = $_REQUEST['email'] ?? '';
    $konu = $_REQUEST['konu'] ?? '';
    $mesaj = $_REQUEST['mesaj'] ?? '';

    $stmt = $conn->prepare("INSERT INTO iletisimler (ad_soyad, email, konu, mesaj) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        echo "Prepare failed: " . $conn->error . "<br>";
    } else {
        $stmt->bind_param("ssss", $ad_soyad, $email, $konu, $mesaj);

        if ($stmt->execute()) {
            echo "<script>alert('Mesaj\\u0131n\\u0131z ba\\u015far\\u0131yla g\\u00f6nderildi!'); window.location.href='iletisim.php';</script>";
        } else {
            echo "Execute failed: " . $stmt->error . "<br>";
            echo "Data: ad_soyad=$ad_soyad, email=$email, konu=$konu, mesaj=$mesaj<br>";
        }

        $stmt->close();
    }
}
$conn->close();
?>

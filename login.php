<?php
session_start();
include 'baglan.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user = $_POST['kullanici_adi'] ?? '';
    $pass = $_POST['sifre'] ?? '';

    $sorgu = $conn->prepare("SELECT * FROM admin_kullanicilari WHERE kullanici_adi = ? AND sifre = ?");
    $sorgu->bind_param("ss", $user, $pass);
    $sorgu->execute();
    $sonuc = $sorgu->get_result();

    if ($sonuc->num_rows > 0) {
        $_SESSION['admin_giris'] = true;
        $_SESSION['admin_user'] = $user;
        header("Location: yonetim.php");
        exit();
    }

    $hata = "Kullan&#305;c&#305; ad&#305; veya &#351;ifre hatal&#305;!";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preminyum Nakliyat - Admin Giri&#351;</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: linear-gradient(160deg, #203246 0%, #2c3e50 55%, #41586f 100%);
            font-family: "Segoe UI", sans-serif;
        }

        .login-box {
            width: min(420px, calc(100vw - 32px));
            padding: 36px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.97);
            box-shadow: 0 30px 70px rgba(12, 21, 31, 0.24);
        }

        h2 {
            margin: 0 0 10px;
            color: #203246;
            text-align: center;
            font-size: 2rem;
        }

        .subtitle {
            margin: 0 0 24px;
            color: #617487;
            text-align: center;
        }

        input {
            width: 100%;
            margin: 0 0 14px;
            padding: 14px 16px;
            border: 1px solid #d5dde6;
            border-radius: 14px;
            font-size: 1rem;
            box-sizing: border-box;
        }

        input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.12);
        }

        .submit-btn {
            width: 100%;
            padding: 14px 16px;
            border: none;
            border-radius: 14px;
            background: #3498db;
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #217dbb;
        }

        .error {
            margin: 0 0 16px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #fff1ef;
            color: #c0392b;
            text-align: center;
        }
    </style>
    <link rel="stylesheet" href="preferences.css">
</head>
<body>
    <div class="login-box">
        <h2>Y&ouml;netim Giri&#351;i</h2>
        <p class="subtitle">Preminyum Nakliyat y&ouml;netim paneline eri&#351;in.</p>
        <?php if (isset($hata)): ?>
            <p class="error"><?php echo $hata; ?></p>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="kullanici_adi" placeholder="Kullan&#305;c&#305; Ad&#305;" required>
            <input type="password" name="sifre" placeholder="&#350;ifre" required>
            <button type="submit" class="submit-btn">Giri&#351; Yap</button>
        </form>
    </div>
    <script src="site-preferences.js"></script>
</body>
</html>

<?php
session_start();
include 'baglan.php';

function ensurePersonnelLoginColumns(mysqli $conn): void
{
    $existingColumns = [];
    $result = $conn->query("SHOW COLUMNS FROM personel");
    while ($column = $result->fetch_assoc()) {
        $existingColumns[] = $column['Field'];
    }

    if (!in_array('sifre', $existingColumns, true)) {
        $conn->query("ALTER TABLE personel ADD COLUMN sifre VARCHAR(255) NULL AFTER email");
    }
}

ensurePersonnelLoginColumns($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');

    $stmt = $conn->prepare("
        SELECT ad_soyad, email, pozisyon
        FROM personel
        WHERE email = ? AND sifre = ? AND pozisyon IN ('Tasimaci', 'Paketleyici')
    ");
    $stmt->bind_param("ss", $email, $sifre);
    $stmt->execute();
    $personel = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($personel) {
        $_SESSION['tasima_giris'] = true;
        $_SESSION['tasima_email'] = $personel['email'];
        $_SESSION['tasima_adi'] = $personel['ad_soyad'];
        $_SESSION['tasima_pozisyon'] = $personel['pozisyon'];
        header("Location: tasima-gorevlerim.php");
        exit();
    }

    $hata = "E-posta veya sifre hatali.";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasima Personeli Girisi - PREMINYUM</title>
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
            width: min(440px, calc(100vw - 32px));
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

        .submit-btn {
            width: 100%;
            padding: 14px 16px;
            border: none;
            border-radius: 14px;
            background: #27ae60;
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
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
</head>
<body>
    <div class="login-box">
        <h2>Tasima Personeli Girisi</h2>
        <p class="subtitle">Atanan isleri, gideceginiz soforu ve rotayi buradan takip edin.</p>
        <?php if (isset($hata)): ?>
            <p class="error"><?php echo htmlspecialchars($hata); ?></p>
        <?php endif; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="E-posta" required>
            <input type="password" name="sifre" placeholder="Sifre" required>
            <button type="submit" class="submit-btn">Girisi Yap</button>
        </form>
    </div>
</body>
</html>

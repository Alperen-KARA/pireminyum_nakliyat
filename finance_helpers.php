<?php

function ensureFinanceTables(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS mali_kayitlar (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teklif_id INT NOT NULL,
            gelir_tutari DECIMAL(12,2) NOT NULL DEFAULT 0,
            gider_tutari DECIMAL(12,2) NOT NULL DEFAULT 0,
            net_tutar DECIMAL(12,2) NOT NULL DEFAULT 0,
            yakit_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            personel_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            arac_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            yol_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            paketleme_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            ek_hizmet_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            operasyon_gideri DECIMAL(12,2) NOT NULL DEFAULT 0,
            yakit_litre DECIMAL(10,2) NOT NULL DEFAULT 0,
            mesafe_km DECIMAL(10,2) NOT NULL DEFAULT 0,
            kayit_tarihi DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_teklif_id (teklif_id),
            INDEX idx_kayit_tarihi (kayit_tarihi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function parseFinanceEstimatedPrice(?string $notes): float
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

function parseFinanceEstimatedDistance(?string $notes): float
{
    if (!$notes) {
        return 0.0;
    }

    if (preg_match('/Tahmini mesafe:\s*([\d\.,]+)/iu', $notes, $matches)) {
        $raw = str_replace(['.', ','], ['', '.'], $matches[1]);
        return (float) $raw;
    }

    return 0.0;
}

function normalizeFinanceKey(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    $map = [
        'ü' => 'u',
        'ö' => 'o',
        'ç' => 'c',
        'ş' => 's',
        'ı' => 'i',
        'ğ' => 'g',
        'â' => 'a',
        'î' => 'i',
        'û' => 'u'
    ];

    return strtr($value, $map);
}

function extractSpecialItemsFromNotes(?string $notes): array
{
    if (!$notes) {
        return [];
    }

    if (!preg_match('/Ozel esyalar:\s*(.+)/iu', $notes, $matches)) {
        return [];
    }

    $items = array_map('trim', explode(',', (string) $matches[1]));
    return array_values(array_filter($items, static fn(string $item): bool => $item !== ''));
}

function buildFinanceRecord(array $teklif, int $transportCount = 0): array
{
    $revenue = parseFinanceEstimatedPrice($teklif['notlar'] ?? '');
    $distanceKm = parseFinanceEstimatedDistance($teklif['notlar'] ?? '');
    $travelDistanceKm = $distanceKm > 0 ? max($distanceKm * 2, $distanceKm + 20) : 20;

    $pricingConstants = [
        'diesel_price_per_liter' => 44,
        'fuel_consumption_per_100_km' => 16,
        'driver_daily_cost' => 1850,
        'helper_daily_cost' => 1350,
        'default_helper_count' => 2,
        'vehicle_wear_per_km' => 3.2,
        'highway_rate_per_km' => 1.1,
        'minimum_operational_reserve' => 500,
        'packaging_rate_by_home_type' => [
            '1+1 daire' => 600,
            '2+1 daire' => 850,
            '3+1 daire' => 1150,
            '4+1 ve uzeri' => 1500,
            'ofis / buro' => 1400,
            'parca esya' => 350
        ],
        'extra_service_costs' => [
            'asansor' => 1800,
            'koli' => 1200,
            'temizlik' => 1500,
            'mermer' => 1200,
            'piyano' => 2500,
            'casa' => 2200
        ]
    ];

    $helperCount = $transportCount > 0 ? $transportCount : $pricingConstants['default_helper_count'];
    $homeType = normalizeFinanceKey((string) ($teklif['esya_tipi'] ?? ''));
    $packagingCost = $pricingConstants['packaging_rate_by_home_type'][$homeType] ?? 700;

    $serviceItems = [];
    foreach (explode(',', (string) ($teklif['ek_hizmetler'] ?? '')) as $item) {
        $item = trim($item);
        if ($item !== '' && normalizeFinanceKey($item) !== 'ek hizmet yok') {
            $serviceItems[] = $item;
        }
    }
    $serviceItems = array_merge($serviceItems, extractSpecialItemsFromNotes($teklif['notlar'] ?? ''));

    $extraServiceCost = 0.0;
    foreach ($serviceItems as $serviceItem) {
        $extraServiceCost += $pricingConstants['extra_service_costs'][normalizeFinanceKey($serviceItem)] ?? 0;
    }

    $fuelLiters = ($travelDistanceKm / 100) * $pricingConstants['fuel_consumption_per_100_km'];
    $fuelCost = $fuelLiters * $pricingConstants['diesel_price_per_liter'];
    $vehicleCost = $travelDistanceKm * $pricingConstants['vehicle_wear_per_km'];
    $roadCost = min($distanceKm * $pricingConstants['highway_rate_per_km'], 2200);
    $tripHours = max($distanceKm / 55, 2.5);
    $laborMultiplier = $tripHours > 8 ? 1.35 : 1;
    $personnelCost = (
        $pricingConstants['driver_daily_cost'] +
        ($pricingConstants['helper_daily_cost'] * $helperCount)
    ) * $laborMultiplier;
    $operationalReserve = max(
        ($fuelCost + $vehicleCost + $roadCost + $personnelCost + $packagingCost + $extraServiceCost) * 0.08,
        $pricingConstants['minimum_operational_reserve']
    );

    $expenseTotal = $fuelCost + $personnelCost + $vehicleCost + $roadCost + $packagingCost + $extraServiceCost + $operationalReserve;
    $completedAt = $teklif['ise_bitti_at'] ?? null;
    $recordDate = is_string($completedAt) && trim($completedAt) !== '' ? $completedAt : date('Y-m-d H:i:s');

    return [
        'gelir_tutari' => round($revenue, 2),
        'gider_tutari' => round($expenseTotal, 2),
        'net_tutar' => round($revenue - $expenseTotal, 2),
        'yakit_gideri' => round($fuelCost, 2),
        'personel_gideri' => round($personnelCost, 2),
        'arac_gideri' => round($vehicleCost, 2),
        'yol_gideri' => round($roadCost, 2),
        'paketleme_gideri' => round($packagingCost, 2),
        'ek_hizmet_gideri' => round($extraServiceCost, 2),
        'operasyon_gideri' => round($operationalReserve, 2),
        'yakit_litre' => round($fuelLiters, 2),
        'mesafe_km' => round($distanceKm, 2),
        'kayit_tarihi' => $recordDate
    ];
}

function upsertFinanceRecordForOffer(mysqli $conn, int $teklifId): void
{
    if ($teklifId <= 0) {
        return;
    }

    ensureFinanceTables($conn);

    $stmt = $conn->prepare("
        SELECT
            t.*,
            sg.ise_bitti_at,
            (
                SELECT COUNT(*)
                FROM tasima_personel_gorevleri tg
                WHERE tg.teklif_id = t.id
            ) AS transport_count
        FROM teklifler t
        LEFT JOIN sofor_gorevleri sg ON sg.teklif_id = t.id
        WHERE t.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $teklifId);
    $stmt->execute();
    $teklif = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$teklif) {
        return;
    }

    $record = buildFinanceRecord($teklif, (int) ($teklif['transport_count'] ?? 0));
    $insert = $conn->prepare("
        INSERT INTO mali_kayitlar (
            teklif_id, gelir_tutari, gider_tutari, net_tutar,
            yakit_gideri, personel_gideri, arac_gideri, yol_gideri,
            paketleme_gideri, ek_hizmet_gideri, operasyon_gideri,
            yakit_litre, mesafe_km, kayit_tarihi
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            gelir_tutari = VALUES(gelir_tutari),
            gider_tutari = VALUES(gider_tutari),
            net_tutar = VALUES(net_tutar),
            yakit_gideri = VALUES(yakit_gideri),
            personel_gideri = VALUES(personel_gideri),
            arac_gideri = VALUES(arac_gideri),
            yol_gideri = VALUES(yol_gideri),
            paketleme_gideri = VALUES(paketleme_gideri),
            ek_hizmet_gideri = VALUES(ek_hizmet_gideri),
            operasyon_gideri = VALUES(operasyon_gideri),
            yakit_litre = VALUES(yakit_litre),
            mesafe_km = VALUES(mesafe_km),
            kayit_tarihi = VALUES(kayit_tarihi)
    ");
    $insert->bind_param(
        "idddddddddddds",
        $teklifId,
        $record['gelir_tutari'],
        $record['gider_tutari'],
        $record['net_tutar'],
        $record['yakit_gideri'],
        $record['personel_gideri'],
        $record['arac_gideri'],
        $record['yol_gideri'],
        $record['paketleme_gideri'],
        $record['ek_hizmet_gideri'],
        $record['operasyon_gideri'],
        $record['yakit_litre'],
        $record['mesafe_km'],
        $record['kayit_tarihi']
    );
    $insert->execute();
    $insert->close();
}

function syncCompletedFinanceRecords(mysqli $conn): void
{
    ensureFinanceTables($conn);

    $result = $conn->query("
        SELECT id
        FROM teklifler
        WHERE durum = 'Tamamlandi'
        ORDER BY id ASC
    ");

    while ($row = $result->fetch_assoc()) {
        upsertFinanceRecordForOffer($conn, (int) ($row['id'] ?? 0));
    }
}


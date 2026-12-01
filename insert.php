<?php
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: text/plain; charset=utf-8');

mysqli_report(MYSQLI_REPORT_OFF);

// KONEKSI DATABASE
$conn = new mysqli('localhost', 'root', '', 'iot_banjir');

if ($conn->connect_error) {
    http_response_code(500);
    exit('Koneksi database gagal');
}

$conn->set_charset('utf8mb4');

// VALIDASI DATA SENSOR
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_POST['distance_cm'], $_POST['water_level'], $_POST['rain_intensity'])
) {
    http_response_code(400);
    exit('Data sensor tidak lengkap');
}

// MEMBACA SENSOR
$distance = round(max(0, min(30, (float)$_POST['distance_cm'])), 2);
$height = round(max(0, 12 - $distance), 2);
$waterLevel = (int)$_POST['water_level'];
$rainIntensity = (int)$_POST['rain_intensity'];
$now = date('Y-m-d H:i:s');

$isRaining = $rainIntensity < 2500;

// MENENTUKAN STATUS AIR
$status = $height <= 2 ? 'AMAN' : ($height <= 5 ? 'WASPADA' : 'BAHAYA');

// MEMBACA DATA SEBELUMNYA
$previous = null;

$q = $conn->query(
    "SELECT distance_cm, created_at
     FROM sensor_data
     ORDER BY id DESC LIMIT 1"
);

if ($q && $q->num_rows > 0) {
    $previous = $q->fetch_assoc();
}

$previousStatus = null;
$speed = 0;

if ($previous) {
    $previousHeight = max(0, 12 - (float)$previous['distance_cm']);

    $previousStatus = $previousHeight <= 2
        ? 'AMAN'
        : ($previousHeight <= 5 ? 'WASPADA' : 'BAHAYA');

    $elapsed = strtotime($now) - strtotime($previous['created_at']);

    if ($elapsed > 0) {
        $speed = round(
            ($height - $previousHeight) / ($elapsed / 60),
            2
        );
    }
}

// MENYIMPAN DATA SENSOR
$stmt = $conn->prepare(
    "INSERT INTO sensor_data
    (distance_cm, water_level, rain_intensity)
    VALUES (?, ?, ?)"
);

if (!$stmt) {
    http_response_code(500);
    exit('Gagal menyiapkan penyimpanan data');
}

$stmt->bind_param('dii', $distance, $waterLevel, $rainIntensity);

if (!$stmt->execute()) {
    http_response_code(500);
    exit('Gagal menyimpan data sensor');
}

$stmt->close();

// PENCATATAN RIWAYAT HUJAN
$openRain = null;

$q = $conn->query(
    "SELECT id FROM rain_events
     WHERE ended_at IS NULL
     ORDER BY id DESC LIMIT 1"
);

if ($q && $q->num_rows > 0) {
    $openRain = $q->fetch_assoc();
}

// Hujan mulai
if ($isRaining && !$openRain) {
    $stmt = $conn->prepare(
        "INSERT INTO rain_events (started_at) VALUES (?)"
    );

    if ($stmt) {
        $stmt->bind_param('s', $now);
        $stmt->execute();
        $stmt->close();
    }
}

// Hujan berhenti
if (!$isRaining && $openRain) {
    $stmt = $conn->prepare(
        "UPDATE rain_events
         SET ended_at = ?,
         duration_seconds = TIMESTAMPDIFF(SECOND, started_at, ?)
         WHERE id = ? AND ended_at IS NULL"
    );

    if ($stmt) {
        $stmt->bind_param('ssi', $now, $now, $openRain['id']);
        $stmt->execute();
        $stmt->close();
    }
}

// MENDETEKSI PERUBAHAN STATUS
$statusChanged = $previousStatus === null
    ? $status !== 'AMAN'
    : $status !== $previousStatus;

// LOG PEMANTAUAN STATUS DAN PEMICU TELEGRAM

$debug = date('Y-m-d H:i:s')
    . " | Tinggi: " . $height . " cm"
    . " | Status: " . $status
    . " | Status sebelumnya: " . ($previousStatus ?? 'NULL')
    . " | Berubah: " . ($statusChanged ? 'YA' : 'TIDAK')
    . PHP_EOL;

file_put_contents(
    __DIR__ . '/telegram_debug.log',
    $debug,
    FILE_APPEND
);

// MENYIMPAN RIWAYAT STATUS
if ($statusChanged) {
    $description = [
        'AMAN' => 'Ketinggian air kembali normal.',
        'WASPADA' => 'Ketinggian air berada pada kondisi waspada.',
        'BAHAYA' => 'Ketinggian air melebihi 5 cm. Kondisi bahaya.'
    ];

    $eventType = $status;
    $desc = $description[$status];

    $stmt = $conn->prepare(
        "INSERT INTO event_history
        (event_type, description, duration_minutes, rise_speed_cm_per_min)
        VALUES (?, ?, 0, ?)"
    );

    if ($stmt) {
        $stmt->bind_param('ssd', $eventType, $desc, $speed);
        $stmt->execute();
        $stmt->close();
    }
}

// NOTIFIKASI TELEGRAM
// Hanya dikirim saat pertama kali memasuki kondisi BAHAYA.
$shouldAlert = (
    $status === 'BAHAYA' &&
    $previousStatus !== 'BAHAYA'
);

if ($shouldAlert) {
    $payload = json_encode([
        'event_type' => 'BAHAYA',
        'water_height_cm' => $height,
        'distance_cm' => $distance,
        'water_level' => $waterLevel,
        'rain_intensity' => $rainIntensity,
        'rain_status' => $isRaining ? 'HUJAN' : 'TIDAK HUJAN',
        'rise_speed_cm_per_min' => $speed,
        'created_at' => $now,
        'description' => 'PERINGATAN BANJIR! Ketinggian air telah melebihi 5 cm.'
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init('http://127.0.0.1:5678/webhook/flood-alert');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    // LOG HASIL PENGIRIMAN

    $sendLog = date('Y-m-d H:i:s')
        . " | ALERT: BAHAYA"
        . " | HTTP: " . $httpCode
        . " | RESPONSE: " . ($response ?: '-')
        . " | ERROR: " . ($error ?: '-')
        . PHP_EOL;

    file_put_contents(
        __DIR__ . '/telegram_debug.log',
        $sendLog,
        FILE_APPEND
    );
}

$conn->close();

echo 'Sukses';
?>

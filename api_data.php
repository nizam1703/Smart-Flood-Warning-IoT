<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

$conn = new mysqli("localhost", "root", "", "iot_banjir");

$res_latest = $conn->query("SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
$latest = $res_latest->fetch_assoc();

$status_text = "AMAN";
$status_color = "#16a34a";
if ($latest) {
    $latest['distance_cm'] = round((float)$latest['distance_cm'], 2);
    $height = max(0, round(10.5 - (float)$latest['distance_cm'], 2));
    $latest['height_cm'] = $height;
    $latest['water_height_cm'] = $height;

    if ($height <= 3.0) {
        $status_text = "AMAN";
        $status_color = "#16a34a";
    } elseif ($height <= 5.0) {
        $status_text = "WASPADA";
        $status_color = "#f59e0b";
    } else {
        $status_text = "BAHAYA";
        $status_color = "#dc2626";
    }
    $latest['status_text'] = $status_text;
    $latest['status_color'] = $status_color;

    // --- Kategori Water Level ---
    $wl = intval($latest['water_level']);
    if ($wl < 1000) {
        $latest['water_cat'] = "Rendah";
    } else if ($wl <= 2500) {
        $latest['water_cat'] = "Sedang";
    } else {
        $latest['water_cat'] = "Tinggi";
    }

    // Kategori hujan mengikuti ambang yang sama dengan insert.php.
    $ri = intval($latest['rain_intensity']);
    $latest['rain_cat'] = ($ri < 2500) ? (($ri <= 1500) ? 'Hujan deras' : 'Gerimis') : 'Tidak hujan';
    $rainQ = $conn->query("SELECT started_at, ended_at, duration_seconds FROM rain_events ORDER BY id DESC LIMIT 1");
    $latest['rain_duration_text'] = 'Belum ada riwayat hujan';
    $latest['last_rain_started_at'] = null;
    if ($rainQ && ($rainRow = $rainQ->fetch_assoc())) {
        $latest['last_rain_started_at'] = $rainRow['started_at'];
        $seconds = $rainRow['ended_at'] ? (int)$rainRow['duration_seconds'] : max(0, time() - strtotime($rainRow['started_at']));
        $latest['rain_duration_text'] = empty($rainRow['ended_at']) ? 'Sedang hujan selama ' . $seconds . ' detik' : 'Hujan terakhir berlangsung ' . $seconds . ' detik';
    }
}

$res_chart = $conn->query("SELECT * FROM sensor_data WHERE created_at >= NOW() - INTERVAL 1 HOUR ORDER BY id ASC");
$chart = ['labels' => [], 'distance' => []]; 

while($row = $res_chart->fetch_assoc()) {
    $chart['labels'][] = date('H:i:s', strtotime($row['created_at']));
    $chart['distance'][] = round(floatval($row['distance_cm']), 2); 
}

$res_history = $conn->query("SELECT * FROM event_history ORDER BY id DESC LIMIT 5");
$history = [];
while($row = $res_history->fetch_assoc()) {
    $row['time_formatted'] = date('d/m H:i', strtotime($row['created_at']));
    $history[] = $row;
}

echo json_encode([
    'latest' => $latest,
    'monitoring' => $latest ? [
        'status' => $status_text,
        'distance_cm' => (float)$latest['distance_cm'],
        'height_cm' => (float)$latest['height_cm'],
        'water_level' => (int)$latest['water_level'],
        'rain_intensity' => (int)$latest['rain_intensity'],
        'created_at' => $latest['created_at'] ?? null
    ] : null,
    'chart' => $chart,
    'history' => $history
]);

$conn->close();
?>
<?php
// Read-only data endpoint for the n8n AI Agent HTTP Request Tool.
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli('localhost', 'root', '', 'iot_banjir');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['ok'=>false, 'error'=>'Database tidak dapat diakses.']);
    exit;
}
$conn->set_charset('utf8mb4');

$latest = null;
$q = $conn->query("SELECT id, distance_cm, water_level, rain_intensity, created_at FROM sensor_data ORDER BY id DESC LIMIT 1");
if ($q && ($r=$q->fetch_assoc())) {
    $distance = (float)$r['distance_cm'];
    $height = max(0, 10.5 - $distance);
    $status = $height <= 3.0 ? 'AMAN' : ($height <= 5.0 ? 'WASPADA' : 'BAHAYA');
    $rainValue = (int)$r['rain_intensity'];
    $rainStatus = $rainValue < 2500 ? 'HUJAN' : 'TIDAK HUJAN';
    $latest = [
        'id'=>(int)$r['id'], 'distance_cm'=>round($distance,2),
        'water_height_cm'=>round($height,2), 'water_level'=>(int)$r['water_level'],
        'rain_intensity'=>$rainValue, 'status'=>$status, 'rain_status'=>$rainStatus,
        'created_at'=>$r['created_at']
    ];
}

$rainActive = null; $lastRain = null; $rainEvents = [];
// Table rain_events is created by the included SQL migration.
$activeQ = $conn->query("SELECT id, started_at FROM rain_events WHERE ended_at IS NULL ORDER BY id DESC LIMIT 1");
if ($activeQ && ($r=$activeQ->fetch_assoc())) {
    $seconds = max(0, time() - strtotime($r['started_at']));
    $rainActive = ['is_raining'=>true, 'started_at'=>$r['started_at'], 'duration_seconds'=>$seconds, 'duration_minutes'=>round($seconds/60,2)];
}
$lastQ = $conn->query("SELECT id, started_at, ended_at, duration_seconds FROM rain_events ORDER BY id DESC LIMIT 1");
if ($lastQ && ($r=$lastQ->fetch_assoc())) {
    $seconds = $r['ended_at'] ? (int)$r['duration_seconds'] : max(0, time()-strtotime($r['started_at']));
    $lastRain = ['started_at'=>$r['started_at'], 'ended_at'=>$r['ended_at'], 'duration_seconds'=>$seconds, 'duration_minutes'=>round($seconds/60,2), 'currently_raining'=>empty($r['ended_at'])];
}
$eventsQ = $conn->query("SELECT id, started_at, ended_at, duration_seconds FROM rain_events ORDER BY id DESC LIMIT 10");
if ($eventsQ) while ($r=$eventsQ->fetch_assoc()) {
    $seconds = $r['ended_at'] ? (int)$r['duration_seconds'] : max(0, time()-strtotime($r['started_at']));
    $rainEvents[] = ['started_at'=>$r['started_at'], 'ended_at'=>$r['ended_at'], 'duration_seconds'=>$seconds, 'duration_minutes'=>round($seconds/60,2), 'currently_raining'=>empty($r['ended_at'])];
}
$history = [];
$hQ = $conn->query("SELECT event_type, description, created_at FROM event_history ORDER BY id DESC LIMIT 10");
if ($hQ) while ($r=$hQ->fetch_assoc()) $history[]=$r;

echo json_encode([
  'ok'=>true,
  'timezone'=>'Asia/Jakarta',
  'prototype_thresholds'=>['ultrasonic_to_base_cm'=>12,'safe_water_height_cm'=>'0-2','warning_water_height_cm'=>'>2-5','danger_water_height_cm'=>'>5'],
  'latest'=>$latest,
  'rain'=>['active'=>$rainActive, 'last_event'=>$lastRain, 'recent_events'=>$rainEvents],
  'recent_status_events'=>$history,
  'data_note'=>'Tinggi air dihitung 12 cm dikurangi jarak ultrasonic. Sensor hujan memakai ambang rain_intensity < 2500 sebagai indikasi hujan.'
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$conn->close();
?>
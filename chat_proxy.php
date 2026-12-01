<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Jakarta');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method tidak diizinkan']); exit; }
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
$message = trim((string)($input['message'] ?? ''));
$sessionId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['sessionId'] ?? 'dashboard'));
if ($message === '' || mb_strlen($message) > 2000) { http_response_code(400); echo json_encode(['error'=>'Pesan kosong atau terlalu panjang.']); exit; }
$payload = json_encode(['message'=>$message, 'sessionId'=>$sessionId], JSON_UNESCAPED_UNICODE);
$ch = curl_init('http://127.0.0.1:5678/webhook/flood-chat');
curl_setopt_array($ch, [
  CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$payload,
  CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
  CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>45
]);
$response = curl_exec($ch); $error = curl_error($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($response === false) { http_response_code(502); echo json_encode(['error'=>'Tidak dapat menghubungi n8n. Pastikan container berjalan dan port 5678 tersedia.', 'detail'=>$error]); exit; }
http_response_code($status ?: 502);
echo $response;
?>
#include <WiFi.h>
#include <HTTPClient.h>

// ================= WIFI =================
const char* ssid = "NAMA_WIFI";
const char* password = "PASSWORD_WIFI";

// URL PHP
const char* serverName = "http://ALAMAT_IP_SERVER/banjir/insert.php";

// ================= PIN SENSOR =================
#define TRIG_PIN 5
#define ECHO_PIN 18
#define WATER_PIN 35
#define RAIN_PIN 34

// ================= PIN OUTPUT =================
#define LED_HIJAU 25
#define LED_KUNING 26
#define LED_MERAH 27
#define BUZZER_PIN 23

// ================= KALIBRASI WADAH PROTOTYPE =================
// Sensor ultrasonic berjarak 12 cm dari dasar wadah.
// Tinggi air = 12 cm - jarak sensor ke permukaan air.
const float JARAK_SENSOR_KE_DASAR = 10.5;
const float BATAS_AIR_AMAN = 3.0;
const float BATAS_AIR_WASPADA = 5.0;

// ================= POLA BUZZER =================
// WASPADA: bunyi sangat pendek, jeda panjang
const unsigned long WASPADA_ON = 100;
const unsigned long WASPADA_OFF = 1900;

// BAHAYA: bunyi panjang, jeda sangat pendek
const unsigned long BAHAYA_ON = 700;
const unsigned long BAHAYA_OFF = 150;

// SENSOR ERROR
const unsigned long ERROR_ON = 150;
const unsigned long ERROR_OFF = 1200;

// ================= VARIABEL =================
String status = "AMAN";
String statusSebelumnya = "";

float jarak = 0;
float tinggiAir = 0;
int waterLevel = 0;
int rainIntensity = 0;

unsigned long waktuBuzzer = 0;
unsigned long waktuBacaSensor = 0;
unsigned long waktuKirim = 0;

bool buzzerMenyala = false;

// ================= BACA JARAK =================
float bacaJarak() {
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);

  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  long durasi = pulseIn(ECHO_PIN, HIGH, 30000);

  if (durasi == 0) {
    return -1;
  }

  float hasil = durasi * 0.0343 / 2;
  return hasil;
}

// ================= ATUR LED =================
void aturLED(String kondisi) {
  digitalWrite(LED_HIJAU, LOW);
  digitalWrite(LED_KUNING, LOW);
  digitalWrite(LED_MERAH, LOW);

  if (kondisi == "AMAN") {
    digitalWrite(LED_HIJAU, HIGH);
  }
  else if (kondisi == "WASPADA") {
    digitalWrite(LED_KUNING, HIGH);
  }
  else {
    digitalWrite(LED_MERAH, HIGH);
  }
}

// ================= ATUR BUZZER =================
void aturBuzzer(String kondisi) {
  unsigned long sekarang = millis();

  // Reset pola ketika status berubah
  if (kondisi != statusSebelumnya) {
    buzzerMenyala = false;
    waktuBuzzer = sekarang;
    noTone(BUZZER_PIN);
    statusSebelumnya = kondisi;
  }

  // Jika aman, buzzer mati
  if (kondisi == "AMAN") {
    noTone(BUZZER_PIN);
    buzzerMenyala = false;
    return;
  }

  unsigned long durasiON;
  unsigned long durasiOFF;
  int frekuensi;

  if (kondisi == "WASPADA") {
    durasiON = WASPADA_ON;
    durasiOFF = WASPADA_OFF;
    frekuensi = 1000;
  }
  else if (kondisi == "BAHAYA") {
    durasiON = BAHAYA_ON;
    durasiOFF = BAHAYA_OFF;
    frekuensi = 2000;
  }
  else {
    durasiON = ERROR_ON;
    durasiOFF = ERROR_OFF;
    frekuensi = 1500;
  }

  // Mengatur waktu buzzer menyala dan mati
  if (buzzerMenyala) {
    if (sekarang - waktuBuzzer >= durasiON) {
      noTone(BUZZER_PIN);
      buzzerMenyala = false;
      waktuBuzzer = sekarang;
    }
  }
  else {
    if (sekarang - waktuBuzzer >= durasiOFF) {
      tone(BUZZER_PIN, frekuensi);
      buzzerMenyala = true;
      waktuBuzzer = sekarang;
    }
  }
}

// ================= KIRIM DATA KE PHP =================
void kirimData() {
  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;

    http.begin(serverName);
    http.setConnectTimeout(500);
    http.setTimeout(500);

    http.addHeader(
      "Content-Type",
      "application/x-www-form-urlencoded"
    );

    String data = "distance_cm=" + String(jarak, 2)
                + "&water_level=" + String(waterLevel)
                + "&rain_intensity=" + String(rainIntensity)
                + "&status=" + status;

    int httpResponseCode = http.POST(data);

    Serial.print("HTTP Response: ");
    Serial.println(httpResponseCode);

    http.end();
  }
  else {
    Serial.println("WiFi tidak terhubung!");
  }
}

// ================= SETUP =================
void setup() {
  Serial.begin(115200);

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);

  pinMode(LED_HIJAU, OUTPUT);
  pinMode(LED_KUNING, OUTPUT);
  pinMode(LED_MERAH, OUTPUT);
  pinMode(BUZZER_PIN, OUTPUT);

  pinMode(WATER_PIN, INPUT);
  pinMode(RAIN_PIN, INPUT);

  analogReadResolution(12);

  // Menghubungkan ESP32 ke WiFi
  WiFi.begin(ssid, password);

  Serial.print("Menghubungkan WiFi");

  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }

  Serial.println();
  Serial.println("WiFi Terhubung!");

  Serial.print("IP Address: ");
  Serial.println(WiFi.localIP());
}

// ================= LOOP =================
void loop() {
  unsigned long sekarang = millis();

  // Membaca sensor setiap 100 ms
  if (sekarang - waktuBacaSensor >= 100) {
    waktuBacaSensor = sekarang;

    jarak = bacaJarak();
    waterLevel = analogRead(WATER_PIN);
    rainIntensity = analogRead(RAIN_PIN);

    // Mengubah jarak sensor menjadi tinggi air dari dasar wadah.
    // Pembacaan di luar rentang kalibrasi dianggap tidak valid.
    if (jarak < 0 || jarak > JARAK_SENSOR_KE_DASAR + 2.0) {
      tinggiAir = -1;
      status = "SENSOR ERROR";
    }
    else {
      tinggiAir = JARAK_SENSOR_KE_DASAR - jarak;
      if (tinggiAir < 0) tinggiAir = 0;

      if (tinggiAir <= BATAS_AIR_AMAN) {
        status = "AMAN";
      }
      else if (tinggiAir <= BATAS_AIR_WASPADA) {
        status = "WASPADA";
      }
      else {
        status = "BAHAYA";
      }
    }

    aturLED(status);
  }

  // Buzzer diperbarui terus-menerus
  aturBuzzer(status);

  // Menampilkan dan mengirim data setiap 2 detik
  if (sekarang - waktuKirim >= 2000) {
    waktuKirim = sekarang;

    Serial.println();
    Serial.println("===== MONITORING BANJIR =====");

    Serial.print("Jarak Air: ");

    if (jarak < 0) {
      Serial.println("Tidak terbaca");
    }
    else {
      Serial.print(jarak);
      Serial.println(" cm");
    }

    Serial.print("Tinggi Air: ");
    if (tinggiAir < 0) Serial.println("Tidak terbaca");
    else {
      Serial.print(tinggiAir, 2);
      Serial.println(" cm");
    }

    Serial.print("Water Level Sensor: ");
    Serial.println(waterLevel);

    Serial.print("Rain Intensity: ");
    Serial.println(rainIntensity);

    Serial.print("Status: ");
    Serial.println(status);

    Serial.println("============================");

    kirimData();
  }

  // Tidak menggunakan delay 2000 ms
  delay(1000);
}

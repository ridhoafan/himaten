/****************************************************************
 *  Sistem Absensi - Versi 6.1 (Siap Deploy)
 *  
 *  Fitur Final:
 *  - Konfigurasi WiFiManager dengan timeout 120 detik.
 *  - Sinkronisasi Waktu NTP Otomatis.
 *  - Pengaturan Dinamis dari Server.
 *  - Umpan Balik Hanya Menggunakan Buzzer.
 *  
 ****************************************************************/

// --- PUSTAKA (LIBRARIES) ---
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <WiFiManager.h>
#include <HTTPClient.h>
#include <Arduino_JSON.h>
#include <Wire.h>
#include <SPI.h>
#include "RTClib.h"
#include <LiquidCrystal_I2C.h>
#include <MFRC522.h>
#include <Adafruit_Fingerprint.h>

// --- VARIABEL KONFIGURASI (AKAN DIISI OLEH WIFIMANAGER) ---
String serverApiUrl_HTTP;

#define RFID_SS_PIN    5
#define RFID_RST_PIN   4
#define FINGERPRINT_RX_PIN 16
#define FINGERPRINT_TX_PIN 17
#define BUZZER_PIN    27

// --- OBJEK ---
RTC_DS3231 rtc;
LiquidCrystal_I2C lcd(0x27, 16, 2);
MFRC522 mfrc522(RFID_SS_PIN, RFID_RST_PIN);
HardwareSerial fingerSerial(2);
Adafruit_Fingerprint finger = Adafruit_Fingerprint(&fingerSerial);

// --- VARIABEL GLOBAL ---
unsigned long previousCommandCheckMillis = 0;
const long commandCheckInterval = 3000;
unsigned long previousDisplayMillis = 0;
const long displayInterval = 1000;
unsigned long previousWifiCheckMillis = 0;
const long wifiCheckInterval = 10000;
bool isInRegistrationMode = false;
String deviceName = "Absensi";

// --- PROTOTIPE FUNGSI ---
void displayIdleScreen();
void enrollFail(int userId = 0);
void triggerSuccess();
void triggerFail();
void getSystemSettings();

// --- FUNGSI SETUP ---
void setup() {
  Serial.begin(115200);
  Serial.println("\n--- Sistem Absensi V6.1 (Siap Deploy) ---");
  lcd.init();
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0, 0); lcd.print("Sistem Dimulai");
  
  pinMode(BUZZER_PIN, OUTPUT);
  lcd.setCursor(0, 1); lcd.print("Inisialisasi HW...");
  rtc.begin(); SPI.begin(); mfrc522.PCD_Init();
  fingerSerial.begin(57600, SERIAL_8N1, FINGERPRINT_RX_PIN, FINGERPRINT_TX_PIN);
  if (!finger.verifyPassword()) {
      lcd.clear(); lcd.setCursor(0, 0); lcd.print("SENSOR JARI"); lcd.setCursor(0, 1); lcd.print("ERROR!"); while(1);
  }
  delay(1000);

  // --- LOGIKA WIFIMANAGER BARU ---
  WiFiManager wm;
  
  lcd.clear();
  lcd.setCursor(0,0); lcd.print("Hubungkan ke:");
  lcd.setCursor(0,1); lcd.print("HIMATEN-SETUP");

  WiFiManagerParameter custom_server_url("server", "URL API Server", "http://192.168.1.4/attendance/device_api.php", 100);
  wm.addParameter(&custom_server_url);

  // Atur batas waktu portal konfigurasi menjadi 2 menit (120 detik)
  wm.setConfigPortalTimeout(120);

  if (!wm.autoConnect("HIMATEN-SETUP")) {
    Serial.println("Gagal terhubung dan waktu habis. Restart...");
    lcd.clear();
    lcd.print("Gagal Konfigurasi");
    delay(3000);
    ESP.restart();
  } 
  
  Serial.println("Berhasil terhubung ke WiFi!");
  serverApiUrl_HTTP = custom_server_url.getValue();
  Serial.print("URL Server diatur ke: ");
  Serial.println(serverApiUrl_HTTP);
  
  lcd.clear(); lcd.setCursor(0, 0); lcd.print("WiFi Tersambung"); lcd.setCursor(0, 1); lcd.print(WiFi.localIP().toString());
  delay(1000);
  
  // --- LANJUTKAN DENGAN SISA SETUP ---
  lcd.clear(); lcd.setCursor(0, 0); lcd.print("Sinkronisasi Waktu...");
  configTzTime("WIB-7", "pool.ntp.org", "id.pool.ntp.org");
  struct tm timeinfo;
  if (getLocalTime(&timeinfo, 10000)) {
    rtc.adjust(DateTime(timeinfo.tm_year + 1900, timeinfo.tm_mon + 1, timeinfo.tm_mday, timeinfo.tm_hour, timeinfo.tm_min, timeinfo.tm_sec));
    Serial.println("RTC berhasil disinkronkan.");
  } else {
    Serial.println("Gagal sinkronisasi waktu NTP.");
  }
  delay(1000);

  lcd.clear(); lcd.setCursor(0, 0); lcd.print("Mengambil Data"); lcd.setCursor(0, 1); lcd.print("Pengaturan...");
  getSystemSettings();
  delay(1000);

  Serial.println("\n--- Sistem Siap ---");
}

// --- LOOP UTAMA ---
void loop() {
  unsigned long currentMillis = millis();
  if (!isInRegistrationMode) {
    if (currentMillis - previousCommandCheckMillis >= commandCheckInterval) {
      previousCommandCheckMillis = currentMillis;
      if (WiFi.status() == WL_CONNECTED) { checkForCommand(); }
    }
    if (currentMillis - previousWifiCheckMillis >= wifiCheckInterval) {
      previousWifiCheckMillis = currentMillis;
      if (WiFi.status() != WL_CONNECTED) {
        Serial.println("Koneksi WiFi terputus. Mencoba menyambung kembali...");
        WiFi.reconnect();
      }
    }
    if (currentMillis - previousDisplayMillis >= displayInterval) {
      previousDisplayMillis = currentMillis;
      displayIdleScreen();
    }
    handleRfidScan();
    handleFingerprintScan();
  }
}

// ===============================================================
// --- SEMUA FUNGSI LAINNYA ---
// (Tidak ada perubahan dari versi sebelumnya)
// ===============================================================

String getHttpsUrl(String baseUrl) {
    String httpsUrl = baseUrl;
    httpsUrl.replace("http://", "https://");
    return httpsUrl;
}

void getSystemSettings() {
    HTTPClient http;
    String serverPath = getHttpsUrl(serverApiUrl_HTTP) + "?action=get_settings";
    WiFiClientSecure client;
    client.setInsecure();
    if(http.begin(client, serverPath)) {
        int httpResponseCode = http.GET();
        if (httpResponseCode > 0) {
            String payload = http.getString();
            JSONVar settings = JSON.parse(payload);
            if (JSON.typeof(settings) != "undefined" && settings.hasOwnProperty("device_name")) {
                deviceName = (const char*) settings["device_name"];
            }
        }
        http.end();
    }
}

void displayIdleScreen() {
    lcd.clear(); 
    lcd.setCursor(0, 0); lcd.print(deviceName);
    if (WiFi.status() == WL_CONNECTED) { lcd.setCursor(13, 0); lcd.print("[OK]"); }
    else { lcd.setCursor(13, 0); lcd.print("[X] "); }
    DateTime now = rtc.now();
    char timeString[9];
    sprintf(timeString, "%02d:%02d:%02d", now.hour(), now.minute(), now.second());
    lcd.setCursor(4, 1); lcd.print(String(timeString));
}

void checkForCommand() {
  HTTPClient http;
  String serverPath = getHttpsUrl(serverApiUrl_HTTP) + "?action=get_command";
  WiFiClientSecure client;
  client.setInsecure();
  if (http.begin(client, serverPath)) {
    int httpResponseCode = http.GET();
    if (httpResponseCode > 0) {
      String payload = http.getString();
      JSONVar myObject = JSON.parse(payload);
      if (JSON.typeof(myObject) != "undefined") {
        String command = "none";
        int userId = 0;
        if (myObject.hasOwnProperty("command")) { command = (const char*) myObject["command"]; }
        if (myObject.hasOwnProperty("user_id")) { userId = String((const char*)myObject["user_id"]).toInt(); }
        if (command == "scan_rfid") { enterRfidScanMode(userId); }
        else if (command == "enroll_fingerprint") { enterFingerprintEnrollMode(userId); }
      }
    }
    http.end();
  }
}

void enterRfidScanMode(int userId) {
  isInRegistrationMode = true;
  lcd.clear(); 
  lcd.setCursor(0, 0); lcd.print("Pindai RFID Baru"); 
  lcd.setCursor(0, 1); lcd.print("u/ ID " + String(userId));
  long startTime = millis();
  while (millis() - startTime < 30000) {
    if (mfrc522.PICC_IsNewCardPresent() && mfrc522.PICC_ReadCardSerial()) {
      String uid = getRfidUid();
      reportRfidResult(userId, uid);
      triggerSuccess(); 
      lcd.clear(); 
      lcd.setCursor(0, 0); lcd.print("RFID Didaftarkan!"); 
      delay(2000);
      isInRegistrationMode = false; displayIdleScreen(); return;
    }
    delay(50);
  }
  triggerFail(); lcd.clear(); lcd.setCursor(0, 0); lcd.print("Waktu Habis"); delay(2000);
  reportError(userId, "RFID Scan Timed Out"); isInRegistrationMode = false; displayIdleScreen();
}

void enterFingerprintEnrollMode(int userId) {
    isInRegistrationMode = true;
    lcd.clear(); lcd.setCursor(0, 0); lcd.print("Daftarkan Jari"); lcd.setCursor(0, 1); lcd.print("u/ ID " + String(userId)); delay(2000);
    int fingerId = getFreeFingerprintId();
    if (fingerId == 0) {
        lcd.clear(); lcd.setCursor(0, 0); lcd.print("Memori Penuh!"); delay(2000);
        reportError(userId, "Sensor Full"); isInRegistrationMode = false; displayIdleScreen(); return;
    }
    lcd.clear(); lcd.setCursor(0, 0); lcd.print("Letakkan jari...");
    while (finger.getImage() != FINGERPRINT_OK);
    if (finger.image2Tz(1) != FINGERPRINT_OK) { enrollFail(userId); isInRegistrationMode = false; displayIdleScreen(); return; }
    triggerSuccess();
    lcd.clear(); lcd.setCursor(0, 0); lcd.print("Angkat jari..."); delay(2000);
    while (finger.getImage() != FINGERPRINT_NOFINGER);
    lcd.clear(); lcd.setCursor(0, 0); lcd.print("Letakkan lagi...");
    while (finger.getImage() != FINGERPRINT_OK);
    if (finger.image2Tz(2) != FINGERPRINT_OK) { enrollFail(userId); isInRegistrationMode = false; displayIdleScreen(); return; }
    triggerSuccess();
    if (finger.createModel() == FINGERPRINT_OK && finger.storeModel(fingerId) == FINGERPRINT_OK) {
        reportFingerprintResult(userId, fingerId);
        lcd.clear(); lcd.setCursor(0, 0); lcd.print("Daftar Berhasil!"); lcd.setCursor(0, 1); lcd.print("ID Jari: " + String(fingerId)); delay(2000);
    } else {
        enrollFail(userId);
    }
    isInRegistrationMode = false;
    displayIdleScreen();
}

void postDataToServer(String postData) {
    HTTPClient http;
    String serverPath = getHttpsUrl(serverApiUrl_HTTP);
    WiFiClientSecure client;
    client.setInsecure();
    if(http.begin(client, serverPath)){
        http.addHeader("Content-Type", "application/x-www-form-urlencoded");
        http.POST(postData);
        http.end();
    }
}

void reportRfidResult(int userId, String rfidUid) { postDataToServer("action=report_result&user_id=" + String(userId) + "&rfid_uid=" + rfidUid); }
void reportFingerprintResult(int userId, int fingerId) { postDataToServer("action=report_result&user_id=" + String(userId) + "&fingerprint_id=" + String(fingerId)); }
void reportError(int userId, String errorMsg) { postDataToServer("action=report_result&user_id=" + String(userId) + "&error=1"); }

String getRfidUid() {
    String scannedUid = "";
    for (byte i = 0; i < mfrc522.uid.size; i++) {
        scannedUid.concat(String(mfrc522.uid.uidByte[i] < 0x10 ? " 0" : " "));
        scannedUid.concat(String(mfrc522.uid.uidByte[i], HEX));
    }
    scannedUid.toUpperCase(); scannedUid.trim(); return scannedUid;
}

void handleRfidScan() {
    if (!mfrc522.PICC_IsNewCardPresent() || !mfrc522.PICC_ReadCardSerial()) return;
    String scannedUid = getRfidUid();
    processAttendance("RFID", scannedUid);
    mfrc522.PICC_HaltA(); mfrc522.PCD_StopCrypto1();
}

void handleFingerprintScan() {
    int fingerId = getFingerprintID();
    if (fingerId == -1) return;
    processAttendance("Finger", String(fingerId));
}

int getFingerprintID() {
    if (finger.getImage() != FINGERPRINT_OK) return -1;
    if (finger.image2Tz() != FINGERPRINT_OK) return -1;
    if (finger.fingerSearch() != FINGERPRINT_OK) return -1;
    return finger.fingerID;
}

int getFreeFingerprintId() {
    for (int id = 1; id <= 127; id++) {
        if (finger.loadModel(id) != FINGERPRINT_OK) { return id; }
    }
    return 0;
}

void processAttendance(String type, String id) {
    if (WiFi.status() != WL_CONNECTED) {
        lcd.clear(); lcd.setCursor(0,0); lcd.print("WiFi Error!"); triggerFail(); delay(2000); return;
    }
    HTTPClient http;
    String serverPath = getHttpsUrl(serverApiUrl_HTTP);
    serverPath.replace("device_api.php", "log_attendance.php");
    WiFiClientSecure client;
    client.setInsecure();
    if(http.begin(client, serverPath)){
        http.addHeader("Content-Type", "application/x-www-form-urlencoded");
        String postData;
        if (type == "Finger") { postData = "fingerprint_id=" + id; }
        else { postData = "rfid_uid=" + id; }
        int httpResponseCode = http.POST(postData);
        if (httpResponseCode > 0) {
            String response = http.getString();
            Serial.println("Respons Server: " + response);
            int commaIndex = response.indexOf(',');
            if (commaIndex != -1) {
                String status = response.substring(0, commaIndex);
                String message = response.substring(commaIndex + 1);
                if (status == "MASUK" || status == "KELUAR") {
                    triggerSuccess();
                    lcd.clear();
                    if (status == "MASUK") { lcd.setCursor(0, 0); lcd.print("Absen Masuk"); }
                    else { lcd.setCursor(0, 0); lcd.print("Absen Keluar"); }
                    lcd.setCursor(0, 1); lcd.print(message);
                } else if (status == "ERROR") {
                    triggerFail();
                    lcd.clear(); lcd.setCursor(0, 0); lcd.print("Akses Ditolak");
                    lcd.setCursor(0, 1); lcd.print(message);
                }
            } else {
                triggerFail(); lcd.clear(); lcd.setCursor(0, 0); lcd.print("Server-Res Error");
            }
        } else {
            triggerFail();
            lcd.clear(); lcd.setCursor(0, 0); lcd.print("Server Conn Err");
            Serial.printf("HTTP Error: %s\n", http.errorToString(httpResponseCode).c_str());
        }
        http.end();
    }
    delay(3000);
}

void enrollFail(int userId) {
    triggerFail(); 
    lcd.clear(); 
    lcd.setCursor(0, 0); lcd.print("Pendaftaran Gagal"); 
    delay(2000);
    if (userId != 0) reportError(userId, "Enroll Failed");
}

void triggerSuccess() {
    tone(BUZZER_PIN, 1200, 500);
    delay(500);
}

void triggerFail() {
    tone(BUZZER_PIN, 300, 150);
    delay(250);
    tone(BUZZER_PIN, 300, 150);
    delay(150);
}
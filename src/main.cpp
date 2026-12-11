#include <Arduino.h>
#include <SPI.h>
#include <MFRC522.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include "secrets.h"

// --- Verified MFRC522 Pins ---
constexpr uint8_t SS_PIN  = 5;
constexpr uint8_t RST_PIN = 22;

// --- Hardware Pins ---
constexpr uint8_t IR_PIN        = 27;
constexpr uint8_t BUZZER_PIN    = 26;
constexpr uint8_t LED_GREEN_PIN = 25;
constexpr uint8_t LED_RED_PIN   = 33;

constexpr bool IR_ACTIVE_LOW = true;

// --- Timing Constants ---
constexpr unsigned long IR_DEBOUNCE_MS      = 350;
constexpr unsigned long RFID_POLL_MS        = 50;
constexpr unsigned long RFID_COOLDOWN_MS    = 1200;
constexpr unsigned long RFID_HEALTHCHECK_MS = 5000;
constexpr unsigned long WIFI_RETRY_MS       = 15000;
constexpr int           HTTP_TIMEOUT_MS     = 3500;

enum SlotState {
  STATE_VACANT,
  STATE_AWAITING_PARK_RFID,
  STATE_OCCUPIED_ARMED,
  STATE_DISARMED_EXIT,
  STATE_ALERT
};

MFRC522 rfid(SS_PIN, RST_PIN);

SlotState currentState = STATE_VACANT;
String armedUid = "";

bool rawIrPrev = false;
bool bikePresent = false;
unsigned long lastIrChangeMs = 0;

unsigned long lastRfidPollMs = 0;
unsigned long lastRfidScanMs = 0;
unsigned long lastHealthCheckMs = 0;
unsigned long rejectFlashUntilMs = 0;
unsigned long lastWifiCheckMs = 0;

bool readRawIrPresent() {
  int val = digitalRead(IR_PIN);
  return IR_ACTIVE_LOW ? (val == LOW) : (val == HIGH);
}

String getFormattedUid() {
  String uidStr = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uidStr += "0";
    uidStr += String(rfid.uid.uidByte[i], HEX);
    if (i < rfid.uid.size - 1) uidStr += ":";
  }
  uidStr.toUpperCase();
  return uidStr;
}

void beepShort(int count, int onMs = 80, int offMs = 80) {
  for (int i = 0; i < count; i++) {
    digitalWrite(BUZZER_PIN, HIGH);
    delay(onMs);
    digitalWrite(BUZZER_PIN, LOW);
    if (i < count - 1) delay(offMs);
  }
}

void initRfidReader() {
  rfid.PCD_Init();
  delay(50);
  rfid.PCD_AntennaOn();
}

void checkRfidHealth() {
  unsigned long now = millis();
  if ((now - lastHealthCheckMs) < RFID_HEALTHCHECK_MS) return;
  lastHealthCheckMs = now;

  byte txCtrl = rfid.PCD_ReadRegister(rfid.TxControlReg);
  byte ver = rfid.PCD_ReadRegister(rfid.VersionReg);
  if ((txCtrl & 0x03) != 0x03 || ver == 0x00 || ver == 0xFF) {
    Serial.printf("[RFID WARN] Re-initializing reader (ver=0x%02X, tx=0x%02X)\n", ver, txCtrl);
    initRfidReader();
  }
}

void connectWiFi() {
  WiFi.mode(WIFI_STA);
  WiFi.setTxPower(WIFI_POWER_15dBm);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  Serial.print("[WiFi] Connecting to ");
  Serial.print(WIFI_SSID);

  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && (millis() - start) < 12000) {
    delay(300);
    Serial.print(".");
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("\n[WiFi] Connected! ESP32 IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("\n[WiFi] Initial connect timed out (will auto-retry in loop).");
  }
}

void maintainWiFi() {
  if (WiFi.status() == WL_CONNECTED) return;
  unsigned long now = millis();
  if ((now - lastWifiCheckMs) >= WIFI_RETRY_MS) {
    lastWifiCheckMs = now;
    Serial.println("[WiFi] Disconnected — attempting reconnect...");
    WiFi.reconnect();
  }
}

int postJson(const String& endpoint, const String& jsonPayload, String& responseOut) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[HTTP] Skipped — Wi-Fi not connected.");
    return -1;
  }

  HTTPClient http;
  String url = String(SERVER_BASE) + endpoint;

  for (int attempt = 1; attempt <= 2; attempt++) {
    http.begin(url);
    http.setTimeout(HTTP_TIMEOUT_MS);
    http.addHeader("Content-Type", "application/json");
    http.addHeader("Accept", "application/json");

    Serial.printf("[HTTP] POST %s (attempt %d) -> %s\n", url.c_str(), attempt, jsonPayload.c_str());
    int code = http.POST(jsonPayload);
    responseOut = (code > 0) ? http.getString() : http.errorToString(code);
    http.end();

    Serial.printf("[HTTP] Code %d <- %s\n", code, responseOut.c_str());

    if (code > 0) {
      return code;
    }
    delay(250);
  }

  return -1;
}

void updateIndicators() {
  unsigned long now = millis();

  if (now < rejectFlashUntilMs) {
    digitalWrite(LED_RED_PIN, HIGH);
    return;
  }

  switch (currentState) {
    case STATE_VACANT:
      digitalWrite(LED_GREEN_PIN, LOW);
      digitalWrite(LED_RED_PIN, LOW);
      digitalWrite(BUZZER_PIN, LOW);
      break;

    case STATE_AWAITING_PARK_RFID:
      digitalWrite(LED_GREEN_PIN, ((now / 500) % 2 == 0) ? HIGH : LOW);
      digitalWrite(LED_RED_PIN, LOW);
      digitalWrite(BUZZER_PIN, LOW);
      break;

    case STATE_OCCUPIED_ARMED:
      digitalWrite(LED_GREEN_PIN, HIGH);
      digitalWrite(LED_RED_PIN, LOW);
      digitalWrite(BUZZER_PIN, LOW);
      break;

    case STATE_DISARMED_EXIT:
      digitalWrite(LED_GREEN_PIN, ((now / 150) % 2 == 0) ? HIGH : LOW);
      digitalWrite(LED_RED_PIN, LOW);
      digitalWrite(BUZZER_PIN, LOW);
      break;

    case STATE_ALERT:
      digitalWrite(LED_GREEN_PIN, LOW);
      digitalWrite(LED_RED_PIN, HIGH);
      digitalWrite(BUZZER_PIN, ((now / 250) % 2 == 0) ? HIGH : LOW);
      break;
  }
}

void handleIrUpdate() {
  bool rawPresent = readRawIrPresent();
  unsigned long now = millis();

  if (rawPresent != rawIrPrev) {
    rawIrPrev = rawPresent;
    lastIrChangeMs = now;
  }

  if ((now - lastIrChangeMs) >= IR_DEBOUNCE_MS && rawPresent != bikePresent) {
    bikePresent = rawPresent;
    Serial.print("[IR] bikePresent = ");
    Serial.println(bikePresent ? "TRUE (Detected)" : "FALSE (Clear)");

    if (bikePresent) {
      if (currentState == STATE_VACANT) {
        currentState = STATE_AWAITING_PARK_RFID;
        Serial.println("[STATE] -> AWAITING_PARK_RFID");
        beepShort(1, 60, 0);
      }
    } else {
      if (currentState == STATE_AWAITING_PARK_RFID) {
        currentState = STATE_VACANT;
        Serial.println("[STATE] -> VACANT (Removed before arming)");
      } else if (currentState == STATE_OCCUPIED_ARMED) {
        currentState = STATE_ALERT;
        digitalWrite(LED_GREEN_PIN, LOW);
        digitalWrite(LED_RED_PIN, HIGH);
        digitalWrite(BUZZER_PIN, HIGH);
        Serial.println("[STATE] -> ALERT! UNAUTHORIZED REMOVAL!");

        String resp;
        String payload = String("{\"slot_code\":\"") + SLOT_CODE + "\",\"alert_type\":\"unauthorized_removal\"}";
        postJson("/telemetry/alert", payload, resp);
      } else if (currentState == STATE_DISARMED_EXIT) {
        String resp;
        String payload = String("{\"slot_code\":\"") + SLOT_CODE + "\",\"rfid_uid\":\"" + armedUid + "\"}";
        int code = postJson("/telemetry/unpark", payload, resp);

        armedUid = "";
        currentState = STATE_VACANT;
        Serial.println(code == 200
          ? "[STATE] -> VACANT (Check-out synced to Laravel)"
          : "[STATE] -> VACANT (Check-out offline/error — check server)");
        beepShort(1, 100, 0);
      }
    }
  }
}

void handleRfidUpdate() {
  unsigned long now = millis();
  if ((now - lastRfidPollMs) < RFID_POLL_MS) return;
  lastRfidPollMs = now;

  if ((now - lastRfidScanMs) < RFID_COOLDOWN_MS) return;

  if (!rfid.PICC_IsNewCardPresent() || !rfid.PICC_ReadCardSerial()) {
    return;
  }

  lastRfidScanMs = now;
  String uid = getFormattedUid();

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();

  Serial.print("[RFID] Scanned UID: ");
  Serial.println(uid);

  switch (currentState) {
    case STATE_VACANT: {
      String resp;
      String payload = String("{\"rfid_uid\":\"") + uid + "\"}";
      int code = postJson("/telemetry/scan", payload, resp);
      if (code == 200) {
        Serial.println("[SCAN] Sent UID to Web Digital Registry.");
        beepShort(1, 90, 0);
      } else {
        beepShort(2, 50, 50);
        rejectFlashUntilMs = now + 300;
      }
      break;
    }

    case STATE_AWAITING_PARK_RFID: {
      String resp;
      String payload = String("{\"slot_code\":\"") + SLOT_CODE + "\",\"rfid_uid\":\"" + uid + "\"}";
      int code = postJson("/telemetry/park", payload, resp);

      if (code == 200) {
        armedUid = uid;
        currentState = STATE_OCCUPIED_ARMED;
        Serial.println("[STATE] -> OCCUPIED_ARMED (Synced to Laravel)");
        beepShort(2, 70, 60);
      } else {
        Serial.println("[DENIED] Server rejected park request (unregistered tag or slot blocked).");
        beepShort(3, 60, 60);
        rejectFlashUntilMs = now + 600;
      }
      break;
    }

    case STATE_OCCUPIED_ARMED:
      if (uid == armedUid) {
        currentState = STATE_DISARMED_EXIT;
        Serial.println("[STATE] -> DISARMED_EXIT (Remove bike from IR to complete check-out)");
        beepShort(1, 120, 0);
      } else {
        Serial.println("[DENIED] Tag does not match parked owner! Slot stays ARMED.");
        beepShort(3, 60, 60);
        rejectFlashUntilMs = now + 600;
      }
      break;

    case STATE_DISARMED_EXIT:
      Serial.println("[INFO] Already disarmed. Remove bike from IR sensor.");
      break;

    case STATE_ALERT:
      if (uid == armedUid || uid == "39:97:2B:07") {
        armedUid = "";
        currentState = bikePresent ? STATE_AWAITING_PARK_RFID : STATE_VACANT;
        Serial.println("[STATE] -> Local buzzer silenced. Resolve alert in dashboard/API before re-parking.");
        beepShort(1, 150, 0);
      } else {
        Serial.println("[DENIED] Only owner/authorized tag can silence local alarm.");
      }
      break;
  }
}

void setup() {
  Serial.begin(115200);
  delay(500);

  pinMode(IR_PIN, INPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  pinMode(LED_GREEN_PIN, OUTPUT);
  pinMode(LED_RED_PIN, OUTPUT);

  digitalWrite(BUZZER_PIN, LOW);
  digitalWrite(LED_GREEN_PIN, LOW);
  digitalWrite(LED_RED_PIN, LOW);

  bikePresent = readRawIrPresent();
  rawIrPrev = bikePresent;

  Serial.println("\n=== CampusCycle Networked ESP32 Rack Node ===");

  connectWiFi();

  SPI.begin(18, 19, 23, SS_PIN);
  initRfidReader();
  rfid.PCD_DumpVersionToSerial();
  Serial.println("[STATE] -> VACANT");
}

void loop() {
  maintainWiFi();
  checkRfidHealth();
  handleIrUpdate();
  handleRfidUpdate();
  updateIndicators();
}
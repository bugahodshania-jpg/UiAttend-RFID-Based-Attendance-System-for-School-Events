/*
  UiAttend RFID terminal
  Board: ESP32 Dev Module (WROOM). GPIO 16 is the RDM6300 RX pin from your wiring.

  Libraries (Arduino Library Manager):
    - Adafruit GFX Library
    - Adafruit ILI9341

  Before upload, set WIFI_SSID, WIFI_PASS, and SERVER_HOST to the
  computer running XAMPP. SERVER_HOST is that PC's LAN address, not localhost.
  DEVICE_TOKEN must match UIATTEND_DEVICE_TOKEN in server/device_attendance.php.

  RDM6300 TX is a 5V signal. ESP32 pins are 3.3V. Put a divider on the
  reader TX wire (10k from TX to GPIO 16, 20k from GPIO 16 to GND).

  Register the card in UiAttend as the 10-character hex UID this reader prints
  (example: 01008C62FB). Unknown cards are saved as Not Register.
*/

#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClient.h>
#include <SPI.h>
#include <Adafruit_GFX.h>
#include <Adafruit_ILI9341.h>
#include <time.h>
#include "soc/soc.h"
#include "soc/rtc_cntl_reg.h"

// ----- change these -----
const char *WIFI_SSID = "ESP32_HOTSPOT";
const char *WIFI_PASS = "onetwoeight";
const char *SERVER_HOST = "192.168.137.1";
const uint16_t SERVER_PORT = 80;
const char *SERVER_PATH = "/UiAttend_system/server/device_attendance.php";
const char *DEVICE_TOKEN = "uiattend-rfid-2026";

// TFT — hardware SPI
#define TFT_CS 5
#define TFT_DC 2
#define TFT_RST 4
#define TFT_MOSI 23
#define TFT_MISO 19
#define TFT_SCK 18

// Touch — separate pins, bit-banged
#define T_CLK 25
#define T_CS 27
#define T_DIN 33
#define T_DO 32
#define T_IRQ 26

// RDM6300 TX -> ESP32 RX
#define RFID_RX 16
#define RFID_TX 17

// Buzzer + to GPIO 13, buzzer - to GND
#define BUZZER_PIN 13
const bool BUZZER_PASSIVE = false;   // true for a passive buzzer (needs a tone)
const uint8_t BUZZER_ON_LEVEL = HIGH; // LOW for low-trigger buzzer modules
const uint16_t BUZZER_TONE_HZ = 2700; // passive buzzer only
#define BUZZER_OFF_LEVEL (BUZZER_ON_LEVEL == HIGH ? LOW : HIGH)

#define COLOR_BG 0xFFFF
#define COLOR_HEADER 0x0AE5
#define COLOR_INK 0x10C5
#define COLOR_MUTED 0x63B1
#define COLOR_LINE 0xE73D
#define COLOR_SOFT 0xEF5F
#define COLOR_GREEN 0x15D0
#define COLOR_GREEN_DARK 0x0CAD
#define COLOR_AMBER 0xC420
#define COLOR_RED 0xD8A2
#define COLOR_GRAY 0x4A69

Adafruit_ILI9341 tft(TFT_CS, TFT_DC, TFT_RST);

enum ScreenMode { SCREEN_BOOT, SCREEN_READY, SCREEN_RESULT };

struct PunchView {
  bool ok;
  bool registered;
  String status;
  String name;
  String uid;
  String eventName;
  String session;
  String type;
  String window;
  String userId;
  String timeLabel;
  String message;
  String error;
};

ScreenMode screenMode = SCREEN_BOOT;
PunchView lastPunch;
String scheduleEvent = "";
String scheduleSession = "";
String scheduleType = "";
String scheduleWindow = "";
String scheduleStatus = "";
String scheduleMessage = "Connecting...";
bool wifiReady = false;
bool timeReady = false;
unsigned long lastPollMs = 0;
unsigned long lastClockMs = 0;
unsigned long lastWifiTryMs = 0;
unsigned long resultUntilMs = 0;
unsigned long lastUidMs = 0;
unsigned long lastFrameMs = 0;
String lastUid = "";
char rfidFrame[16];
uint8_t rfidLen = 0;
bool touchWasDown = false;
bool cardPresent = false;
bool punchBusy = false;

String jsonField(const String &json, const char *key) {
  String quoted = String("\"") + key + "\":\"";
  int start = json.indexOf(quoted);
  if (start >= 0) {
    start += quoted.length();
    int end = json.indexOf('"', start);
    if (end < 0) {
      return "";
    }
    return json.substring(start, end);
  }
  String plain = String("\"") + key + "\":";
  start = json.indexOf(plain);
  if (start < 0) {
    return "";
  }
  start += plain.length();
  if (json.startsWith("true", start)) {
    return "true";
  }
  if (json.startsWith("false", start)) {
    return "false";
  }
  return "";
}

void applyServerClock(const String &stamp) {
  int year, month, day, hour, minute, second;
  if (sscanf(stamp.c_str(), "%d-%d-%d %d:%d:%d", &year, &month, &day, &hour, &minute, &second) != 6) {
    return;
  }
  struct tm when;
  memset(&when, 0, sizeof(when));
  when.tm_year = year - 1900;
  when.tm_mon = month - 1;
  when.tm_mday = day;
  when.tm_hour = hour;
  when.tm_min = minute;
  when.tm_sec = second;
  time_t seconds = mktime(&when);
  if (seconds < 0) {
    return;
  }
  struct timeval tv;
  tv.tv_sec = seconds;
  tv.tv_usec = 0;
  settimeofday(&tv, nullptr);
  timeReady = true;
}

uint16_t statusHighlight(const String &status) {
  if (status == "On Time") return COLOR_GREEN_DARK;
  if (status == "Late" || status == "Absent") return COLOR_RED;
  if (status == "Not Register") return COLOR_GRAY;
  return 0;
}

uint16_t statusColor(const String &status) {
  uint16_t fill = statusHighlight(status);
  if (fill) return fill;
  return COLOR_INK;
}

void drawCentered(int16_t y, const String &text, uint8_t size, uint16_t color, uint8_t maxChars) {
  String shown = text.length() == 0 ? String("-") : text;
  if (shown.length() > maxChars) {
    shown = shown.substring(0, maxChars - 1) + ".";
  }
  int16_t width = shown.length() * 6 * size;
  int16_t x = (320 - width) / 2;
  if (x < 6) {
    x = 6;
  }
  tft.setTextSize(size);
  tft.setTextColor(color);
  tft.setCursor(x, y);
  tft.print(shown);
}

void drawStatusBadge(int16_t y, const String &text, uint8_t size, uint16_t fill) {
  int16_t width = text.length() * 6 * size;
  int16_t textH = 8 * size;
  int16_t boxW = width + 24;
  int16_t boxH = textH + 10;
  if (boxW > 308) {
    boxW = 308;
  }
  int16_t boxX = (320 - boxW) / 2;
  int16_t boxY = y - 5;
  tft.fillRoundRect(boxX, boxY, boxW, boxH, 6, fill);
  drawCentered(y, text, size, COLOR_BG, 24);
}

void drawClock() {
  tft.fillRect(176, 0, 144, 26, COLOR_HEADER);
  tft.setTextSize(1);
  tft.setTextColor(COLOR_BG);
  tft.setCursor(182, 10);
  if (!timeReady) {
    tft.print(wifiReady ? "Syncing time" : "No WiFi");
    return;
  }
  time_t now = time(nullptr);
  struct tm *local = localtime(&now);
  char line[28];
  strftime(line, sizeof(line), "%b %d, %Y  %I:%M %p", local);
  tft.print(line);
}

void drawHeader() {
  tft.fillRect(0, 0, 320, 26, COLOR_HEADER);
  tft.setTextSize(2);
  tft.setTextColor(COLOR_BG);
  tft.setCursor(8, 6);
  tft.print("UiAttend");
  drawClock();
}

void drawFooter() {
  tft.fillRect(0, 216, 320, 24, COLOR_BG);
  tft.drawFastHLine(0, 216, 320, COLOR_LINE);
  tft.setTextSize(1);
  tft.setTextColor(COLOR_MUTED);
  tft.setCursor(10, 224);
  tft.print("UiAttend  |  CSU Cabadbaran Campus");
  const char *link = wifiReady ? "Online" : "Offline";
  tft.setTextColor(wifiReady ? COLOR_GREEN_DARK : COLOR_MUTED);
  tft.setCursor(320 - 10 - (strlen(link) * 6), 224);
  tft.print(link);
}

void drawScheduleRow() {
  tft.fillRect(0, 26, 320, 24, COLOR_SOFT);
  tft.drawFastHLine(0, 49, 320, COLOR_LINE);

  String event = scheduleEvent;
  String session = scheduleSession;
  String type = scheduleType;
  if (!event.length()) {
    String empty = scheduleMessage.length() ? scheduleMessage : String("No event today");
    drawCentered(34, empty, 1, COLOR_MUTED, 42);
    return;
  }

  String status = scheduleStatus;
  int sessionChars = session.length();
  int typeChars = type.length();
  int statusChars = status.length();
  int reserved = (sessionChars ? sessionChars + 4 : 0) + (typeChars ? typeChars + 4 : 0) + (statusChars ? statusChars + 4 : 0);
  int maxEvent = 46 - reserved;
  if (maxEvent < 8) {
    maxEvent = 8;
  }
  if ((int)event.length() > maxEvent) {
    event = event.substring(0, maxEvent - 1) + ".";
  }

  int total = event.length();
  if (sessionChars) {
    total += 4 + sessionChars;
  }
  if (typeChars) {
    total += 4 + typeChars;
  }
  if (statusChars) {
    total += 4 + statusChars;
  }
  int x = (320 - (total * 6)) / 2;
  if (x < 6) {
    x = 6;
  }
  const int y = 34;
  tft.setTextSize(1);
  tft.setTextColor(COLOR_INK);
  tft.setCursor(x, y);
  tft.print(event);
  x += event.length() * 6;
  if (sessionChars) {
    tft.setTextColor(COLOR_MUTED);
    tft.print("    ");
    x += 24;
    tft.setTextColor(COLOR_GREEN_DARK);
    tft.setCursor(x, y);
    tft.print(session);
    x += sessionChars * 6;
  }
  if (typeChars) {
    tft.setTextColor(COLOR_MUTED);
    tft.setCursor(x, y);
    tft.print("    ");
    x += 24;
    tft.setTextColor(COLOR_GREEN_DARK);
    tft.setCursor(x, y);
    tft.print(type);
    x += typeChars * 6;
  }
  if (statusChars) {
    tft.setTextColor(COLOR_MUTED);
    tft.setCursor(x, y);
    tft.print("    ");
    x += 24;
    tft.setTextColor(statusColor(status));
    tft.setCursor(x, y);
    tft.print(status);
  }
}

void drawReadyBody() {
  tft.fillRect(0, 26, 320, 190, COLOR_BG);
  drawScheduleRow();
  drawCentered(72, "TAP YOUR ID", 3, COLOR_HEADER, 12);
  drawCentered(110, "Hold the card on the reader", 1, COLOR_MUTED, 40);
  drawCentered(136, "LAST UID", 1, COLOR_GREEN_DARK, 16);
  drawCentered(152, lastPunch.uid.length() ? lastPunch.uid : "None yet", 2, COLOR_INK, 16);
  if (lastPunch.status == "On Time" || lastPunch.status == "Late" || lastPunch.status == "Absent" || lastPunch.status == "Not Register") {
    String label = lastPunch.status == "Not Register" ? String("NOT REGISTERED") : lastPunch.status;
    label.toUpperCase();
    drawStatusBadge(178, label, 2, statusHighlight(lastPunch.status));
  }
  drawFooter();
}

void drawResultBody() {
  uint16_t accent = statusColor(lastPunch.status);
  if (!lastPunch.ok && lastPunch.status != "Not Register" && lastPunch.error != "already_in" && lastPunch.error != "already_out") {
    accent = COLOR_RED;
  }
  if (lastPunch.status == "Not Register") {
    accent = COLOR_INK;
  }

  tft.fillRect(0, 26, 320, 190, COLOR_BG);
  drawScheduleRow();

  bool already = lastPunch.error == "already_in" || lastPunch.error == "already_out";
  String headline = lastPunch.status.length() ? lastPunch.status : "Not Register";
  if (!already && !lastPunch.ok && lastPunch.message.length() && lastPunch.status != "Not Register") {
    headline = lastPunch.message;
  }
  if (headline == "On Time") {
    headline = "ON TIME";
  } else if (headline == "Not Register") {
    headline = "NOT REGISTERED";
  } else {
    headline.toUpperCase();
  }

  uint8_t statusSize = headline.length() <= 14 ? 3 : 2;
  uint16_t badge = statusHighlight(lastPunch.status);
  if (!badge && headline == "NOT REGISTERED") {
    badge = COLOR_GRAY;
  }
  if (badge) {
    drawStatusBadge(statusSize == 3 ? 72 : 78, headline, statusSize, badge);
  } else {
    drawCentered(statusSize == 3 ? 72 : 78, headline, statusSize, accent, statusSize == 3 ? 16 : 24);
  }

  if (lastPunch.registered) {
    drawCentered(114, lastPunch.name.length() ? lastPunch.name : "Student", 2, COLOR_INK, 24);
    if (lastPunch.userId.length()) {
      drawCentered(138, "#" + lastPunch.userId, 1, COLOR_MUTED, 24);
    }
    drawCentered(160, "UID", 1, COLOR_GREEN_DARK, 8);
    drawCentered(176, lastPunch.uid.length() ? lastPunch.uid : "-", 2, COLOR_INK, 16);
    if (already) {
      drawCentered(198, lastPunch.error == "already_in" ? "Already signed in" : "Already signed out", 1, COLOR_MUTED, 24);
    }
  } else {
    drawCentered(132, "UID", 1, COLOR_GREEN_DARK, 8);
    drawCentered(150, lastPunch.uid.length() ? lastPunch.uid : "No UID", 2, COLOR_INK, 16);
    if (lastPunch.message.length() && lastPunch.message != "Not Register") {
      drawCentered(182, lastPunch.message, 1, COLOR_MUTED, 40);
    }
  }

  drawFooter();
}

void showBoot(const String &line) {
  screenMode = SCREEN_BOOT;
  tft.fillScreen(COLOR_BG);
  tft.fillRect(0, 0, 320, 26, COLOR_HEADER);
  tft.setTextSize(2);
  tft.setTextColor(COLOR_BG);
  tft.setCursor(8, 6);
  tft.print("UiAttend");
  tft.setTextSize(1);
  tft.setTextColor(COLOR_INK);
  tft.setCursor(16, 90);
  tft.print(line);
  drawFooter();
}

void showBootDetail(const String &line, const String &detail, const String &extra) {
  showBoot(line);
  tft.setTextSize(1);
  tft.setTextColor(COLOR_MUTED);
  tft.setCursor(16, 110);
  tft.print(detail);
  tft.setCursor(16, 128);
  tft.print(extra);
}

void showReady(bool includeHeader) {
  screenMode = SCREEN_READY;
  if (includeHeader) {
    tft.fillScreen(COLOR_BG);
    drawHeader();
  }
  drawReadyBody();
}

void showResult() {
  screenMode = SCREEN_RESULT;
  resultUntilMs = millis() + (lastPunch.registered ? 7000 : 12000);
  tft.fillScreen(COLOR_BG);
  drawHeader();
  drawResultBody();
}

void fillPunchFromJson(const String &body, const String &uid) {
  lastPunch.ok = jsonField(body, "ok") == "true";
  lastPunch.registered = jsonField(body, "registered") == "true";
  lastPunch.status = jsonField(body, "status");
  lastPunch.name = jsonField(body, "name");
  lastPunch.uid = jsonField(body, "uid");
  if (lastPunch.uid.length() == 0) {
    lastPunch.uid = uid;
  }
  lastPunch.eventName = jsonField(body, "event");
  lastPunch.session = jsonField(body, "session");
  lastPunch.type = jsonField(body, "type");
  lastPunch.window = jsonField(body, "window");
  lastPunch.userId = jsonField(body, "user_id");
  lastPunch.timeLabel = jsonField(body, "time");
  lastPunch.message = jsonField(body, "message");
  lastPunch.error = jsonField(body, "error");
  String windowStatus = jsonField(body, "window_status");
  if (windowStatus.length()) {
    scheduleStatus = windowStatus;
  }
  applyServerClock(jsonField(body, "server_time"));
}

bool postDevice(const String &action, const String &uid, String &body) {
  if (WiFi.status() != WL_CONNECTED) {
    wifiReady = false;
    return false;
  }
  WiFiClient client;
  HTTPClient http;
  String url = String("http://") + SERVER_HOST + ":" + String(SERVER_PORT) + SERVER_PATH;
  http.setTimeout(8000);
  if (!http.begin(client, url)) {
    return false;
  }
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  http.addHeader("X-Device-Token", DEVICE_TOKEN);
  String form = "action=" + action;
  if (uid.length()) {
    form += "&rfid_uid=" + uid;
  }
  int code = http.POST(form);
  body = http.getString();
  http.end();
  client.stop();
  return code == 200 && body.length() > 0;
}

void pollSchedule(bool redraw) {
  String body;
  if (!postDevice("poll", "", body)) {
    scheduleMessage = "Server offline";
    if (redraw && screenMode == SCREEN_READY) {
      showReady(true);
    }
    return;
  }
  scheduleEvent = jsonField(body, "event");
  scheduleSession = jsonField(body, "session");
  scheduleType = jsonField(body, "type");
  scheduleWindow = jsonField(body, "window");
  scheduleStatus = jsonField(body, "window_status");
  scheduleMessage = jsonField(body, "message");
  applyServerClock(jsonField(body, "server_time"));
  if (!scheduleEvent.length()) {
    lastPunch.uid = "";
    lastPunch.status = "";
    lastPunch.name = "";
    lastPunch.registered = false;
  }
  if (redraw && screenMode == SCREEN_READY) {
    showReady(true);
  }
}

// freq is kept so the scan patterns read the same; beeps differ by count and length.
void buzz(unsigned int freq, unsigned int ms) {
  (void)freq;
  if (BUZZER_PASSIVE) {
    tone(BUZZER_PIN, BUZZER_TONE_HZ, ms);
    delay(ms + 50);
    noTone(BUZZER_PIN);
    digitalWrite(BUZZER_PIN, BUZZER_OFF_LEVEL);
  } else {
    digitalWrite(BUZZER_PIN, BUZZER_ON_LEVEL);
    delay(ms);
    digitalWrite(BUZZER_PIN, BUZZER_OFF_LEVEL);
    delay(50);
  }
}

void playBeeps(unsigned int freq, unsigned int ms, uint8_t count, unsigned int gap) {
  for (uint8_t i = 0; i < count; i++) {
    buzz(freq, ms);
    if (i + 1 < count && gap > 0) {
      delay(gap);
    }
  }
}

void playScanSound(const String &status, const String &error) {
  if (error == "no_event") {
    buzz(2000, 140);
    buzz(2000, 140);
    buzz(2500, 220);
    return;
  }
  if (error == "already_in" || error == "already_out") {
    playBeeps(2500, 120, 2, 80);
    return;
  }
  if (status == "On Time") {
    buzz(3000, 500);
    return;
  }
  if (status == "Late") {
    playBeeps(2500, 450, 2, 200);
    return;
  }
  if (status == "Absent") {
    playBeeps(2000, 300, 3, 180);
    return;
  }
  if (status == "Not Register") {
    playBeeps(2500, 2000, 3, 400);
  }
}

void flushRfid() {
  while (Serial2.available()) {
    Serial2.read();
  }
  rfidLen = 0;
}

void submitCard(const String &uid) {
  if (punchBusy) {
    return;
  }
  punchBusy = true;
  lastPunch.uid = uid;
  lastPunch.registered = false;
  lastPunch.status = "Not Register";
  lastPunch.name = "Not Register";
  lastPunch.message = "Checking this card";
  showBootDetail("UID NUMBER", uid, "Checking this card...");
  String body;
  if (!postDevice("punch", uid, body)) {
    lastPunch.ok = false;
    lastPunch.registered = false;
    lastPunch.status = "";
    lastPunch.name = "Not saved";
    lastPunch.uid = uid;
    lastPunch.eventName = scheduleEvent;
    lastPunch.session = scheduleSession;
    lastPunch.type = scheduleType;
    lastPunch.window = scheduleWindow;
    lastPunch.timeLabel = "";
    lastPunch.message = "Server offline";
    lastPunch.error = "network";
    showResult();
    punchBusy = false;
    flushRfid();
    cardPresent = true;
    lastFrameMs = millis();
    return;
  }
  fillPunchFromJson(body, uid);
  if (lastPunch.eventName.length()) {
    scheduleEvent = lastPunch.eventName;
    scheduleSession = lastPunch.session;
    scheduleType = lastPunch.type;
    scheduleWindow = lastPunch.window;
  }
  showResult();
  playScanSound(lastPunch.status, lastPunch.error);
  punchBusy = false;
  flushRfid();
  cardPresent = true;
  lastFrameMs = millis();
}

bool connectWifi() {
  showBootDetail("Searching 2.4 GHz...", WIFI_SSID, "ESP32 cannot use 5 GHz");
  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.disconnect(false, false);
  delay(200);

  int count = WiFi.scanNetworks(false, true);
  bool found = false;
  int bestRssi = -127;
  for (int i = 0; i < count; i++) {
    if (WiFi.SSID(i) == WIFI_SSID) {
      found = true;
      if (WiFi.RSSI(i) > bestRssi) {
        bestRssi = WiFi.RSSI(i);
      }
    }
  }
  WiFi.scanDelete();

  if (!found) {
    showBootDetail("Hotspot not found", "Set hotspot band", "to 2.4 GHz, then wait");
    wifiReady = false;
    return false;
  }

  showBootDetail("Joining hotspot...", WIFI_SSID, String("Signal ") + bestRssi + " dBm");
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  unsigned long started = millis();
  uint8_t shownSecond = 255;
  while (WiFi.status() != WL_CONNECTED && millis() - started < 15000) {
    delay(250);
    wl_status_t state = WiFi.status();
    if (state == WL_CONNECT_FAILED) {
      break;
    }
    uint8_t second = (millis() - started) / 1000;
    if (second != shownSecond) {
      shownSecond = second;
      showBootDetail("Joining hotspot...", WIFI_SSID, String("Waiting ") + String(second) + "s");
    }
    yield();
  }

  wifiReady = WiFi.status() == WL_CONNECTED;
  if (!wifiReady) {
    showBootDetail("Could not join WiFi", "Check the password", "Band must be 2.4 GHz");
  }
  return wifiReady;
}

void xptPulse(bool bitValue) {
  digitalWrite(T_DIN, bitValue ? HIGH : LOW);
  delayMicroseconds(2);
  digitalWrite(T_CLK, HIGH);
  delayMicroseconds(2);
  digitalWrite(T_CLK, LOW);
}

uint16_t xptRead(uint8_t command) {
  digitalWrite(T_CS, LOW);
  delayMicroseconds(2);
  for (int8_t bit = 7; bit >= 0; bit--) {
    xptPulse((command >> bit) & 1);
  }
  uint16_t value = 0;
  for (uint8_t bit = 0; bit < 12; bit++) {
    digitalWrite(T_CLK, HIGH);
    delayMicroseconds(2);
    value = (value << 1) | (digitalRead(T_DO) ? 1 : 0);
    digitalWrite(T_CLK, LOW);
    delayMicroseconds(2);
  }
  digitalWrite(T_CS, HIGH);
  return value;
}

bool touchIsDown() {
  if (digitalRead(T_IRQ) == HIGH) {
    return false;
  }
  uint16_t x = xptRead(0xD0);
  uint16_t y = xptRead(0x90);
  return x > 150 && x < 3950 && y > 150 && y < 3950;
}

int hexByte(char high, char low) {
  char text[3] = {high, low, 0};
  char *end = nullptr;
  long value = strtol(text, &end, 16);
  if (end == text) {
    return -1;
  }
  return (int)value;
}

void acceptUid(const String &uid) {
  unsigned long now = millis();
  bool stillHolding = cardPresent && uid == lastUid && now - lastFrameMs < 800;
  lastFrameMs = now;
  cardPresent = true;
  lastUid = uid;
  if (stillHolding || punchBusy || screenMode != SCREEN_READY) {
    return;
  }
  lastUidMs = now;
  submitCard(uid);
}

void takeRfidFrame() {
  if (rfidFrame[0] != 0x02 || rfidFrame[13] != 0x03) {
    return;
  }
  uint8_t data[5];
  uint8_t checksum = 0;
  char uid[11];
  for (uint8_t i = 0; i < 5; i++) {
    int value = hexByte(rfidFrame[1 + (i * 2)], rfidFrame[2 + (i * 2)]);
    if (value < 0) {
      return;
    }
    data[i] = (uint8_t)value;
    checksum ^= data[i];
    uid[i * 2] = rfidFrame[1 + (i * 2)];
    uid[(i * 2) + 1] = rfidFrame[2 + (i * 2)];
  }
  uid[10] = 0;
  int received = hexByte(rfidFrame[11], rfidFrame[12]);
  if (received < 0 || (uint8_t)received != checksum) {
    return;
  }
  for (uint8_t i = 0; i < 10; i++) {
    if (uid[i] >= 'a' && uid[i] <= 'z') {
      uid[i] = uid[i] - 'a' + 'A';
    }
  }
  acceptUid(String(uid));
}

void pollRfid() {
  while (Serial2.available()) {
    char byteIn = (char)Serial2.read();
    if (byteIn == 0x02) {
      rfidFrame[0] = byteIn;
      rfidLen = 1;
      continue;
    }
    if (rfidLen == 0) {
      continue;
    }
    rfidFrame[rfidLen++] = byteIn;
    if (rfidLen >= 14) {
      takeRfidFrame();
      rfidLen = 0;
      return;
    }
  }
}

void setup() {
  WRITE_PERI_REG(RTC_CNTL_BROWN_OUT_REG, 0);
  Serial.begin(115200);
  delay(400);
  setenv("TZ", "PHT-8", 1);
  tzset();

  pinMode(T_CLK, OUTPUT);
  pinMode(T_DIN, OUTPUT);
  pinMode(T_CS, OUTPUT);
  pinMode(T_DO, INPUT);
  pinMode(T_IRQ, INPUT_PULLUP);
  digitalWrite(T_CS, HIGH);
  digitalWrite(T_CLK, LOW);

  SPI.begin(TFT_SCK, TFT_MISO, TFT_MOSI, TFT_CS);
  tft.begin();
  tft.setRotation(1);
  tft.fillScreen(COLOR_BG);

  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, BUZZER_OFF_LEVEL); // silent at boot, also for low-trigger modules
  Serial2.begin(9600, SERIAL_8N1, RFID_RX, RFID_TX);
  showBoot("Connecting WiFi...");
  if (!connectWifi()) {
    showBoot("WiFi failed. Check SSID.");
  } else {
    showBoot("Loading today's event...");
    pollSchedule(false);
    showReady(true);
  }
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    if (wifiReady) {
      wifiReady = false;
      if (screenMode == SCREEN_READY) {
        drawHeader();
      }
    }
    if (!punchBusy && screenMode != SCREEN_RESULT && millis() - lastWifiTryMs > 12000) {
      connectWifi();
      lastWifiTryMs = millis();
      if (wifiReady) {
        pollSchedule(false);
        showReady(true);
        lastPollMs = millis();
      }
    }
  } else if (!wifiReady) {
    wifiReady = true;
    if (screenMode == SCREEN_READY) {
      drawHeader();
    }
  }

  if (cardPresent && millis() - lastFrameMs > 500) {
    cardPresent = false;
  }

  pollRfid();

  bool down = touchIsDown();
  if (down && !touchWasDown && screenMode == SCREEN_RESULT) {
    showReady(true);
  }
  touchWasDown = down;

  if (screenMode == SCREEN_RESULT && (long)(millis() - resultUntilMs) >= 0) {
    showReady(true);
  }

  if ((screenMode == SCREEN_READY || screenMode == SCREEN_RESULT) && millis() - lastClockMs > 1000) {
    lastClockMs = millis();
    drawClock();
  }

  if (wifiReady && screenMode == SCREEN_READY && millis() - lastPollMs > 15000) {
    lastPollMs = millis();
    pollSchedule(true);
  }
}

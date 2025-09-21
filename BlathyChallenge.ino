#define PRODUCT BlathyChallange
#define VERSION v0.02

#define PIN_L  4
#define PIN_L1 16
#define PIN_L2 17
#define PIN_L3 5
#define PIN_L4 18
#define PIN_BUZZ 15
#define PIN_PIR 14

#define WIFI_SSID "WComp"
#define WIFI_PWD "EzIs1KIBAHosszuJelszo!"
//#define WIFI_SSID "MikroTik1"
//#define WIFI_PWD "IPinfo123"

//#define MQTT_BROKER "141.147.47.82"
#define MQTT_BROKER "192.168.201.27"
#define MQTT_USER "ipinfo"
#define MQTT_PWD "Password123"
#define MQTT_TOPIC_ONLINE "blathy/challenge/online"  //Az ESP 0-off, 1-on
#define MQTT_TOPIC_LEVEL "blathy/challenge/level"    //0-alap, 1-pincode, 2-szorzás, 3-számjegyek, 4-oktazon
#define MQTT_TOPIC_SOURCE "blathy/challenge/source"  //0-ESP, 1-tablet, 2-weboldal
#define MQTT_TOPIC_IP "blathy/challenge/ip"
#define MQTT_TOPIC_PINCODE "blathy/challenge/pincode"
#define MQTT_CLIENT_ID "bc-esp32"
#define MQTT_WILLMSG "0"


#include <WiFi.h>
#include <PubSubClient.h>
#include <string.h>

#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>

#define SCREEN_WIDTH 128 // OLED display width, in pixels
#define SCREEN_HEIGHT 64 // OLED display height, in pixels

// Declaration for an SSD1306 display connected to I2C (SDA, SCL pins)
Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, -1);

WiFiClient espClient;
PubSubClient MQTTClient(espClient);

#define MSG_BUFFER_SIZE	50
char msg[MSG_BUFFER_SIZE];

int level = -1;  //-1:tiltva, 0:alap, 1:level1(PIN), 2-level2(matek), 3:level3(számok), 4:level4(oktazon)
int dCount = 0; //visszaszámláló (5-től 0-ig)
String pinCode = "1111";  //level1 feladat, MQTT-ről olvasódik be
long numA = 0;  //Level2 feladat számok
long numB = 0;
long num3 = 0;  //Level3 feladat számjegyek - 5 szám - random 10000-99999
String oktAzon = ""; // Level4 a nyertes tanuló oktatási azonosítója

unsigned long milTime, mp, mp0, lastMp=99, wifiConnTime=0, mqttConnTime=0;
bool wifiNeedReconnect=true;
bool mqttNeedReconnect=true;



void wifiConnect() {
  Serial.println("\nInitializing Wifi...");
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PWD);
  int sz=0;
  bool probal=true;
  while ((probal) && ( WiFi.status()!=WL_CONNECTED)) {
    if ( WiFi.status()!=WL_CONNECTED) {
      sz++;
      if (sz>20) {probal=false;}
      else { delay(500); }
    }
  }
  
  if ( WiFi.status() != WL_CONNECTED) {
    Serial.println("\nCouldn't get a wifi connection");
    wifiConnTime=0;
    wifiNeedReconnect=true;
    if (level != -1) {
      level = -1;
      lampControl();
      showDisplay();
    }
  }  else {
    String s="\nConnected! SSID:"+WiFi.SSID()+" Signal:"+WiFi.RSSI()+" IP:" + WiFi.localIP().toString() + " GW:"+WiFi.gatewayIP().toString()+" Status:"+String(WiFi.status())+"\n";
    Serial.println(s);
    wifiNeedReconnect=false;
    /*
    if (level != 0) {
      level = 0;
      lampControl();
      showDisplay();
    }
    */
  }

}


void mqttCallback(char* topic, byte* payload, unsigned int length) {
  Serial.print("Message arrived [");
  Serial.print(topic);
  Serial.print("] : ");
  
  for (int i = 0; i < length; i++) {
    Serial.print((char)payload[i]);
    msg[i]=(char)payload[i];
  }
  msg[length]=0;
  Serial.println();
  int arrivedLevel = atoi(msg);

  if (strcmp(topic, MQTT_TOPIC_LEVEL)==0) { 
    if (arrivedLevel==0) { 
      if (level==-1) { level=0; lampControl(); showDisplay(); }
    } 
    else { 
      if (level==0) { level=-1; lampControl(); showDisplay(); }
    }
    Serial.print("Arrived level="); Serial.print(arrivedLevel); 
    Serial.print(" New level="); Serial.println(level);
  }
  if (strcmp(topic, MQTT_TOPIC_PINCODE)==0) { 
    pinCode = msg;
    Serial.print(" New PIN code="); Serial.println(pinCode);
  }

}



void mqttConnect() {
  Serial.println();
  Serial.println("Attempting MQTT connection...");
  // Create a random client ID
  
  if (MQTTClient.connect(MQTT_CLIENT_ID, MQTT_USER, MQTT_PWD, MQTT_TOPIC_ONLINE, 2, true, MQTT_WILLMSG)) {  // remote MQTT Broker  
    Serial.print("Connected to ");
    Serial.println(MQTT_BROKER);

    //MQTTClient.subscribe(MQTT_TOPIC_PINCODE);
    MQTTClient.subscribe(MQTT_TOPIC_LEVEL);

    MQTTClient.publish(MQTT_TOPIC_ONLINE, "1", true);
    mqttNeedReconnect=false;
    level = 0;
    lampControl();
    showDisplay();

  } else {
    Serial.print("failed, rc=");
    Serial.print(MQTTClient.state());
    mqttNeedReconnect=true;
    mqttConnTime=0;
    level = -1;
    lampControl();
    showDisplay();
  }
}


void lampControl() {
  //level alapján kapcsolja a lámpákat
  if (level==-1) { digitalWrite(PIN_L, HIGH);   tone(PIN_BUZZ, 440, 1000); } else { digitalWrite(PIN_L, LOW); }
  if (level==1) { digitalWrite(PIN_L1, HIGH); } else { digitalWrite(PIN_L1, LOW); }
  if (level==2) { digitalWrite(PIN_L2, HIGH); } else { digitalWrite(PIN_L2, LOW); }
  if (level==3) { digitalWrite(PIN_L3, HIGH); } else { digitalWrite(PIN_L3, LOW); }
  if (level==4) { digitalWrite(PIN_L4, HIGH); } else { digitalWrite(PIN_L4, LOW); }
}

void publishLevel() {
      itoa(level, msg, 10);
      MQTTClient.publish(MQTT_TOPIC_LEVEL, msg, true);
      itoa(0, msg, 10);
      MQTTClient.publish(MQTT_TOPIC_SOURCE, msg, true);
      MQTTClient.publish(MQTT_TOPIC_IP, WiFi.localIP().toString().c_str(), true);
      lampControl();
      showDisplay();
}


void showDisplay() {
  display.clearDisplay();

  display.setTextColor(WHITE);
  display.setCursor(0, 0);
  // Display static text
  display.setTextSize(2);
  display.println("Blathy ch");
  display.setTextSize(2);
  display.setCursor(0, 16);
  display.println("Level: " + String(level));
//  display.setCursor(0, 36);
//  display.println("PIN code?");

  switch (level) {
    case 1:
      display.setCursor(0, 36);
      display.println("PIN code?");
      break;
    case 2:
      display.setCursor(0, 36);
      display.println(String(numA) + "*" + String(numB) + " ?");
      break;
    case 3:
      display.setCursor(0, 36);
      display.println("Number?");
      break;
    case 4:
      display.setCursor(0, 36);
      display.println("Okt. azon.?");
      break;
    case -1:
      if (wifiNeedReconnect) {
        display.setCursor(0, 34);
        display.println("No wifi");
        
      }
      if (mqttNeedReconnect) {
        display.setCursor(0, 50);
        display.println("No mqtt");

      }
      break;
  }
  display.display();
}


void setup() {
  // put your setup code here, to run once:
  Serial.begin(115200);
  delay(500);

  if(!display.begin(SSD1306_SWITCHCAPVCC, 0x3C)) { // Address 0x3D for 128x64
    Serial.println(F("SSD1306 allocation failed"));
    for(;;);
  }
  delay(2000);
  display.clearDisplay();

  pinMode(PIN_L, OUTPUT);
  pinMode(PIN_L1, OUTPUT);
  pinMode(PIN_L2, OUTPUT);
  pinMode(PIN_L3, OUTPUT);
  pinMode(PIN_L4, OUTPUT);
  pinMode(PIN_BUZZ, OUTPUT);
  pinMode(PIN_PIR, INPUT);

  wifiConnect();

  MQTTClient.setServer(MQTT_BROKER, 1883);
  MQTTClient.setCallback(mqttCallback);
  mqttConnect();

  randomSeed(analogRead(34));

  lampControl();

  showDisplay();
  //publishLevel();
}


void loop() {
  // put your main code here, to run repeatedly:
  milTime = millis();
  mp0 = ((unsigned long)(milTime / 1000)) % 60;
  if (mp0 != lastMp) {
    mp++;
    if (dCount>0) { dCount--; tone(PIN_BUZZ, 432, 100); }
    if ((level>0) && (dCount==0)) {
      level = 0;
      publishLevel();
      dCount=-1;
      tone(PIN_BUZZ, 200, 1000);
      delay(1000);
    }
    
    if ( (wifiNeedReconnect) && (WiFi.status() != WL_CONNECTED)) { wifiConnTime++; }
    if ( (mqttNeedReconnect) && (!MQTTClient.connected())) { mqttConnTime++; }
    
    if (mp==60) {
      mp=0;
    }
    lastMp=mp0;
  }

  if ( WiFi.status() != WL_CONNECTED) {
    if (!wifiNeedReconnect) {
      Serial.println("Wifi signal lost!");
      wifiConnTime=0;
      wifiNeedReconnect=true;
    }else {
      if ((level<1) && (wifiConnTime>60)) { //Percenként próbálkozik újra!
        wifiConnect();
      }
    }
  }


  if (MQTTClient.connected()) { 
    MQTTClient.loop();
  }else{
    if (!mqttNeedReconnect) {
      Serial.println("MQTT connection lost!");
      mqttConnTime=0;
      mqttNeedReconnect=true;
    }else {
      if ((level<1) && (mqttConnTime>61)) { //Percenként próbálkozik újra!
        mqttConnect();
      }
    }
  }



  if (Serial.available()) {
    String input=Serial.readStringUntil('\n');
    Serial.println(input);
    switch (level) {
      case 1:
        if (input == pinCode) {
          tone(PIN_BUZZ, 2000, 1000);
          delay(1000);
          numA = random(10, 100);
          numB = random(10, 100);
          num3 = numA * numB;
          MQTTClient.publish(MQTT_TOPIC_PINCODE, input.c_str(), true);
          level++;
          publishLevel();
          dCount = 7;
          Serial.println(String(numA) + " * " + String(numB) + " = ? (" + String(numA * numB) + ")");
        }
        break;
      case 2:
        if (input.toInt() == (numA * numB)) {
          tone(PIN_BUZZ, 2000, 1000);
          delay(1000);
          num3 = random(100000, 999999);
          level++;
          publishLevel();
          dCount = 7;
          Serial.println(String(num3));

        }
        break;
      case 3:
        if (input.toInt() == num3) {
          tone(PIN_BUZZ, 2000, 1000);
          delay(1000);
          level++;
          publishLevel();
          dCount = 7;
          Serial.println("oktatási azonosító?");
        }
        break;
      case 4:
        if (input.length() == 11) {
          dCount = -1;
          tone(PIN_BUZZ, 2000, 2000);
          level = 0;
          publishLevel();
        }
        break;
      default:
        int newLevel = input.toInt();
        if ((newLevel>=-1) && (newLevel<=4)) {
          level=newLevel;
          publishLevel();
        }
        break;
    }
/*
*/
  }

  //tone(PIN_BUZZ, 440, 2000);
  if (digitalRead(PIN_PIR)==HIGH) {
    if (level==0) {
      level++;
      publishLevel();
      dCount = 5;
      Serial.println("PIR sensor");
    }
  }

}

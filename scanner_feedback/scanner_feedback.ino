// =============================================
// School Management System - Arduino Feedback
// =============================================
// Pins:  Yellow LED = 5  |  Green LED = 9
//        Red LED = 11    |  Buzzer = 13
// =============================================
// Protocol:
//   Receives '1' over Serial -> SUCCESS (Green + short beep)
//   Receives '0' over Serial -> FAILURE (Red + long beep)
//   Idle state               -> Yellow stays ON
// =============================================

const int PIN_YELLOW = 5;
const int PIN_GREEN  = 9;
const int PIN_RED    = 11;
const int PIN_BUZZER = 13;

void allOff() {
  digitalWrite(PIN_YELLOW, LOW);
  digitalWrite(PIN_GREEN, LOW);
  digitalWrite(PIN_RED, LOW);
  digitalWrite(PIN_BUZZER, LOW);
}

void setup() {
  Serial.begin(9600);

  pinMode(PIN_YELLOW, OUTPUT);
  pinMode(PIN_GREEN, OUTPUT);
  pinMode(PIN_RED, OUTPUT);
  pinMode(PIN_BUZZER, OUTPUT);

  // Boot up: all OFF then Yellow ON (neutral/idle)
  allOff();
  digitalWrite(PIN_YELLOW, HIGH);
}

void loop() {
  // Only act when data arrives over Serial
  if (Serial.available() > 0) {
    char cmd = Serial.read();

    // Flush any extra characters in the buffer
    while (Serial.available() > 0) {
      Serial.read();
    }

    if (cmd == '1') {
      // ---- SUCCESS: Green LED + short beep ----
      allOff();
      digitalWrite(PIN_GREEN, HIGH);
      digitalWrite(PIN_BUZZER, HIGH);
      delay(200);
      digitalWrite(PIN_BUZZER, LOW);
      // Green stays ON permanently after success
    }
    else if (cmd == '0') {
      // ---- FAILURE: Red LED + long beep ----
      allOff();
      digitalWrite(PIN_RED, HIGH);
      digitalWrite(PIN_BUZZER, HIGH);
      delay(1500);
      digitalWrite(PIN_BUZZER, LOW);
      delay(500);
      // Return to neutral (yellow)
      allOff();
      digitalWrite(PIN_YELLOW, HIGH);
    }
    else if (cmd == '2') {
      // ---- LOGOUT: Back to neutral ----
      allOff();
      digitalWrite(PIN_YELLOW, HIGH);
    }

    // Send acknowledgment back to Python
    Serial.println("OK");
  }
}

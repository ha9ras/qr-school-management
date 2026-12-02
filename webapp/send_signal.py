import serial
import sys
import time

def send_to_arduino(signal):
    try:
        arduino = serial.Serial(port='COM3', baudrate=9600, timeout=1)
        time.sleep(2)
        arduino.write(signal.encode('utf-8'))
        print(f"Sent '{signal}' to Arduino on COM3")
        time.sleep(2)
        arduino.close()
    except Exception as e:
        print(f"Error: {e}")

if __name__ == "__main__":
    if len(sys.argv) > 1:
        send_to_arduino(sys.argv[1])

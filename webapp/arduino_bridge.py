"""
=============================================
Arduino Bridge - Background Listener
=============================================
This script runs in the background and keeps the
Arduino serial connection open. It watches for
signal files dropped by PHP and sends the command
to the Arduino instantly (no reboot delay).

Usage:  py arduino_bridge.py
Stop:   Ctrl+C
=============================================
"""

import serial
import time
import os
import sys

# =============================================
# CONFIGURATION
# =============================================
COM_PORT = 'COM3'
BAUD_RATE = 9600
SIGNAL_FILE = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'arduino_signal.txt')

def main():
    print("=" * 50)
    print("  Arduino Bridge - School Management System")
    print("=" * 50)
    print(f"  Port: {COM_PORT}")
    print(f"  Signal File: {SIGNAL_FILE}")
    print("=" * 50)

    # Connect to Arduino
    try:
        arduino = serial.Serial(port=COM_PORT, baudrate=BAUD_RATE, timeout=1)
        print(f"\n[OK] Connected to Arduino on {COM_PORT}")
        print("[OK] Waiting for Arduino to boot...")
        time.sleep(2)  # Only wait ONCE on startup
        print("[OK] Arduino is ready!")
        print("[..] Listening for login signals...\n")
    except serial.SerialException as e:
        print(f"\n[ERROR] Cannot connect to Arduino on {COM_PORT}")
        print(f"        Reason: {e}")
        print(f"        Make sure the Arduino is plugged in and the Serial Monitor is CLOSED.")
        sys.exit(1)

    # Clean up any old signal file
    if os.path.exists(SIGNAL_FILE):
        os.remove(SIGNAL_FILE)

    # Main loop: watch for signal files
    try:
        while True:
            if os.path.exists(SIGNAL_FILE):
                try:
                    with open(SIGNAL_FILE, 'r') as f:
                        signal = f.read().strip()
                    
                    # Delete the file immediately
                    os.remove(SIGNAL_FILE)

                    if signal in ('0', '1'):
                        arduino.write(signal.encode('utf-8'))
                        
                        if signal == '1':
                            print(f"[{time.strftime('%H:%M:%S')}] >>> SUCCESS signal sent (Green LED + beep)")
                        else:
                            print(f"[{time.strftime('%H:%M:%S')}] >>> FAILURE signal sent (Red LED + long beep)")
                        
                        # Wait for Arduino acknowledgment
                        time.sleep(0.1)
                        if arduino.in_waiting > 0:
                            response = arduino.readline().decode('utf-8').strip()
                            print(f"[{time.strftime('%H:%M:%S')}]     Arduino responded: {response}")
                    else:
                        print(f"[{time.strftime('%H:%M:%S')}] [WARN] Unknown signal: {signal}")
                
                except Exception as e:
                    print(f"[{time.strftime('%H:%M:%S')}] [ERROR] {e}")

            # Small sleep to avoid hammering the CPU
            time.sleep(0.1)

    except KeyboardInterrupt:
        print("\n\n[STOP] Bridge shutting down...")
        arduino.close()
        print("[OK] Arduino disconnected. Goodbye!")

if __name__ == "__main__":
    main()

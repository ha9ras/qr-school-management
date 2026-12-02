import qrcode
import os

def generate_qrs():
    # Define the QR code strings that match the dummy data in schema.sql
    qr_data = [
        "TCH001_QR", "TCH002_QR",
        "STU001_QR", "STU002_QR", "STU003_QR", "STU004_QR", "STU005_QR"
    ]

    # Create a directory to save the images
    output_dir = "qr_codes"
    os.makedirs(output_dir, exist_ok=True)

    print(f"Generating {len(qr_data)} QR codes...")

    for data in qr_data:
        # Create the QR code
        qr = qrcode.QRCode(
            version=1,
            error_correction=qrcode.constants.ERROR_CORRECT_H,
            box_size=10,
            border=4,
        )
        qr.add_data(data)
        qr.make(fit=True)

        # Create an image from the QR Code instance
        img = qr.make_image(fill_color="black", back_color="white")

        # Save it
        filename = os.path.join(output_dir, f"{data}.png")
        img.save(filename)
        print(f"Saved: {filename}")

    print("Done! You can now print these images or scan them from your screen.")

if __name__ == "__main__":
    generate_qrs()

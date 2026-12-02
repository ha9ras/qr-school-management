<?php
require_once 'config.php';

// Fetch all classes for the dropdown
$classes = [];
$stmt = $conn->prepare("SELECT c.class_id, sub.subject_name FROM Classes c JOIN Subjects sub ON c.subject_id = sub.subject_id");
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $classes[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="School Management System - Login with QR Code or credentials">
    <title>School Management System - Login</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-container">

            <!-- Header -->
            <div class="login-header">
                <div class="logo">🎓</div>
                <h1>School Management System</h1>
                <p>Scan your QR code or enter your credentials to continue</p>
            </div>

            <!-- Login Card -->
            <div class="login-card">

                <!-- Class Selection Dropdown -->
                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="class_select">📍 Select Classroom</label>
                    <select id="class_select" style="width:100%; padding:14px 16px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-primary); color:var(--text-primary); font-size:15px; cursor:pointer;">
                        <option value="">Teacher Login (No class needed)</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['class_id']; ?>">
                                <?php echo htmlspecialchars($c['subject_name'] . ' (' . $c['class_id'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Tabs -->
                <div class="login-tabs">
                    <button class="login-tab active" id="tab-qr" onclick="switchTab('qr')">📷 Scan QR Code</button>
                    <button class="login-tab" id="tab-manual" onclick="switchTab('manual')">✏️ Manual Login</button>
                </div>

                <!-- QR Scanner Section -->
                <div class="scanner-section" id="section-qr">
                    <div id="qr-reader"></div>
                    <p class="scanner-hint">Hold your QR code in front of the camera</p>
                </div>

                <!-- Manual Login Section -->
                <div class="manual-section" id="section-manual">
                    <form id="manual-form" onsubmit="handleManualLogin(event)">
                        <div class="form-group">
                            <label for="user_id">Your ID</label>
                            <input type="text" id="user_id" name="user_id" placeholder="e.g. STU001 or TCH001" required>
                        </div>
                        <div class="form-group">
                            <label for="user_name">Your Name (optional)</label>
                            <input type="text" id="user_name" name="user_name" placeholder="e.g. Alice Johnson">
                        </div>
                        <button type="submit" class="btn-primary" id="login-btn">Sign In</button>
                    </form>
                </div>

                <!-- Status Message -->
                <div class="login-status" id="login-status"></div>
            </div>
        </div>
    </div>

    <script>
        // ==========================================
        // Tab Switching
        // ==========================================
        let scanner = null;

        function switchTab(tab) {
            const qrTab = document.getElementById('tab-qr');
            const manualTab = document.getElementById('tab-manual');
            const qrSection = document.getElementById('section-qr');
            const manualSection = document.getElementById('section-manual');

            if (tab === 'qr') {
                qrTab.classList.add('active');
                manualTab.classList.remove('active');
                qrSection.style.display = 'block';
                manualSection.style.display = 'none';
                startScanner();
            } else {
                manualTab.classList.add('active');
                qrTab.classList.remove('active');
                manualSection.style.display = 'block';
                qrSection.style.display = 'none';
                stopScanner();
            }
        }

        // ==========================================
        // QR Code Scanner (using laptop webcam)
        // ==========================================
        function startScanner() {
            if (scanner) return;

            scanner = new Html5Qrcode("qr-reader");
            scanner.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                    aspectRatio: 1.0
                },
                onScanSuccess,
                onScanError
            ).catch(err => {
                // If environment camera fails, try any available camera
                scanner.start(
                    { facingMode: "user" },
                    {
                        fps: 10,
                        qrbox: { width: 250, height: 250 },
                        aspectRatio: 1.0
                    },
                    onScanSuccess,
                    onScanError
                ).catch(err2 => {
                    showStatus('Camera not available. Please use Manual Login.', 'error');
                    console.error('Camera error:', err2);
                });
            });
        }

        function stopScanner() {
            if (scanner) {
                scanner.stop().then(() => {
                    scanner = null;
                }).catch(err => console.log(err));
            }
        }

        function onScanSuccess(decodedText) {
            const classId = document.getElementById('class_select').value;
            
            // Stop the scanner immediately after a successful scan
            stopScanner();

            showStatus('QR Code detected! Logging in...', 'success');

            // Send the scanned QR code to the PHP API
            fetch('login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'qr=' + encodeURIComponent(decodedText) + '&class_id=' + encodeURIComponent(classId)
            })
            .then(res => res.json())
            .then(data => handleLoginResponse(data))
            .catch(err => showStatus('Server error. Please try again.', 'error'));
        }

        function onScanError(errorMessage) {
            // Silently ignore scan errors (they fire constantly while scanning)
        }

        // ==========================================
        // Manual Login
        // ==========================================
        function handleManualLogin(event) {
            event.preventDefault();

            const userId = document.getElementById('user_id').value.trim();
            const userName = document.getElementById('user_name').value.trim();
            const classId = document.getElementById('class_select').value;
            const btn = document.getElementById('login-btn');

            btn.textContent = 'Signing in...';
            btn.disabled = true;

            fetch('login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'user_id=' + encodeURIComponent(userId) + '&user_name=' + encodeURIComponent(userName) + '&class_id=' + encodeURIComponent(classId)
            })
            .then(res => res.json())
            .then(data => {
                handleLoginResponse(data);
                btn.textContent = 'Sign In';
                btn.disabled = false;
            })
            .catch(err => {
                showStatus('Server error. Is XAMPP running?', 'error');
                btn.textContent = 'Sign In';
                btn.disabled = false;
            });
        }

        // ==========================================
        // Handle Login Response
        // ==========================================
        function handleLoginResponse(data) {
            if (data.success) {
                showStatus('✅ Welcome, ' + data.user_name + '! Redirecting...', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1200);
            } else {
                const msg = data.message ? '❌ ' + data.message : '❌ Invalid QR Code or Credentials. Please try again.';
                showStatus(msg, 'error');
                // Restart scanner after a failed attempt
                setTimeout(() => startScanner(), 2000);
            }
        }

        function showStatus(message, type) {
            const el = document.getElementById('login-status');
            el.textContent = message;
            el.className = 'login-status ' + type;
        }

        // ==========================================
        // Initialize scanner on page load
        // ==========================================
        window.addEventListener('load', () => {
            startScanner();
        });
    </script>
</body>
</html>

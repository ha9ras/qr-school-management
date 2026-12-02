<?php
// ==========================================
// Logout
// ==========================================
session_start();
session_unset();
session_destroy();

// Signal Arduino to go back to yellow (neutral)
$script = '"' . __DIR__ . '/send_signal.py"';
pclose(popen('start /B py ' . $script . ' 2', 'r'));

header('Location: index.php');
exit;
?>

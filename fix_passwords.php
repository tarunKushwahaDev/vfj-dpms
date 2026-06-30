<?php
// Password fix utility - run once, then delete
require_once __DIR__ . '/config/database.php';

$db = getDB();
$newHash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 12]);

// Update all user passwords to 'password'
$stmt = $db->prepare("UPDATE users SET password_hash = ?");
$stmt->execute([$newHash]);

echo "<h2>Password Reset Successful</h2>";
echo "<p>All user accounts have been reset to password: <strong>password</strong></p>";
echo "<p>Hash generated: <code>" . htmlspecialchars($newHash) . "</code></p>";
echo "<p>Verification: " . (password_verify('password', $newHash) ? '<span style="color:green">PASS</span>' : '<span style="color:red">FAIL</span>') . "</p>";
echo "<br><a href='/vehicle_factory/modules/authentication/login.php'>Go to Login Page</a>";
echo "<br><br><strong style='color:red'>DELETE THIS FILE after successful login!</strong>";
?>

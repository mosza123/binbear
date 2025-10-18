<?php
// Final test for registration
require_once 'config.php';

echo "<h2>ทดสอบการสมัครสมาชิกขั้นสุดท้าย</h2>";

// Generate unique data
$timestamp = time();
$unique_id = $timestamp . rand(100, 999);

// Test with completely unique data
echo "<h3>ทดสอบข้อมูลใหม่ที่ไม่ซ้ำกัน</h3>";
$_POST = array(
    'register' => '1',
    'username' => 'testuser_' . $unique_id,
    'password' => 'testpass123',
    'fullname' => 'Test User ' . $unique_id,
    'phone' => '080' . substr($unique_id, -7),
    'email' => 'test' . $unique_id . '@example.com'
);

echo "ข้อมูลที่ใช้ทดสอบ:<br>";
echo "Username: " . $_POST['username'] . "<br>";
echo "Email: " . $_POST['email'] . "<br>";
echo "Phone: " . $_POST['phone'] . "<br><br>";

ob_start();
include 'register.php';
$output = ob_get_clean();

echo "ผลลัพธ์: " . (strpos($output, 'Fatal error') !== false ? 'มี Fatal Error' : 'ไม่มี Fatal Error') . "<br>";
echo "Message: " . (isset($message) ? $message : 'ไม่มีข้อความ') . "<br>";
echo "Type: " . (isset($message_type) ? $message_type : 'ไม่ระบุ') . "<br><br>";

if (isset($message_type) && $message_type === 'success') {
    echo "<strong style='color: green;'>✅ การสมัครสมาชิกสำเร็จ!</strong><br>";
} elseif (isset($message_type) && $message_type === 'error') {
    echo "<strong style='color: red;'>❌ เกิดข้อผิดพลาด: " . htmlspecialchars($message) . "</strong><br>";
}
?>
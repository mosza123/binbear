<?php
// Debug and test registration scenarios
require_once 'config.php';

echo "<h2>ทดสอบการสมัครสมาชิก - Debug</h2>";

// Test Case 1: Empty username
echo "<h3>Test 1: ชื่อผู้ใช้ว่างเปล่า</h3>";
$_POST = array(
    'register' => '1',
    'username' => '',
    'password' => 'testpass123',
    'fullname' => 'Test User',
    'phone' => '0801234567',
    'email' => 'test@test.com'
);

ob_start();
include 'register.php';
$output = ob_get_clean();
echo "ผลลัพธ์: " . (strpos($output, 'Fatal error') !== false ? 'มี Fatal Error' : 'ไม่มี Fatal Error') . "<br>";
echo "Message: " . (isset($message) ? $message : 'ไม่มีข้อความ') . "<br><br>";

// Test Case 2: Very short username
echo "<h3>Test 2: ชื่อผู้ใช้สั้นเกินไป</h3>";
$_POST = array(
    'register' => '1', 
    'username' => 'ab',
    'password' => 'testpass123',
    'fullname' => 'Test User 2',
    'phone' => '0801234568',
    'email' => 'test2@test.com'
);

ob_start();
include 'register.php';
$output = ob_get_clean();
echo "ผลลัพธ์: " . (strpos($output, 'Fatal error') !== false ? 'มี Fatal Error' : 'ไม่มี Fatal Error') . "<br>";
echo "Message: " . (isset($message) ? $message : 'ไม่มีข้อความ') . "<br><br>";

// Test Case 3: Valid registration
echo "<h3>Test 3: ข้อมูลถูกต้อง</h3>";
$_POST = array(
    'register' => '1',
    'username' => 'testuser_' . time(),
    'password' => 'testpass123', 
    'fullname' => 'Test User Valid',
    'phone' => '0801234569',
    'email' => 'testvalid@test.com'
);

ob_start();
include 'register.php';
$output = ob_get_clean();
echo "ผลลัพธ์: " . (strpos($output, 'Fatal error') !== false ? 'มี Fatal Error' : 'ไม่มี Fatal Error') . "<br>";
echo "Message: " . (isset($message) ? $message : 'ไม่มีข้อความ') . "<br><br>";

// Test Case 4: Duplicate username
echo "<h3>Test 4: ชื่อผู้ใช้ซ้ำ</h3>";
$_POST = array(
    'register' => '1',
    'username' => 'testuser_' . (time() - 1), // Same as previous test
    'password' => 'testpass123',
    'fullname' => 'Test User Duplicate',
    'phone' => '0801234570',
    'email' => 'testdup@test.com'
);

ob_start();
include 'register.php';
$output = ob_get_clean();
echo "ผลลัพธ์: " . (strpos($output, 'Fatal error') !== false ? 'มี Fatal Error' : 'ไม่มี Fatal Error') . "<br>";
echo "Message: " . (isset($message) ? $message : 'ไม่มีข้อความ') . "<br><br>";

echo "<p>การทดสอบเสร็จสิ้น</p>";
?>
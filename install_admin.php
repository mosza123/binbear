<?php
// install_admin.php
require_once 'config.php';

$username = 'admin';
$password = 'admin123'; // เปลี่ยนได้
$hash = password_hash($password, PASSWORD_DEFAULT);
$roleSql = $conn->query("SELECT role_id FROM roles WHERE role_name='Admin' LIMIT 1");
$role = $roleSql->fetch_assoc();
$role_id = $role['role_id'];

$stmt = $conn->prepare("INSERT INTO users (username, password, role_id, full_name, email) VALUES (?, ?, ?, ?, ?)");
$fn = 'Administrator';
$email = 'admin@example.com';
$stmt->bind_param('ssiss', $username, $hash, $role_id, $fn, $email);
if($stmt->execute()){
    echo "Admin created. username: $username password: $password\n";
} else {
    echo "Already exists or error: " . $stmt->error;
}
?>

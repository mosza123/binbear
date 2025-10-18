<?php
// functions.php
require_once 'config.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user() {
    if(!is_logged_in()) return null;
    global $conn;
    $id = intval($_SESSION['user_id']);
    $stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id=r.role_id WHERE u.user_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}

function require_login() {
    if(!is_logged_in()){
        header('Location: login.php');
        exit;
    }
}

function is_admin() {
    $u = current_user();
    return $u && $u['role_name'] === 'Admin';
}
?>

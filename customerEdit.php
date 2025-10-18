<?php
require_once 'config.php';
require_once 'functions.php';
$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM customers WHERE user_id = ?");
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    $customer = [
        'customer_id' => $user['user_id'],
        'full_name' => $user['full_name'] ?? '',
        'email' => $user['email'] ?? '',
        'phone' => ''
    ];
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    if (empty($full_name) || empty($email)) {
        $error = "กรุณากรอกชื่อ-นามสกุลและอีเมลให้ครบถ้วน";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "รูปแบบอีเมลไม่ถูกต้อง";
    } else {
        // ตรวจสอบว่ามีข้อมูลใน customers table หรือไม่
        $check_stmt = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ?");
        $check_stmt->bind_param("i", $user['user_id']);
        $check_stmt->execute();
        $customer_data = $check_stmt->get_result()->fetch_assoc();
        $exists = (bool)$customer_data;
        $check_stmt->close();
        
        if ($exists) {
            // UPDATE ข้อมูล
            $stmt = $conn->prepare("UPDATE customers SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
            $stmt->bind_param("sssi", $full_name, $email, $phone, $user['user_id']);
            if ($stmt->execute()) {
                $_SESSION['user']['full_name'] = $full_name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phone'] = $phone;
                
                // Redirect กลับ index.php พร้อม success message
                header("Location: index.php?profile_updated=1");
                exit;
            } else {
                $error = "เกิดข้อผิดพลาดในการอัพเดทข้อมูล: " . $conn->error;
            }
        } else {
            // INSERT ข้อมูลใหม่
            $stmt = $conn->prepare("INSERT INTO customers (user_id, full_name, email, phone) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user['user_id'], $full_name, $email, $phone);
            if ($stmt->execute()) {
                $_SESSION['user']['full_name'] = $full_name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phone'] = $phone;
                
                // Redirect กลับ index.php พร้อม success message
                header("Location: index.php?profile_updated=1");
                exit;
            } else {
                $error = "เกิดข้อผิดพลาดในการเพิ่มข้อมูล: " . $conn->error;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขโปรไฟล์ - Simple Hotel</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <span class="ml-2 text-xl font-bold text-gray-800">Simple Hotel</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-700 hover:text-indigo-600 font-medium">หน้าหลัก</a>
                    <a href="rooms.php" class="text-gray-700 hover:text-indigo-600 font-medium">ห้องพัก</a>
                    <?php if (is_admin()): ?>
                        <a href="admin/dashboard.php" class="text-gray-700 hover:text-indigo-600 font-medium">แอดมิน</a>
                    <?php endif; ?>
                    <a href="my_bookings.php" class="text-gray-700 hover:text-indigo-600 font-medium">การจองของฉัน</a>
                    <span class="text-gray-600">สวัสดี, <?php echo htmlspecialchars($customer['full_name'] ?? $user['full_name']); ?></span>
                    <a href="logout.php" class="bg-red-500 text-white px-3 py-2 rounded-lg hover:bg-red-600 transition text-sm">ออกจากระบบ</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center mb-6">
                <svg class="w-6 h-6 text-indigo-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                <h1 class="text-2xl font-bold text-gray-800">แก้ไขข้อมูลส่วนตัว</h1>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 animate-pulse">
                    <svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                    </svg>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        ชื่อ-นามสกุล <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="full_name" 
                           value="<?php echo htmlspecialchars($customer['full_name']); ?>" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                           required 
                           placeholder="กรุณากรอกชื่อ-นามสกุล">
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        อีเมล <span class="text-red-500">*</span>
                    </label>
                    <input type="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($customer['email']); ?>" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                           required 
                           placeholder="example@email.com">
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">เบอร์โทรศัพท์</label>
                    <input type="tel" 
                           name="phone" 
                           value="<?php echo htmlspecialchars($customer['phone']); ?>" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                           placeholder="08x-xxx-xxxx">
                </div>
                
                <div class="flex flex-col sm:flex-row gap-4 pt-4">
                    <a href="index.php" 
                       class="flex-1 bg-gray-500 text-white text-center py-2 px-4 rounded-lg hover:bg-gray-600 transition font-medium">
                        กลับหน้าหลัก
                    </a>
                    <button type="submit" 
                            class="flex-1 bg-indigo-600 text-white text-center py-2 px-4 rounded-lg hover:bg-indigo-700 transition font-medium">
                        <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        อัพเดทข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>

    <footer class="bg-gray-800 text-white py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2025 Simple Hotel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Auto-hide error/success messages (ถ้ามี)
        setTimeout(function() {
            const successMsg = document.querySelector('.bg-green-100');
            const errorMsg = document.querySelector('.bg-red-100');
            if (successMsg || errorMsg) {
                const msg = successMsg || errorMsg;
                msg.style.transition = 'opacity 0.5s';
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            }
        }, 5000);
    </script>
</body>
</html>
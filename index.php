<?php
require_once 'config.php';
require_once 'functions.php';
$user = current_user();

// ดึงข้อมูลจากตาราง customers โดยใช้ prepared statement เพื่อป้องกัน SQL Injection
$customer = null;
if ($user) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE user_id = ?");
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // ถ้าไม่มีข้อมูลใน customers ให้ใช้ข้อมูลจาก session
    if (!$customer) {
        $customer = [
            'customer_id' => $user['user_id'],
            'full_name' => $user['full_name'] ?? '',
            'email' => $user['email'] ?? '',
            'phone' => ''
        ];
    }
}

$res = $conn->query("SELECT r.*, rt.type_name FROM rooms r LEFT JOIN room_types rt ON r.room_type_id=rt.room_type_id LIMIT 8");

// ตรวจสอบ URL parameter สำหรับ success message
$profile_updated = isset($_GET['profile_updated']) && $_GET['profile_updated'] == '1';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าแรก - Hotel Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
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
                    <a href="rooms.php" class="text-gray-700 hover:text-indigo-600 font-medium">ห้องพัก</a>
                    <?php if ($user): ?>
                        <a href="my_bookings.php" class="text-gray-700 hover:text-indigo-600 font-medium">การจองของฉัน</a>
                        <?php if (is_admin()): ?>
                            <a href="admin/dashboard.php" class="text-gray-700 hover:text-indigo-600 font-medium">แอดมิน</a>
                        <?php endif; ?>
                        <span class="text-gray-600">สวัสดี, <?php echo htmlspecialchars($customer['full_name'] ?? $user['full_name'] ?? 'ผู้ใช้'); ?></span>
                        
                        <!-- ปุ่มแก้ไขข้อมูลส่วนตัว (แสดงเฉพาะผู้ใช้ทั่วไป) -->
                        <?php if ($user && !is_admin()): ?>
                            <a href="customerEdit.php" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition flex items-center space-x-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                </svg>
                                <span>แก้ไขโปรไฟล์</span>
                            </a>
                        <?php endif; ?>
                        
                        <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition">ออกจากระบบ</a>
                    <?php else: ?>
                        <a href="login.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">เข้าสู่ระบบ</a>
                        <a href="register.php" class="border border-indigo-600 text-indigo-600 px-4 py-2 rounded-lg hover:bg-indigo-50 transition">สมัครสมาชิก</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Success Message -->
    <?php if ($profile_updated): ?>
    <div id="success-message" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 mx-4 mt-4 animate-pulse">
        <svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
        </svg>
        อัพเดทข้อมูลส่วนตัวเรียบร้อยแล้ว
    </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-5xl font-bold mb-4">ยินดีต้อนรับสู่ Simple Hotel</h1>
            <p class="text-xl mb-8">ประสบการณ์การพักผ่อนที่ยอดเยี่ยม พร้อมบริการที่น่าประทับใจ</p>
            <a href="rooms.php" class="inline-block bg-white text-indigo-600 px-8 py-3 rounded-full font-semibold hover:bg-gray-100 transform hover:scale-105 transition">
                เลือกห้องพัก
            </a>
        </div>
    </div>

    <!-- Rooms Section -->
    <div class="max-w-7xl mx-auto px-4 py-16">
        <h2 class="text-3xl font-bold text-gray-800 mb-8 text-center">ห้องพักของเรา</h2>
        
        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php while ($row = $res->fetch_assoc()): ?>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition transform hover:-translate-y-1">
                <div class="relative h-48">
                    <?php if ($row['image'] && file_exists(__DIR__ . '/admin/uploads/' . basename($row['image']))): ?>
                        <img src="/hotel-project/admin/uploads/<?php echo htmlspecialchars(basename($row['image'])); ?>" alt="Room <?php echo htmlspecialchars($row['room_number']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="absolute inset-0 flex items-center justify-center bg-gray-200">
                            <svg class="w-20 h-20 text-gray-400 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                        </div>
                    <?php endif; ?>
                    <div class="absolute top-4 right-4">
                        <span class="<?php echo $row['status'] == 'available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> px-3 py-1 rounded-full text-xs font-semibold">
                            <?php echo $row['status'] == 'available' ? 'ว่าง' : 'ไม่ว่าง'; ?>
                        </span>
                    </div>
                </div>
                <div class="p-5">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xl font-bold text-gray-800">ห้อง <?php echo htmlspecialchars($row['room_number']); ?></h3>
                        <span class="<?php echo $row['status'] == 'available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> px-3 py-1 rounded-full text-xs font-semibold">
                            <?php echo $row['status'] == 'available' ? 'ว่าง' : 'ไม่ว่าง'; ?>
                        </span>
                    </div>
                    <p class="text-gray-600 mb-3"><?php echo htmlspecialchars($row['type_name']); ?></p>
                    <p class="text-2xl font-bold text-indigo-600 mb-4"><?php echo number_format($row['price'], 0); ?> ฿<span class="text-sm text-gray-500">/คืน</span></p>
                    <a href="room_detail.php?id=<?php echo $row['room_id']; ?>" 
                       class="block w-full bg-indigo-600 text-white text-center py-2 rounded-lg hover:bg-indigo-700 transition font-medium">
                        ดูรายละเอียด
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <div class="text-center mt-10">
            <a href="rooms.php" class="inline-block bg-gray-800 text-white px-8 py-3 rounded-lg hover:bg-gray-900 transition font-semibold">
                ดูห้องพักทั้งหมด →
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; 2025 Simple Hotel Management System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Auto-hide success message
        setTimeout(function() {
            const successMsg = document.getElementById('success-message');
            if (successMsg) {
                successMsg.style.transition = 'opacity 0.5s';
                successMsg.style.opacity = '0';
                setTimeout(() => {
                    successMsg.remove();
                    // ลบ URL parameter
                    const url = new URL(window.location);
                    url.searchParams.delete('profile_updated');
                    window.history.replaceState({}, document.title, url.pathname);
                }, 500);
            }
        }, 5000);
    </script>
</body>
</html>
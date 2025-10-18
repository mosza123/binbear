<?php
require_once 'config.php';
require_once 'functions.php';
$user = current_user();
$res = $conn->query("SELECT r.*, rt.type_name, rt.capacity FROM rooms r LEFT JOIN room_types rt ON r.room_type_id=rt.room_type_id ORDER BY r.room_number");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการห้องพัก - Hotel System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <span class="ml-2 text-xl font-bold text-gray-800">Simple Hotel</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-700 hover:text-indigo-600">หน้าแรก</a>
                    <?php if($user): ?>
                        <a href="my_bookings.php" class="text-gray-700 hover:text-indigo-600">การจองของฉัน</a>
                        <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition">ออกจากระบบ</a>
                    <?php else: ?>
                        <a href="login.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">เข้าสู่ระบบ</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-12">
        <div class="mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-2">รายการห้องพัก</h1>
            <p class="text-gray-600">เลือกห้องที่เหมาะกับคุณ</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php while($row = $res->fetch_assoc()): ?>
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2">
                <div class="relative h-56">
                    <?php if($row['image'] && file_exists(__DIR__ . '/admin/uploads/' . basename($row['image']))): ?>
                        <img src="/hotel-project/admin/uploads/<?php echo htmlspecialchars(basename($row['image'])); ?>" alt="Room <?php echo htmlspecialchars($row['room_number']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="absolute inset-0 flex items-center justify-center bg-gray-200">
                            <svg class="w-32 h-32 text-gray-400 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                        </div>
                    <?php endif; ?>
                    <div class="absolute top-4 right-4">
                        <span class="<?php echo $row['status'] == 'available' ? 'bg-green-500' : 'bg-red-500'; ?> text-white px-4 py-2 rounded-full text-sm font-bold shadow-lg">
                            <?php echo $row['status'] == 'available' ? '✓ ว่าง' : '✗ ไม่ว่าง'; ?>
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">ห้อง <?php echo htmlspecialchars($row['room_number']); ?></h2>
                            <p class="text-gray-600 font-medium"><?php echo htmlspecialchars($row['type_name']); ?></p>
                        </div>
                    </div>

                    <div class="flex items-center text-gray-600 mb-4">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span>รองรับ <?php echo $row['capacity']; ?> คน</span>
                    </div>

                    <div class="border-t pt-4 mb-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">ราคา</span>
                            <span class="text-3xl font-bold text-indigo-600"><?php echo number_format($row['price'], 0); ?> ฿</span>
                        </div>
                        <p class="text-sm text-gray-500 text-right">ต่อคืน</p>
                    </div>

                    <a href="room_detail.php?id=<?php echo $row['room_id']; ?>" 
                       class="block w-full bg-indigo-600 text-white text-center py-3 rounded-xl font-semibold hover:bg-indigo-700 transition transform hover:scale-[1.02] shadow-md">
                        ดูรายละเอียด & จอง
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
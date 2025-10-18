<?php
require_once 'config.php';
require_once 'functions.php';
$user = current_user();
$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT r.*, rt.type_name, rt.description as type_desc, rt.capacity FROM rooms r LEFT JOIN room_types rt ON r.room_type_id=rt.room_type_id WHERE r.room_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if(!$res->num_rows){ echo "Room not found"; exit; }
$room = $res->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ห้อง <?php echo htmlspecialchars($room['room_number']); ?> - Hotel System</title>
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
                    <a href="rooms.php" class="text-gray-700 hover:text-indigo-600">← กลับไปรายการห้อง</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-12">
        <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
            <!-- Room Image/Header -->
            <div class="relative h-96">
                <?php if($room['image'] && file_exists(__DIR__ . '/admin/uploads/' . basename($room['image']))): ?>
                    <img src="/hotel-project/admin/uploads/<?php echo htmlspecialchars(basename($room['image'])); ?>" alt="Room <?php echo htmlspecialchars($room['room_number']); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-indigo-400 via-purple-500 to-pink-500">
                        <svg class="w-48 h-48 text-white opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                    </div>
                <?php endif; ?>
                <div class="absolute top-8 left-8">
                    <span class="<?php echo $room['status'] == 'available' ? 'bg-green-500' : 'bg-red-500'; ?> text-white px-6 py-3 rounded-full text-lg font-bold shadow-2xl">
                        <?php echo $room['status'] == 'available' ? '✓ ห้องว่าง' : '✗ ไม่ว่าง'; ?>
                    </span>
                </div>
            </div>

            <div class="p-8 lg:p-12">
                <!-- Room Title -->
                <div class="mb-8">
                    <h1 class="text-5xl font-bold text-gray-800 mb-2">ห้อง <?php echo htmlspecialchars($room['room_number']); ?></h1>
                    <p class="text-2xl text-gray-600"><?php echo htmlspecialchars($room['type_name']); ?></p>
                </div>

                <div class="grid md:grid-cols-3 gap-8 mb-8">
                    <!-- Room Features -->
                    <div class="md:col-span-2">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4">รายละเอียดห้อง</h2>
                        
                        <div class="space-y-4 mb-6">
                            <div class="flex items-center">
                                <div class="bg-indigo-100 p-3 rounded-lg mr-4">
                                    <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">ความจุ</p>
                                    <p class="text-lg font-semibold text-gray-800"><?php echo $room['capacity']; ?> คน</p>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <div class="bg-purple-100 p-3 rounded-lg mr-4">
                                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">ประเภทห้อง</p>
                                    <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($room['type_desc']); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-6">
                            <h3 class="font-bold text-gray-800 mb-3">คำอธิบายเพิ่มเติม</h3>
                            <p class="text-gray-700 leading-relaxed">
                                <?php echo $room['description'] ? nl2br(htmlspecialchars($room['description'])) : 'ห้องพักสะดวกสบาย พร้อมสิ่งอำนวยความสะดวกครบครัน'; ?>
                            </p>
                        </div>
                    </div>

                    <!-- Price & Booking Card -->
                    <div class="md:col-span-1">
                        <div class="bg-gradient-to-br from-indigo-600 to-purple-600 rounded-2xl p-8 text-white shadow-2xl sticky top-4">
                            <p class="text-sm opacity-90 mb-2">ราคาต่อคืน</p>
                            <div class="text-5xl font-bold mb-6"><?php echo number_format($room['price'], 0); ?> ฿</div>
                            
                            <?php if(isset($_SESSION['user_id'])): ?>
                                <?php if($room['status'] == 'available'): ?>
                                    <a href="booking.php?room_id=<?php echo $room['room_id']; ?>" 
                                       class="block w-full bg-white text-indigo-600 text-center py-4 rounded-xl font-bold hover:bg-gray-100 transition transform hover:scale-105 shadow-lg mb-4">
                                        จองห้องนี้เลย
                                    </a>
                                <?php else: ?>
                                    <div class="bg-red-500 text-center py-4 rounded-xl font-bold mb-4">
                                        ห้องไม่ว่าง
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" 
                                   class="block w-full bg-white text-indigo-600 text-center py-4 rounded-xl font-bold hover:bg-gray-100 transition transform hover:scale-105 shadow-lg mb-4">
                                    เข้าสู่ระบบเพื่อจอง
                                </a>
                            <?php endif; ?>

                            <div class="text-sm opacity-90 space-y-2">
                                <p>✓ ยกเลิกฟรีภายใน 24 ชม.</p>
                                <p>✓ ราคารวมภาษีแล้ว</p>
                                <p>✓ ชำระเงินปลอดภัย</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t pt-6">
                    <a href="rooms.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">
                        ← กลับไปดูห้องอื่น
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php
require_once 'functions.php';
require_login();

$user = current_user();
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id <= 0) {
    die("ID การจองไม่ถูกต้อง");
}

// ตรวจสอบว่า booking_id นี้เป็นของผู้ใช้ที่ล็อกอินอยู่
$stmt_cus = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ? LIMIT 1");
$stmt_cus->bind_param("i", $user['user_id']);
$stmt_cus->execute();
$result_cus = $stmt_cus->get_result();
$customer_id = $result_cus->num_rows ? $result_cus->fetch_assoc()['customer_id'] : 0;
$stmt_cus->close();

// แก้ไข: เพิ่ม JOIN กับตาราง rooms เพื่อดึง room_number
$stmt_booking = $conn->prepare("
    SELECT b.*, r.room_number 
    FROM bookings b 
    LEFT JOIN rooms r ON b.room_id = r.room_id 
    WHERE b.booking_id = ? AND b.customer_id = ?
");
$stmt_booking->bind_param("ii", $booking_id, $customer_id);
$stmt_booking->execute();
$booking = $stmt_booking->get_result()->fetch_assoc();
$stmt_booking->close();

if (!$booking) {
    die("ไม่พบการจองนี้หรือคุณไม่มีสิทธิ์ยกเลิก");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // อัปเดตสถานะการจองเป็น cancelled
    $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE booking_id = ?");
    $status = 'cancelled';
    $stmt->bind_param('si', $status, $booking_id);
    
    // อัปเดตสถานะห้องพักเป็น available
    $room_id = $booking['room_id'];
    $stmt_room = $conn->prepare("UPDATE rooms SET status = 'available' WHERE room_id = ?");
    $stmt_room->bind_param("i", $room_id);
    $stmt_room->execute();
    $stmt_room->close();

    if ($stmt->execute()) {
        header('Location: my_bookings.php?message=cancelled');
        exit;
    } else {
        $error = "เกิดข้อผิดพลาดในการยกเลิก: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยกเลิกการจอง | Hotel System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: "Prompt", sans-serif;
        }
        .container {
            max-width: 500px;
            margin-top: 50px;
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .btn-cancel {
            background-color: #dc3545;
            color: white;
        }
        .btn-cancel:hover {
            background-color: #c82333;
        }
        .booking-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header bg-danger text-white text-center">
            <h4>⚠️ ยกเลิกการจอง</h4>
        </div>
        <div class="card-body">
            <p>คุณแน่ใจหรือไม่ว่าต้องการยกเลิกการจองนี้?</p>
            
            <div class="booking-info">
                <p><strong>เลขการจอง:</strong> #<?php echo htmlspecialchars($booking['booking_id']); ?></p>
                <p><strong>ห้องพัก:</strong> <?php echo htmlspecialchars($booking['room_number'] ?? 'N/A'); ?></p>
                <p><strong>เช็คอิน:</strong> <?php echo htmlspecialchars($booking['checkin_date']); ?></p>
                <p><strong>เช็คเอาท์:</strong> <?php echo htmlspecialchars($booking['checkout_date']); ?></p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger mt-3"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" class="mt-4">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-cancel">ยืนยันการยกเลิก</button>
                    <a href="my_bookings.php" class="btn btn-secondary">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
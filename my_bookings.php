<?php
require_once 'functions.php';
require_login();
$user = current_user();

$stmt_cus = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ? LIMIT 1");
$stmt_cus->bind_param("i", $user['user_id']);
$stmt_cus->execute();
$result_cus = $stmt_cus->get_result();
$customer_id = $result_cus->num_rows ? $result_cus->fetch_assoc()['customer_id'] : 0;
$stmt_cus->close();

$stmt_book = $conn->prepare("
    SELECT b.*, r.room_number 
    FROM bookings b 
    LEFT JOIN rooms r ON b.room_id = r.room_id 
    WHERE b.customer_id = ? 
    ORDER BY booking_date DESC
");
$stmt_book->bind_param("i", $customer_id);
$stmt_book->execute();
$bookings = $stmt_book->get_result();
$stmt_book->close();
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>การจองของฉัน | Hotel System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- โหลด Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: "Prompt", sans-serif;
        }
        .card {
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .status {
            font-weight: bold;
            text-transform: capitalize;
        }
        .status.pending { color: #ffc107; }
        .status.confirmed { color: #28a745; }
        .status.cancelled { color: #dc3545; }
    </style>
</head>

<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="#">Hotel System</a>
        <div class="d-flex">
            <a href="index.php" class="btn btn-outline-light btn-sm">หน้าหลัก</a>
            <a href="logout.php" class="btn btn-danger btn-sm ms-2">ออกจากระบบ</a>
        </div>
    </div>
</nav>

<div class="container">
    <h2 class="mb-4 text-center text-primary">🛏️ การจองของฉัน</h2>

    <?php if ($bookings->num_rows > 0): ?>
        <div class="row">
        <?php while ($b = $bookings->fetch_assoc()): ?>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">การจอง #<?php echo $b['booking_id']; ?></h5>
                        <p class="card-text mb-1">ห้องพัก: <strong><?php echo htmlspecialchars($b['room_number']); ?></strong></p>
                        <p class="card-text mb-1">เช็คอิน: <?php echo htmlspecialchars($b['checkin_date']); ?></p>
                        <p class="card-text mb-1">เช็คเอาท์: <?php echo htmlspecialchars($b['checkout_date']); ?></p>
                        <p class="card-text">สถานะ: 
                            <span class="status <?php echo strtolower($b['status']); ?>">
                                <?php echo htmlspecialchars($b['status']); ?>
                            </span>
                        </p>

                        <div class="mt-3">
                            <?php if ($b['status'] == 'pending'): ?>
                                <a href="payment.php?id=<?php echo $b['booking_id']; ?>" class="btn btn-primary btn-sm me-2">
                                    💳 ชำระเงิน
                                </a>
                                <a href="cancel_booking.php?id=<?php echo $b['booking_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('คุณแน่ใจหรือว่าต้องการยกเลิกการจองนี้?');">
                                    ❌ ยกเลิก
                                </a>
                            <?php elseif ($b['status'] == 'confirmed'): ?>
                                <a href="cancel_booking.php?id=<?php echo $b['booking_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('คุณแน่ใจหรือว่าต้องการยกเลิกการจองนี้?');">
                                    ❌ ยกเลิก
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer text-muted small">
                        วันที่จอง: <?php echo htmlspecialchars($b['booking_date']); ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">ยังไม่มีการจองในระบบของคุณ</div>
    <?php endif; ?>
</div>

<footer class="text-center mt-4 py-3 bg-light border-top">
    <small>© 2025 Hotel Management System</small>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
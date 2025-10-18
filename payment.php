<?php
require_once 'functions.php';
require_login();

// ฟังก์ชันส่งอีเมล
if (!function_exists('send_payment_confirmation_email')) {
    function send_payment_confirmation_email($to, $booking_id, $amount, $customer_name) {
        $subject = "ยืนยันการชำระเงิน - การจอง #{$booking_id}";
        $message = "สวัสดี " . $customer_name . "\n\n";
        $message .= "ระบบของเราได้รับการยืนยันการชำระเงินสำหรับการจองหมายเลข #{$booking_id}\n";
        $message .= "จำนวนเงิน: " . number_format($amount, 2) . " บาท\n";
        $message .= "สถานะการจอง: ยืนยันแล้ว\n\n";
        $message .= "ขอบคุณที่ใช้บริการของเรา!\n\n";
        $message .= "ทีมงาน Hotel System\n";
        $headers = "From: noreply@hotelsystem.com\r\n";
        $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
        return mail($to, $subject, $message, $headers);
    }
}

$id = intval($_GET['id'] ?? 0);

// ดึงข้อมูลการจองพร้อมข้อมูลห้อง
$booking = $conn->query("
    SELECT b.*, r.price, r.room_number, c.email, c.full_name
    FROM bookings b 
    LEFT JOIN rooms r ON b.room_id = r.room_id 
    LEFT JOIN customers c ON b.customer_id = c.customer_id
    WHERE b.booking_id = $id
")->fetch_assoc();

if (!$booking) {
    echo "Booking not found";
    exit;
}

$customer_email = $booking['email'] ?? null;
$customer_name = $booking['full_name'] ?? 'ลูกค้า';

// ประมวลผลฟอร์มการชำระเงิน
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $method = $_POST['method'] ?? '';
    $amount = floatval($booking['total_amount']);

    if (empty($method)) {
        $error = "กรุณาเลือกวิธีการชำระเงิน";
    } else {
        $stmt = $conn->prepare("INSERT INTO payments (booking_id, amount, method, status, payment_date) VALUES (?, ?, ?, 'paid', NOW())");
        
        if (!$stmt) {
            $error = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง: " . $conn->error;
        } else {
            $stmt->bind_param('ids', $id, $amount, $method);

            if ($stmt->execute()) {
                // อัพเดทสถานะการจองเป็น confirmed
                $update_stmt = $conn->prepare("UPDATE bookings SET status='confirmed' WHERE booking_id=?");
                $update_stmt->bind_param('i', $id);
                $update_stmt->execute();
                $update_stmt->close();

                // ส่งอีเมลยืนยันถ้ามี email
                if ($customer_email) {
                    send_payment_confirmation_email($customer_email, $id, $amount, $customer_name);
                }

                header('Location: my_bookings.php?success=1');
                exit;
            } else {
                $error = "เกิดข้อผิดพลาดในการบันทึกการชำระเงิน: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// ข้อมูล PromptPay
$phoneNumber = '0967719114';
$accountNumber = '6203191426';

// คำนวณจำนวนคืน
$checkin = strtotime($booking['checkin_date']);
$checkout = strtotime($booking['checkout_date']);
$nights = intval(($checkout - $checkin) / (60*60*24));
$nights = max(1, $nights);

// ดึงราคาจากฐานข้อมูล (ราคาต่อคืน)
$roomPrice = floatval($booking['price'] ?? 0);
// คำนวณยอดรวม = ราคา × จำนวนคืน
$amount = $roomPrice * $nights;
// ปัดเศษให้ 2 ตำแหน่ง
$amount = round($amount, 2);

// ใช้ PromptPay.io API
$qrCodeUrl = "https://promptpay.io/{$phoneNumber}.png?amount={$amount}";
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>ชำระเงิน | Hotel System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: "Prompt", sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh; 
            padding: 20px;
        }
        .payment-container { 
            background: white; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
        }
        .qr-container { 
            background: #f8f9fa; 
            border-radius: 15px; 
            padding: 20px; 
            text-align: center; 
            display: block; /* เริ่มต้นแสดง */
        }
        .qr-code { 
            max-width: 280px; 
            border: 3px solid #fff; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1); 
        }
        .cash-message { 
            display: none; /* เริ่มต้นซ่อน */
            background: #e9f5e9; 
            border-radius: 15px; 
            padding: 20px; 
            text-align: center; 
            color: #155724; 
            border: 2px solid #28a745; 
        }
        .amount-display { 
            background: linear-gradient(45deg, #28a745, #20c997); 
            color: white; 
            padding: 15px; 
            border-radius: 10px; 
        }
        .bank-info { 
            background: #e3f2fd; 
            border-left: 4px solid #2196f3; 
        }
        .btn-pay { 
            background: linear-gradient(45deg, #28a745, #20c997); 
            border: none; 
            font-weight: 600; 
        }
        .btn-pay:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(40,167,69,0.4); 
        }
        .card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="payment-container p-4">
                    <!-- หัวข้อ -->
                    <div class="text-center mb-4">
                        <h2 class="text-primary mb-2">💳 ชำระเงินการจอง</h2>
                        <h4 class="text-muted">ใบจองที่ #<?php echo htmlspecialchars($booking['booking_id']); ?></h4>
                        <p class="text-info">สวัสดี, <?php echo htmlspecialchars($customer_name); ?>!</p>
                    </div>

                    <!-- ข้อมูลการจอง -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card border-0 border-start border-primary border-5">
                                <div class="card-body">
                                    <h6 class="card-title text-primary">🏨 ห้องพัก</h6>
                                    <p class="mb-1"><strong><?php echo htmlspecialchars($booking['room_number'] ?? 'N/A'); ?></strong></p>
                                    <p class="text-muted small mb-0">เช็คอิน: <?php echo date('d/m/Y', $checkin); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 border-start border-success border-5">
                                <div class="card-body">
                                    <h6 class="card-title text-success">📅 ระยะเวลา</h6>
                                    <p class="mb-1"><?php echo date('d/m/Y', $checkin); ?> - <?php echo date('d/m/Y', $checkout); ?></p>
                                    <p class="text-muted small mb-0"><?php echo $nights; ?> คืน</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ราคาประมาณ -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h6 class="card-title">💰 รายละเอียดราคา</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>ราคาห้องต่อคืน:</span>
                                <strong><?php echo number_format($roomPrice, 2); ?> บาท</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>จำนวนคืน:</span>
                                <strong><?php echo $nights; ?> คืน</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fs-5">
                                <span><strong>ยอดชำระทั้งหมด:</strong></span>
                                <span class="text-success"><strong><?php echo number_format($amount, 2); ?> บาท</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- ยอดชำระ -->
                    <div class="amount-display text-center mb-4">
                        <h3 class="mb-0">💰 ยอดชำระทั้งหมด</h3>
                        <h1 class="display-4 mb-0"><?php echo number_format($amount, 2); ?> ฿</h1>
                        <small class="opacity-75">ชำระภายใน 24 ชั่วโมง</small>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>เกิดข้อผิดพลาด:</strong> <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- PromptPay QR Code -->
                    <div class="qr-container mb-4" id="qrContainer">
                        <h5 class="mb-3">📱 สแกน QR Code ชำระเงิน PromptPay</h5>
                        <div class="mb-3">
                            <img src="<?php echo htmlspecialchars($qrCodeUrl); ?>" 
                                 alt="PromptPay QR Code" 
                                 class="qr-code" 
                                 onerror="this.src='https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=PromptPay'; this.onerror=null;">
                        </div>
                        <div class="bank-info p-3 rounded">
                            <div class="row text-center">
                                <div class="col-6">
                                    <strong>📱 PromptPay</strong><br>
                                    <small class="text-muted">เบอร์โทร</small><br>
                                    <code><?php echo htmlspecialchars($phoneNumber); ?></code>
                                </div>
                                <div class="col-6">
                                    <strong>🏦 กรุงไทย</strong><br>
                                    <small class="text-muted">เลขบัญชี</small><br>
                                    <code><?php echo htmlspecialchars($accountNumber); ?></code>
                                </div>
                            </div>
                            <hr>
                            <small class="text-success">ยอดชำระ: <strong><?php echo number_format($amount, 2); ?> บาท</strong></small>
                        </div>
                        <p class="text-muted small mt-3">ใช้แอปธนาคาร (กรุงไทย, ไทยพาณิชย์, กสิกรไทย ฯลฯ) สแกน QR Code เพื่อชำระเงิน</p>
                    </div>

                    <!-- ข้อความชำระเงินสดที่เคาน์เตอร์ -->
                    <div class="cash-message mb-4" id="cashMessage">
                        <h5 class="mb-3">💵 ชำระเงินสดที่เคาน์เตอร์</h5>
                        <p>กรุณานำยอดเงิน <strong><?php echo number_format($amount, 2); ?> บาท</strong> ไปชำระที่เคาน์เตอร์โรงแรม</p>
                        <p>📍 สถานที่: โรงแรม [hotel-project] ชั้น 1</p>
                        <p>⏰ เปิดบริการ: 08:00 - 20:00 น.</p>
                        <p class="text-warning">**โปรดแสดงหมายเลขการจอง #<?php echo htmlspecialchars($booking['booking_id']); ?> เพื่อยืนยันการชำระ**</p>
                    </div>

                    <!-- ฟอร์มยืนยันการชำระ -->
                    <form method="post" class="mt-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">✅ หลังชำระเงินแล้ว เลือกวิธีแจ้งยืนยัน:</label>
                            <select name="method" class="form-select" id="paymentMethod" required>
                                <option value="">-- เลือกวิธีแจ้งยืนยัน --</option>
                                <option value="promptpay">✅ ชำระผ่าน PromptPay/QR Code แล้ว</option>
                                <option value="cash">💵 ชำระเงินสดที่โรงแรม</option>
                            </select>
                        </div>

                        <div class="alert alert-info mb-4">
                            <strong>📝 หมายเหตุ:</strong> หลังยืนยันการชำระเงิน ระบบจะส่งอีเมลยืนยันไปที่ <?php echo htmlspecialchars($customer_email ?: 'ไม่มีอีเมลในระบบ'); ?>
                        </div>

                        <button type="submit" class="btn btn-pay btn-lg w-100 text-white mb-2">
                            ✓ ยืนยันการชำระเงิน
                        </button>
                    </form>

                    <div class="text-center">
                        <a href="my_bookings.php" class="btn btn-outline-secondary">← กลับไปดูการจอง</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ตรวจสอบการเปลี่ยนแปลงใน select
        document.getElementById('paymentMethod').addEventListener('change', function() {
            const method = this.value;
            const qrContainer = document.getElementById('qrContainer');
            const cashMessage = document.getElementById('cashMessage');

            if (method === 'cash') {
                qrContainer.style.display = 'none'; // ซ่อน QR Code
                cashMessage.style.display = 'block'; // แสดงข้อความชำระเงินสด
            } else {
                qrContainer.style.display = 'block'; // แสดง QR Code
                cashMessage.style.display = 'none'; // ซ่อนข้อความชำระเงินสด
            }
        });
    </script>
</body>
</html>
<?php
require_once 'functions.php';
require_login();
$room_id = intval($_GET['room_id'] ?? 0);
$user = current_user();
$error = '';

// Get room details for display
$stmt_room = $conn->prepare("SELECT * FROM rooms WHERE room_id = ?");
$stmt_room->bind_param("i", $room_id);
$stmt_room->execute();
$room = $stmt_room->get_result()->fetch_assoc();
$stmt_room->close();

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $room_id = intval($_POST['room_id']);
    $checkin = trim($_POST['checkin']);
    $checkout = trim($_POST['checkout']);
    
    // ตรวจสอบข้อมูล user
    if(!$user || !isset($user['user_id'])) {
        $error = "กรุณาเข้าสู่ระบบก่อนทำการจอง";
    } elseif(empty($checkin) || empty($checkout)) {
        $error = "กรุณาเลือกวันที่เช็คอินและเช็คเอาท์";
    } else {
        // Calculate nights
        $d1 = new DateTime($checkin);
        $d2 = new DateTime($checkout);
        $nights = $d2->diff($d1)->days;
        
        if($nights <= 0){ 
            $error = "วันที่ออกต้องหลังวันที่เข้า"; 
    } else {
        // Get price
        $stmt_price = $conn->prepare("SELECT price FROM rooms WHERE room_id = ?");
        $stmt_price->bind_param("i", $room_id);
        $stmt_price->execute();
        $r = $stmt_price->get_result()->fetch_assoc();
        $stmt_price->close();
        $total = $r['price'] * $nights;
        
        // Get or create customer
        $stmt_cus = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ? LIMIT 1");
        $stmt_cus->bind_param("i", $user['user_id']);
        $stmt_cus->execute();
        $cusRes = $stmt_cus->get_result();
        $stmt_cus->close();
        if($cusRes->num_rows) {
            $cus = $cusRes->fetch_assoc()['customer_id'];
        } else {
            // ตรวจสอบว่ามี customer record หรือไม่อีกครั้งก่อน INSERT
            $check_stmt = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ? LIMIT 1");
            $check_stmt->bind_param("i", $user['user_id']);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if($check_result->num_rows > 0) {
                // มีข้อมูลแล้ว ใช้ข้อมูลที่มี
                $cus = $check_result->fetch_assoc()['customer_id'];
                $check_stmt->close();
            } else {
                $check_stmt->close();
                // สร้างข้อมูล customer ใหม่โดยใช้ ON DUPLICATE KEY UPDATE
                $full_name = !empty($user['full_name']) ? $user['full_name'] : 'ลูกค้า';
                $email = !empty($user['email']) ? $user['email'] : null;
                
                try {
                    // สร้าง unique username โดยเช็คว่ามีอยู่แล้วหรือไม่
                    $base_username = 'customer_' . $user['user_id'];
                    $unique_username = $base_username;
                    $counter = 1;
                    
                    // ตรวจสอบ username ซ้ำและสร้างใหม่ถ้าจำเป็น
                    $check_username_stmt = $conn->prepare("SELECT customer_id FROM customers WHERE username = ?");
                    do {
                        $check_username_stmt->bind_param('s', $unique_username);
                        $check_username_stmt->execute();
                        $username_result = $check_username_stmt->get_result();
                        
                        if($username_result->num_rows > 0) {
                            $unique_username = $base_username . '_' . $counter;
                            $counter++;
                        } else {
                            break;
                        }
                    } while($counter < 100); // จำกัดไม่ให้ loop ไม่สิ้นสุด
                    
                    $check_username_stmt->close();
                    
                    $temp_password = password_hash('temp123', PASSWORD_DEFAULT);
                    
                    $stmtc = $conn->prepare("INSERT INTO customers (username, password, user_id, full_name, email) VALUES (?, ?, ?, ?, ?)");
                    $stmtc->bind_param('ssiss', $unique_username, $temp_password, $user['user_id'], $full_name, $email);
                    $stmtc->execute();
                    
                    $cus = $conn->insert_id;
                    if($cus == 0) {
                        // ถ้าเป็นการ update ให้ดึง customer_id
                        $stmtc->close();
                        $get_stmt = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ? LIMIT 1");
                        $get_stmt->bind_param('i', $user['user_id']);
                        $get_stmt->execute();
                        $get_result = $get_stmt->get_result();
                        $cus = $get_result->fetch_assoc()['customer_id'];
                        $get_stmt->close();
                    } else {
                        $stmtc->close();
                    }
                } catch (Exception $e) {
                    $error = "เกิดข้อผิดพลาดในการสร้างข้อมูลลูกค้า: " . $e->getMessage();
                    if (isset($stmtc)) {
                        $stmtc->close();
                    }
                    return;
                }
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO bookings (customer_id,room_id,checkin_date,checkout_date,total_amount,status) VALUES (?,?,?,?,?,?)");
        $st = 'pending';
        $stmt->bind_param('iissds',$cus,$room_id,$checkin,$checkout,$total,$st);
        
        if($stmt->execute()){
            $booking_id = $stmt->insert_id;
            $stmt->close();
            
            $stmt_update = $conn->prepare("UPDATE rooms SET status='booked' WHERE room_id = ?");
            $stmt_update->bind_param("i", $room_id);
            $stmt_update->execute();
            $stmt_update->close();
            
            header('Location: my_bookings.php');
            exit;
        } else {
            $error = $stmt->error;
            $stmt->close();
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จองห้องพัก</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.2em;
            margin-bottom: 10px;
        }
        
        .header i {
            font-size: 3em;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        
        .room-info {
            padding: 20px 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        
        .room-info h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .room-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .room-price {
            font-size: 1.2em;
            font-weight: bold;
            color: #27ae60;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group input[type="date"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #fff;
        }
        
        .form-group input[type="date"]:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 12px 15px;
            border-radius: 8px;
            border-left: 4px solid #e74c3c;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(39, 174, 96, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .back-link {
            text-align: center;
            padding: 20px 30px;
            background: #f8f9fa;
        }
        
        .back-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: color 0.3s ease;
        }
        
        .back-link a:hover {
            color: #2980b9;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                border-radius: 10px;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 1.8em;
            }
            
            .form-container, .room-info {
                padding: 20px;
            }
        }
        
        .nights-info {
            background: #e8f5e8;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
            font-weight: 600;
            color: #27ae60;
        }
    </style>






</head>
<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-calendar-check"></i>
            <h1>จองห้องพัก</h1>
            <?php if($room): ?>
                
                <p>ห้องพัก:  <span> <strong><?php echo htmlspecialchars($room['room_number'] ?? 'ไม่ระบุ'); ?></strong></span></p>
            <?php endif; ?>
        </div>
        
        <div class="room-info">
            <h3><i class="fas fa-info-circle"></i> ข้อมูลห้องพัก</h3>
            <div class="room-details">
                
                <span>ราคาต่อคืน: <strong><?php echo number_format($room['price'] ?? 0); ?> บาท</strong></span>
                <span class="room-price">
                    <i class="fas fa-tag"></i> <?php echo number_format($room['price'] ?? 0); ?> ฿/คืน
                </span>
            </div>
        </div>
        
        <form method="post" class="form-container">
            <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
            
            <?php if(!empty($error)): ?>
                <div class="error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="checkin">
                    <i class="fas fa-sign-in-alt"></i> วันที่เข้าพัก
                </label>
                <input type="date" id="checkin" name="checkin" required 
                       min="<?php echo date('Y-m-d'); ?>" 
                       value="<?php echo $_POST['checkin'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="checkout">
                    <i class="fas fa-sign-out-alt"></i> วันที่ออก
                </label>
                <input type="date" id="checkout" name="checkout" required 
                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                       value="<?php echo $_POST['checkout'] ?? ''; ?>">
            </div>
            
            <?php if($_SERVER['REQUEST_METHOD'] == 'POST' && $nights > 0): ?>
                <div class="nights-info">
                    <i class="fas fa-bed"></i>
                    จำนวนคืน: <?php echo $nights; ?> คืน | รวม: <?php echo number_format(($room['price'] ?? 0) * $nights); ?> บาท
                </div>
            <?php endif; ?>
            
            <button type="submit" class="btn">
                <i class="fas fa-check-circle"></i>
                ยืนยันการจอง
            </button>
        </form>
        
        <div class="back-link">
            <a href="rooms.php">
                <i class="fas fa-arrow-left"></i>
                กลับไปเลือกห้องพัก
            </a>
        </div>
    </div>

    <script>
        // Auto set checkout date to next day
        document.getElementById('checkin').addEventListener('change', function() {
            const checkin = new Date(this.value);
            const checkout = new Date(checkin);
            checkout.setDate(checkout.getDate() + 1);
            document.getElementById('checkout').min = checkout.toISOString().split('T')[0];
            if (!document.getElementById('checkout').value) {
                document.getElementById('checkout').value = checkout.toISOString().split('T')[0];
            }
        });

        // Validate checkout > checkin
        document.getElementById('checkout').addEventListener('change', function() {
            const checkin = document.getElementById('checkin').value;
            const checkout = this.value;
            if (checkin && checkout <= checkin) {
                alert('วันที่ออกต้องหลังวันที่เข้า');
                this.value = '';
            }
        });
    </script>
</body>
</html>
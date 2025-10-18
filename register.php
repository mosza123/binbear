<?php
require_once 'config.php';

$message = '';
$message_type = '';

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    
    // Validation
    if (empty($username) || empty($password)) {
        $message = "กรุณากรอกชื่อผู้ใช้และรหัสผ่าน";
        $message_type = 'error';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $message = "ชื่อผู้ใช้ต้องมีความยาว 3-50 ตัวอักษร";
        $message_type = 'error';
    } elseif (strlen($password) < 6) {
        $message = "รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร";
        $message_type = 'error';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "รูปแบบอีเมลไม่ถูกต้อง";
        $message_type = 'error';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $message = "ชื่อผู้ใช้ควรมีเฉพาะตัวอักษร ตัวเลข และ underscore เท่านั้น";
        $message_type = 'error';
    } else {
        // ตรวจสอบ username ซ้ำ
        if (!empty($email)) {
            // ตรวจสอบทั้ง username และ email
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $email);
        } else {
            // ตรวจสอบเฉพาะ username
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $existing_user = $result->fetch_assoc();
            $stmt->close();
            
            // ตรวจสอบว่าเป็น username หรือ email ที่ซ้ำ
            $check_stmt = $conn->prepare("SELECT username, email FROM users WHERE user_id = ?");
            $check_stmt->bind_param("i", $existing_user['user_id']);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $user_data = $check_result->fetch_assoc();
            $check_stmt->close();
            
            if ($user_data['username'] === $username) {
                $message = "ชื่อผู้ใช้นี้มีการใช้งานแล้ว กรุณาเลือกชื่อผู้ใช้ใหม่";
            } else {
                $message = "อีเมลนี้มีการใช้งานแล้ว กรุณาเลือกอีเมลใหม่";
            }
            $message_type = 'error';
        } else {
            $stmt->close();
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user (กำหนด role_id = 3 สำหรับ Customer)
            // ตั้งค่า NULL สำหรับข้อมูลที่ว่างเปล่า
            $fullname = !empty($fullname) ? $fullname : null;
            $phone = !empty($phone) ? $phone : null;
            $email = !empty($email) ? $email : null;
            
            $stmt = $conn->prepare("INSERT INTO users (username, password, role_id, full_name, phone, email, created_at) VALUES (?, ?, 3, ?, ?, ?, NOW())");
            $stmt->bind_param("sssss", $username, $hashed_password, $fullname, $phone, $email);
            
            try {
                // Extra guard: ensure username is not empty before executing
                if (empty($username)) {
                    throw new Exception('ชื่อผู้ใช้ไม่ถูกต้อง');
                }

                $ok = $stmt->execute();
            } catch (mysqli_sql_exception $mse) {
                // Handle duplicate username/email or other SQL errors gracefully
                $ok = false;
                // Log error minimally to a file (no sensitive data)
                error_log("[register] SQL error: " . $mse->getMessage());
                if (strpos($mse->getMessage(), 'Duplicate entry') !== false && strpos($mse->getMessage(), 'username') !== false) {
                    $message = "ชื่อผู้ใช้นี้ไม่สามารถใช้งานได้ กรุณาเลือกชื่อผู้ใช้ใหม่";
                    $message_type = 'error';
                } else {
                    $message = "เกิดข้อผิดพลาดทางเทคนิค กรุณาลองใหม่ภายหลัง";
                    $message_type = 'error';
                }
            } catch (Exception $e) {
                $ok = false;
                $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                $message_type = 'error';
            }

            if ($ok) {
                // สร้างข้อมูล customer record
                try {
                    $user_id = $conn->insert_id;
                    $customer_stmt = $conn->prepare("INSERT INTO customers (username, password, user_id, full_name, phone, email) VALUES (?, ?, ?, ?, ?, ?)");
                    $customer_stmt->bind_param("ssisss", $username, $hashed_password, $user_id, $fullname, $phone, $email);
                    $customer_stmt->execute();
                    $customer_stmt->close();
                    
                    $message = "สมัครสมาชิกสำเร็จ! กำลังนำคุณไปหน้าเข้าสู่ระบบ...";
                    $message_type = 'success';
                } catch (mysqli_sql_exception $mse) {
                    // Handle customer insert error
                    error_log("[register] Customer insert error: " . $mse->getMessage());
                    $message = "เกิดข้อผิดพลาดในการสร้างข้อมูลลูกค้า กรุณาลองใหม่";
                    $message_type = 'error';
                }
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'login.php';
                    }, 2000);
                </script>";
            } else {
                $message = "เกิดข้อผิดพลาดในการสมัครสมาชิก: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - Hotel System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
        <div class="text-center mb-8">
            <div class="inline-block bg-green-100 p-4 rounded-full mb-4">
                <i class="fas fa-user-plus text-green-600 text-4xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800">สมัครสมาชิก</h1>
            <p class="text-gray-600 mt-2">สร้างบัญชีเพื่อใช้งานระบบโรงแรม</p>
        </div>

        <?php if (!empty($message)): ?>
        <div class="mb-6 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?>">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle text-green-400' : 'fa-exclamation-triangle text-red-400'; ?>"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm <?php echo $message_type === 'success' ? 'text-green-700' : 'text-red-700'; ?>">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label for="username" class="block text-gray-700 font-medium mb-2 flex items-center">
                    <i class="fas fa-user mr-2 text-indigo-500"></i>ชื่อผู้ใช้
                </label>
                <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : ''; ?>" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    placeholder="กรุณากรอกชื่อผู้ใช้">
            </div>

            <div>
                <label for="password" class="block text-gray-700 font-medium mb-2 flex items-center">
                    <i class="fas fa-lock mr-2 text-indigo-500"></i>รหัสผ่าน
                </label>
                <input type="password" id="password" name="password" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    placeholder="กรุณากรอกรหัสผ่าน (อย่างน้อย 6 ตัวอักษร)">
            </div>

            <div>
                <label for="fullname" class="block text-gray-700 font-medium mb-2 flex items-center">
                    <i class="fas fa-user-tag mr-2 text-indigo-500"></i>ชื่อ-นามสกุล
                </label>
                <input type="text" id="fullname" name="fullname" value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    placeholder="กรุณากรอกชื่อ-นามสกุล">
            </div>

            <div>
                <label for="phone" class="block text-gray-700 font-medium mb-2 flex items-center">
                    <i class="fas fa-phone mr-2 text-indigo-500"></i>เบอร์โทรศัพท์
                </label>
                <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    placeholder="กรุณากรอกเบอร์โทรศัพท์">
            </div>

            <div>
                <label for="email" class="block text-gray-700 font-medium mb-2 flex items-center">
                    <i class="fas fa-envelope mr-2 text-indigo-500"></i>อีเมล
                </label>
                <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    placeholder="example@email.com">
            </div>

            <button type="submit" name="register"
                class="w-full bg-indigo-600 text-white py-3 rounded-lg font-semibold hover:bg-indigo-700 transform hover:scale-[1.02] transition-all duration-200 shadow-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 flex items-center justify-center">
                <i class="fas fa-user-plus mr-2"></i>สมัครสมาชิก
            </button>
        </form>

        <div class="mt-6 text-center">
            <p class="text-gray-600">มีบัญชีอยู่แล้ว? 
                <a href="login.php" class="text-indigo-600 hover:text-indigo-800 font-semibold transition-colors">เข้าสู่ระบบ</a>
            </p>
        </div>
    </div>

    <script>
        // Toggle password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            if (passwordInput) {
                const togglePassword = document.createElement('button');
                togglePassword.type = 'button';
                togglePassword.innerHTML = '👁️';
                togglePassword.className = 'absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700';
                
                const passwordContainer = passwordInput.parentElement;
                passwordContainer.classList.add('relative');
                passwordContainer.appendChild(togglePassword);
                
                togglePassword.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    this.innerHTML = type === 'password' ? '👁️' : '🙈';
                });
            }
        });

        // Real-time password strength check
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strength = password.length >= 6 ? 'strong' : 'weak';
            this.classList.toggle('border-red-500', strength === 'weak');
            this.classList.toggle('border-green-500', strength === 'strong');
        });
    </script>
</body>
</html>
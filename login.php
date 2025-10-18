<?php
require_once 'config.php';
$error = '';

if($_SERVER['REQUEST_METHOD']=='POST'){
    $username = trim($_POST['username']);
    $pw = trim($_POST['password']);
    
    if(empty($username) || empty($pw)) {
        $error = "กรุณากรอกชื่อผู้ใช้และรหัสผ่าน";
    } else {
        // ใช้ Prepared Statement
        $stmt = $conn->prepare("SELECT user_id, username, password, status FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $u = $result->fetch_assoc();
            if($u['status'] !== 'active') {
                $error = "บัญชีผู้ใช้ถูกระงับ";
            } elseif(password_verify($pw, $u['password'])){
                $_SESSION['user_id'] = $u['user_id'];
                header('Location: index.php');
                exit;
            } else { 
                $error = "รหัสผ่านไม่ถูกต้อง"; 
            }
        } else { 
            $error = "ไม่พบผู้ใช้"; 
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
        <title>เข้าสู่ระบบ - Hotel System</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
            <div class="text-center mb-8">
                <div class="inline-block bg-indigo-100 p-4 rounded-full mb-4">
                    <svg class="w-12 h-12 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-gray-800">เข้าสู่ระบบ</h1>
                <p class="text-gray-600 mt-2">ยินดีต้อนรับกลับมา</p>
            </div>

            <?php if(!empty($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
                <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
            </div>
            <?php endif; ?>

            <form method="post" class="space-y-6">
                <div>
                    <label class="block text-gray-700 font-medium mb-2">ชื่อผู้ใช้</label>
                    <input type="text" name="username" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                </div>

                <div>
                    <label class="block text-gray-700 font-medium mb-2">รหัสผ่าน</label>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                </div>

                <button type="submit"
                    class="w-full bg-indigo-600 text-white py-3 rounded-lg font-semibold hover:bg-indigo-700 transform hover:scale-[1.02] transition shadow-lg">
                    เข้าสู่ระบบ
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">ยังไม่มีบัญชี? 
                    <a href="register.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">สมัครสมาชิก</a>
                </p>
                <p class="mt-3">
                    <a href="index.php" class="text-gray-500 hover:text-gray-700 text-sm">← กลับหน้าแรก</a>
                </p>
            </div>
        </div>
    </body>
    </html>
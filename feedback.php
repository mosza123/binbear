<?php
require_once 'functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $rating = intval($_POST['rating']);
    $comment = $conn->real_escape_string($_POST['comment']);

    $stmt = $conn->prepare("INSERT INTO feedbacks (booking_id, rating, comment) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $booking_id, $rating, $comment);

    if ($stmt->execute()) {
        $success = "ขอบคุณสำหรับความคิดเห็นของคุณ 😊";
    } else {
        $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $stmt->error;
    }
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>แสดงความคิดเห็น | Hotel System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- โหลด Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: "Prompt", sans-serif;
        }
        .feedback-card {
            max-width: 600px;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .star-rating {
            direction: rtl;
            display: flex;
            justify-content: center;
            gap: 5px;
        }
        .star-rating input[type="radio"] {
            display: none;
        }
        .star-rating label {
            font-size: 2rem;
            color: #ccc;
            cursor: pointer;
            transition: color 0.2s;
        }
        .star-rating input:checked ~ label {
            color: #f1c40f;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #f1c40f;
        }
    </style>
</head>

<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">Hotel System</a>
        <div class="d-flex">
            <a href="my_bookings.php" class="btn btn-outline-light btn-sm">การจองของฉัน</a>
            <a href="logout.php" class="btn btn-danger btn-sm ms-2">ออกจากระบบ</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="feedback-card">
        <h3 class="text-center text-primary mb-4">📝 แสดงความคิดเห็นการเข้าพัก</h3>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success text-center"><?php echo htmlspecialchars($success); ?></div>
        <?php elseif (!empty($error)): ?>
            <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label for="booking_id" class="form-label">รหัสการจอง</label>
                <input type="number" class="form-control" name="booking_id" id="booking_id" required>
            </div>

            <div class="mb-3 text-center">
                <label class="form-label d-block mb-2">ให้คะแนนการเข้าพัก</label>
                <div class="star-rating">
                    <input type="radio" name="rating" id="rate5" value="5"><label for="rate5">★</label>
                    <input type="radio" name="rating" id="rate4" value="4"><label for="rate4">★</label>
                    <input type="radio" name="rating" id="rate3" value="3"><label for="rate3">★</label>
                    <input type="radio" name="rating" id="rate2" value="2"><label for="rate2">★</label>
                    <input type="radio" name="rating" id="rate1" value="1"><label for="rate1">★</label>
                </div>
            </div>

            <div class="mb-3">
                <label for="comment" class="form-label">ความคิดเห็นเพิ่มเติม</label>
                <textarea class="form-control" name="comment" id="comment" rows="4" placeholder="บอกเราหน่อยว่าคุณรู้สึกอย่างไร..."></textarea>
            </div>

            <button type="submit" class="btn btn-success w-100">ส่งความคิดเห็น</button>
        </form>

        <div class="text-center mt-3">
            <a href="my_bookings.php" class="btn btn-outline-secondary btn-sm">ย้อนกลับ</a>
        </div>
    </div>
</div>

<footer class="text-center mt-4 py-3 bg-light border-top">
    <small>© 2025 Hotel Management System</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

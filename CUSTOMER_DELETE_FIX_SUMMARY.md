# สรุปการแก้ไขปัญหา Foreign Key Constraint ใน manage_customers.php

## ปัญหาที่พบ
**Fatal error: Uncaught mysqli_sql_exception: Cannot delete or update a parent row: a foreign key constraint fails (`hotel_system`.`customers`, CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)) in manage_customers.php:28**

## สาเหตุหลัก
1. **ลำดับการลบผิด**: พยายามลบ user ก่อนลบ customer ซึ่งทำให้เกิด Foreign Key constraint violation
2. **ไม่มี transaction**: การลบทำเป็นขั้นตอนแยกกันไม่มีการป้องกันข้อมูลเสียหาย
3. **Error handling ไม่เพียงพอ**: ไม่มีการจัดการข้อผิดพลาดที่อาจเกิดขึ้น

## โครงสร้าง Database Relationships
```
users (user_id) ←─── customers (user_id) [FK: customers_ibfk_1]
                 │
                 └─── bookings (customer_id) [FK: bookings_ibfk_1]
```

## การแก้ไข

### 1. แก้ไขลำดับการลบ (บรรทัด 19-46)
```php
// เปลี่ยนจากลำดับเดิม: user → customer
// เป็นลำดับใหม่: customer → user

// ลบข้อมูลลูกค้าก่อน (เพื่อหลีกเลี่ยง FK constraint)
$stmt = $conn->prepare("DELETE FROM customers WHERE customer_id=?");
$stmt->bind_param("i", $customer_id);

// จากนั้นค่อยลบ user
if($user_id_to_delete) {
    $delete_user = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $delete_user->bind_param("i", $user_id_to_delete);
    $delete_user->execute();
}
```

### 2. เพิ่ม Transaction Support
```php
// เริ่ม transaction เพื่อความปลอดภัย
$conn->begin_transaction();

try {
    // การลบข้อมูล
    // ...
    
    // Commit transaction หากสำเร็จ
    $conn->commit();
    $success_message = "ลบลูกค้าสำเร็จ!";
    
} catch (Exception $e) {
    // Rollback transaction เมื่อเกิดข้อผิดพลาด
    $conn->rollback();
    $error_message = "เกิดข้อผิดพลาดในการลบ: " . $e->getMessage();
}
```

### 3. ปรับปรุง Error Handling
```php
// ตรวจสอบการลบ customer
if(!$stmt->execute() || $stmt->affected_rows == 0){
    throw new Exception("ไม่สามารถลบข้อมูลลูกค้าได้");
}

// ตรวจสอบการลบ user
if(!$delete_user->execute()){
    throw new Exception("ไม่สามารถลบข้อมูลผู้ใช้ได้");
}
```

### 4. เก็บ user_id ก่อนลบ customer
```php
// ดึงข้อมูล user_id ก่อนลบ customer
$get_user_id = $conn->prepare("SELECT user_id FROM customers WHERE customer_id = ?");
$get_user_id->bind_param("i", $customer_id);
$get_user_id->execute();
$user_result = $get_user_id->get_result()->fetch_assoc();
$user_id_to_delete = $user_result ? $user_result['user_id'] : null;
```

## ผลลัพธ์
- ✅ ไม่มี Foreign Key constraint error อีกต่อไป
- ✅ การลบลูกค้าทำงานได้ปกติ (ทั้ง customer และ user)
- ✅ ใช้ transaction ป้องกันข้อมูลเสียหาย
- ✅ มี error handling ที่ครอบคลุม
- ✅ แสดงข้อความแจ้งเตือนที่ชัดเจน

## การทดสอบ
ทดสอบด้วยไฟล์: `test_delete_customer.php`

**ผลการทดสอบ:**
- ✅ สร้างลูกค้าทดสอบสำเร็จ (User ID: 9, Customer ID: 19)
- ✅ ลบข้อมูล customer สำเร็จ
- ✅ ลบข้อมูル user สำเร็จ
- ✅ Transaction ทำงานถูกต้อง

## หมายเหตุสำคัญ
1. **ลำดับการลบ**: ลบ child table (customers) ก่อน parent table (users)
2. **การป้องกัน**: ลูกค้าที่มีประวัติการจองจะไม่สามารถลบได้
3. **Transaction**: ใช้ BEGIN/COMMIT/ROLLBACK เพื่อความปลอดภัย
4. **Error Messages**: แสดงข้อความที่เป็นมิตรกับผู้ใช้

---
*วันที่แก้ไข: 17 ตุลาคม 2025*
*ไฟล์ที่แก้ไข: admin/manage_customers.php (บรรทัด 19-46)*
<?php
require_once 'config/db.php';

// Hủy đơn hàng
if(isset($_POST['cancel_order'])){

$order_id = $_POST['order_id'];

$sql = "UPDATE orders SET status='cancelled' WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i",$order_id);
$stmt->execute();

header("Location: track-order.php?order_id=".$order_id);
exit();

}

$order = null;

if(isset($_GET['phone']) || isset($_GET['order_id'])){

$phone = $_GET['phone'] ?? '';
$order_id = $_GET['order_id'] ?? '';

if($order_id){

$sql = "SELECT * FROM orders WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i",$order_id);

}
else{

$sql = "SELECT * FROM orders WHERE phone=? ORDER BY id DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s",$phone);

}

$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows > 0){
$order = $res->fetch_assoc();
}

}

$status_text = '';
$badge = 'secondary';

if($order){

switch($order['status']){

case 'pending':
$status_text = 'Chờ xác nhận';
$badge = 'warning';
break;
case 'cancelled':
$status_text = 'Đã hủy';
$badge = 'danger';
break;
case 'processing':
$status_text = 'Đang chuẩn bị';
$badge = 'info';
break;

case 'shipping':
$status_text = 'Đang giao hàng';
$badge = 'primary';
break;

case 'completed':
$status_text = 'Hoàn thành';
$badge = 'success';
break;

default:
$status_text = $order['status'];

}

}
?>



<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Tra cứu đơn hàng</title>

<<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<div class="mt-3">
<a href="index.php" class="btn btn-outline-primary">
← Tiếp tục mua hàng
</a>
</div>

<body class="bg-light">

<div class="container py-5">

<h2 class="mb-4">🔎 Tra cứu đơn hàng</h2>

<form class="row g-3 mb-4">

<div class="col-md-4">
<input type="text"
name="order_id"
class="form-control"
placeholder="Nhập mã đơn (VD: 123)">
</div>

<div class="col-md-4">
<input type="text"
name="phone"
class="form-control"
placeholder="Hoặc nhập số điện thoại">
</div>

<div class="col-md-4">
<button class="btn btn-primary w-100">
Tra cứu
</button>
</div>

</form>

<?php if($order): ?>

<div class="card shadow-sm">

<div class="card-body">

<h5>Thông tin đơn hàng</h5>

<p><strong>Mã đơn:</strong> #<?= $order['id'] ?></p>
<p><strong>Khách hàng:</strong> <?= $order['fullname'] ?></p>
<p><strong>SĐT:</strong> <?= $order['phone'] ?></p>
<p><strong>Địa chỉ:</strong> <?= $order['address'] ?></p>

<p>
<strong>Trạng thái:</strong>

<span class="badge bg-<?= $badge ?>">
<?= $status_text ?>
</span>

<p><strong>Ngày đặt:</strong> 
<?= date("d/m/Y H:i", strtotime($order['created_at'])) ?>
</p>

</p>

<p><strong>Tổng tiền:</strong> <?= number_format($order['total_amount']) ?>đ</p>

<hr>
<h6>Sản phẩm trong đơn</h6>

<?php
if(!empty($order['products'])){

$list = explode(",", $order['products']);

echo "<ul>";

foreach($list as $p){

$p = trim($p);

if($p != ""){
echo "<li>".$p."</li>";
}

}

echo "</ul>";

}else{

echo "<p>Không có sản phẩm</p>";

}
?>
</div>
<?php if($order['status'] == 'pending'): ?>

<form method="POST" class="mt-3">

<input type="hidden" name="order_id" value="<?= $order['id'] ?>">

<button type="submit"
name="cancel_order"
class="btn btn-danger"
onclick="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">

❌ Hủy đơn hàng

</button>

</form>

<?php endif; ?>
</div>

<?php elseif(isset($_GET['phone']) || isset($_GET['order_id'])): ?>

<div class="alert alert-danger">
Không tìm thấy đơn hàng
</div>

<?php endif; ?>

</div>

</body>
</html>
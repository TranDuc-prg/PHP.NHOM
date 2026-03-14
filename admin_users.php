<?php
session_start();
require_once 'config/db.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');


$orderDetail = null;

if(isset($_GET['order_detail'])){
    $id = (int)$_GET['order_detail'];
    $orderDetail = $conn->query("SELECT * FROM orders WHERE id=$id")->fetch_assoc();
}
// 1. KIỂM TRA ĐĂNG NHẬP
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}
    
$view = $_GET['view'] ?? 'dashboard';

/* =================================
    2. LOGIC XUẤT EXCEL (Tích hợp)
   ================================= */
if(isset($_GET['action']) && $_GET['action'] == 'export'){
    $type = $_GET['view'] ?? 'orders';
    $filename = "VietDuc_BaoCao_" . $type . "_" . date('d-m-Y') . ".xls";
    
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=$filename");
    echo "\xEF\xBB\xBF"; // UTF-8 BOM để hiển thị đúng tiếng Việt

    if($type == 'orders'){
        echo "Mã đơn\tKhách hàng\tSĐT\tTổng tiền\tTrạng thái\tNgày tạo\n";
        $res = $conn->query("SELECT * FROM orders ORDER BY id DESC");
        while($r = $res->fetch_assoc()) echo "#".$r['id']."\t".$r['fullname']."\t".$r['phone']."\t".$r['total_amount']."\t".$r['status']."\t".$r['created_at']."\n";
    } elseif($type == 'products'){
        echo "ID\tTên sản phẩm\tGiá\tKho\tDanh mục\tMô tả\n";
        $res = $conn->query("SELECT * FROM products ORDER BY id DESC");
        while($r = $res->fetch_assoc()) echo $r['id']."\t".$r['name']."\t".$r['price_new']."\t".$r['stock']."\t".$r['category']."\t".strip_tags($r['description'])."\n";
    } elseif($type == 'newsletter'){
        echo "STT\tEmail\tNgày đăng ký\n";
        $res = $conn->query("SELECT * FROM newsletter ORDER BY id DESC");
        $i=1; while($r = $res->fetch_assoc()) echo ($i++)."\t".$r['email']."\t".$r['created_at']."\n";
    }
    elseif($type == 'users'){
    echo "ID\tHọ tên\tEmail\tVai trò\tNgày tạo\n";
    $res = $conn->query("SELECT * FROM users ORDER BY id DESC");
    while($r = $res->fetch_assoc()){
        echo $r['id']."\t".$r['fullname']."\t".$r['email']."\t".$r['role']."\t".$r['created_at']."\n";
    }
}
    exit();
}

/* =================================
    3. LOGIC XỬ LÝ CRUD
   ================================= */
// HỦY DUYỆT TƯ VẤN
if(isset($_GET['cancel_consult'])){

$id = (int)$_GET['cancel_consult'];

$conn->query("
UPDATE consult_requests
SET status='Chưa liên hệ'
WHERE id=$id
");

header("Location:?view=consult&msg=cancelled");
exit();

}

   // DUYỆT ĐÃ LIÊN HỆ
if(isset($_GET['approve_consult'])){

$id = (int)$_GET['approve_consult'];

$conn->query("
UPDATE consult_requests
SET status='Đã liên hệ'
WHERE id=$id
");

header("Location:?view=consult&msg=approved");
exit();
}
   // XÓA YÊU CẦU TƯ VẤN
if(isset($_GET['delete_consult'])){
    $id = (int)$_GET['delete_consult'];

    $conn->query("DELETE FROM consult_requests WHERE id=$id");

   header("Location:?view=consult&msg=approved");
    exit();
}

// XÓA KHÁCH HÀNG
if(isset($_GET['delete_customer'])){
    $phone = mysqli_real_escape_string($conn,$_GET['delete_customer']);

    $conn->query("DELETE FROM orders WHERE phone='$phone'");

    header("Location:?view=customers");
    exit();
}
// A. ĐƠN HÀNG
if(isset($_GET['approve_id'])){

$id = (int)$_GET['approve_id'];

$res = $conn->query("SELECT status FROM orders WHERE id=$id");
$row = $res->fetch_assoc();

if($row['status'] != 'cancelled'){

$conn->query("
UPDATE orders 
SET status='Đã duyệt',
approved_at = NOW()
WHERE id=$id
");

}

header("Location:?view=orders&status=approved");
exit();
}
// XÓA ĐƠN HÀNG
if(isset($_GET['delete_order'])){
    $id = (int)$_GET['delete_order'];

    $conn->query("DELETE FROM orders WHERE id=$id");

    header("Location:?view=orders&status=deleted");
    exit();
}

// B. SẢN PHẨM
if(isset($_GET['delete_product'])){

$id = (int)$_GET['delete_product'];

/* xoá ảnh chính */
$img = $conn->query("SELECT image FROM products WHERE id=$id")->fetch_assoc();
if($img && !empty($img['image']) && file_exists("images/".$img['image'])){
unlink("images/".$img['image']);
}

/* xoá ảnh phụ */
$gal = $conn->query("SELECT image FROM product_images WHERE product_id=$id");

while($g = $gal->fetch_assoc()){
if(!empty($g['image']) && file_exists("images/".$g['image'])){
unlink("images/".$g['image']);
}
}

$conn->query("DELETE FROM product_images WHERE product_id=$id");
$conn->query("DELETE FROM products WHERE id=$id");

header("Location:?view=products&status=deleted");
exit();
}
// XÓA SẢN PHẨM
if(isset($_GET['delete_product'])){
    $id = (int)$_GET['delete_product'];

    $conn->query("DELETE FROM products WHERE id=$id");

    header("Location:?view=products");
    exit();
}
/* =================================
    F. QUẢN LÝ VOUCHER / COUPON
================================= */

if(isset($_POST['save_coupon'])){

    $cid = $_POST['coupon_id'] ?? '';

    $code = mysqli_real_escape_string($conn,$_POST['code']);
    $discount = (int)$_POST['discount'];
    $expiry = $_POST['expiry_date'];

    if($cid == ''){

        $conn->query("
        INSERT INTO coupons(code,discount_percent,expiry_date)
        VALUES('$code','$discount','$expiry')
        ");

    }else{

        $conn->query("
        UPDATE coupons
        SET code='$code',
            discount_percent='$discount',
            expiry_date='$expiry'
        WHERE id=$cid
        ");

    }

    header("Location:?view=newsletter&status=coupon_saved");
    exit();
}

// XÓA COUPON
if(isset($_GET['delete_coupon'])){
    $id = (int)$_GET['delete_coupon'];

    $conn->query("DELETE FROM coupons WHERE id=$id");

    header("Location:?view=newsletter&status=deleted");
    exit();
}
/* =================================
    D. QUẢN LÝ NGƯỜI DÙNG
   ================================= */

// XÓA USER
if(isset($_GET['delete_user'])){

    $id = (int)$_GET['delete_user'];

    if(isset($_SESSION['user_id']) && $id == $_SESSION['user_id']){
        header("Location:?view=users&status=cannot_delete_self");
        exit();
    }

    $conn->query("DELETE FROM users WHERE id=$id");

    header("Location:?view=users&status=deleted");
    exit();
}

/* =================================
    E. QUẢN LÝ NHÀ SẢN XUẤT
================================= */

// XÓA
if(isset($_GET['delete_nhasx'])){
    $id = (int)$_GET['delete_nhasx'];
    $conn->query("DELETE FROM nhasx WHERE id=$id");
    header("Location:?view=nhasx");
    exit();
}

// THÊM / SỬA SẢN PHẨM
if(isset($_POST['save_product'])){

$id = $_POST['id'] ?? '';

$name = mysqli_real_escape_string($conn,$_POST['name']);
$price = $_POST['price_new'];
$stock = $_POST['stock'];
$category = $_POST['category'];
$subcategory = $_POST['subcategory'];
$desc = mysqli_real_escape_string($conn,$_POST['description']);

$image = "";

/* upload ảnh */
if(!empty($_FILES['images']['name'][0])){

$filename = time().'_'.$_FILES['images']['name'][0];

move_uploaded_file(
$_FILES['images']['tmp_name'][0],
"images/".$filename
);

$image = $filename;

}

/* thêm mới */
if($id == ""){

$conn->query("
INSERT INTO products(name,price_new,stock,category,subcategory,description,image)
VALUES('$name','$price','$stock','$category','$subcategory','$desc','$image')
");

}else{

$img_sql = $image ? ",image='$image'" : "";

$conn->query("
UPDATE products
SET name='$name',
price_new='$price',
stock='$stock',
category='$category',
subcategory='$subcategory',
description='$desc'
$img_sql
WHERE id=$id
");

}

header("Location:?view=products");
exit();

}
// THÊM / SỬA
if(isset($_POST['save_nhasx'])){

$id = $_POST['nhasx_id'] ?? '';

$name = mysqli_real_escape_string($conn,$_POST['name']);
$phone = mysqli_real_escape_string($conn,$_POST['phone']);
$email = mysqli_real_escape_string($conn,$_POST['email']);
$address = mysqli_real_escape_string($conn,$_POST['address']);
$website = mysqli_real_escape_string($conn,$_POST['website']);
$country = mysqli_real_escape_string($conn,$_POST['country']);

$logo = '';

if(!empty($_FILES['logo']['name'])){
    $logo = time().'_'.$_FILES['logo']['name'];
    move_uploaded_file($_FILES['logo']['tmp_name'], 'images/'.$logo);
}

if($id == ''){

$conn->query("
INSERT INTO nhasx(name,phone,email,address,website,logo,country)
VALUES('$name','$phone','$email','$address','$website','$logo','$country')
");

}else{

$logo_sql = $logo ? ", logo='$logo'" : "";

$conn->query("
UPDATE nhasx
SET name='$name',
phone='$phone',
email='$email',
address='$address',
website='$website',
country='$country'
$logo_sql
WHERE id=$id
");

}

header("Location:?view=nhasx");
exit();
}

$editNhasx =
(isset($_GET['edit_nhasx']))
? $conn->query("SELECT * FROM nhasx WHERE id=".(int)$_GET['edit_nhasx'])->fetch_assoc()
: null;
// THÊM / SỬA USER
if(isset($_POST['save_user'])){

    $uid = $_POST['user_id'] ?? '';
    $fullname = mysqli_real_escape_string($conn,$_POST['fullname']);
    $email = mysqli_real_escape_string($conn,$_POST['email']);
    $role = mysqli_real_escape_string($conn,$_POST['role']);
    $password = $_POST['password'];

    if($uid == ''){

        $hash = password_hash($password,PASSWORD_DEFAULT);

        $conn->query("
        INSERT INTO users(fullname,email,password,role)
        VALUES('$fullname','$email','$hash','$role')
        ");

    }else{

        if(!empty($password)){
            $hash = password_hash($password,PASSWORD_DEFAULT);

            $conn->query("
            UPDATE users
            SET fullname='$fullname',
                email='$email',
                password='$hash',
                role='$role'
            WHERE id=$uid
            ");

        }else{

            $conn->query("
            UPDATE users
            SET fullname='$fullname',
                email='$email',
                role='$role'
            WHERE id=$uid
            ");
        }
    }

    header("Location:?view=users&status=saved");
    exit();
}

$editUser = (isset($_GET['edit_user_id']))
? $conn->query("SELECT * FROM users WHERE id=".(int)$_GET['edit_user_id'])->fetch_assoc()
: null;
/* =================================
    4. TRUY VẤN THỐNG KÊ
   ================================= */
$revenue = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status='Đã duyệt'")->fetch_assoc()['total'] ?? 0;
$newOrders = $conn->query("SELECT COUNT(*) as total FROM orders WHERE status != 'Đã duyệt'")->fetch_assoc()['total'] ?? 0;
$totalOrders = $conn->query("SELECT COUNT(*) as total FROM orders")->fetch_assoc()['total'] ?? 0;
$totalNews = $conn->query("SELECT COUNT(*) as total FROM newsletter")->fetch_assoc()['total'] ?? 0;

$chart_labels = [];
$chart_revenue = [];
$chart_orders = [];

for ($i = 6; $i >= 0; $i--) {

    $date_label = date('d/m', strtotime("-$i days"));
    $date_sql   = date('Y-m-d', strtotime("-$i days"));

    $chart_labels[] = $date_label;

    // doanh thu
    $sql1 = "
    SELECT SUM(total_amount) as total
    FROM orders
    WHERE status='Đã duyệt'
    AND DATE(approved_at)='$date_sql'
    ";

    $r1 = $conn->query($sql1)->fetch_assoc();
    $chart_revenue[] = (float)($r1['total'] ?? 0);

    // số đơn
    $sql2 = "
SELECT COUNT(*) as total
FROM orders
WHERE status='Đã duyệt'
AND DATE(approved_at)='$date_sql'
";

    $r2 = $conn->query($sql2)->fetch_assoc();
    $chart_orders[] = (int)($r2['total'] ?? 0);
}
$sub_categories_json = json_encode([
    'thuc-pham-chuc-nang' => ['vitamin' => 'Vitamin', 'mien-dich' => 'Miễn dịch', 'tieu-hoa' => 'Tiêu hoá'],
    'duoc-my-pham' => ['cham-soc-da-mat' => 'Da mặt', 'kem-chong-nang' => 'Chống nắng'],
    'thuoc' => ['giam-dau-ha-sot' => 'Giảm đau', 'cam-cum' => 'Cảm cúm']
]);
$editProduct = (isset($_GET['edit_id'])) ? $conn->query("SELECT * FROM products WHERE id=".(int)$_GET['edit_id'])->fetch_assoc() : null;
$editCoupon = (isset($_GET['edit_coupon_id'])) ? $conn->query("SELECT * FROM coupons WHERE id=".(int)$_GET['edit_coupon_id'])->fetch_assoc() : null;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Viet Duc Admin | Quản Trị Hệ Thống</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <link rel="stylesheet" href="css/admin.user.css">
</head>
<body>

<div class="sidebar">
    <div class="p-4 mb-3">
        <h4 class="text-info fw-bold mb-0">QUẢN LÝ</h4>
        <small class="text-muted">Pharmacy Admin</small>
        
    </div>
    <a href="?view=dashboard" class="<?= $view=='dashboard'?'active':'' ?>"><i class="fas fa-chart-pie me-2"></i> <span>Dashboard</span></a>
    <a href="?view=orders" class="<?= $view=='orders'?'active':'' ?>"><i class="fas fa-shopping-bag me-2"></i> <span>Đơn hàng</span></a>
    <a href="?view=products" class="<?= $view=='products'?'active':'' ?>"><i class="fas fa-boxes me-2"></i> <span>Sản phẩm</span></a>
    <a href="?view=nhasx" class="<?= $view=='nhasx'?'active':'' ?>"><i class="fas fa-industry me-2"></i><span>Nhà sản xuất</span>
</a>
    <a href="?view=customers" class="<?= $view=='customers'?'active':'' ?>"><i class="fas fa-users me-2"></i> <span>Khách hàng</span></a>
    <a href="?view=consult" class="<?= $view=='consult'?'active':'' ?>">
<i class="fas fa-phone me-2"></i> <span>Tư vấn khách</span>
</a>
   
   <a href="?view=users" class="<?= $view=='users'?'active':'' ?>">
<i class="fas fa-user-shield me-2"></i> <span>Người dùng</span>
</a>
    <a href="?view=newsletter" class="<?= $view=='newsletter'?'active':'' ?>"><i class="fas fa-envelope-open-text me-2"></i> <span>Khuyến mãi</span></a>
     <a href="admin.gocsk.php"><i class="fas fa-heartbeat me-2"></i> <span> Quản lý góc sức khỏe</span>
</a>
<a href="index.php" target="_blank"><i class="fas fa-globe me-2"></i> <span>Xem Website</span>
</a>
    <a href="logout.php" class="text-danger mt-5"><i class="fas fa-sign-out-alt me-2"></i> <span>Đăng xuất</span></a>
</div>

<div class="main">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0 text-dark">Hệ thống Quản trị / <span class="text-primary text-capitalize"><?= $view ?></span></h3>
        <?php if($view != 'dashboard' && $view != 'customers'): ?>
        <div>
            <a href="?action=export&view=<?= $view ?>" class="btn btn-success btn-sm btn-round shadow-sm"><i class="fas fa-file-excel me-2"></i>Excel</a>
            <button onclick="exportTableToPDF()" class="btn btn-danger btn-sm btn-round ms-2 shadow-sm"><i class="fas fa-file-pdf me-2"></i>PDF</button>
        </div>
        <?php endif; ?>
    </div>

    <?php if($view=='dashboard'): ?>
        <div class="row g-4 mb-4">
            <div class="col-md-3"><div class="card card-stat bg-primary">Doanh thu<h3 class="fw-bold mt-2"><?= number_format($revenue) ?>đ</h3></div></div>
            <div class="col-md-3"><div class="card card-stat bg-warning text-dark">Chưa duyệt<h3 class="fw-bold mt-2"><?= $newOrders ?></h3></div></div>
            <div class="col-md-3"><div class="card card-stat bg-success">Tổng đơn<h3 class="fw-bold mt-2"><?= $totalOrders ?></h3></div></div>
            <div class="col-md-3"><div class="card card-stat bg-info">Đăng ký mới<h3 class="fw-bold mt-2"><?= $totalNews ?></h3></div></div>
        </div>
        <div class="table-box">
            <h5 class="fw-bold mb-4">Phân tích doanh thu 7 ngày gần nhất</h5>
            <canvas id="chart" height="100"></canvas>

            <div class="table-responsive mt-4">
<table class="table table-bordered">
<thead class="table-light">
<tr>
<th>Ngày</th>
<th>Doanh thu</th>
<th>Số đơn</th>
</tr>
</thead>

<tbody>

<?php
for($i=0;$i<count($chart_labels);$i++){
?>

<tr>

<td><?= $chart_labels[$i] ?></td>

<td class="fw-bold text-primary">
<?= number_format($chart_revenue[$i]) ?> đ
</td>

<td class="fw-bold text-success">
<?= $chart_orders[$i] ?> đơn
</td>

</tr>

<?php } ?>

</tbody>
</table>
</div>
        </div>
    <?php endif; ?>

    <?php if($view=='orders'): ?>
        <div class="table-box">

        <?php if($orderDetail): ?>

<div class="card mb-4 shadow">
<div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">

<span>Chi tiết đơn hàng #<?= $orderDetail['id'] ?></span>

<a href="?view=orders" class="btn btn-sm btn-light">
<i class="fas fa-times"></i> Đóng
</a>

</div>

<div class="card-body">

<p><b>Khách hàng:</b> <?= $orderDetail['fullname'] ?></p>

<p><b>SĐT:</b> <?= $orderDetail['phone'] ?></p>

<p><b>Địa chỉ:</b> <?= $orderDetail['address'] ?></p>

<p><b>Sản phẩm:</b></p>

<div class="bg-light p-3 rounded">
<?= nl2br($orderDetail['products']) ?>
</div>

<p class="mt-3">
<b>Tổng tiền:</b>
<span class="text-danger fw-bold">
<?= number_format($orderDetail['total_amount']) ?>đ
</span>
</p>

<p>
<b>Phương thức:</b>
<?= $orderDetail['payment_method'] ?>
</p>

<p>
<b>Ngày tạo:</b>
<?= date('d/m/Y H:i',strtotime($orderDetail['created_at'])) ?>
</p>

</div>
</div>

<?php endif; ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="main-table">
                    <thead class="table-light">
                        <tr><th>Mã đơn</th><th>Khách hàng</th><th>SĐT</th><th>Thanh toán</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php $orders = $conn->query("SELECT * FROM orders ORDER BY id DESC");
                        while($o = $orders->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold">#<?= $o['id'] ?></td>
                            <td>
<a href="?view=orders&order_detail=<?= $o['id'] ?>" 
class="fw-bold text-primary text-decoration-none">
<?= $o['fullname'] ?>
</a>
</td>
                            <td><?= $o['phone'] ?></td>
                            <td class="text-primary fw-bold"><?= number_format($o['total_amount']) ?>đ</td>
                            <?php

$status = $o['status'];

$badge = "bg-warning";
$text = $status;

if($status == "Đã duyệt"){
$badge = "bg-success";
}

elseif($status == "cancelled"){
$badge = "bg-danger";
$text = "Đã hủy";
}

?>

<td>
<span class="badge <?= $badge ?>">
<?= $text ?>
</span>
</td>
                           <td class="text-end">

                           

<?php if($o['status'] != 'Đã duyệt' && $o['status'] != 'cancelled'): ?>
<a href="?view=orders&approve_id=<?= $o['id'] ?>" 
class="btn btn-sm btn-success btn-round">
Duyệt
</a>
<?php endif; ?>

<a href="?view=orders&delete_order=<?= $o['id'] ?>" 
class="btn btn-sm btn-danger btn-round"
onclick="return confirm('Xóa đơn hàng này?')">
<i class="fas fa-trash"></i>
</a>

</td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

   <?php if($view=='products'): ?>
    <div class="mb-3 text-end">

<a href="themsp.php" class="btn btn-success btn-round shadow-sm">
<i class="fas fa-plus me-2"></i> Thêm sản phẩm
</a>

</div>
           <div class="col-md-12">
                <div class="table-box">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" id="main-table">
                            <thead><tr><th>Ảnh</th><th>Tên sản phẩm</th><th>Giá</th><th>Kho</th><th>Thao tác</th></tr></thead>
                            <tbody>
                                <?php $prods = $conn->query("SELECT * FROM products ORDER BY id DESC");
                                while($p = $prods->fetch_assoc()): ?>
                                <tr>
<td>
<img 
src="images/<?= !empty($p['image']) ? htmlspecialchars($p['image']) : 'no-image.png' ?>" 
width="45" 
height="45" 
style="object-fit:cover;border-radius:8px;">
</td>                                    <td class="fw-bold"><?= $p['name'] ?></td>
                                    <td><?= number_format($p['price_new']) ?>đ</td>
                                    <td><?= $p['stock'] ?></td>
                                    <td>
<td>

<a href="themsp.php?action=edit&id=<?= $p['id'] ?>" 
class="btn btn-sm btn-outline-primary border-0">
<i class="fas fa-edit"></i>
</a>

<a href="?view=products&delete_product=<?= $p['id'] ?>"
class="btn btn-sm btn-outline-danger border-0"
onclick="return confirm('Xóa sản phẩm này?')">
<i class="fas fa-trash"></i>
</a>

</td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php if($view=='consult'): ?>
<?php if(isset($_GET['msg']) && $_GET['msg']=='approved'): ?>

<div class="alert alert-success">
Đã đánh dấu khách đã liên hệ
</div>

<?php endif; ?>

<?php if(isset($_GET['msg']) && $_GET['msg']=='cancelled'): ?>

<div class="alert alert-warning">
Đã hủy trạng thái liên hệ
</div>

<?php endif; ?>

<div class="table-box">

<h5 class="fw-bold mb-4">Danh sách khách cần tư vấn</h5>

<table class="table table-hover align-middle">

<thead class="table-light">
<tr>
<th>ID</th>
<th>Số điện thoại</th>
<th>Ngày gửi</th>
<th>Trạng thái</th>
<th>Thao tác</th>
</tr>
</thead>

<tbody>

<?php
$list = $conn->query("SELECT * FROM consult_requests ORDER BY id ASC");

while($c = $list->fetch_assoc()):
?>

<tr>

<td><?= $c['id'] ?></td>

<td class="fw-bold text-primary">
<?= $c['phone'] ?>
</td>

<td>
<?= date('d/m/Y H:i',strtotime($c['created_at'])) ?>
</td>
<td>

<?php
$status = $c['status'];

if($status == "Đã liên hệ"){
$badge = "bg-success";
}else{
$badge = "bg-warning";
$status = "Chưa liên hệ";
}
?>

<span class="badge <?= $badge ?>">
<?= $status ?>
</span>

</td>
<td>

<!-- GỌI KHÁCH -->
<a href="tel:<?= $c['phone'] ?>"
class="btn btn-sm btn-primary">
<i class="fas fa-phone"></i>
</a>

<!-- CHAT ZALO -->
<a href="https://zalo.me/<?= $c['phone'] ?>"
target="_blank"
class="btn btn-sm btn-info">
<i class="fas fa-comment"></i>
</a>

<?php if($c['status'] != 'Đã liên hệ'): ?>

<a href="?view=consult&approve_consult=<?= $c['id'] ?>"
class="btn btn-sm btn-success">
Duyệt
</a>

<?php else: ?>

<a href="?view=consult&cancel_consult=<?= $c['id'] ?>"
class="btn btn-sm btn-warning">
Hủy
</a>

<?php endif; ?>

<a href="?view=consult&delete_consult=<?= $c['id'] ?>"
class="btn btn-sm btn-danger"
onclick="return confirm('Xóa yêu cầu này?')">
<i class="fas fa-trash"></i>
</a>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

<?php endif; ?>

    <?php if($view=='customers'): ?>
        
<div class="table-box">
    <h5 class="fw-bold mb-4">Khách hàng chi tiêu nhiều nhất</h5>

    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
<th>Rank</th>
<th>Họ và tên</th>
<th>Số điện thoại</th>
<th>Số đơn</th>
<th>Tổng chi tiêu</th>
<th>Xóa</th>
</tr>
        </thead>

        <tbody>

     <?php
$cust = $conn->query("
SELECT 
fullname,
phone,
COUNT(id) AS orders,
SUM(total_amount) AS total
FROM orders
GROUP BY phone, fullname
ORDER BY total DESC
");

while($c = $cust->fetch_assoc()):

$rank = "🥉 Đồng";

if($c['total'] >= 10000000){
    $rank = "💎 Kim cương";
}
elseif($c['total'] >= 5000000){
    $rank = "🥇 Vàng";
}
elseif($c['total'] >= 2000000){
    $rank = "🥈 Bạc";
}
?>

<tr>
<td><?= $rank ?></td>
<td><?= $c['fullname'] ?></td>
<td><?= $c['phone'] ?></td>
<td><?= $c['orders'] ?> đơn</td>
<td><?= number_format($c['total']) ?>đ</td>
<td>
<a href="?view=customers&delete_customer=<?= $c['phone'] ?>"
class="btn btn-sm btn-danger"
onclick="return confirm('Xóa toàn bộ đơn của khách này?')">
<i class="fas fa-trash"></i>
</a>
</td>
</tr>

<?php endwhile; ?>
        </tbody>
    </table>

</div>
<?php endif; ?>

   <?php if($view=='users'): ?>

<div class="row">

<div class="col-md-4">

<div class="table-box">

<h5 class="fw-bold mb-3">
<?= $editUser ? 'Cập nhật' : 'Thêm' ?> Tài khoản
</h5>

<form method="POST">

<input type="hidden" name="user_id" value="<?= $editUser['id'] ?? '' ?>">

<input
name="fullname"
class="form-control mb-2"
placeholder="Họ tên"
value="<?= htmlspecialchars($editUser['fullname'] ?? '') ?>"
required>

<input
name="email"
type="email"
class="form-control mb-2"
placeholder="Email"
value="<?= htmlspecialchars($editUser['email'] ?? '') ?>"
required>

<input
name="password"
type="password"
class="form-control mb-2"
placeholder="Mật khẩu (để trống nếu không đổi)">

<select name="role" class="form-select mb-3">

<option value="admin"
<?= ($editUser['role']??'')=='admin'?'selected':'' ?>>
Quản trị
</option>

<option value="staff"
<?= ($editUser['role']??'')=='staff'?'selected':'' ?>>
Nhân viên
</option>

<option value="customer"
<?= ($editUser['role']??'')=='customer'?'selected':'' ?>>
Khách hàng
</option>

</select>

<button name="save_user" class="btn btn-primary w-100 btn-round">
Lưu tài khoản
</button>

</form>

</div>

</div>


<div class="col-md-8">

<div class="table-box">

<h5 class="fw-bold mb-3">Danh sách tài khoản</h5>

<table class="table table-hover align-middle" id="main-table">

<thead class="table-light">
<tr>
<th>ID</th>
<th>Họ tên</th>
<th>Email</th>
<th>Vai trò</th>
<th class="text-end">Thao tác</th>
</tr>
</thead>

<tbody>

<?php
$users=$conn->query("SELECT * FROM users ORDER BY id DESC");
while($u=$users->fetch_assoc()):
?>

<tr>

<td><?= $u['id'] ?></td>

<td><?= htmlspecialchars($u['fullname']) ?></td>

<td><?= htmlspecialchars($u['email']) ?></td>

<td>

<?php if($u['role']=='admin'): ?>
<span class="badge bg-danger">Quản trị</span>

<?php elseif($u['role']=='staff'): ?>
<span class="badge bg-primary">Nhân viên</span>

<?php else: ?>
<span class="badge bg-success">Khách hàng</span>
<?php endif; ?>

</td>

<td class="text-end">

<td>

<td class="text-end">

<a href="?view=users&edit_user_id=<?= $u['id'] ?>"
class="btn btn-sm btn-outline-primary border-0">
<i class="fas fa-edit"></i>
</a>

<a href="?view=users&delete_user=<?= $u['id'] ?>"
class="btn btn-sm btn-outline-danger border-0"
onclick="return confirm('Xóa tài khoản này?')">
<i class="fas fa-trash"></i>
</a>

</td>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</div>

</div>

<?php endif; ?>
<?php if($view=='nhasx'): ?>

<div class="row">

<div class="col-md-4">

<div class="table-box">

<h5 class="fw-bold mb-3">
<?= $editNhasx ? 'Cập nhật' : 'Thêm' ?> Nhà sản xuất
</h5>

<form method="POST" enctype="multipart/form-data">

<input type="hidden"
name="nhasx_id"
value="<?= $editNhasx['id'] ?? '' ?>">

<input
name="name"
class="form-control mb-2"
placeholder="Tên nhà sản xuất"
value="<?= $editNhasx['name'] ?? '' ?>"
required>

<input
name="phone"
class="form-control mb-2"
placeholder="Số điện thoại"
value="<?= $editNhasx['phone'] ?? '' ?>">

<input
name="email"
class="form-control mb-2"
placeholder="Email"
value="<?= $editNhasx['email'] ?? '' ?>">

<input
name="address"
class="form-control mb-2"
placeholder="Địa chỉ"
value="<?= $editNhasx['address'] ?? '' ?>">

<input
name="website"
class="form-control mb-2"
placeholder="Website"
value="<?= $editNhasx['website'] ?? '' ?>">

<input
name="country"
class="form-control mb-2"
placeholder="Quốc gia"
value="<?= $editNhasx['country'] ?? '' ?>">

<input
type="file"
name="logo"
class="form-control mb-3">

<button
name="save_nhasx"
class="btn btn-primary w-100 btn-round">

<?= $editNhasx ? 'Cập nhật' : 'Thêm' ?>

</button>

</form>



</form>

</div>
</div>


<div class="col-md-8">

<div class="table-box">

<h5 class="fw-bold mb-3">Danh sách nhà sản xuất</h5>

<table class="table table-hover align-middle">

<thead class="table-light">
<tr>
<th>ID</th>
<th>Logo</th>
<th>Tên</th>
<th>SĐT</th>
<th>Email</th>
<th>Website</th>
<th>Quốc gia</th>
<th class="text-end">Thao tác</th>
</tr>
</thead>

<tbody>

<?php
$list=$conn->query("SELECT * FROM nhasx ORDER BY id ASC");
while($m=$list->fetch_assoc()):
?>

<tr>

<td><?= $m['id'] ?></td>

<td>
<?php if($m['logo']): ?>
<img src="images/<?= $m['logo'] ?>" width="40">
<?php endif; ?>
</td>

<td><?= $m['name'] ?></td>
<td><?= $m['phone'] ?></td>
<td><?= $m['email'] ?></td>

<td>
<a href="<?= $m['website'] ?>" target="_blank">
<?= $m['website'] ?>
</a>
</td>

<td><?= $m['country'] ?></td>

<td class="text-end">

<a
href="?view=nhasx&edit_nhasx=<?= $m['id'] ?>"
class="btn btn-sm btn-outline-primary border-0">
<i class="fas fa-edit"></i>
</a>

<a
href="?view=nhasx&delete_nhasx=<?= $m['id'] ?>"
class="btn btn-sm btn-outline-danger border-0"
onclick="return confirm('Xóa nhà sản xuất này?')">
<i class="fas fa-trash"></i>
</a>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</div>

</div>

<?php endif; ?>

    <?php if($view=='newsletter'): ?>
        <div class="row">
            <div class="col-md-5">
                <div class="table-box">
                    <h5 class="fw-bold mb-3">Tạo Voucher</h5>
                    <form method="POST">
                        <input type="hidden" name="coupon_id" value="<?= $editCoupon['id'] ?? '' ?>">
                        <input name="code" class="form-control mb-2" placeholder="Mã giảm giá (VD: GIAM20)" value="<?= $editCoupon['code'] ?? '' ?>" required>
                        <input name="discount" type="number" class="form-control mb-2" placeholder="Phần trăm giảm (%)" value="<?= $editCoupon['discount_percent'] ?? '' ?>">
                        <input name="expiry_date" type="date" class="form-control mb-3" value="<?= $editCoupon['expiry_date'] ?? '' ?>">
                        <button name="save_coupon" class="btn btn-primary w-100 btn-round">PHÁT HÀNH MÃ</button>
                    </form>
                </div>
            </div>
            <div class="col-md-7">
                <div class="table-box">
                    <h5 class="fw-bold mb-3">Danh sách Email Newsletter</h5>
                    
                    <table class="table table-sm" id="main-table">
                        <thead class="table-light"><tr><th>Email</th><th>Ngày đăng ký</th></tr></thead>
                        <tbody>
                            <?php $news = $conn->query("SELECT * FROM newsletter ORDER BY id DESC");
                            while($n = $news->fetch_assoc()): ?>
                            <tr><td><?= $n['email'] ?></td><td><?= date('d/m/Y H:i', strtotime($n['created_at'])) ?></td></tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <h5 class="fw-bold mt-4 mb-3">Danh sách Voucher đã phát hành</h5>

<table class="table table-hover align-middle">
<thead class="table-light">
<tr>
<th>Mã</th>
<th>Giảm (%)</th>
<th>Hạn dùng</th>
<th>Sửa</th>
</tr>
</thead>

<tbody>

<?php
$coupons = $conn->query("SELECT * FROM coupons ORDER BY id DESC");

while($c = $coupons->fetch_assoc()):
?>

<tr>

<td class="fw-bold text-primary">
<?= $c['code'] ?>
</td>

<td>
<?= $c['discount_percent'] ?>%
</td>

<td>
<?= date('d/m/Y',strtotime($c['expiry_date'])) ?>
</td>

<td>

<a href="?view=newsletter&edit_coupon_id=<?= $c['id'] ?>"
class="btn btn-sm btn-outline-primary border-0">
<i class="fas fa-edit"></i>
</a>

<a href="?view=newsletter&delete_coupon=<?= $c['id'] ?>"
class="btn btn-sm btn-outline-danger border-0"
onclick="return confirm('Xóa mã này?')">
<i class="fas fa-trash"></i>
</a>

<td>



</td>

</tr>

<?php endwhile; ?>

</tbody>
</table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // 1. Logic danh mục sản phẩm con động
    const subData = <?= $sub_categories_json ?>;
    const currentSub = "<?= $editProduct['subcategory'] ?? '' ?>";
    function loadSub() {
        const mainCat = document.getElementById('main-cat').value;
        const subCatSelect = document.getElementById('sub-cat');
        subCatSelect.innerHTML = '<option value="">-- Chọn loại phụ --</option>';
        if(subData[mainCat]) {
            Object.keys(subData[mainCat]).forEach(key => {
                const opt = document.createElement('option');
                opt.value = key; opt.text = subData[mainCat][key];
                if(key === currentSub) opt.selected = true;
                subCatSelect.appendChild(opt);
            });
        }
    }
    window.onload = loadSub;

    // 2. Xuất dữ liệu ra PDF (Sử dụng thư viện jsPDF)
    function exportTableToPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        doc.setFont("helvetica", "normal");
        doc.text("VIET DUC PHARMACY - BAO CAO <?= strtoupper($view) ?>", 14, 15);
        doc.autoTable({ 
            html: '#main-table', 
            startY: 20,
            styles: { fontSize: 8 },
            headStyles: { fillColor: [15, 23, 42] }
        });
        doc.save('Bao_cao_<?= $view ?>_' + new Date().toLocaleDateString() + '.pdf');
    }

   // 3. Khởi tạo Biểu đồ Doanh thu
const canvas = document.getElementById("chart");

if (canvas) {

let chart;
const ctx = canvas.getContext("2d");

function loadChart() {

fetch("get_chart_data.php?t=" + Date.now())
.then(res => res.json())
.then(res => {

if (!chart) {

chart = new Chart(ctx, {
type: 'line',

data: {
labels: res.labels,
datasets: [
{
label: 'Doanh thu',
data: res.data,
borderColor: '#2563eb',
backgroundColor: 'rgba(37,99,235,0.2)',
borderWidth: 3,
tension: 0.4,
fill: true
},
{
label: 'Số đơn',
data: res.orders,
borderColor: '#16a34a',
backgroundColor: 'rgba(22,163,74,0.2)',
borderWidth: 3,
tension: 0.4,
fill: true
}
]
},

options: {
responsive: true,
plugins: {
legend: { display: true }
},
scales: {
y: {
beginAtZero: true
}
}
}

});

} else {

chart.data.labels = res.labels;
chart.data.datasets[0].data = res.data;
chart.data.datasets[1].data = res.orders;

chart.update();

}

});

}

loadChart();

/* tự cập nhật mỗi 3 giây */
setInterval(loadChart, 3000);

}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


</body>
</html>
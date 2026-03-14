<?php
session_start();
require_once 'config/db.php';

/* LƯU TẠM THÔNG TIN KHÁCH HÀNG */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $_SESSION['temp_user'] = [
        'fullname' => $_POST['fullname'] ?? ($_SESSION['temp_user']['fullname'] ?? ''),
        'phone' => $_POST['phone'] ?? ($_SESSION['temp_user']['phone'] ?? ''),
        'address' => $_POST['address'] ?? ($_SESSION['temp_user']['address'] ?? ''),
        'payment_method' => $_POST['payment_method'] ?? ($_SESSION['temp_user']['payment_method'] ?? 'COD')
    ];
}

// LẤY DANH SÁCH KHUYẾN MÃI
$coupons = [];
$res_coupon = $conn->query("SELECT code, discount_percent, expiry_date 
                            FROM coupons 
                            WHERE expiry_date >= CURDATE()
                            ORDER BY discount_percent DESC");

if ($res_coupon) {
    while ($row = $res_coupon->fetch_assoc()) {
        $coupons[] = $row;
    }
}
// 1. CẬP NHẬT SỐ LƯỢNG SẢN PHẨM TRONG GIỎ (Tăng/Giảm/Xóa)
if (isset($_POST['update_qty'])) {
    $id = (int)$_POST['product_id'];
    $action = $_POST['action']; // 'plus' hoặc 'minus'
    
    if (isset($_SESSION['cart'][$id])) {
        if ($action === 'plus') {
            $_SESSION['cart'][$id]++;
        } elseif ($action === 'minus') {
            $_SESSION['cart'][$id]--;
            if ($_SESSION['cart'][$id] <= 0) unset($_SESSION['cart'][$id]);
        }
    }
}

// 2. XỬ LÝ AJAX THÊM NHANH
if (isset($_POST['add_to_cart_id'])) {
    $id = (int)$_POST['add_to_cart_id'];
    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
    $_SESSION['cart'][$id] = isset($_SESSION['cart'][$id]) ? $_SESSION['cart'][$id] + 1 : 1;
    echo array_sum($_SESSION['cart']);
    exit;
}

// 3. CHUẨN BỊ DỮ LIỆU GIỎ HÀNG
$cart_items = [];
$total_bill = 0;
if (!empty($_SESSION['cart'])) {
    $cart_ids = array_filter(array_keys($_SESSION['cart']));
    if (!empty($cart_ids)) {
        $ids_str = implode(',', array_map('intval', $cart_ids));
        $res = $conn->query("SELECT id, name, price_new, image FROM products WHERE id IN ($ids_str)");
        while ($r = $res->fetch_assoc()) {
            $qty = $_SESSION['cart'][$r['id']];
            $r['qty'] = $qty;
            $r['subtotal'] = $r['price_new'] * $qty;
            $total_bill += $r['subtotal'];
            $cart_items[] = $r;
        }
    }
}

// BỎ ÁP DỤNG MÃ GIẢM GIÁ
if (isset($_POST['remove_coupon'])) {
    unset($_SESSION['discount_percent']);
    unset($_SESSION['applied_coupon']);
    $coupon_code = "";
}
// 4. XỬ LÝ MÃ GIẢM GIÁ
$discount = 0;
$coupon_code = $_POST['coupon_code'] ?? ($_SESSION['applied_coupon'] ?? '');
if (isset($_POST['apply_coupon']) && !empty($coupon_code)) {
    $stmt_cp = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND expiry_date >= CURDATE() LIMIT 1");
    $stmt_cp->bind_param("s", $coupon_code);
    $stmt_cp->execute();
    $check = $stmt_cp->get_result();

    if ($check && $check->num_rows > 0) {
        $coupon = $check->fetch_assoc();
        $_SESSION['discount_percent'] = $coupon['discount_percent'];
        $_SESSION['applied_coupon'] = $coupon_code;
    } else {
        $coupon_error = "Mã không hợp lệ hoặc đã hết hạn";
        unset($_SESSION['discount_percent'], $_SESSION['applied_coupon']);
    }
}
if (isset($_SESSION['discount_percent'])) {
    $discount = ($total_bill * $_SESSION['discount_percent']) / 100;
}
$after_discount = $total_bill - $discount;

/* THUẾ VAT 10% */
$vat = $after_discount * 0.10;

/* TỔNG THANH TOÁN */
$final_total = $after_discount + $vat;

$products = "";

foreach($cart_items as $item){
    $products .= $item['name']." x".$item['qty'].", ";
}
// 5. XỬ LÝ ĐẶT HÀNG
$success_data = null;
if (isset($_POST['checkout_action']) && !empty($cart_items)) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
$method = $_POST['payment_method'] ?? 'COD';
  $products = "";

foreach($cart_items as $item){
    $products .= $item['name']." x".$item['qty'].", ";
}

$stmt = $conn->prepare("INSERT INTO orders (fullname, phone, address, products, total_amount, payment_method) VALUES (?, ?, ?, ?, ?, ?)");

$stmt->bind_param("ssssis",
    $fullname,
    $phone,
    $address,
    $products,
    $final_total,
    $method
);
    
    if ($stmt->execute()) {
        $success_data = [
            'id' => $conn->insert_id,
            'name' => $fullname,
            'total' => $final_total,
            'method' => $method
        ];
        unset($_SESSION['cart'], $_SESSION['discount_percent'], $_SESSION['applied_coupon'], $_SESSION['temp_user']);
    }
}
?>
<?php
$old = $_SESSION['temp_user'] ?? [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán - Viet Duc Pharma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="css/cart.css">
</head>
<body>

<header class="top-bar bg-primary text-white py-3">
<div class="container d-flex align-items-center justify-content-between">

<a href="index.php" class="text-white fw-bold fs-4 text-decoration-none">
<i class="fas fa-plus-square me-2"></i>VIET DUC PHARMACY
</a>

<div class="d-flex align-items-center gap-3">
<a href="track-order.php"
class="text-white text-decoration-none fw-bold small">
<i class="fas fa-search-location me-1"></i>
Tra cứu đơn
</a>
<a href="index.php" class="btn btn-light btn-sm">
<i class="fas fa-home me-1"></i> Trang chủ
</a>

<a href="product.php" class="btn btn-outline-light btn-sm">
<i class="fas fa-pills me-1"></i> Sản phẩm
</a>

<a href="cart.php" class="btn btn-warning btn-sm position-relative">
<i class="fas fa-shopping-cart"></i> Giỏ hàng
<span class="position-absolute top-0 start-100 translate-middle badge bg-danger">
<?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?>
</span>
</a>

</div>

</div>
</header>

<div class="container my-5 pt-4">
    <?php if ($success_data): ?>
        <div class="text-center bg-white p-5 rounded-4 shadow-sm mx-auto" style="max-width: 600px;">
            <i class="fas fa-check-circle text-success mb-4" style="font-size: 5rem;"></i>
            <h2 class="fw-bold">Đặt hàng thành công!</h2>
            <p>Mã đơn: <b>#<?= $success_data['id'] ?></b></p>
            <h4 class="text-danger fw-bold my-4">TỔNG: <?= number_format($success_data['total']) ?> đ</h4>
            <a href="index.php" class="btn btn-primary px-5 py-2 rounded-pill">VỀ TRANG CHỦ</a>

<a href="invoice.php?id=<?= $success_data['id'] ?>" 
class="btn btn-success px-5 py-2 rounded-pill ms-2"
target="_blank">

<i class="fas fa-file-invoice"></i>
Xuất hóa đơn

</a>
        </div>
    <?php else: ?>
        <form method="POST" id="checkoutForm">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card-custom mb-4">
                        <h5 class="section-title">1. Thông tin người nhận</h5>
                        <div class="row g-3">
                            <div class="col-md-6"><input type="text" name="fullname" class="form-control"
value="<?= htmlspecialchars($old['fullname'] ?? '') ?>"
placeholder="Họ tên" required></div>
                            <div class="col-md-6"><input type="text" name="phone" class="form-control"
value="<?= htmlspecialchars($old['phone'] ?? '') ?>"
placeholder="Số điện thoại" required></div>
                            <div class="col-12"><textarea name="address" class="form-control" rows="3"
placeholder="Địa chỉ chi tiết"
required><?= htmlspecialchars($old['address'] ?? '') ?></textarea></div>
                        </div>
                    </div>

                    <div class="card-custom">
                        <h5 class="section-title">2. Phương thức thanh toán</h5>
                       <div class="payment-methods-list">

<label class="payment-item active" onclick="togglePayment('COD', this)">
<img src="https://cdn-icons-png.flaticon.com/512/6491/6491490.png" width="30" class="me-3">
<span class="flex-grow-1">Thanh toán khi nhận hàng (COD)</span>
<input type="radio" name="payment_method" value="COD"
<?= (($old['payment_method'] ?? 'COD') == 'COD') ? 'checked' : '' ?>
class="d-none">
</label>

<label class="payment-item" onclick="togglePayment('BANK', this)">
<img src="https://cdn-icons-png.flaticon.com/512/2830/2830284.png" width="30" class="me-3">
<span class="flex-grow-1">Chuyển khoản ngân hàng</span>
<input type="radio" name="payment_method" value="BANK" class="d-none">
</label>

<label class="payment-item" onclick="togglePayment('MOMO', this)">
<img src="https://th.bing.com/th?q=V%c3%ad+Momo+Logo.png&w=120&h=120&c=1&rs=1&qlt=70&o=7&cb=1&dpr=1.4&pid=InlineBlock&rm=3&mkt=en-WW&cc=VN&setlang=vi&adlt=moderate&t=1&mw=247" width="30" class="me-3">
<span class="flex-grow-1">Ví MoMo</span>
<input type="radio" name="payment_method" value="MOMO" class="d-none">
</label>

<label class="payment-item" onclick="togglePayment('ZALOPAY', this)">
<img src="https://tse4.mm.bing.net/th/id/OIP.B2eN46zF0bixOiFzRfFMOQHaHa?pid=Api&P=0&h=220" width="30" class="me-3">
<span class="flex-grow-1">Ví ZaloPay</span>
<input type="radio" name="payment_method" value="ZALOPAY" class="d-none">
</label>

<label class="payment-item" onclick="togglePayment('CARD', this)">
<img src="https://cdn-icons-png.flaticon.com/512/349/349221.png" width="30" class="me-3">
<span class="flex-grow-1">Thẻ Visa / MasterCard</span>
<input type="radio" name="payment_method" value="CARD" class="d-none">
</label>

</div>
                        
                        <div id="qr-verification-area">
                            <h6 class="fw-bold text-primary">QUÉT MÃ THANH TOÁN</h6>
                            <img src="" id="qr-preview-img" class="qr-img-preview">
                            <div class="form-check mt-2 d-flex justify-content-center">
                                <input class="form-check-input me-2" type="checkbox" id="checkConfirmed">
                                <label class="form-check-label small fw-bold text-danger" for="checkConfirmed">Tôi cam kết đã chuyển khoản đúng số tiền</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card-custom sticky-top" style="top: 20px;">
                        <h5 class="fw-bold mb-4">Đơn hàng của bạn</h5>
                        <div class="order-summary mb-4">
                            <?php if(empty($cart_items)): ?>
                                <p class="text-center text-muted">Giỏ hàng trống</p>
                            <?php else: foreach($cart_items as $item): ?>
                                <div class="cart-item-sm">
                                    <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="">
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-truncate small" style="max-width: 150px;"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="text-primary fw-bold mb-1 small"><?= number_format($item['price_new']) ?>đ</div>
                                        
                                        <div class="qty-control">
                                            <button type="submit" name="update_qty" value="1" class="btn-qty" onclick="setUpdate('<?= $item['id'] ?>', 'minus')"><i class="fas fa-minus"></i></button>
                                            <span class="px-2 small fw-bold"><?= $item['qty'] ?></span>
                                            <button type="submit" name="update_qty" value="1" class="btn-qty" onclick="setUpdate('<?= $item['id'] ?>', 'plus')"><i class="fas fa-plus"></i></button>
                                        </div>
                                    </div>
                                    <div class="fw-bold text-end" style="min-width: 80px;"><?= number_format($item['subtotal']) ?>đ</div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>

                        <input type="hidden" name="product_id" id="update_p_id">
                        <input type="hidden" name="action" id="update_action">

                        <div class="mb-3">
                            <div class="input-group input-group-sm mt-2">
<input type="text" name="coupon_code" class="form-control"
value="<?= htmlspecialchars($coupon_code) ?>"
placeholder="Mã giảm giá">

<button type="submit" name="apply_coupon" class="btn btn-dark">
Áp dụng
</button>
</div>


                        <div class="d-flex justify-content-between mb-2"><span>Tạm tính:</span><span><?= number_format($total_bill) ?>đ</span></div>
                        <div class="d-flex justify-content-between mb-2">
<span>Tạm tính:</span>
<span><?= number_format($total_bill) ?>đ</span>
</div>

<?php if($discount > 0): ?>
<div class="d-flex justify-content-between text-success mb-2">
<span>Giảm giá:</span>
<b>-<?= number_format($discount) ?>đ</b>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between mb-2">
<span>Thuế VAT (10%):</span>
<span><?= number_format($vat) ?>đ</span>
</div>
                        <?php if($discount > 0): ?>
                            <div class="d-flex justify-content-between text-success mb-2"><span>Giảm giá:</span><b>-<?= number_format($discount) ?>đ</b></div>
                        <?php endif; ?>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="h5 fw-bold">TỔNG CỘNG:</span>
                            <span class="h4 text-danger fw-bold"><?= number_format($final_total) ?>đ</span>
                        </div>

                        <button type="submit" name="checkout_action" class="btn btn-primary w-100 py-3 fw-bold shadow" <?= empty($cart_items) ? 'disabled' : '' ?>>XÁC NHẬN ĐẶT HÀNG</button>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<style>
 .coupon-floating{
position: fixed;
right: 20px;
top: 120px;
width: 320px;          /* rộng hơn */
max-height: 500px;     /* cao hơn */
overflow-y: auto;      /* có scroll nếu nhiều mã */
background: #fff;
padding: 18px;
border-radius: 12px;
box-shadow: 0 10px 25px rgba(0,0,0,0.15);
z-index: 999;
}

.coupon-box{
border:1px dashed #ddd;
padding:10px;
border-radius:8px;
background:#fff7f7;
margin-bottom:8px;
}
</style>
<script>
   function togglePayment(method, element) {

document.querySelectorAll('.payment-item')
.forEach(item => item.classList.remove('active'));

element.classList.add('active');
element.querySelector('input').checked = true;

const qrArea = document.getElementById('qr-verification-area');
const qrImg = document.getElementById('qr-preview-img');
const checkConfirm = document.getElementById('checkConfirmed');
const qrTitle = qrArea.querySelector('h6');

if(method === "COD"){

qrArea.style.display="none";
checkConfirm.required=false;

}else{

qrArea.style.display="block";
checkConfirm.required=true;

const BANK_ID="CAKE";
const ACCOUNT_NO="0366388104";
const ACCOUNT_NAME="TRAN VIET DUC";
const AMOUNT="<?= $final_total ?>";
const DESC="DH_<?= time() ?>";

let path="";

switch(method){

case "BANK":

path=`https://img.vietqr.io/image/${BANK_ID}-${ACCOUNT_NO}-compact.png?amount=${AMOUNT}&addInfo=${DESC}&accountName=${ACCOUNT_NAME}`;
qrTitle.innerHTML="🏦 Chuyển khoản ngân hàng";
break;

case "CARD":

path=`https://img.vietqr.io/image/${BANK_ID}-${ACCOUNT_NO}-compact.png?amount=${AMOUNT}&addInfo=CARD_${DESC}`;
qrTitle.innerHTML="💳 Thanh toán thẻ quốc tế";
break;

case "MOMO":

path="images/momo_qr.png";
qrTitle.innerHTML="📱 Ví điện tử MoMo";
break;

case "ZALOPAY":

path="images/zalo_qr.png";
qrTitle.innerHTML="📱 Ví điện tử ZaloPay";
break;

}

qrImg.src=path;

}

}

// Hàm xử lý cập nhật số lượng
function setUpdate(productId, action) {
    // Gán ID sản phẩm vào input hidden
    document.getElementById('update_p_id').value = productId;
    // Gán hành động (plus/minus) vào input hidden
    document.getElementById('update_action').value = action;
    
    // Tự động submit form để PHP xử lý
    document.getElementById('checkoutForm').submit();
}

function selectCoupon(code){

const form = document.getElementById("checkoutForm");

const input = document.querySelector('input[name="coupon_code"]');
input.value = code;

const apply = document.createElement("input");
apply.type = "hidden";
apply.name = "apply_coupon";
apply.value = "1";

form.appendChild(apply);
form.submit();

}

function removeCoupon(){

const form = document.getElementById("checkoutForm");

const input = document.createElement("input");
input.type = "hidden";
input.name = "remove_coupon";
input.value = "1";

form.appendChild(input);
form.submit();

}
</script>
<div class="coupon-floating">

<h6 class="fw-bold mb-2">🎁 Khuyến mãi đang có</h6>

<?php if(!empty($coupons)): ?>
<?php foreach($coupons as $cp): ?>

<div class="coupon-box d-flex justify-content-between align-items-center mb-2">

<div>
<b class="text-danger"><?= $cp['discount_percent'] ?>%</b>
- Mã: <b><?= $cp['code'] ?></b><br>
<small>HSD: <?= $cp['expiry_date'] ?></small>
</div>

<div class="d-flex gap-1">

<?php if(isset($_SESSION['applied_coupon']) && $_SESSION['applied_coupon'] == $cp['code']): ?>

<button type="button"
class="btn btn-sm btn-outline-danger"
style="font-size:12px;padding:3px 8px;"
onclick="removeCoupon()">
Bỏ
</button>

<?php else: ?>

<button type="button"
class="btn btn-sm btn-success"
style="font-size:12px;padding:3px 8px;"
onclick="selectCoupon('<?= $cp['code'] ?>')">
Chọn
</button>

<?php endif; ?>

</div>

</div>

<?php endforeach; ?>
<?php else: ?>
<div class="text-muted small">Không có khuyến mãi</div>
<?php endif; ?>

</div>
</body>
</html>
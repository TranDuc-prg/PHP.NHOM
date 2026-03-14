<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

session_start();
require_once "config/db.php";

/* =================================
   Nếu đã đăng nhập thì chuyển trang
================================= */

if(isset($_SESSION['user_id'])){

    if($_SESSION['role'] == 'admin'){
        header("Location: admin_users.php");
    }
    elseif($_SESSION['role'] == 'staff'){
        header("Location: staff_dashboard.php");
    }
    else{
        header("Location: index.php");
    }

    exit();
}


/* =================================
   Xử lý đăng nhập
================================= */

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if($email != "" && $password != ""){

        $stmt = $conn->prepare("
        SELECT id, fullname, password, role 
        FROM users 
        WHERE email=? 
        LIMIT 1
        ");

        if($stmt){

            $stmt->bind_param("s",$email);
            $stmt->execute();
            $result = $stmt->get_result();

            if($result->num_rows > 0){

                $user = $result->fetch_assoc();

                /* kiểm tra mật khẩu */

                if(password_verify($password,$user['password'])){

                    session_regenerate_id(true);

                    $_SESSION['user_id']  = $user['id'];
                    $_SESSION['fullname'] = $user['fullname'];
                    $_SESSION['role']     = $user['role'];

                    /* chuyển trang theo quyền */

                    if($user['role'] == 'admin'){
                        header("Location: admin_users.php");
                    }
                    elseif($user['role'] == 'staff'){
                        header("Location: staff_dashboard.php");
                    }
                    else{
                        header("Location: index.php");
                    }

                    exit();

                }else{
                    $err = "Sai mật khẩu!";
                }

            }else{
                $err = "Email không tồn tại!";
            }

            $stmt->close();

        }else{
            $err = "Lỗi hệ thống!";
        }

    }else{
        $err = "Vui lòng nhập đầy đủ thông tin!";
    }

}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Đăng nhập hệ thống</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">


<style>

body{
background:#0f172a;
display:flex;
align-items:center;
justify-content:center;
height:100vh;
font-family:Arial;
}

.login-box{
width:380px;
background:white;
padding:30px;
border-radius:12px;
box-shadow:0 10px 30px rgba(0,0,0,0.2);
}

.logo{
text-align:center;
font-size:22px;
font-weight:bold;
color:#2563eb;
margin-bottom:20px;
}

</style>

</head>

<body>

<div class="login-box">

<div class="logo">
VIET DUC PHAMACY
</div>

<?php if(isset($err)): ?>
<div class="alert alert-danger text-center p-2">
<?= htmlspecialchars($err) ?>
</div>
<?php endif; ?>

<form method="POST">

<div class="mb-3">

<label class="form-label fw-bold">Email</label>

<input
type="email"
name="email"
class="form-control"
placeholder="example@email.com"
required>

</div>

<div class="mb-3">

<label class="form-label fw-bold">Mật khẩu</label>

<input
type="password"
name="password"
class="form-control"
placeholder="••••••••"
required>

</div>

<button
type="submit"
name="login"
class="btn btn-primary w-100">

ĐĂNG NHẬP

</button>

<div class="text-center mt-3">
Chưa có tài khoản?
<a href="register.php" class="fw-bold text-decoration-none">
Đăng ký ngay
</a>
</div>
</form>

</div>

</body>
</html>
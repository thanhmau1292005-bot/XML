<?php
session_start();

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}

// Nếu đã đăng nhập rồi thì chuyển về trang chủ
if (isset($_SESSION['thuthu'])) {
    header("Location: index.php");
    exit;
}

$accFile = 'taikhoan.xml';
if (!file_exists($accFile)) {
    $init = new DOMDocument('1.0', 'UTF-8');
    $init->formatOutput = true;
    $root = $init->createElement('danhsachtaikhoan');
    $init->appendChild($root);
    $init->save($accFile);
}

$dom = new DOMDocument();
$dom->load($accFile);
$taiKhoan = $dom->getElementsByTagName('taikhoan');
$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dangnhap'])) {
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    $timThay = false;
    foreach ($taiKhoan as $tk) {
        $u = $tk->getElementsByTagName('username')->item(0)->nodeValue;
        $p = $tk->getElementsByTagName('password')->item(0)->nodeValue;
        $hoten = $tk->getElementsByTagName('hoten')->item(0)->nodeValue;

        if ($user === $u && $pass === $p) {
            $_SESSION['thuthu'] = [
                'username' => $u,
                'hoten'    => $hoten
            ];
            $timThay = true;
            break;
        }
    }

    if ($timThay) {
        header("Location: index.php");
        exit;
    } else {
        $loi = "Sai tên đăng nhập hoặc mật khẩu thủ thư!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng Nhập Thủ Thư (XML)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center fw-bold py-3">
                    ĐĂNG NHẬP THỦ THƯ
                </div>
                <div class="card-body p-4">
                    <?php if ($taiKhoan->length === 0): ?>
                        <div class="alert alert-warning py-2">Chưa có tài khoản thủ thư. Hãy thêm tài khoản vào tệp taikhoan.xml trên máy chủ.</div>
                    <?php endif; ?>
                    <?php if ($loi !== ''): ?>
                        <div class="alert alert-danger py-2"><?= htmlspecialchars($loi) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Tên đăng nhập</label>
                            <input type="text" name="username" class="form-control" required autofocus placeholder="Tên đăng nhập">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" required placeholder="Mật khẩu">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="dangnhap" class="btn btn-primary fw-bold">Đăng Nhập</button>
                            <a href="index.php" class="btn btn-outline-secondary">Quay lại trang xem (Không đăng nhập)</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
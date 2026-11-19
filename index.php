<?php
$xmlFile = 'thuvien.xml';

// Khởi tạo file XML nếu chưa tồn tại
if (!file_exists($xmlFile)) {
    $initDom = new DOMDocument('1.0', 'UTF-8');
    $initDom->formatOutput = true;
    $root = $initDom->createElement('thuvien');
    $initDom->appendChild($root);
    $initDom->save($xmlFile);
}

$dom = new DOMDocument();
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;
$dom->load($xmlFile);
$xpath = new DOMXPath($dom);

$thongbao = '';
$editBook = null;

// 1. CHỨC NĂNG THÊM MỚI & CẬP NHẬT DỮ LIỆU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['luu'])) {
    $masach  = trim($_POST['masach']);
    $tensach = trim($_POST['tensach']);
    $tacgia  = trim($_POST['tacgia']);
    $theloai = trim($_POST['theloai']);
    $namxb   = (int)$_POST['namxb'];
    $soluong = (int)$_POST['soluong'];
    $gia     = (int)$_POST['gia'];
    $hanhdong = $_POST['hanhdong'];

    if ($hanhdong === 'them') {
        // Kiểm tra trùng mã sách bằng XPath
        $check = $xpath->query("//sach[@masach='$masach']");
        if ($check->length > 0) {
            $thongbao = "<div class='alert alert-danger'>Lỗi: Mã sách <b>$masach</b> đã tồn tại!</div>";
        } else {
            $sach = $dom->createElement('sach');
            $sach->setAttribute('masach', $masach);
            $sach->appendChild($dom->createElement('tensach', htmlspecialchars($tensach)));
            $sach->appendChild($dom->createElement('tacgia', htmlspecialchars($tacgia)));
            $sach->appendChild($dom->createElement('theloai', htmlspecialchars($theloai)));
            $sach->appendChild($dom->createElement('namxb', $namxb));
            $sach->appendChild($dom->createElement('soluong', $soluong));
            $sach->appendChild($dom->createElement('gia', $gia));

            $dom->documentElement->appendChild($sach);
            $dom->save($xmlFile);
            $thongbao = "<div class='alert alert-success'>Đã thêm mới sách <b>$tensach</b> thành công!</div>";
        }
    } elseif ($hanhdong === 'sua') {
        $nodes = $xpath->query("//sach[@masach='$masach']");
        if ($nodes->length > 0) {
            $sach = $nodes->item(0);
            $sach->getElementsByTagName('tensach')->item(0)->nodeValue = htmlspecialchars($tensach);
            $sach->getElementsByTagName('tacgia')->item(0)->nodeValue  = htmlspecialchars($tacgia);
            $sach->getElementsByTagName('theloai')->item(0)->nodeValue = htmlspecialchars($theloai);
            $sach->getElementsByTagName('namxb')->item(0)->nodeValue   = $namxb;
            $sach->getElementsByTagName('soluong')->item(0)->nodeValue = $soluong;
            $sach->getElementsByTagName('gia')->item(0)->nodeValue     = $gia;

            $dom->save($xmlFile);
            $thongbao = "<div class='alert alert-info'>Đã cập nhật thông tin sách <b>$masach</b>!</div>";
        }
    }
}

// 2. CHỨC NĂNG XÓA DỮ LIỆU
if (isset($_GET['xoa'])) {
    $maXoa = $_GET['xoa'];
    $nodes = $xpath->query("//sach[@masach='$maXoa']");
    if ($nodes->length > 0) {
        $node = $nodes->item(0);
        $node->parentNode->removeChild($node);
        $dom->save($xmlFile);
        header("Location: index.php?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $thongbao = "<div class='alert alert-warning'>Đã xóa sách khỏi cơ sở dữ liệu XML!</div>";
}

// Lấy thông tin sách đưa lên Form khi bấm nút "Sửa"
if (isset($_GET['sua'])) {
    $maSua = $_GET['sua'];
    $nodes = $xpath->query("//sach[@masach='$maSua']");
    if ($nodes->length > 0) {
        $n = $nodes->item(0);
        $editBook = [
            'masach'  => $n->getAttribute('masach'),
            'tensach' => $n->getElementsByTagName('tensach')->item(0)->nodeValue,
            'tacgia'  => $n->getElementsByTagName('tacgia')->item(0)->nodeValue,
            'theloai' => $n->getElementsByTagName('theloai')->item(0)->nodeValue,
            'namxb'   => $n->getElementsByTagName('namxb')->item(0)->nodeValue,
            'soluong' => $n->getElementsByTagName('soluong')->item(0)->nodeValue,
            'gia'     => $n->getElementsByTagName('gia')->item(0)->nodeValue,
        ];
    }
}

// 3. CHỨC NĂNG ĐIỂM THƯỞNG: XUẤT FILE EXCEL (CSV)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=danh_sach_thu_vien.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // Hỗ trợ tiếng Việt UTF-8 trong Excel
    fputcsv($output, ['Mã Sách', 'Tên Sách', 'Tác Giả', 'Thể Loại', 'Năm XB', 'Số Lượng', 'Giá Tiền']);
    foreach ($dom->getElementsByTagName('sach') as $s) {
        fputcsv($output, [
            $s->getAttribute('masach'),
            $s->getElementsByTagName('tensach')->item(0)->nodeValue,
            $s->getElementsByTagName('tacgia')->item(0)->nodeValue,
            $s->getElementsByTagName('theloai')->item(0)->nodeValue,
            $s->getElementsByTagName('namxb')->item(0)->nodeValue,
            $s->getElementsByTagName('soluong')->item(0)->nodeValue,
            $s->getElementsByTagName('gia')->item(0)->nodeValue
        ]);
    }
    fclose($output);
    exit;
}

// 4. ĐỌC DỮ LIỆU, TÌM KIẾM & THỐNG KÊ
$tukhoa = isset($_GET['tukhoa']) ? trim($_GET['tukhoa']) : '';
$locTheLoai = isset($_GET['loctheloai']) ? trim($_GET['loctheloai']) : '';

$danhSach = [];
$tongDauSach = 0;
$tongSoCuon = 0;
$tongGiaTri = 0;
$sachSapHet = 0;
$thongKeTheLoai = [];

foreach ($dom->getElementsByTagName('sach') as $s) {
    $ma  = $s->getAttribute('masach');
    $ten = $s->getElementsByTagName('tensach')->item(0)->nodeValue;
    $tg  = $s->getElementsByTagName('tacgia')->item(0)->nodeValue;
    $tl  = $s->getElementsByTagName('theloai')->item(0)->nodeValue;
    $nam = (int)$s->getElementsByTagName('namxb')->item(0)->nodeValue;
    $sl  = (int)$s->getElementsByTagName('soluong')->item(0)->nodeValue;
    $gia = (int)$s->getElementsByTagName('gia')->item(0)->nodeValue;

    // Tính toán thống kê trên toàn bộ dữ liệu XML
    $tongDauSach++;
    $tongSoCuon += $sl;
    $tongGiaTri += ($sl * $gia);
    if ($sl < 3) $sachSapHet++;
    $thongKeTheLoai[$tl] = ($thongKeTheLoai[$tl] ?? 0) + $sl;

    // Lọc theo từ khóa tìm kiếm và thể loại
    $khopTuKhoa = ($tukhoa === '') ||
                  (mb_stripos($ma, $tukhoa) !== false) ||
                  (mb_stripos($ten, $tukhoa) !== false) ||
                  (mb_stripos($tg, $tukhoa) !== false);
    $khopTheLoai = ($locTheLoai === '') || ($tl === $locTheLoai);

    if ($khopTuKhoa && $khopTheLoai) {
        $danhSach[] = [
            'masach' => $ma, 'tensach' => $ten, 'tacgia' => $tg,
            'theloai' => $tl, 'namxb' => $nam, 'soluong' => $sl, 'gia' => $gia
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Sách Thư Viện - XML & Ứng Dụng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="p-3 mb-4 bg-primary text-white rounded shadow-sm d-flex justify-content-between align-items-center">
        <div>
            <h3 class="mb-0">HỆ THỐNG QUẢN LÝ SÁCH THƯ VIỆN (XML)</h3>
            <small>Học phần: XML và Ứng dụng - Khoa Kỹ thuật và Công nghệ</small>
        </div>
        <a href="thuvien.xml" target="_blank" class="btn btn-light btn-sm fw-bold">Xem file XML gốc</a>
    </div>

    <?= $thongbao ?>

    <!-- KHỐI THỐNG KÊ DỮ LIỆU -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-primary shadow-sm">
                <div class="card-body text-center">
                    <h6 class="text-muted">Tổng Số Đầu Sách</h6>
                    <h3 class="text-primary fw-bold"><?= $tongDauSach ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-success shadow-sm">
                <div class="card-body text-center">
                    <h6 class="text-muted">Tổng Số Cuốn Sách</h6>
                    <h3 class="text-success fw-bold"><?= $tongSoCuon ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-info shadow-sm">
                <div class="card-body text-center">
                    <h6 class="text-muted">Tổng Giá Trị Kho Sách</h6>
                    <h3 class="text-info fw-bold"><?= number_format($tongGiaTri, 0, ',', '.') ?> đ</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-danger shadow-sm">
                <div class="card-body text-center">
                    <h6 class="text-muted">Sách Sắp Hết (&lt; 3 cuốn)</h6>
                    <h3 class="text-danger fw-bold"><?= $sachSapHet ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- FORM NHẬP / CẬP NHẬT DỮ LIỆU -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">
                    <?= $editBook ? 'CẬP NHẬT THÔNG TIN SÁCH' : 'THÊM SÁCH MỚI' ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php">
                        <input type="hidden" name="hanhdong" value="<?= $editBook ? 'sua' : 'them' ?>">

                        <div class="mb-2">
                            <label class="form-label fw-bold">Mã sách (*)</label>
                            <input type="text" name="masach" class="form-control" required
                                   value="<?= $editBook['masach'] ?? '' ?>" <?= $editBook ? 'readonly' : '' ?> placeholder="VD: S06">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Tên sách (*)</label>
                            <input type="text" name="tensach" class="form-control" required
                                   value="<?= $editBook['tensach'] ?? '' ?>" placeholder="Nhập tên sách...">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Tác giả (*)</label>
                            <input type="text" name="tacgia" class="form-control" required
                                   value="<?= $editBook['tacgia'] ?? '' ?>" placeholder="Nhập tên tác giả...">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Thể loại</label>
                            <select name="theloai" class="form-select">
                                <?php
                                $cacTheLoai = ['Giáo trình', 'Tham khảo', 'Khoa học', 'Văn học', 'Kỹ năng'];
                                foreach ($cacTheLoai as $tl) {
                                    $sel = (isset($editBook['theloai']) && $editBook['theloai'] === $tl) ? 'selected' : '';
                                    echo "<option value='$tl' $sel>$tl</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label fw-bold">Năm XB</label>
                                <input type="number" name="namxb" class="form-control" required
                                       value="<?= $editBook['namxb'] ?? date('Y') ?>">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label fw-bold">Số lượng</label>
                                <input type="number" name="soluong" class="form-control" required min="0"
                                       value="<?= $editBook['soluong'] ?? 1 ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Giá tiền (VNĐ)</label>
                            <input type="number" name="gia" class="form-control" required min="0" step="1000"
                                   value="<?= $editBook['gia'] ?? 50000 ?>">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="luu" class="btn btn-primary fw-bold">
                                <?= $editBook ? 'Lưu Cập Nhật' : '+ Thêm Vào XML' ?>
                            </button>
                            <?php if ($editBook): ?>
                                <a href="index.php" class="btn btn-secondary">Hủy chỉnh sửa</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Thống kê phụ theo thể loại -->
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-secondary text-white fw-bold">THỐNG KÊ THEO THỂ LOẠI</div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($thongKeTheLoai as $tl => $sl): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($tl) ?>
                            <span class="badge bg-primary rounded-pill"><?= $sl ?> cuốn</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- BẢNG TÌM KIẾM & XUẤT DỮ LIỆU RA GIAO DIỆN WEB -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <form method="GET" action="index.php" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="tukhoa" class="form-control"
                                   placeholder="Tìm mã, tên sách, tác giả..." value="<?= htmlspecialchars($tukhoa) ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="loctheloai" class="form-select">
                                <option value="">-- Tất cả thể loại --</option>
                                <?php foreach ($cacTheLoai as $tl): ?>
                                    <option value="<?= $tl ?>" <?= ($locTheLoai === $tl) ? 'selected' : '' ?>><?= $tl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-1">
                            <button type="submit" class="btn btn-dark">Tìm kiếm</button>
                            <a href="index.php" class="btn btn-outline-secondary">Làm mới</a>
                            <a href="index.php?export=csv" class="btn btn-success ms-auto" title="Điểm thưởng: Xuất Excel">Xuất Excel</a>
                        </div>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0 align-middle">
                            <thead class="table-light text-center">
                                <tr>
                                    <th>Mã</th>
                                    <th>Tên Sách</th>
                                    <th>Tác Giả</th>
                                    <th>Thể Loại</th>
                                    <th>Năm XB</th>
                                    <th>SL</th>
                                    <th>Giá Tiền</th>
                                    <th>Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($danhSach) === 0): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-4">Không tìm thấy dữ liệu sách phù hợp.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($danhSach as $b): ?>
                                        <tr class="<?= ($b['soluong'] < 3) ? 'table-warning' : '' ?>">
                                            <td class="text-center fw-bold"><?= htmlspecialchars($b['masach']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($b['tensach']) ?>
                                                <?php if ($b['soluong'] < 3): ?>
                                                    <span class="badge bg-danger ms-1">Sắp hết</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($b['tacgia']) ?></td>
                                            <td class="text-center"><span class="badge bg-info text-dark"><?= htmlspecialchars($b['theloai']) ?></span></td>
                                            <td class="text-center"><?= $b['namxb'] ?></td>
                                            <td class="text-center fw-bold"><?= $b['soluong'] ?></td>
                                            <td class="text-end"><?= number_format($b['gia'], 0, ',', '.') ?> đ</td>
                                            <td class="text-center text-nowrap">
                                                <a href="index.php?sua=<?= urlencode($b['masach']) ?>" class="btn btn-sm btn-warning">Sửa</a>
                                                <a href="index.php?xoa=<?= urlencode($b['masach']) ?>" class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Bạn có chắc muốn xóa sách <?= htmlspecialchars($b['tensach']) ?>?');">Xóa</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
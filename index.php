<?php
$xmlFile = 'thuvien.xml';

// Hàm hỗ trợ ghi văn bản an toàn vào XML (tránh lỗi ký tự &, <, >)
function addXmlChild($dom, $parent, $tagName, $value) {
    $el = $dom->createElement($tagName);
    $el->appendChild($dom->createTextNode((string)$value));
    $parent->appendChild($el);
}

function setXmlText($dom, $parent, $tagName, $value) {
    $el = $parent->getElementsByTagName($tagName)->item(0);
    if ($el) {
        while ($el->firstChild) {
            $el->removeChild($el->firstChild);
        }
        $el->appendChild($dom->createTextNode((string)$value));
    }
}

// Khởi tạo file XML nếu chưa tồn tại
if (!file_exists($xmlFile)) {
    $initDom = new DOMDocument('1.0', 'UTF-8');
    $initDom->formatOutput = true;
    $initDom->appendChild($initDom->createElement('thuvien'));
    $initDom->save($xmlFile);
}

$dom = new DOMDocument();
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;
$dom->load($xmlFile);
$xpath = new DOMXPath($dom);

$thongbao = '';
$editBook = null;

// 1. THÊM MỚI & CẬP NHẬT SÁCH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['luu'])) {
    $masach   = str_replace("'", "", trim($_POST['masach']));
    $tensach  = trim($_POST['tensach']);
    $tacgia   = trim($_POST['tacgia']);
    $theloai  = trim($_POST['theloai']);
    $namxb    = (int)$_POST['namxb'];
    $soluong  = max(0, (int)$_POST['soluong']);
    $gia      = max(0, (int)$_POST['gia']);
    $hanhdong = $_POST['hanhdong'];

    if ($hanhdong === 'them') {
        $check = $xpath->query("//sach[@masach='$masach']");
        if ($check->length > 0) {
            $thongbao = "<div class='alert alert-danger'>Lỗi: Mã sách <b>" . htmlspecialchars($masach) . "</b> đã tồn tại!</div>";
        } else {
            $sach = $dom->createElement('sach');
            $sach->setAttribute('masach', $masach);
            addXmlChild($dom, $sach, 'tensach', $tensach);
            addXmlChild($dom, $sach, 'tacgia', $tacgia);
            addXmlChild($dom, $sach, 'theloai', $theloai);
            addXmlChild($dom, $sach, 'namxb', $namxb);
            addXmlChild($dom, $sach, 'soluong', $soluong);
            addXmlChild($dom, $sach, 'gia', $gia);

            $dom->documentElement->appendChild($sach);
            $dom->save($xmlFile);
            $thongbao = "<div class='alert alert-success'>Đã thêm mới sách <b>" . htmlspecialchars($tensach) . "</b> thành công!</div>";
        }
    } elseif ($hanhdong === 'sua') {
        $nodes = $xpath->query("//sach[@masach='$masach']");
        if ($nodes->length > 0) {
            $sach = $nodes->item(0);
            setXmlText($dom, $sach, 'tensach', $tensach);
            setXmlText($dom, $sach, 'tacgia', $tacgia);
            setXmlText($dom, $sach, 'theloai', $theloai);
            setXmlText($dom, $sach, 'namxb', $namxb);
            setXmlText($dom, $sach, 'soluong', $soluong);
            setXmlText($dom, $sach, 'gia', $gia);

            $dom->save($xmlFile);
            $thongbao = "<div class='alert alert-info'>Đã cập nhật thông tin sách <b>" . htmlspecialchars($masach) . "</b>!</div>";
        }
    }
}

// 2. XÓA SÁCH
if (isset($_GET['xoa'])) {
    $maXoa = str_replace("'", "", $_GET['xoa']);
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

// Nạp thông tin lên Form khi bấm Sửa
if (isset($_GET['sua'])) {
    $maSua = str_replace("'", "", $_GET['sua']);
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

// 3. XUẤT EXCEL (.XLS) KHO SÁCH CÓ KẺ BẢNG & ĐỊNH DẠNG ĐẸP
if (isset($_GET['export']) && ($_GET['export'] === 'csv' || $_GET['export'] === 'excel')) {
    header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
    header("Content-Disposition: attachment; filename=BaoCao_KhoSach_ThuVien.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    $tongCuon = 0;
    $tongTien = 0;
    $stt = 1;
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <style>
            body { font-family: "Times New Roman", serif; font-size: 12pt; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #000000; padding: 6px 10px; vertical-align: middle; }
            .title { font-size: 16pt; font-weight: bold; text-align: center; border: none; color: #1B4F72; }
            .subtitle { font-size: 11pt; font-style: italic; text-align: center; border: none; padding-bottom: 12px; }
            .header { background-color: #1B4F72; color: #FFFFFF; font-weight: bold; text-align: center; }
            .center { text-align: center; }
            .right { text-align: right; }
            .bold { font-weight: bold; }
            .warn { background-color: #FFF3CD; }
            .danger { background-color: #F8D7DA; color: #842029; }
            .total-row { background-color: #D6EAF8; font-weight: bold; }
            .text-fmt { mso-number-format: "\@"; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="9" class="title">BÁO CÁO DANH SÁCH KHO SÁCH THƯ VIỆN</td></tr>
            <tr><td colspan="9" class="subtitle">Ngày xuất báo cáo: <?= date('d/m/Y H:i') ?></td></tr>
            <tr>
                <th class="header">STT</th>
                <th class="header">Mã Sách</th>
                <th class="header">Tên Sách</th>
                <th class="header">Tác Giả</th>
                <th class="header">Thể Loại</th>
                <th class="header">Năm XB</th>
                <th class="header">SL Tồn</th>
                <th class="header">Đơn Giá (VNĐ)</th>
                <th class="header">Thành Tiền (VNĐ)</th>
            </tr>
            <?php foreach ($dom->getElementsByTagName('sach') as $s):
                $ma  = $s->getAttribute('masach');
                $ten = $s->getElementsByTagName('tensach')->item(0)->nodeValue;
                $tg  = $s->getElementsByTagName('tacgia')->item(0)->nodeValue;
                $tl  = $s->getElementsByTagName('theloai')->item(0)->nodeValue;
                $nam = (int)$s->getElementsByTagName('namxb')->item(0)->nodeValue;
                $sl  = (int)$s->getElementsByTagName('soluong')->item(0)->nodeValue;
                $gia = (int)$s->getElementsByTagName('gia')->item(0)->nodeValue;
                $thanhTien = $sl * $gia;
                $tongCuon += $sl;
                $tongTien += $thanhTien;
                $rowClass = ($sl == 0) ? 'danger' : (($sl < 3) ? 'warn' : '');
            ?>
            <tr class="<?= $rowClass ?>">
                <td class="center"><?= $stt++ ?></td>
                <td class="center bold text-fmt"><?= htmlspecialchars($ma) ?></td>
                <td><?= htmlspecialchars($ten) ?></td>
                <td><?= htmlspecialchars($tg) ?></td>
                <td class="center"><?= htmlspecialchars($tl) ?></td>
                <td class="center"><?= $nam ?></td>
                <td class="center bold"><?= $sl ?></td>
                <td class="right"><?= number_format($gia, 0, ',', '.') ?></td>
                <td class="right"><?= number_format($thanhTien, 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="6" class="center">TỔNG CỘNG (<?= $stt - 1 ?> đầu sách)</td>
                <td class="center"><?= $tongCuon ?></td>
                <td></td>
                <td class="right"><?= number_format($tongTien, 0, ',', '.') ?> đ</td>
            </tr>
        </table>
    </body>
    </html>
    <?php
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

    $tongDauSach++;
    $tongSoCuon += $sl;
    $tongGiaTri += ($sl * $gia);
    if ($sl < 3) $sachSapHet++;
    $thongKeTheLoai[$tl] = ($thongKeTheLoai[$tl] ?? 0) + $sl;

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
    <title>Quản Lý Kho Sách Thư Viện (XML)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <!-- THANH ĐIỀU HƯỚNG -->
    <div class="p-3 mb-4 bg-primary text-white rounded shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h3 class="mb-0">HỆ THỐNG QUẢN LÝ THƯ VIỆN</h3>
            <small>Học phần: XML và Ứng dụng - Khoa Kỹ thuật và Công nghệ</small>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-light btn-sm fw-bold">Kho Sách</a>
            <a href="muontra.php" class="btn btn-warning btn-sm fw-bold">Quản Lý Mượn - Trả</a>
            <a href="thuvien.xml" target="_blank" class="btn btn-outline-light btn-sm">Xem thuvien.xml</a>
        </div>
    </div>

    <?= $thongbao ?>

    <!-- THỐNG KÊ KHO SÁCH -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-primary shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Tổng Số Đầu Sách</h6>
                    <h3 class="text-primary fw-bold"><?= $tongDauSach ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-success shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Tổng Số Cuốn Tồn Kho</h6>
                    <h3 class="text-success fw-bold"><?= $tongSoCuon ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-info shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Tổng Giá Trị Kho Sách</h6>
                    <h3 class="text-info fw-bold"><?= number_format($tongGiaTri, 0, ',', '.') ?> đ</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-danger shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Sách Sắp Hết (&lt; 3 cuốn)</h6>
                    <h3 class="text-danger fw-bold"><?= $sachSapHet ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- FORM THÊM / SỬA SÁCH -->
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
                                   value="<?= htmlspecialchars($editBook['masach'] ?? '') ?>" <?= $editBook ? 'readonly' : '' ?> placeholder="VD: S06">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Tên sách (*)</label>
                            <input type="text" name="tensach" class="form-control" required
                                   value="<?= htmlspecialchars($editBook['tensach'] ?? '') ?>" placeholder="Nhập tên sách...">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Tác giả (*)</label>
                            <input type="text" name="tacgia" class="form-control" required
                                   value="<?= htmlspecialchars($editBook['tacgia'] ?? '') ?>" placeholder="Nhập tên tác giả...">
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
                                <input type="number" name="namxb" class="form-control" required value="<?= $editBook['namxb'] ?? date('Y') ?>">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label fw-bold">Số lượng</label>
                                <input type="number" name="soluong" class="form-control" required min="0" value="<?= $editBook['soluong'] ?? 1 ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Giá tiền (VNĐ)</label>
                            <input type="number" name="gia" class="form-control" required min="0" step="1000" value="<?= $editBook['gia'] ?? 50000 ?>">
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

        <!-- BẢNG DANH SÁCH KHO SÁCH -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <form method="GET" action="index.php" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="tukhoa" class="form-control" placeholder="Tìm mã, tên sách, tác giả..." value="<?= htmlspecialchars($tukhoa) ?>">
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
                            <a href="index.php?export=excel" class="btn btn-success ms-auto">Xuất Excel</a>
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
                                    <th>SL Tồn</th>
                                    <th>Giá Tiền</th>
                                    <th>Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($danhSach) === 0): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">Không tìm thấy dữ liệu sách phù hợp.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($danhSach as $b): ?>
                                        <tr class="<?= ($b['soluong'] == 0) ? 'table-danger' : (($b['soluong'] < 3) ? 'table-warning' : '') ?>">
                                            <td class="text-center fw-bold"><?= htmlspecialchars($b['masach']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($b['tensach']) ?>
                                                <?php if ($b['soluong'] == 0): ?>
                                                    <span class="badge bg-dark ms-1">Hết sách</span>
                                                <?php elseif ($b['soluong'] < 3): ?>
                                                    <span class="badge bg-danger ms-1">Sắp hết</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($b['tacgia']) ?></td>
                                            <td class="text-center"><span class="badge bg-info text-dark"><?= htmlspecialchars($b['theloai']) ?></span></td>
                                            <td class="text-center fw-bold"><?= $b['soluong'] ?></td>
                                            <td class="text-end"><?= number_format($b['gia'], 0, ',', '.') ?> đ</td>
                                            <td class="text-center text-nowrap">
                                                <?php if ($b['soluong'] > 0): ?>
                                                    <a href="muontra.php?chon_masach=<?= urlencode($b['masach']) ?>" class="btn btn-sm btn-primary">Cho mượn</a>
                                                <?php endif; ?>
                                                <a href="index.php?sua=<?= urlencode($b['masach']) ?>" class="btn btn-sm btn-warning">Sửa</a>
                                                <a href="index.php?xoa=<?= urlencode($b['masach']) ?>" class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Xóa sách <?= htmlspecialchars($b['tensach']) ?>?');">Xóa</a>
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
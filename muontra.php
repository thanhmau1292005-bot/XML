<?php
$bookFile   = 'thuvien.xml';
$borrowFile = 'muontra.xml';
$mucPhatMotNgay = 5000; // 5.000 VNĐ / ngày quá hạn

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

// Khởi tạo file muontra.xml nếu chưa có
if (!file_exists($borrowFile)) {
    $init = new DOMDocument('1.0', 'UTF-8');
    $init->formatOutput = true;
    $init->appendChild($init->createElement('danhsachmuon'));
    $init->save($borrowFile);
}

// Nạp 2 file XML
$domBook = new DOMDocument();
$domBook->preserveWhiteSpace = false;
$domBook->formatOutput = true;
$domBook->load($bookFile);
$xpathBook = new DOMXPath($domBook);

$domBorrow = new DOMDocument();
$domBorrow->preserveWhiteSpace = false;
$domBorrow->formatOutput = true;
$domBorrow->load($borrowFile);
$xpathBorrow = new DOMXPath($domBorrow);

$thongbao = '';

// 1. THỦ THƯ LẬP PHIẾU MƯỢN SÁCH (TỰ ĐỘNG TRỪ TỒN KHO TRONG thuvien.xml)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lapphieu'])) {
    $maphieu      = str_replace("'", "", trim($_POST['maphieu']));
    $masach       = str_replace("'", "", trim($_POST['masach']));
    $tennguoi     = trim($_POST['tennguoi']);
    $doituong     = trim($_POST['doituong']);
    $masodinhdanh = trim($_POST['masodinhdanh']);
    $soluongmuon  = (int)$_POST['soluongmuon'];
    $ngaymuon     = $_POST['ngaymuon'];
    $hantra       = $_POST['hantra'];

    // Kiểm tra trùng mã phiếu
    if ($xpathBorrow->query("//phieumuon[@maphieu='$maphieu']")->length > 0) {
        $thongbao = "<div class='alert alert-danger'>Lỗi: Mã phiếu <b>" . htmlspecialchars($maphieu) . "</b> đã tồn tại!</div>";
    } elseif ($soluongmuon <= 0) {
        $thongbao = "<div class='alert alert-danger'>Lỗi: Số lượng mượn phải lớn hơn 0!</div>";
    } elseif ($hantra < $ngaymuon) {
        $thongbao = "<div class='alert alert-danger'>Lỗi: Hạn trả sách không được nhỏ hơn ngày mượn!</div>";
    } else {
        $bookNodes = $xpathBook->query("//sach[@masach='$masach']");
        if ($bookNodes->length === 0) {
            $thongbao = "<div class='alert alert-danger'>Lỗi: Không tìm thấy sách trong kho!</div>";
        } else {
            $book = $bookNodes->item(0);
            $tonKho = (int)$book->getElementsByTagName('soluong')->item(0)->nodeValue;
            $tenSach = $book->getElementsByTagName('tensach')->item(0)->nodeValue;

            if ($tonKho < $soluongmuon) {
                $thongbao = "<div class='alert alert-danger'>Lỗi: Sách <b>" . htmlspecialchars($tenSach) . "</b> chỉ còn <b>$tonKho</b> cuốn trong kho!</div>";
            } else {
                // Trừ số lượng tồn kho trong thuvien.xml
                setXmlText($domBook, $book, 'soluong', $tonKho - $soluongmuon);
                $domBook->save($bookFile);

                // Ghi phiếu mượn mới vào muontra.xml
                $pm = $domBorrow->createElement('phieumuon');
                $pm->setAttribute('maphieu', $maphieu);
                addXmlChild($domBorrow, $pm, 'masach', $masach);
                addXmlChild($domBorrow, $pm, 'tensach', $tenSach);
                addXmlChild($domBorrow, $pm, 'tennguoi', $tennguoi);
                addXmlChild($domBorrow, $pm, 'doituong', $doituong);
                addXmlChild($domBorrow, $pm, 'masodinhdanh', $masodinhdanh);
                addXmlChild($domBorrow, $pm, 'soluongmuon', $soluongmuon);
                addXmlChild($domBorrow, $pm, 'ngaymuon', $ngaymuon);
                addXmlChild($domBorrow, $pm, 'hantra', $hantra);
                addXmlChild($domBorrow, $pm, 'ngaytra', '');
                addXmlChild($domBorrow, $pm, 'trangthai', 'Đang mượn');

                $domBorrow->documentElement->appendChild($pm);
                $domBorrow->save($borrowFile);

                $thongbao = "<div class='alert alert-success'>Thủ thư đã lập phiếu <b>" . htmlspecialchars($maphieu) . "</b> cho <b>" . htmlspecialchars($tennguoi) . "</b> mượn $soluongmuon cuốn <i>" . htmlspecialchars($tenSach) . "</i> (đã tự động trừ tồn kho)!</div>";
            }
        }
    }
}

// 2. THỦ THƯ XÁC NHẬN TRẢ SÁCH (TỰ ĐỘNG CỘNG TRẢ TỒN KHO VÀO thuvien.xml)
if (isset($_GET['tra'])) {
    $maTra = str_replace("'", "", $_GET['tra']);
    $nodes = $xpathBorrow->query("//phieumuon[@maphieu='$maTra']");
    if ($nodes->length > 0) {
        $pm = $nodes->item(0);
        $trangThaiHienTai = $pm->getElementsByTagName('trangthai')->item(0)->nodeValue;
        if ($trangThaiHienTai === 'Đang mượn') {
            $maSach = $pm->getElementsByTagName('masach')->item(0)->nodeValue;
            $slMuon = (int)$pm->getElementsByTagName('soluongmuon')->item(0)->nodeValue;

            // Cộng trả tồn kho vào thuvien.xml
            $bookNodes = $xpathBook->query("//sach[@masach='$maSach']");
            if ($bookNodes->length > 0) {
                $book = $bookNodes->item(0);
                $tonKho = (int)$book->getElementsByTagName('soluong')->item(0)->nodeValue;
                setXmlText($domBook, $book, 'soluong', $tonKho + $slMuon);
                $domBook->save($bookFile);
            }

            // Cập nhật trạng thái Đã trả & ngày trả thực tế
            setXmlText($domBorrow, $pm, 'trangthai', 'Đã trả');
            setXmlText($domBorrow, $pm, 'ngaytra', date('Y-m-d'));
            $domBorrow->save($borrowFile);

            header("Location: muontra.php?msg=returned");
            exit;
        }
    }
}

// 3. THỦ THƯ XÓA PHIẾU MƯỢN (Nếu xóa phiếu đang mượn sẽ hoàn lại tồn kho)
if (isset($_GET['xoa'])) {
    $maXoa = str_replace("'", "", $_GET['xoa']);
    $nodes = $xpathBorrow->query("//phieumuon[@maphieu='$maXoa']");
    if ($nodes->length > 0) {
        $pm = $nodes->item(0);
        $trangThai = $pm->getElementsByTagName('trangthai')->item(0)->nodeValue;
        if ($trangThai === 'Đang mượn') {
            $maSach = $pm->getElementsByTagName('masach')->item(0)->nodeValue;
            $slMuon = (int)$pm->getElementsByTagName('soluongmuon')->item(0)->nodeValue;
            $bookNodes = $xpathBook->query("//sach[@masach='$maSach']");
            if ($bookNodes->length > 0) {
                $book = $bookNodes->item(0);
                $tonKho = (int)$book->getElementsByTagName('soluong')->item(0)->nodeValue;
                setXmlText($domBook, $book, 'soluong', $tonKho + $slMuon);
                $domBook->save($bookFile);
            }
        }
        $pm->parentNode->removeChild($pm);
        $domBorrow->save($borrowFile);
        header("Location: muontra.php?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'returned') {
        $thongbao = "<div class='alert alert-success'>Đã xác nhận trả sách và tự động cộng lại số lượng vào kho sách XML!</div>";
    } elseif ($_GET['msg'] === 'deleted') {
        $thongbao = "<div class='alert alert-warning'>Đã xóa phiếu mượn khỏi hệ thống!</div>";
    }
}

// Hàm tính số ngày quá hạn & tiền phạt
function tinhQuaHan($hantra, $ngaytra, $trangthai, $mucPhat) {
    $ngaySoSanh = ($trangthai === 'Đã trả' && $ngaytra !== '') ? $ngaytra : date('Y-m-d');
    $diff = (strtotime($ngaySoSanh) - strtotime($hantra)) / 86400;
    $soNgayTre = ($diff > 0) ? (int)floor($diff) : 0;
    return ['ngay_tre' => $soNgayTre, 'tien_phat' => $soNgayTre * $mucPhat];
}

// 4. XUẤT EXCEL (CSV) DANH SÁCH MƯỢN - TRẢ
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=danh_sach_muon_tra.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['Mã Phiếu', 'Mã Sách', 'Tên Sách', 'Người Mượn', 'Đối Tượng', 'MSSV/Lớp', 'SL Mượn', 'Ngày Mượn', 'Hạn Trả', 'Ngày Trả', 'Trạng Thái', 'Tiền Phạt (VNĐ)']);
    foreach ($domBorrow->getElementsByTagName('phieumuon') as $pm) {
        $ht = $pm->getElementsByTagName('hantra')->item(0)->nodeValue;
        $nt = $pm->getElementsByTagName('ngaytra')->item(0)->nodeValue;
        $tt = $pm->getElementsByTagName('trangthai')->item(0)->nodeValue;
        $qh = tinhQuaHan($ht, $nt, $tt, $mucPhatMotNgay);
        fputcsv($output, [
            $pm->getAttribute('maphieu'),
            $pm->getElementsByTagName('masach')->item(0)->nodeValue,
            $pm->getElementsByTagName('tensach')->item(0)->nodeValue,
            $pm->getElementsByTagName('tennguoi')->item(0)->nodeValue,
            $pm->getElementsByTagName('doituong')->item(0)->nodeValue,
            $pm->getElementsByTagName('masodinhdanh')->item(0)->nodeValue,
            $pm->getElementsByTagName('soluongmuon')->item(0)->nodeValue,
            $pm->getElementsByTagName('ngaymuon')->item(0)->nodeValue,
            $ht, $nt, $tt, $qh['tien_phat']
        ]);
    }
    fclose($output);
    exit;
}

// Lấy danh sách sách trong kho cho dropdown
$khoSach = [];
foreach ($domBook->getElementsByTagName('sach') as $s) {
    $khoSach[] = [
        'masach'  => $s->getAttribute('masach'),
        'tensach' => $s->getElementsByTagName('tensach')->item(0)->nodeValue,
        'soluong' => (int)$s->getElementsByTagName('soluong')->item(0)->nodeValue
    ];
}

// Tạo mã phiếu gợi ý tự động (VD: PM03)
$soPhieuHienTai = $domBorrow->getElementsByTagName('phieumuon')->length;
$maPhieuGoiY = 'PM' . str_pad($soPhieuHienTai + 1, 2, '0', STR_PAD_LEFT);
$chonMaSach = $_GET['chon_masach'] ?? '';

// 5. ĐỌC, TÌM KIẾM, LỌC & THỐNG KÊ PHIẾU MƯỢN
$tukhoa = isset($_GET['tukhoa']) ? trim($_GET['tukhoa']) : '';
$locTrangThai = isset($_GET['loctrangthai']) ? trim($_GET['loctrangthai']) : '';

$dsPhieu = [];
$tongPhieu = 0;
$dangMuonCuon = 0;
$soPhieuQuaHan = 0;
$tongTienPhat = 0;

foreach ($domBorrow->getElementsByTagName('phieumuon') as $pm) {
    $mp = $pm->getAttribute('maphieu');
    $ms = $pm->getElementsByTagName('masach')->item(0)->nodeValue;
    $ts = $pm->getElementsByTagName('tensach')->item(0)->nodeValue;
    $tn = $pm->getElementsByTagName('tennguoi')->item(0)->nodeValue;
    $dt = $pm->getElementsByTagName('doituong')->item(0)->nodeValue;
    $id = $pm->getElementsByTagName('masodinhdanh')->item(0)->nodeValue;
    $sl = (int)$pm->getElementsByTagName('soluongmuon')->item(0)->nodeValue;
    $nm = $pm->getElementsByTagName('ngaymuon')->item(0)->nodeValue;
    $ht = $pm->getElementsByTagName('hantra')->item(0)->nodeValue;
    $nt = $pm->getElementsByTagName('ngaytra')->item(0)->nodeValue;
    $tt = $pm->getElementsByTagName('trangthai')->item(0)->nodeValue;

    $qh = tinhQuaHan($ht, $nt, $tt, $mucPhatMotNgay);
    $isQuaHanDangMuon = ($tt === 'Đang mượn' && $qh['ngay_tre'] > 0);

    $tongPhieu++;
    if ($tt === 'Đang mượn') $dangMuonCuon += $sl;
    if ($isQuaHanDangMuon) $soPhieuQuaHan++;
    $tongTienPhat += $qh['tien_phat'];

    $khopTuKhoa = ($tukhoa === '') ||
                  (mb_stripos($mp, $tukhoa) !== false) ||
                  (mb_stripos($ms, $tukhoa) !== false) ||
                  (mb_stripos($ts, $tukhoa) !== false) ||
                  (mb_stripos($tn, $tukhoa) !== false) ||
                  (mb_stripos($id, $tukhoa) !== false);

    $khopTrangThai = ($locTrangThai === '') ||
                     ($locTrangThai === 'Quá hạn' && $isQuaHanDangMuon) ||
                     ($locTrangThai === $tt);

    if ($khopTuKhoa && $khopTrangThai) {
        $dsPhieu[] = [
            'maphieu' => $mp, 'masach' => $ms, 'tensach' => $ts, 'tennguoi' => $tn,
            'doituong' => $dt, 'masodinhdanh' => $id, 'soluongmuon' => $sl,
            'ngaymuon' => $nm, 'hantra' => $ht, 'ngaytra' => $nt, 'trangthai' => $tt,
            'ngay_tre' => $qh['ngay_tre'], 'tien_phat' => $qh['tien_phat'], 'qua_han' => $isQuaHanDangMuon
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Mượn - Trả Sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <!-- THANH ĐIỀU HƯỚNG -->
    <div class="p-3 mb-4 bg-primary text-white rounded shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h3 class="mb-0">QUẢN LÝ MƯỢN - TRẢ SÁCH</h3>
            <small>Liên kết trực tiếp 2 cơ sở dữ liệu: thuvien.xml &amp; muontra.xml</small>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-light btn-sm">Kho Sách</a>
            <a href="muontra.php" class="btn btn-warning btn-sm fw-bold">Quản Lý Mượn - Trả</a>
            <a href="muontra.xml" target="_blank" class="btn btn-light btn-sm">Xem muontra.xml</a>
        </div>
    </div>

    <?= $thongbao ?>

    <!-- THỐNG KÊ MƯỢN - TRẢ -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-primary shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Tổng Phiếu Mượn</h6>
                    <h3 class="text-primary fw-bold"><?= $tongPhieu ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-warning shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Số Cuốn Đang Cho Mượn</h6>
                    <h3 class="text-warning fw-bold"><?= $dangMuonCuon ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-danger shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Phiếu Đang Quá Hạn</h6>
                    <h3 class="text-danger fw-bold"><?= $soPhieuQuaHan ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-dark shadow-sm text-center">
                <div class="card-body">
                    <h6 class="text-muted">Tổng Tiền Phạt Trễ Hạn</h6>
                    <h3 class="text-dark fw-bold"><?= number_format($tongTienPhat, 0, ',', '.') ?> đ</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- FORM THỦ THƯ LẬP PHIẾU MƯỢN -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">LẬP PHIẾU MƯỢN SÁCH MỚI</div>
                <div class="card-body">
                    <form method="POST" action="muontra.php">
                        <div class="mb-2">
                            <label class="form-label fw-bold">Mã phiếu (*)</label>
                            <input type="text" name="maphieu" class="form-control" required value="<?= htmlspecialchars($maPhieuGoiY) ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Chọn sách cho mượn (*)</label>
                            <select name="masach" class="form-select" required>
                                <option value="">-- Chọn sách trong kho --</option>
                                <?php foreach ($khoSach as $s): ?>
                                    <option value="<?= htmlspecialchars($s['masach']) ?>"
                                            <?= ($chonMaSach === $s['masach']) ? 'selected' : '' ?>
                                            <?= ($s['soluong'] <= 0) ? 'disabled' : '' ?>>
                                        [<?= htmlspecialchars($s['masach']) ?>] <?= htmlspecialchars($s['tensach']) ?> (Còn: <?= $s['soluong'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Họ tên Sinh viên / Học sinh (*)</label>
                            <input type="text" name="tennguoi" class="form-control" required placeholder="VD: Lê Văn Nam">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label fw-bold">Đối tượng</label>
                                <select name="doituong" class="form-select">
                                    <option value="Sinh viên">Sinh viên</option>
                                    <option value="Học sinh">Học sinh</option>
                                </select>
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label fw-bold">MSSV / Lớp (*)</label>
                                <input type="text" name="masodinhdanh" class="form-control" required placeholder="VD: 17DCNTT2">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Số lượng mượn</label>
                            <input type="number" name="soluongmuon" class="form-control" required min="1" value="1">
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold">Ngày mượn</label>
                                <input type="date" name="ngaymuon" class="form-control" required value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Hạn trả</label>
                                <input type="date" name="hantra" class="form-control" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
                            </div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="lapphieu" class="btn btn-primary fw-bold">+ Xác Nhận Cho Mượn</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="alert alert-secondary mt-3 small mb-0">
                <b>Quy định tự động:</b> Khi lập phiếu, hệ thống tự trừ tồn kho trong <code>thuvien.xml</code>. Khi thủ thư bấm <b>Trả sách</b>, số lượng tự động cộng trả lại kho. Phí phạt trễ hạn: <b>5.000đ/ngày</b>.
            </div>
        </div>

        <!-- BẢNG THEO DÕI PHIẾU MƯỢN - TRẢ -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <form method="GET" action="muontra.php" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="tukhoa" class="form-control" placeholder="Tìm mã phiếu, tên SV/HS, tên sách..." value="<?= htmlspecialchars($tukhoa) ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="loctrangthai" class="form-select">
                                <option value="">-- Tất cả trạng thái --</option>
                                <option value="Đang mượn" <?= ($locTrangThai === 'Đang mượn') ? 'selected' : '' ?>>Đang mượn</option>
                                <option value="Quá hạn" <?= ($locTrangThai === 'Quá hạn') ? 'selected' : '' ?>>Đang quá hạn</option>
                                <option value="Đã trả" <?= ($locTrangThai === 'Đã trả') ? 'selected' : '' ?>>Đã trả</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-1">
                            <button type="submit" class="btn btn-dark">Tìm kiếm</button>
                            <a href="muontra.php" class="btn btn-outline-secondary">Làm mới</a>
                            <a href="muontra.php?export=csv" class="btn btn-success ms-auto">Xuất Excel</a>
                        </div>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0 align-middle small">
                            <thead class="table-light text-center">
                                <tr>
                                    <th>Mã</th>
                                    <th>Người Mượn</th>
                                    <th>Sách Mượn</th>
                                    <th>SL</th>
                                    <th>Ngày Mượn / Hạn Trả</th>
                                    <th>Trạng Thái &amp; Phạt</th>
                                    <th>Thao Tác (Thủ thư)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($dsPhieu) === 0): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">Chưa có phiếu mượn nào phù hợp.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($dsPhieu as $p): ?>
                                        <tr class="<?= $p['qua_han'] ? 'table-danger' : (($p['trangthai'] === 'Đã trả') ? 'table-light' : '') ?>">
                                            <td class="text-center fw-bold"><?= htmlspecialchars($p['maphieu']) ?></td>
                                            <td>
                                                <b><?= htmlspecialchars($p['tennguoi']) ?></b><br>
                                                <span class="badge bg-secondary"><?= htmlspecialchars($p['doituong']) ?></span>
                                                <small class="text-muted"><?= htmlspecialchars($p['masodinhdanh']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-dark"><?= htmlspecialchars($p['masach']) ?></span>
                                                <?= htmlspecialchars($p['tensach']) ?>
                                            </td>
                                            <td class="text-center fw-bold"><?= $p['soluongmuon'] ?></td>
                                            <td class="text-center text-nowrap">
                                                Mượn: <?= $p['ngaymuon'] ?><br>
                                                Hạn: <b><?= $p['hantra'] ?></b>
                                                <?php if ($p['ngaytra'] !== ''): ?>
                                                    <br><span class="text-success">Trả: <?= $p['ngaytra'] ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($p['trangthai'] === 'Đã trả'): ?>
                                                    <span class="badge bg-success">Đã trả</span>
                                                <?php elseif ($p['qua_han']): ?>
                                                    <span class="badge bg-danger">Quá hạn <?= $p['ngay_tre'] ?> ngày</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Đang mượn</span>
                                                <?php endif; ?>

                                                <?php if ($p['tien_phat'] > 0): ?>
                                                    <div class="text-danger fw-bold mt-1">Phạt: <?= number_format($p['tien_phat'], 0, ',', '.') ?>đ</div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <?php if ($p['trangthai'] === 'Đang mượn'): ?>
                                                    <a href="muontra.php?tra=<?= urlencode($p['maphieu']) ?>" class="btn btn-sm btn-success"
                                                       onclick="return confirm('Xác nhận đã nhận lại sách và cộng về kho?');">Trả sách</a>
                                                <?php endif; ?>
                                                <a href="muontra.php?xoa=<?= urlencode($p['maphieu']) ?>" class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Xóa phiếu <?= htmlspecialchars($p['maphieu']) ?>? (Nếu đang mượn sẽ tự hoàn tồn kho)');">Xóa</a>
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
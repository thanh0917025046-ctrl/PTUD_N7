<?php
require_once __DIR__ . '/mKetnoi.php';

function requireOwner(mysqli $conn, int $user, bool $lock = false): void
{
    $sql = "SELECT 1 FROM TaiKhoan t JOIN NhomQuyen n USING (MaNhomQuyen)
            WHERE t.MaTaiKhoan=? AND t.TrangThai='Hoạt động' AND n.MaQuyen='CHUNPP'";
    $stmt = $conn->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$user]);
    if (!$stmt->get_result()->fetch_row()) {
        throw new DomainException('Bạn không có quyền thực hiện chức năng này');
    }
}

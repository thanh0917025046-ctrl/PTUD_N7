<?php
require_once __DIR__ . '/mChuNpp.php';

class NhanVien
{
    const STATES = ['Đang làm việc', 'Nghỉ phép', 'Đã nghỉ việc'];

    function __construct(private mysqli $db) {}

    function suggestCode(): string
    {
        $maximum = (int)$this->db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaNV, 3) AS UNSIGNED)), 0)
            FROM NhanVien WHERE MaNV REGEXP '^NV[0-9]{1,18}$'")->fetch_column();
        if ($maximum < 999999999999999999) {
            return 'NV' . str_pad((string)($maximum + 1), 2, '0', STR_PAD_LEFT);
        }

        // Fall back to the first unused numeric code if the sequence reaches the field limit.
        $candidate = 1;
        $numbers = $this->db->query("SELECT DISTINCT CAST(SUBSTRING(MaNV, 3) AS UNSIGNED) AS CodeNumber
            FROM NhanVien WHERE MaNV REGEXP '^NV[0-9]{1,18}$' ORDER BY CodeNumber");
        while ($row = $numbers->fetch_row()) {
            $number = (int)$row[0];
            if ($number > $candidate) break;
            if ($number === $candidate) $candidate++;
        }
        return 'NV' . str_pad((string)$candidate, 2, '0', STR_PAD_LEFT);
    }

    function search(string $keyword, string $state): array
    {
        $pattern = '%' . strtr(mb_strtolower($keyword), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $stmt = $this->db->prepare("SELECT * FROM NhanVien
            WHERE (?='' OR MaNV=? OR LOWER(HoTen) COLLATE utf8mb4_bin LIKE ? ESCAPE '!'
                      OR LOWER(DiaChi) COLLATE utf8mb4_bin LIKE ? ESCAPE '!')
              AND (?='' OR TrangThai=?) ORDER BY MaNV");
        $stmt->execute([$keyword, $keyword, $pattern, $pattern, $state, $state]);
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    function find(string $code, bool $lock = false): array
    {
        $stmt = $this->db->prepare('SELECT * FROM NhanVien WHERE MaNV=?' . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute([$code]);
        return $stmt->get_result()->fetch_assoc() ?? throw new DomainException('Không tìm thấy nhân viên');
    }

    function save(string $action, array $data, int $user): void
    {
        $this->db->begin_transaction();
        try {
            requireOwner($this->db, $user, true);
            $code = strtoupper(trim($data['MaNV'] ?? ''));
            if ($action === 'delete') {
                $this->delete($code);
            } else {
                $name = trim($data['HoTen'] ?? '');
                $address = trim($data['DiaChi'] ?? '');
                $salary = trim($data['LuongCoBan'] ?? '');
                if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/D', $salary)) {
                    $salary = str_replace('.', '', $salary);
                }
                $salary = str_replace(',', '.', $salary);
                $state = $data['TrangThai'] ?? '';
                if (!preg_match('/^[A-Z0-9_-]{1,20}$/D', $code) || $name === '' || mb_strlen($name) > 120
                    || mb_strlen($address) > 255 || !preg_match('/^\d{1,16}(\.\d{1,2})?$/D', $salary)
                    || !in_array($state, self::STATES, true)
                    || ($action === 'edit' && $code !== ($data['original'] ?? ''))) {
                    throw new DomainException($action === 'edit' ? 'Thông tin cập nhật không hợp lệ'
                        : 'Thông tin nhân viên không hợp lệ. Vui lòng kiểm tra các trường được chỉ ra');
                }
                if ($address === '' && ($data['BoSungDiaChiSau'] ?? '') !== '1') {
                    throw new DomainException('Vui lòng nhập địa chỉ hoặc chọn Bổ sung địa chỉ sau.');
                }
                if ($action === 'edit') {
                    $current = $this->find($code, true);
                    if ((string)$current['PhienBan'] !== ($data['PhienBan'] ?? '')) {
                        throw new DomainException('Hồ sơ đã được thay đổi bởi người khác. Vui lòng tải lại để kiểm tra');
                    }
                    $stmt = $this->db->prepare('UPDATE NhanVien SET HoTen=?,DiaChi=?,LuongCoBan=?,TrangThai=?,PhienBan=PhienBan+1 WHERE MaNV=?');
                    $stmt->execute([$name, $address, $salary, $state, $code]);
                } else {
                    $stmt = $this->db->prepare('INSERT INTO NhanVien(MaNV,HoTen,DiaChi,LuongCoBan,TrangThai) VALUES (?,?,?,?,?)');
                    $stmt->execute([$code, $name, $address, $salary, $state]);
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            if ($action === 'add' && $error->getCode() === 1062) {
                throw new DomainException('Mã nhân viên đã tồn tại');
            }
            if ($action === 'delete' && $error->getCode() === 1451) {
                throw new DomainException('Nhân viên còn tài khoản hoặc dữ liệu liên kết, không được xóa');
            }
            throw $error;
        }
    }

    private function delete(string $code): void
    {
        if ($this->find($code, true)['TrangThai'] !== 'Đã nghỉ việc') {
            throw new DomainException('Không thể xóa nhân viên chưa nghỉ việc');
        }
        $checks = [
            "SELECT 1 FROM DonBanHang d LEFT JOIN TaiKhoan t ON t.MaTaiKhoan=d.MaNhanVien WHERE d.MaNV=? OR t.MaNV=? LIMIT 1"
                => ['Nhân viên có đơn bán hàng, không được xóa', [$code, $code]],
            'SELECT 1 FROM PhieuThu WHERE MaNV=? LIMIT 1' => ['Nhân viên có phiếu thu, không được xóa', [$code]],
            'SELECT 1 FROM TaiKhoan WHERE MaNV=? LIMIT 1' => ['Nhân viên còn tài khoản hoặc dữ liệu liên kết, không được xóa', [$code]],
        ];
        foreach ($checks as $sql => [$message, $params]) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->get_result()->fetch_row()) {
                throw new DomainException($message);
            }
        }
        $this->db->prepare('DELETE FROM NhanVien WHERE MaNV=?')->execute([$code]);
    }
}

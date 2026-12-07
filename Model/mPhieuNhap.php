<?php
include_once __DIR__ . '/mKetnoi.php';
class clsMPhieuNhap {
    function nextCode() {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $code = $this->nextCodeWithConn($conn);
        $p->dongketnoi($conn);
        return $code;
    }
    private function nextCodeWithConn($conn) {
        $prefix = 'PN-' . date('ymd') . '-';
        $like = $prefix . '%';
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(MaPhieuNhap,'-',-1) AS UNSIGNED)),0)+1 AS n FROM PhieuNhapKho WHERE MaPhieuNhap LIKE ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $n = (int)$stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
        return $prefix . str_pad($n, 3, '0', STR_PAD_LEFT);
    }
    function getDonNhapChoNhanDayDu() {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = "SELECT dn.SoDonNhap,dn.LoaiDon,dn.NgayLap,dn.MaKhoDuKien,dn.ChietKhauPhanTram,dn.ThueSuat,dn.HinhThucThanhToan,ncc.MaNCC,ncc.TenNCC,ncc.DienThoai,k.TenKho,ct.MaHang,hh.TenHang,ct.SoLuongDat,ct.GiaDuKien,COALESCE((SELECT SUM(ctpn.SoLuongNhap) FROM PhieuNhapKho pn JOIN ChiTietPhieuNhap ctpn ON ctpn.MaPhieuNhap=pn.MaPhieuNhap WHERE pn.SoDonNhap=dn.SoDonNhap AND pn.TrangThai='Đã duyệt' AND ctpn.MaHang=ct.MaHang),0) AS DaNhap FROM DonNhapHang dn JOIN NhaCungCap ncc ON ncc.MaNCC=dn.MaNCC JOIN Kho k ON k.MaKho=dn.MaKhoDuKien JOIN ChiTietDonNhap ct ON ct.SoDonNhap=dn.SoDonNhap JOIN HangHoa hh ON hh.MaHang=ct.MaHang WHERE dn.TrangThai IN ('Chờ nhận hàng','Đã nhận một phần') ORDER BY dn.NgayLap DESC,dn.SoDonNhap,ct.MaHang";
        $rs = $conn->query($sql);
        $orders = [];
        while ($row = $rs->fetch_assoc()) {
            $conLai = (float)$row['SoLuongDat'] - (float)$row['DaNhap'];
            if ($conLai <= 0) continue;
            $soDon = $row['SoDonNhap'];
            if (!isset($orders[$soDon])) {
                $orders[$soDon] = [
                    'SoDonNhap' => $soDon,
                    'LoaiDon' => $row['LoaiDon'],
                    'NgayLap' => $row['NgayLap'],
                    'MaKhoDuKien' => $row['MaKhoDuKien'],
                    'TenKho' => $row['TenKho'],
                    'MaNCC' => $row['MaNCC'],
                    'TenNCC' => $row['TenNCC'],
                    'DienThoaiNCC' => $row['DienThoai'],
                    'ChietKhauPhanTram' => (float)$row['ChietKhauPhanTram'],
                    'ThueSuat' => (float)$row['ThueSuat'],
                    'HinhThucThanhToan' => $row['HinhThucThanhToan'],
                    'chiTiet' => []
                ];
            }
            $orders[$soDon]['chiTiet'][] = [
                'MaHang' => $row['MaHang'],
                'TenHang' => $row['TenHang'],
                'SoLuongDat' => (float)$row['SoLuongDat'],
                'DaNhap' => (float)$row['DaNhap'],
                'ConLai' => $conLai,
                'GiaDuKien' => (float)$row['GiaDuKien']
            ];
        }
        $p->dongketnoi($conn);
        return array_values($orders);
    }
    function getDanhSachPhieuNhapDayDu() {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = "SELECT pn.MaPhieuNhap,pn.SoDonNhap,pn.LoaiDon,pn.NgayLap,pn.DiscAmt,pn.PromAmt,pn.ComAmt,pn.TaxAmt,pn.TotalAmt,pn.TrangThai,ncc.TenNCC,k.MaKho,k.TenKho FROM PhieuNhapKho pn JOIN DonNhapHang dn ON dn.SoDonNhap=pn.SoDonNhap JOIN NhaCungCap ncc ON ncc.MaNCC=dn.MaNCC JOIN Kho k ON k.MaKho=dn.MaKhoDuKien ORDER BY pn.NgayLap DESC,pn.MaPhieuNhap DESC LIMIT 5";
        $headers = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
        if (!$headers) {
            $p->dongketnoi($conn);
            return [];
        }
        $result = [];
        foreach ($headers as $header) {
            $header['DiscAmt'] = (float)$header['DiscAmt'];
            $header['PromAmt'] = (float)$header['PromAmt'];
            $header['ComAmt'] = (float)$header['ComAmt'];
            $header['TaxAmt'] = (float)$header['TaxAmt'];
            $header['TotalAmt'] = (float)$header['TotalAmt'];
            $header['chiTiet'] = [];
            $stmt = $conn->prepare("SELECT ct.MaHang,hh.TenHang,ct.SoLuongNhap,ct.GiaNhap,ct.MaKho,ct.SlProm,ct.AmtProm,ct.TaxAmt,ct.ThanhTien FROM ChiTietPhieuNhap ct JOIN HangHoa hh ON hh.MaHang=ct.MaHang WHERE ct.MaPhieuNhap=? ORDER BY ct.MaHang");
            $stmt->bind_param('s', $header['MaPhieuNhap']);
            $stmt->execute();
            $rs = $stmt->get_result();
            while ($row = $rs->fetch_assoc()) {
                $row['SoLuongNhap'] = (float)$row['SoLuongNhap'];
                $row['GiaNhap'] = (float)$row['GiaNhap'];
                $row['SlProm'] = (float)$row['SlProm'];
                $row['AmtProm'] = (float)$row['AmtProm'];
                $row['TaxAmt'] = (float)$row['TaxAmt'];
                $row['ThanhTien'] = (float)$row['ThanhTien'];
                $header['chiTiet'][] = $row;
            }
            $stmt->close();
            $result[] = $header;
        }
        $p->dongketnoi($conn);
        return $result;
    }
    function validateDateFilters(array $filters): string {
        $today = date('Y-m-d');
        foreach (['TuNgay'=>'Từ ngày', 'DenNgay'=>'Đến ngày'] as $key=>$label) {
            $raw = $filters[$key] ?? '';
            if ($raw !== '' && !is_string($raw)) return $label . ' không hợp lệ.';
            $value = trim(is_string($raw) ? $raw : '');
            if ($value === '') continue;
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $errors = DateTimeImmutable::getLastErrors();
            if (!$parsed || $parsed->format('Y-m-d') !== $value
                || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
                return $label . ' không hợp lệ.';
            }
            if ($value > $today) return $label . ' không được lớn hơn hôm nay.';
        }
        $from = is_string($filters['TuNgay'] ?? null) ? trim($filters['TuNgay']) : '';
        $to = is_string($filters['DenNgay'] ?? null) ? trim($filters['DenNgay']) : '';
        if ($from !== '' && $to !== '' && $from > $to) {
            return 'Từ ngày phải nhỏ hơn hoặc bằng Đến ngày.';
        }
        return '';
    }

    function timKiemPhieuNhap($filters = []) {
        if ($this->validateDateFilters($filters) !== '') return [];
        $p = new clsKetnoi(); $conn = $p->moketnoi();
        $sql = "SELECT pn.MaPhieuNhap,pn.SoDonNhap,pn.LoaiDon,pn.NgayLap,pn.DiscAmt,pn.PromAmt,pn.ComAmt,pn.TaxAmt,pn.TotalAmt,pn.TrangThai,ncc.MaNCC,ncc.TenNCC,k.MaKho,k.TenKho FROM PhieuNhapKho pn JOIN DonNhapHang dn ON dn.SoDonNhap=pn.SoDonNhap JOIN NhaCungCap ncc ON ncc.MaNCC=dn.MaNCC JOIN Kho k ON k.MaKho=dn.MaKhoDuKien WHERE 1=1";
        $types=''; $values=[];
        foreach (['MaPhieuNhap'=>'pn.MaPhieuNhap','SoDonNhap'=>'pn.SoDonNhap','TenNCC'=>'ncc.TenNCC'] as $key=>$col) {
            $v=trim($filters[$key]??''); if($v!=='') {$sql.=" AND $col LIKE ?"; $types.='s'; $values[]='%'.$v.'%';}
        }
        if (!empty($filters['MaNCC'])) { $sql.=' AND ncc.MaNCC=?'; $types.='s'; $values[]=$filters['MaNCC']; }
        foreach (['MaHang'=>'MaHang','MaKho'=>'MaKho'] as $key=>$column) {
            $value=trim($filters[$key]??'');
            if($value!=='') {
                $sql.=" AND EXISTS (SELECT 1 FROM ChiTietPhieuNhap ctf WHERE ctf.MaPhieuNhap=pn.MaPhieuNhap AND ctf.$column=?)";
                $types.='s'; $values[]=$value;
            }
        }
        $day=trim($filters['Ngay']??'');
        if($day!=='' && preg_match('/^\d{4}-\d{2}-\d{2}$/',$day)){$sql.=' AND pn.NgayLap=?';$types.='s';$values[]=$day;}
        $month=trim($filters['Thang']??'');
        if(preg_match('/^\d{4}-\d{2}$/',$month)){$sql.=' AND DATE_FORMAT(pn.NgayLap,\'%Y-%m\')=?';$types.='s';$values[]=$month;}
        elseif($month!=='' && ctype_digit($month) && (int)$month>=1 && (int)$month<=12){$sql.=' AND MONTH(pn.NgayLap)=?';$types.='s';$values[]=(string)(int)$month;}
        $year=trim($filters['Nam']??'');
        if($year!=='' && preg_match('/^\d{4}$/',$year)){$sql.=' AND YEAR(pn.NgayLap)=?';$types.='s';$values[]=$year;}
        $tuNgay=trim($filters['TuNgay']??'');$denNgay=trim($filters['DenNgay']??'');
        if($tuNgay!=='' && $denNgay!=='' && $tuNgay>$denNgay){$p->dongketnoi($conn);return [];}
        foreach (['TuNgay'=>['pn.NgayLap','>='],'DenNgay'=>['pn.NgayLap','<='],'TrangThai'=>['pn.TrangThai','=']] as $key=>$cond) {
            $v=trim($filters[$key]??''); if($v!=='') {$sql.=' AND '.$cond[0].$cond[1].'?'; $types.='s'; $values[]=$v;}
        }
        $sql.=' ORDER BY pn.NgayLap DESC,pn.MaPhieuNhap DESC';
        $stmt=$conn->prepare($sql); if($types!=='') $stmt->bind_param($types,...$values); $stmt->execute(); $headers=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        $out=[]; foreach($headers as $h) { foreach(['DiscAmt','PromAmt','ComAmt','TaxAmt','TotalAmt'] as $f)$h[$f]=(float)$h[$f]; $h['chiTiet']=[];
            $s=$conn->prepare('SELECT ct.MaHang,hh.TenHang,ct.SoLuongNhap,ct.GiaNhap,ct.MaKho,ct.SlProm,ct.AmtProm,ct.TaxAmt,ct.ThanhTien FROM ChiTietPhieuNhap ct JOIN HangHoa hh ON hh.MaHang=ct.MaHang WHERE ct.MaPhieuNhap=? ORDER BY ct.MaHang'); $s->bind_param('s',$h['MaPhieuNhap']);$s->execute();$h['chiTiet']=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close(); foreach($h['chiTiet'] as &$d)foreach(['SoLuongNhap','GiaNhap','SlProm','AmtProm','TaxAmt','ThanhTien'] as $f)$d[$f]=(float)$d[$f]; unset($d);$out[]=$h;
        } $p->dongketnoi($conn); return $out;
    }
    function getDanhSachNhaCungCap() {
        $p=new clsKetnoi();$conn=$p->moketnoi();$rs=$conn->query('SELECT DISTINCT ncc.MaNCC,ncc.TenNCC FROM NhaCungCap ncc JOIN DonNhapHang dn ON dn.MaNCC=ncc.MaNCC JOIN PhieuNhapKho pn ON pn.SoDonNhap=dn.SoDonNhap ORDER BY ncc.TenNCC');$rows=$rs->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($conn);return $rows;
    }
    function getMatHangBaoCaoNhap() {
        $p=new clsKetnoi();$conn=$p->moketnoi();$rows=$conn->query('SELECT MaHang,TenHang FROM HangHoa ORDER BY MaHang')->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($conn);return $rows;
    }
    function getKhoBaoCaoNhap() {
        $p=new clsKetnoi();$conn=$p->moketnoi();$rows=$conn->query('SELECT MaKho,TenKho FROM Kho ORDER BY MaKho')->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($conn);return $rows;
    }
    function getDanhSachSoDonNhapDaLap() {
        $p=new clsKetnoi();$conn=$p->moketnoi();$rows=$conn->query('SELECT DISTINCT SoDonNhap FROM PhieuNhapKho ORDER BY SoDonNhap DESC')->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($conn);return array_column($rows,'SoDonNhap');
    }
    function getThangPhieuNhap() {
        $p=new clsKetnoi();$conn=$p->moketnoi();$rs=$conn->query("SELECT DISTINCT DATE_FORMAT(NgayLap,'%Y-%m') AS Thang FROM PhieuNhapKho ORDER BY Thang DESC");$rows=$rs->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($conn);return array_column($rows,'Thang');
    }
    private function applyReceiptStockDelta($conn, $code, $date, $warehouse, $product, $delta) {
        if (abs($delta) < 0.00001) return;
        $stockQuery=$conn->prepare('SELECT SoLuongTon FROM TonKho WHERE MaKho=? AND MaHang=? FOR UPDATE');
        $stockQuery->bind_param('ss',$warehouse,$product);$stockQuery->execute();$stock=$stockQuery->get_result()->fetch_assoc();$stockQuery->close();
        $lotQuery=$conn->prepare('SELECT MaLo,SoLuongNhap,SoLuongCon FROM LoHangNhap WHERE MaPhieuNhap=? AND MaKho=? AND MaHang=? FOR UPDATE');
        $lotQuery->bind_param('sss',$code,$warehouse,$product);$lotQuery->execute();$lot=$lotQuery->get_result()->fetch_assoc();$lotQuery->close();
        if($delta<0){
            $amount=abs($delta);
            if(!$stock || (float)$stock['SoLuongTon']+0.00001<$amount)throw new Exception('Not enough current stock to reduce this receipt line.');
            if(!$lot || (float)$lot['SoLuongCon']+0.00001<$amount)throw new Exception('This receipt lot no longer has enough unissued quantity to edit.');
            $q=$conn->prepare('UPDATE TonKho SET SoLuongTon=SoLuongTon-? WHERE MaKho=? AND MaHang=? AND SoLuongTon>=?');$q->bind_param('dssd',$amount,$warehouse,$product,$amount);$q->execute();if($q->affected_rows!==1)throw new Exception('Stock changed while editing. Please retry.');$q->close();
            $q=$conn->prepare('UPDATE LoHangNhap SET SoLuongNhap=GREATEST(SoLuongNhap-?,0),SoLuongCon=GREATEST(SoLuongCon-?,0) WHERE MaLo=? AND SoLuongCon>=?');$q->bind_param('ddid',$amount,$amount,$lot['MaLo'],$amount);$q->execute();if($q->affected_rows!==1)throw new Exception('Receipt lot changed while editing. Please retry.');$q->close();
            return;
        }
        $q=$conn->prepare('INSERT INTO TonKho(MaKho,MaHang,SoLuongTon) VALUES(?,?,?) ON DUPLICATE KEY UPDATE SoLuongTon=SoLuongTon+VALUES(SoLuongTon)');$q->bind_param('ssd',$warehouse,$product,$delta);$q->execute();$q->close();
        if($lot){$q=$conn->prepare('UPDATE LoHangNhap SET SoLuongNhap=SoLuongNhap+?,SoLuongCon=SoLuongCon+? WHERE MaLo=?');$q->bind_param('ddi',$delta,$delta,$lot['MaLo']);$q->execute();$q->close();}
        else{$q=$conn->prepare("INSERT INTO LoHangNhap(MaKho,MaHang,MaPhieuNhap,NgayNhap,SoLuongNhap,SoLuongCon,Nguon) VALUES(?,?,?,?,?,?,'RECEIPT')");$q->bind_param('ssssdd',$warehouse,$product,$code,$date,$delta,$delta);$q->execute();$q->close();}
    }
    function huyPhieuNhap($code) {
        $p=new clsKetnoi();$conn=null;
        try{
            $conn=$p->moketnoi();$conn->begin_transaction();
            $s=$conn->prepare('SELECT SoDonNhap,TrangThai,NgayLap FROM PhieuNhapKho WHERE MaPhieuNhap=? FOR UPDATE');$s->bind_param('s',$code);$s->execute();$header=$s->get_result()->fetch_assoc();$s->close();
            if(!$header)throw new Exception('Receipt not found.');
            $statusHex=bin2hex((string)$header['TrangThai']);
            if($statusHex==='c490c3a32068e1bbb779')throw new Exception('This receipt has already been cancelled.');
            if($statusHex!=='c490c3a320647579e1bb8774')throw new Exception('Only approved receipts can be cancelled.');
            $s=$conn->prepare('SELECT COUNT(*) AS c FROM XuatKhoLo x JOIN LoHangNhap l ON l.MaLo=x.MaLo WHERE l.MaPhieuNhap=?');$s->bind_param('s',$code);$s->execute();$used=(int)$s->get_result()->fetch_assoc()['c'];$s->close();
            if($used>0)throw new Exception('Cannot cancel: goods from this receipt have already been sold.');
            $s=$conn->prepare('SELECT MaKho,MaHang,SoLuongNhap,SlProm FROM ChiTietPhieuNhap WHERE MaPhieuNhap=? FOR UPDATE');$s->bind_param('s',$code);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
            if(!$rows)throw new Exception('The receipt has no detail lines.');
            foreach($rows as $row)$this->applyReceiptStockDelta($conn,$code,$header['NgayLap'],$row['MaKho'],$row['MaHang'],-((float)$row['SoLuongNhap']+(float)$row['SlProm']));
            $s=$conn->prepare('UPDATE PhieuNhapKho SET TrangThai=CONVERT(0xC490C3A32068E1BBB779 USING utf8mb4) WHERE MaPhieuNhap=?');$s->bind_param('s',$code);$s->execute();$s->close();
            $this->refreshOrderStatus($conn,$header['SoDonNhap']);$conn->commit();$p->dongketnoi($conn);
            return ['ok'=>true,'message'=>'Receipt '.$code.' cancelled; stock and remaining lot quantities were reversed.'];
        }catch(Throwable $e){if($conn){try{$conn->rollback();}catch(Throwable $ignored){}$p->dongketnoi($conn);}return ['ok'=>false,'message'=>$e->getMessage()];}
    }
    function suaPhieuNhap($code,$headerInput,$rows) {
        $p=new clsKetnoi();$conn=null;
        try{
            $conn=$p->moketnoi();$conn->begin_transaction();
            $s=$conn->prepare('SELECT SoDonNhap,TrangThai,NgayLap,DiscAmt,PromAmt,ComAmt,TaxAmt FROM PhieuNhapKho WHERE MaPhieuNhap=? FOR UPDATE');$s->bind_param('s',$code);$s->execute();$header=$s->get_result()->fetch_assoc();$s->close();
            if(!$header)throw new Exception('Receipt not found.');
            if(bin2hex((string)$header['TrangThai'])!=='c490c3a320647579e1bb8774')throw new Exception('Only approved receipts can be edited.');
            if(!$rows)throw new Exception('Keep at least one product line in the receipt.');
            $s=$conn->prepare('SELECT COUNT(*) AS c FROM XuatKhoLo x JOIN LoHangNhap l ON l.MaLo=x.MaLo WHERE l.MaPhieuNhap=?');$s->bind_param('s',$code);$s->execute();$used=(int)$s->get_result()->fetch_assoc()['c'];$s->close();
            if($used>0)throw new Exception('Cannot edit: goods from this receipt have already been sold.');
            $s=$conn->prepare('SELECT MaKhoDuKien FROM DonNhapHang WHERE SoDonNhap=? FOR UPDATE');$s->bind_param('s',$header['SoDonNhap']);$s->execute();$order=$s->get_result()->fetch_assoc();$s->close();
            if(!$order)throw new Exception('Referenced purchase order was not found.');$expectedWarehouse=$order['MaKhoDuKien'];
            $s=$conn->prepare('SELECT MaKho,MaHang,SoLuongNhap,GiaNhap,SlProm,AmtProm,TaxAmt FROM ChiTietPhieuNhap WHERE MaPhieuNhap=? FOR UPDATE');$s->bind_param('s',$code);$s->execute();$oldRows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
            $oldByProduct=[];foreach($oldRows as $old)$oldByProduct[$old['MaHang']]=$old;
            $seen=[];$prepared=[];$totalGoods=0;
            $orderDetail=$conn->prepare('SELECT SoLuongDat FROM ChiTietDonNhap WHERE SoDonNhap=? AND MaHang=? FOR UPDATE');
            $otherReceipts=$conn->prepare("SELECT COALESCE(SUM(ct.SoLuongNhap),0) AS q FROM PhieuNhapKho pn JOIN ChiTietPhieuNhap ct ON ct.MaPhieuNhap=pn.MaPhieuNhap WHERE pn.SoDonNhap=? AND pn.TrangThai=CONVERT(0xC490C3A320647579E1BB8774 USING utf8mb4) AND pn.MaPhieuNhap<>? AND ct.MaHang=?");
            foreach($rows as $row){
                $row['MaHang']=trim($row['MaHang']??'');$row['MaKho']=trim($row['MaKho']??'');
                $row['SoLuongNhap']=(float)($row['SoLuongNhap']??0);$row['GiaNhap']=(float)($row['GiaNhap']??0);
                $row['SlProm']=(float)($row['SlProm']??0);$row['AmtProm']=(float)($row['AmtProm']??0);$row['TaxAmt']=(float)($row['TaxAmt']??0);
                if($row['MaHang']===''||isset($seen[$row['MaHang']]))throw new Exception('A product is missing or duplicated.');$seen[$row['MaHang']]=true;
                if($row['SoLuongNhap']<=0||floor($row['SoLuongNhap'])!=$row['SoLuongNhap']||$row['GiaNhap']<=0||$row['SlProm']<0||floor($row['SlProm'])!=$row['SlProm']||$row['AmtProm']<0||$row['TaxAmt']<0)throw new Exception('Receipt and gift quantities must be whole numbers; receipt quantity and price must be positive, and promotion/tax values cannot be negative.');
                if($row['MaKho']!==$expectedWarehouse)throw new Exception('Receipt warehouse must match the referenced order.');
                $orderDetail->bind_param('ss',$header['SoDonNhap'],$row['MaHang']);$orderDetail->execute();$ordered=$orderDetail->get_result()->fetch_assoc();
                if(!$ordered)throw new Exception('Product '.$row['MaHang'].' is not in the referenced order.');
                $otherReceipts->bind_param('sss',$header['SoDonNhap'],$code,$row['MaHang']);$otherReceipts->execute();$alreadyReceived=(float)$otherReceipts->get_result()->fetch_assoc()['q'];
                if($alreadyReceived+$row['SoLuongNhap']>(float)$ordered['SoLuongDat'])throw new Exception('Quantity exceeds the remaining ordered amount for '.$row['MaHang'].'.');
                $row['ThanhTien']=$row['SoLuongNhap']*$row['GiaNhap'];$totalGoods+=$row['ThanhTien'];$prepared[]=$row;
            }
            $orderDetail->close();$otherReceipts->close();
            $newByProduct=[];foreach($prepared as $row)$newByProduct[$row['MaHang']]=$row;
            $products=array_unique(array_merge(array_keys($oldByProduct),array_keys($newByProduct)));sort($products,SORT_STRING);
            foreach($products as $product){$oldQty=(float)($oldByProduct[$product]['SoLuongNhap']??0)+(float)($oldByProduct[$product]['SlProm']??0);$newQty=(float)($newByProduct[$product]['SoLuongNhap']??0)+(float)($newByProduct[$product]['SlProm']??0);$warehouse=$newByProduct[$product]['MaKho']??$oldByProduct[$product]['MaKho'];$this->applyReceiptStockDelta($conn,$code,$header['NgayLap'],$warehouse,$product,$newQty-$oldQty);}
            $disc=(float)($headerInput['DiscAmt']??$header['DiscAmt']);$prom=(float)($headerInput['PromAmt']??$header['PromAmt']);$com=(float)($headerInput['ComAmt']??$header['ComAmt']);$tax=(float)($headerInput['TaxAmt']??$header['TaxAmt']);
            if(min($disc,$prom,$com,$tax)<0)throw new Exception('Discount, promotion and tax amounts cannot be negative.');
            $total=max(0,$totalGoods-$disc-$prom-$com+$tax);
            $s=$conn->prepare('DELETE FROM ChiTietPhieuNhap WHERE MaPhieuNhap=?');$s->bind_param('s',$code);$s->execute();$s->close();
            $s=$conn->prepare('INSERT INTO ChiTietPhieuNhap(MaPhieuNhap,MaHang,SoLuongNhap,GiaNhap,MaKho,SlProm,AmtProm,TaxAmt,ThanhTien) VALUES(?,?,?,?,?,?,?,?,?)');
            foreach($prepared as $row){$s->bind_param('ssddsdddd',$code,$row['MaHang'],$row['SoLuongNhap'],$row['GiaNhap'],$row['MaKho'],$row['SlProm'],$row['AmtProm'],$row['TaxAmt'],$row['ThanhTien']);$s->execute();}$s->close();
            $s=$conn->prepare('UPDATE PhieuNhapKho SET DiscAmt=?,PromAmt=?,ComAmt=?,TaxAmt=?,TotalAmt=? WHERE MaPhieuNhap=?');$s->bind_param('ddddds',$disc,$prom,$com,$tax,$total,$code);$s->execute();$s->close();
            $this->refreshOrderStatus($conn,$header['SoDonNhap']);$conn->commit();$p->dongketnoi($conn);
            return ['ok'=>true,'message'=>'Receipt '.$code.' updated.'];
        }catch(Throwable $e){if($conn){try{$conn->rollback();}catch(Throwable $ignored){}$p->dongketnoi($conn);}return ['ok'=>false,'message'=>$e->getMessage()];}
    }
    private function refreshOrderStatus($conn,$orderCode) {
        $s=$conn->prepare("SELECT COUNT(*) AS Tong, SUM(ct.SoLuongDat>COALESCE((SELECT SUM(x.SoLuongNhap) FROM PhieuNhapKho p JOIN ChiTietPhieuNhap x ON x.MaPhieuNhap=p.MaPhieuNhap WHERE p.SoDonNhap=ct.SoDonNhap AND p.TrangThai='Đã duyệt' AND x.MaHang=ct.MaHang),0)) AS ConLai FROM ChiTietDonNhap ct WHERE ct.SoDonNhap=?");$s->bind_param('s',$orderCode);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();$status=((int)$r['ConLai']===0?'Đã nhận đủ':'Đã nhận một phần');if((int)$r['Tong']>0&&(int)$r['ConLai']===(int)$r['Tong'])$status='Chờ nhận hàng';$s=$conn->prepare('UPDATE DonNhapHang SET TrangThai=? WHERE SoDonNhap=?');$s->bind_param('ss',$status,$orderCode);$s->execute();$s->close();
    }
    function savePhieuNhap($header, $rows) {
        $p = new clsKetnoi();
        $conn = null;
        try {
            $conn = $p->moketnoi();
            $conn->begin_transaction();
            foreach (['DiscPercent','PromPercent','ComPercent','TaxPercent'] as $field) {
                if ($header[$field] < 0 || $header[$field] > 100) {
                    throw new Exception('Các tỷ lệ phần trăm phải từ 0 đến 100.');
                }
            }
            $stmt = $conn->prepare("SELECT SoDonNhap,MaKhoDuKien,TrangThai FROM DonNhapHang WHERE SoDonNhap=? FOR UPDATE");
            $stmt->bind_param('s', $header['SoDonNhap']);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$order) throw new Exception('Không tìm thấy đơn đặt nhập.');
            if (!in_array($order['TrangThai'], ['Chờ nhận hàng','Đã nhận một phần'])) {
                throw new Exception('Đơn nhập không còn ở trạng thái có thể nhận hàng.');
            }
            if (!$rows) throw new Exception('Phiếu nhập chưa có mặt hàng.');
            $seen = [];
            $totalGoods = 0;
            foreach ($rows as &$row) {
                if ($row['SoLuongNhap'] <= 0 || floor($row['SoLuongNhap']) != $row['SoLuongNhap']) throw new Exception('Số lượng nhập phải là số nguyên dương.');
                if ($row['GiaNhap'] <= 0) throw new Exception('Giá nhập phải lớn hơn 0.');
                if ($row['SlProm'] < 0 || floor($row['SlProm']) != $row['SlProm'] || $row['AmtProm'] < 0 || $row['TaxAmtDong'] < 0) {
                    throw new Exception('Số lượng KM phải là số nguyên không âm; tiền KM và tiền thuế không được âm.');
                }
                if (isset($seen[$row['MaHang']])) {
                    throw new Exception('Mặt hàng ' . $row['MaHang'] . ' bị trùng.');
                }
                $seen[$row['MaHang']] = true;
                if (!$row['MaKho']) $row['MaKho'] = $order['MaKhoDuKien'];
                if ($row['MaKho'] !== $order['MaKhoDuKien']) {
                    throw new Exception('Kho nhập không đúng kho dự kiến.');
                }
                $stmt = $conn->prepare("SELECT SoLuongDat FROM ChiTietDonNhap WHERE SoDonNhap=? AND MaHang=? FOR UPDATE");
                $stmt->bind_param('ss', $header['SoDonNhap'], $row['MaHang']);
                $stmt->execute();
                $detail = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$detail) {
                    throw new Exception('Mặt hàng ' . $row['MaHang'] . ' không thuộc đơn nhập.');
                }
                $stmt = $conn->prepare("SELECT COALESCE(SUM(ct.SoLuongNhap),0) AS DaNhap FROM PhieuNhapKho pn JOIN ChiTietPhieuNhap ct ON ct.MaPhieuNhap=pn.MaPhieuNhap WHERE pn.SoDonNhap=? AND pn.TrangThai='Đã duyệt' AND ct.MaHang=?");
                $stmt->bind_param('ss', $header['SoDonNhap'], $row['MaHang']);
                $stmt->execute();
                $daNhap = (float)$stmt->get_result()->fetch_assoc()['DaNhap'];
                $stmt->close();
                if ($daNhap + $row['SoLuongNhap'] > (float)$detail['SoLuongDat']) {
                    throw new Exception('Tổng số lượng nhập không được vượt quá số lượng đặt. Mặt hàng: ' . $row['MaHang']);
                }
                $row['ThanhTien'] = $row['SoLuongNhap'] * $row['GiaNhap'];
                $totalGoods += $row['ThanhTien'];
            }
            unset($row);
            $disc = round($totalGoods * $header['DiscPercent'] / 100, 2);
            $prom = round($totalGoods * $header['PromPercent'] / 100, 2);
            $com = round($totalGoods * $header['ComPercent'] / 100, 2);
            $tax = round($totalGoods * $header['TaxPercent'] / 100, 2);
            $total = max(0, $totalGoods - $disc - $prom - $com + $tax);
            $code = trim($header['MaPhieuNhap'] ?? '');
            if ($code === '') $code = $this->nextCodeWithConn($conn);
            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM PhieuNhapKho WHERE MaPhieuNhap=?");
            $stmt->bind_param('s', $code);
            $stmt->execute();
            $exists = (int)$stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();
            if ($exists > 0) $code = $this->nextCodeWithConn($conn);
            $today = date('Y-m-d');
            $status = 'Đã duyệt';
            $stmt = $conn->prepare("INSERT INTO PhieuNhapKho(MaPhieuNhap,SoDonNhap,LoaiDon,NgayLap,MaThuKho,DiscAmt,PromAmt,ComAmt,TaxAmt,TotalAmt,TrangThai) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param(
                'ssssiddddds',
                $code,
                $header['SoDonNhap'],
                $header['LoaiDon'],
                $today,
                $header['MaThuKho'],
                $disc,
                $prom,
                $com,
                $tax,
                $total,
                $status
            );
            $stmt->execute();
            $stmt->close();
            $insertDetail = $conn->prepare("INSERT INTO ChiTietPhieuNhap(MaPhieuNhap,MaHang,SoLuongNhap,GiaNhap,MaKho,SlProm,AmtProm,TaxAmt,ThanhTien) VALUES(?,?,?,?,?,?,?,?,?)");
            $updateStock = $conn->prepare("INSERT INTO TonKho(MaKho,MaHang,SoLuongTon) VALUES(?,?,?) ON DUPLICATE KEY UPDATE SoLuongTon=SoLuongTon+VALUES(SoLuongTon),CapNhatLuc=CURRENT_TIMESTAMP");
            $insertLot = $conn->prepare("INSERT INTO LoHangNhap(MaKho,MaHang,MaPhieuNhap,NgayNhap,SoLuongNhap,SoLuongCon,Nguon) VALUES(?,?,?,?,?,?,'RECEIPT')");
            foreach ($rows as $row) {
                $stockQty = (float)$row['SoLuongNhap'] + (float)$row['SlProm'];
                $insertDetail->bind_param(
                    'ssddsdddd',
                    $code,
                    $row['MaHang'],
                    $row['SoLuongNhap'],
                    $row['GiaNhap'],
                    $row['MaKho'],
                    $row['SlProm'],
                    $row['AmtProm'],
                    $row['TaxAmtDong'],
                    $row['ThanhTien']
                );
                $insertDetail->execute();
                $updateStock->bind_param(
                    'ssd',
                    $row['MaKho'],
                    $row['MaHang'],
                    $stockQty
                );
                $updateStock->execute();
                $insertLot->bind_param('ssssdd', $row['MaKho'], $row['MaHang'], $code, $today, $stockQty, $stockQty);
                $insertLot->execute();
            }
            $insertDetail->close();
            $updateStock->close();
            $insertLot->close();
            $stmt = $conn->prepare("SELECT COUNT(*) AS ConLai FROM ChiTietDonNhap ct WHERE ct.SoDonNhap=? AND ct.SoLuongDat>COALESCE((SELECT SUM(ctpn.SoLuongNhap) FROM PhieuNhapKho pn JOIN ChiTietPhieuNhap ctpn ON ctpn.MaPhieuNhap=pn.MaPhieuNhap WHERE pn.SoDonNhap=ct.SoDonNhap AND pn.TrangThai='Đã duyệt' AND ctpn.MaHang=ct.MaHang),0)");
            $stmt->bind_param('s', $header['SoDonNhap']);
            $stmt->execute();
            $conLai = (int)$stmt->get_result()->fetch_assoc()['ConLai'];
            $stmt->close();
            $newStatus = $conLai === 0 ? 'Đã nhận đủ' : 'Đã nhận một phần';
            $stmt = $conn->prepare("UPDATE DonNhapHang SET TrangThai=? WHERE SoDonNhap=?");
            $stmt->bind_param('ss', $newStatus, $header['SoDonNhap']);
            $stmt->execute();
            $stmt->close();
            $conn->commit();
            $p->dongketnoi($conn);
            return [
                'ok' => true,
                'message' => 'Lưu phiếu thành công: ' . $code,
                'code' => $code
            ];
        } catch (Throwable $e) {
            if ($conn) {
                try {
                    $conn->rollback();
                } catch (Throwable $ignore) {}
                $p->dongketnoi($conn);
            }
            return [
                'ok' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>

<?php
require_once __DIR__.'/mKetnoi.php';

class clsMQuanLyDonBan {
    const STATUSES = ['Chờ thanh toán','Đã thanh toán','Đã hủy'];
    private function run($c,$sql,$types='', $args=[]) {
        $s=$c->prepare($sql);
        try {
            if($types!=='') $s->bind_param($types,...$args);
            $s->execute();
            $r=$s->get_result();
            return $r ? $r->fetch_all(MYSQLI_ASSOC) : $s->affected_rows;
        } finally { $s->close(); }
    }
    private function read($fn) {
        $p=new clsKetnoi(); $c=$p->moketnoi();
        try {return $fn($c);} finally {$p->dongketnoi($c);}
    }
    function filters() {
        return $this->read(function($c){
            $kh=$this->run($c,'SELECT MaKH,TenKH FROM khachhang ORDER BY TenKH');
            $states=array_unique(array_merge(self::STATUSES,array_column($this->run($c,'SELECT DISTINCT TrangThai FROM donbanhang'),'TrangThai')));
            return ['customers'=>$kh,'statuses'=>$states];
        });
    }
    function search($f) {
        return $this->read(function ($c) use ($f) {

            $sql = 'SELECT d.*, k.TenKH, t.HoTen NhanVien
                    FROM donbanhang d
                    JOIN khachhang k ON k.MaKH = d.MaKH
                    JOIN taikhoan t ON t.MaTaiKhoan = d.MaNhanVien
                    WHERE 1=1';

            $a = [];
            $ty = '';

            $q = trim($f['q']);

            if ($q !== '') {

                // Tìm kiếm chính xác theo số đơn hàng
                if (preg_match('/\A(?:DH)?([0-9]+)\z/i', $q, $m)) {

                    $digits = ltrim($m[1], '0');

                    $code = 'DH' . str_pad(
                        $digits === '' ? '0' : $digits,
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                    $sql .= ' AND d.SoDonHang = ?';

                    $a[] = $code;
                    $ty .= 's';

                } else {

                    // Tìm theo tên hoặc mã khách hàng
                    $sql .= ' AND (
                        LOCATE(?, k.TenKH) > 0
                        OR LOCATE(?, d.SoDonHang) > 0
                        OR LOCATE(?, k.MaKH) > 0
                    )';

                    array_push($a, $q, $q, $q);
                    $ty .= 'sss';
                }
            }

            // Giữ nguyên các bộ lọc
            foreach ([
                'customer' => 'd.MaKH',
                'status'   => 'd.TrangThai',
                'from'     => 'd.NgayLap',
                'to'       => 'd.NgayLap'
            ] as $key => $col) {

                if ($f[$key] !== '') {

                    $op = $key === 'from'
                        ? '>='
                        : ($key === 'to' ? '<=' : '=');

                    $sql .= " AND $col $op ?";

                    $a[] = $f[$key];
                    $ty .= 's';
                }
            }

            return $this->run(
                $c,
                $sql . ' ORDER BY d.NgayLap DESC, d.SoDonHang DESC',
                $ty,
                $a
            );
        });
    }
    function detail($code) {
        return $this->read(function($c)use($code){
            $d=$this->run($c,'SELECT d.*,k.TenKH,t.HoTen NhanVien,kh.TenKho FROM donbanhang d JOIN khachhang k ON k.MaKH=d.MaKH JOIN taikhoan t ON t.MaTaiKhoan=d.MaNhanVien LEFT JOIN kho kh ON kh.MaKho=d.MaKho WHERE d.SoDonHang=?','s',[$code])[0]??null;
            if(!$d)return null;
            $d['rows']=$this->run($c,'SELECT ct.*,h.TenHang FROM chitietdonban ct JOIN hanghoa h ON h.MaHang=ct.MaHang WHERE ct.SoDonHang=? ORDER BY ct.MaHang','s',[$code]);
            return $d;
        });
    }
    private function fail($msg){throw new DomainException($msg);}
    private function stock($c,$warehouse,$item) {
        $s=$this->run($c,'SELECT SoLuongTon FROM tonkho WHERE MaKho=? AND MaHang=? FOR UPDATE','ss',[$warehouse,$item])[0]??null;
        if(!$s)$this->fail('Không tìm thấy tồn kho của '.$item.'.');
        $lots=$this->run($c,"SELECT MaLo,SoLuongCon,SoLuongNhap FROM lohangnhap WHERE MaKho=? AND MaHang=? ORDER BY CASE WHEN Nguon='OPENING' THEN 0 ELSE 1 END,NgayNhap,MaLo FOR UPDATE",'ss',[$warehouse,$item]);
        $sum=0;foreach($lots as $l){if((float)$l['SoLuongCon']<0||(float)$l['SoLuongCon']>(float)$l['SoLuongNhap'])$this->fail('Dữ liệu lô không hợp lệ: '.$item);$sum+=(float)$l['SoLuongCon'];}
        if(abs($sum-(float)$s['SoLuongTon'])>0.005)$this->fail('Tồn kho và tồn theo lô không khớp: '.$item.'. Cần đối soát trước.');
        return ['stock'=>(float)$s['SoLuongTon'],'lots'=>$lots];
    }
    private function restore($c,$d,$old,$alloc) {
        $expected=[];foreach($old as $r)$expected[$r['MaHang']]=(float)$r['SoLuong'];
        if(!$expected||!$alloc)$this->fail('Đơn cũ thiếu lịch sử xuất FIFO. Không thể hoàn kho an toàn.');
        $sum=[];
        foreach($alloc as $a){$item=$a['MaHang'];if(!isset($expected[$item])||$a['LoHang']!==$item||$a['LoKho']!==$d['MaKho']||(float)$a['SoLuong']<=0)$this->fail('Lịch sử FIFO không khớp đơn hàng.');$sum[$item]=($sum[$item]??0)+(float)$a['SoLuong'];}
        foreach($expected as $item=>$qty)if(abs(($sum[$item]??0)-$qty)>0.005)$this->fail('Thiếu phân bổ FIFO cho '.$item.'.');
        foreach($alloc as $a){$n=$a['SoLuong'];$id=$a['MaLo'];
            if($this->run($c,'UPDATE lohangnhap SET SoLuongCon=SoLuongCon+? WHERE MaLo=? AND SoLuongCon+?<=SoLuongNhap','sss',[$n,$id,$n])!==1)$this->fail('Không thể hoàn lô '.$id.'.');
            if($this->run($c,'UPDATE tonkho SET SoLuongTon=SoLuongTon+? WHERE MaKho=? AND MaHang=?','sss',[$n,$d['MaKho'],$a['MaHang']])!==1)$this->fail('Không thể hoàn tồn kho.');
        }
    }
    private function allocate($c,$d,$rows) {
        foreach($rows as $r){$item=$r['MaHang'];$n=$r['SoLuong'];$snapshot=$this->stock($c,$d['MaKho'],$item);
            if($snapshot['stock']<$n)$this->fail('Không đủ tồn kho cho '.$item.'. Còn '.$snapshot['stock'].'.');
            $left=$n;foreach($snapshot['lots'] as $l){$take=min($left,(float)$l['SoLuongCon']);if($take<=0)continue;$id=$l['MaLo'];
                if($this->run($c,'UPDATE lohangnhap SET SoLuongCon=SoLuongCon-? WHERE MaLo=? AND SoLuongCon>=?','sss',[$take,$id,$take])!==1)$this->fail('Tồn lô vừa thay đổi.');
                $this->run($c,'INSERT INTO xuatkholo(SoDonHang,MaHang,MaLo,SoLuong) VALUES(?,?,?,?)','ssss',[$d['SoDonHang'],$item,$id,$take]);$left-=$take;if($left<0.00001)break;
            }
            if($left>0.005)$this->fail('Không đủ lô FIFO cho '.$item.'.');
            if($this->run($c,'UPDATE tonkho SET SoLuongTon=SoLuongTon-? WHERE MaKho=? AND MaHang=? AND SoLuongTon>=?','ssss',[$n,$d['MaKho'],$item,$n])!==1)$this->fail('Tồn kho vừa thay đổi.');
        }
    }
    function change($code,$action,$due='',$rows=[],$version='',$confirmSpecial=false) {
        $p=new clsKetnoi();$c=null;
        try {
            $c=$p->moketnoi();$c->begin_transaction();
            $d=$this->run($c,'SELECT * FROM donbanhang WHERE SoDonHang=? FOR UPDATE','s',[$code])[0]??null;
            if(!$d)$this->fail('Không tìm thấy đơn hàng.');
            if(!in_array($action,['edit','cancel','delete'],true))$this->fail('Thao tác không hợp lệ.');
            $pending=$d['TrangThai']==='Chờ thanh toán';
            $cancelled=$d['TrangThai']==='Đã hủy';
            if(!$pending && !($action==='delete' && $cancelled))$this->fail('Không được sửa hoặc xóa đơn ở trạng thái này.');
            $legacy=empty($d['MaKho']);
            if(in_array($action,['cancel','delete'],true) && ($legacy || $cancelled) && !$confirmSpecial)$this->fail('Cần xác nhận điều kiện hủy hoặc xóa đặc biệt.');
            if($pending && !$legacy && !$this->run($c,'SELECT MaKho FROM kho WHERE MaKho=? FOR UPDATE','s',[$d['MaKho']]))$this->fail('Kho xuất không tồn tại.');
            $kh=$this->run($c,'SELECT * FROM khachhang WHERE MaKH=? FOR UPDATE','s',[$d['MaKH']])[0]??null;
            if(!$kh)$this->fail('Không tìm thấy khách hàng.');
            $old=$this->run($c,'SELECT * FROM chitietdonban WHERE SoDonHang=? ORDER BY MaHang FOR UPDATE','s',[$code]);
            if(!hash_equals(self::version($d,$old),$version))$this->fail('Đơn đã thay đổi từ lúc mở. Hãy tải lại đơn và thử lại.');
            $alloc=$this->run($c,'SELECT x.*,l.MaKho LoKho,l.MaHang LoHang FROM xuatkholo x JOIN lohangnhap l ON l.MaLo=x.MaLo WHERE x.SoDonHang=? ORDER BY x.MaHang,x.MaLo FOR UPDATE','s',[$code]);
            // Đơn đã hủy bởi bản trước: tồn và nợ đã được đảo, chỉ dọn lịch sử.
            if($cancelled){
                $this->deleteOrder($c,$code);
                $c->commit();return ['ok'=>true,'message'=>'Xóa vĩnh viễn đơn đã hủy: '.$code];
            }
            // Đơn mẫu trước FIFO: chỉ hủy/xóa khi người dùng đã đối soát và xác nhận.
            if($legacy){
                if($alloc)$this->fail('Đơn thiếu mã kho nhưng có lịch sử FIFO. Cần đối soát trước.');
                if($action==='edit'){
                    $this->editLegacy($c,$d,$kh,$old,$due,$rows);
                    $c->commit();return ['ok'=>true,'message'=>'Sửa đơn bán hàng thành công: '.$code];
                }
                if((float)$kh['NoTrongHan']+0.005<(float)$d['TongTien'])$this->fail('Nợ trong hạn không đủ để đảo đơn. Cần đối soát công nợ trước.');
                $this->run($c,'UPDATE khachhang SET NoTrongHan=NoTrongHan-? WHERE MaKH=?','ss',[$d['TongTien'],$d['MaKH']]);
                if($action==='cancel')$this->markCancelled($c,$code);
                else $this->deleteOrder($c,$code);
                $c->commit();return ['ok'=>true,'message'=>($action==='cancel'?'Hủy':'Xóa').' đơn cũ (không hoàn kho): '.$code];
            }
            $items=array_unique(array_merge(array_column($old,'MaHang'),array_column($rows,'MaHang')));sort($items,SORT_STRING);foreach($items as $item)$this->stock($c,$d['MaKho'],$item);
            // UC02 hiện chỉ cộng nợ vào NoTrongHan, chưa có phiếu thu/tách nợ theo đơn.
            if((float)$kh['NoTrongHan']+0.005<(float)$d['TongTien'])$this->fail('Công nợ hiện tại không đủ để đảo đơn. Cần đối soát thanh toán/công nợ trước.');
            $newTotal=0;$goods=0;$discount=0;$tax=0;$prepared=[];
            if($action==='edit'){
                if($due<$d['NgayLap'])$this->fail('Ngày quá hạn không được trước ngày lập.');
                if(!$rows)$this->fail('Đơn phải có ít nhất một mặt hàng.');
                $taxes=array_column($old,'ThueSuat','MaHang');
                foreach($rows as $r){$item=$r['MaHang'];$h=$this->run($c,'SELECT ThueSuat,TrangThai FROM hanghoa WHERE MaHang=?','s',[$item])[0]??null;
                    if(!$h||$h['TrangThai']!=='Hoạt động')$this->fail('Mặt hàng không còn hoạt động: '.$item);
                    $rate=(float)($taxes[$item]??$h['ThueSuat']);if($rate<0||$rate>100)$this->fail('Thuế suất không hợp lệ.');
                    $base=round($r['SoLuong']*$r['DonGia'],2);$ck=round($base*$r['ChietKhau']/100,2);$t=round(($base-$ck)*$rate/100,2);$line=round($base-$ck+$t,2);
                    $goods+=$base;$discount+=$ck;$tax+=$t;$newTotal+=$line;$prepared[]=array_merge($r,['TienChietKhau'=>$ck,'ThueSuat'=>$rate,'TienThue'=>$t,'ThanhTien'=>$line]);
                }
                if($goods>99999999999999||$newTotal>99999999999999)$this->fail('Giá trị đơn vượt giới hạn xử lý.');
                usort($prepared,fn($a,$b)=>strcmp($a['MaHang'],$b['MaHang']));
            }elseif(!in_array($action,['cancel','delete'],true))$this->fail('Thao tác không hợp lệ.');
            $this->restore($c,$d,$old,$alloc);
            if($action==='edit'){
                $this->run($c,'DELETE FROM xuatkholo WHERE SoDonHang=?','s',[$code]);
                $this->run($c,'DELETE FROM chitietdonban WHERE SoDonHang=?','s',[$code]);
                foreach($prepared as $r)$this->run($c,'INSERT INTO chitietdonban(SoDonHang,MaHang,SoLuong,DonGia,ChietKhauPhanTram,TienChietKhau,ThueSuat,TienThue,ThanhTien) VALUES(?,?,?,?,?,?,?,?,?)','sssssssss',[$code,$r['MaHang'],$r['SoLuong'],$r['DonGia'],$r['ChietKhau'],$r['TienChietKhau'],$r['ThueSuat'],$r['TienThue'],$r['ThanhTien']]);
                $this->allocate($c,$d,$prepared);
                $this->run($c,'UPDATE donbanhang SET NgayQuaHan=?,TongTienHang=?,TongChietKhau=?,TongTienThue=?,TongTien=? WHERE SoDonHang=?','ssssss',[$due,$goods,$discount,$tax,$newTotal,$code]);
            }elseif($action==='cancel'){
                $this->markCancelled($c,$code);
            }else{
                $this->deleteOrder($c,$code);
            }
            $this->run($c,'UPDATE khachhang SET NoTrongHan=NoTrongHan-?+? WHERE MaKH=?','sss',[$d['TongTien'],round($newTotal,2),$d['MaKH']]);
            $c->commit();return ['ok'=>true,'message'=>($action==='edit'?'Sửa':($action==='cancel'?'Hủy':'Xóa')).' đơn bán hàng thành công: '.$code];
        } catch(Throwable $e){if($c){try{$c->rollback();}catch(Throwable $ignored){}}if(!($e instanceof DomainException))error_log('QuanLyDonBan: '.$e->getMessage());return ['ok'=>false,'message'=>$e instanceof DomainException?$e->getMessage():'Không thể cập nhật đơn. Dữ liệu chưa được thay đổi; vui lòng thử lại.'];}
        finally{if($c)$p->dongketnoi($c);}
    }
    // Đơn chưa có kho/FIFO: chỉ chỉnh thông tin tài chính, không đổi hàng hoặc số lượng.
    private function editLegacy($c,$d,$kh,$old,$due,$rows){
        if($due<$d['NgayLap'])$this->fail('Ngày quá hạn không được trước ngày lập.');
        $calc=self::legacyAmounts($old,$rows);
        $code=$d['SoDonHang'];
        if(!$calc['changed']){
            // Không tính lại số tiền cũ chỉ vì thay đổi ngày đến hạn.
            $this->run($c,'UPDATE donbanhang SET NgayQuaHan=? WHERE SoDonHang=?','ss',[$due,$code]);
            return;
        }
        if((float)$kh['NoTrongHan']+0.005<(float)$d['TongTien'])$this->fail('Cần đối soát công nợ trước khi sửa giá trị đơn.');
        foreach($calc['rows'] as $r){
            $this->run($c,'UPDATE chitietdonban SET DonGia=?,ChietKhauPhanTram=?,TienChietKhau=?,TienThue=?,ThanhTien=? WHERE SoDonHang=? AND MaHang=?','sssssss',[$r['DonGia'],$r['ChietKhau'],$r['TienChietKhau'],$r['TienThue'],$r['ThanhTien'],$code,$r['MaHang']]);
        }
        $this->run($c,'UPDATE donbanhang SET NgayQuaHan=?,TongTienHang=?,TongChietKhau=?,TongTienThue=?,TongTien=? WHERE SoDonHang=?','ssssss',[$due,$calc['goods'],$calc['discount'],$calc['tax'],$calc['total'],$code]);
        $this->run($c,'UPDATE khachhang SET NoTrongHan=NoTrongHan-?+? WHERE MaKH=?','sss',[$d['TongTien'],$calc['total'],$d['MaKH']]);
    }
    static function legacyAmounts($old,$rows){
        $original=array_column($old,null,'MaHang');
        if(!$old||count($old)!==count($rows))throw new DomainException('Không thể thêm hoặc xóa mặt hàng khi chưa đối soát kho xuất.');
        $seen=[];$changed=false;$goods=0;$discount=0;$tax=0;$total=0;$prepared=[];
        foreach($rows as $r){
            $item=$r['MaHang'];$prev=$original[$item]??null;
            if(!$prev||isset($seen[$item])||(int)$r['SoLuong']!==(int)$prev['SoLuong'])throw new DomainException('Không thể đổi mặt hàng hoặc số lượng khi chưa đối soát kho xuất.');
            $seen[$item]=true;
            $changed=$changed||round((float)$r['DonGia'],2)!==round((float)$prev['DonGia'],2)||round((float)$r['ChietKhau'],2)!==round((float)$prev['ChietKhauPhanTram'],2);
            $rate=(float)$prev['ThueSuat'];
            if($rate<0||$rate>100)throw new DomainException('Thuế suất không hợp lệ.');
            $base=round($r['SoLuong']*$r['DonGia'],2);$ck=round($base*$r['ChietKhau']/100,2);$t=round(($base-$ck)*$rate/100,2);$line=round($base-$ck+$t,2);
            $goods+=$base;$discount+=$ck;$tax+=$t;$total+=$line;
            $prepared[]=array_merge($r,['TienChietKhau'=>$ck,'TienThue'=>$t,'ThanhTien'=>$line]);
        }
        if($changed&&($goods>99999999999999||$total>99999999999999))throw new DomainException('Giá trị đơn vượt giới hạn xử lý.');
        return ['changed'=>$changed,'goods'=>round($goods,2),'discount'=>round($discount,2),'tax'=>round($tax,2),'total'=>round($total,2),'rows'=>$prepared];
    }
    private function markCancelled($c,$code){
        if($this->run($c,"UPDATE donbanhang SET TrangThai='Đã hủy' WHERE SoDonHang=? AND TrangThai='Chờ thanh toán'",'s',[$code])!==1)$this->fail('Không thể hủy đơn.');
    }
    private function deleteOrder($c,$code){
        $this->run($c,'DELETE FROM xuatkholo WHERE SoDonHang=?','s',[$code]);
        $this->run($c,'DELETE FROM chitietdonban WHERE SoDonHang=?','s',[$code]);
        if($this->run($c,'DELETE FROM donbanhang WHERE SoDonHang=?','s',[$code])!==1)$this->fail('Không thể xóa đơn.');
    }
    static function version($d,$rows){
        $a=[];foreach($rows as $r)$a[]=array_map(fn($k)=>(string)$r[$k],['MaHang','SoLuong','DonGia','ChietKhauPhanTram','ThueSuat','ThanhTien']);
        return hash('sha256',json_encode([(string)$d['SoDonHang'],(string)($d['MaKho']??''),(string)$d['MaKH'],(string)$d['NgayLap'],(string)$d['NgayQuaHan'],(string)$d['TongTien'],(string)$d['TrangThai'],$a],JSON_UNESCAPED_UNICODE));
    }
}

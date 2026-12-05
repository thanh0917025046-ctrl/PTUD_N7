<?php
require_once __DIR__.'/../Model/mQuanLyDonBan.php';
class clsCQuanLyDonBan {
    static function str($data,$key){return is_string($data[$key]??null)?trim($data[$key]):'';}
    static function dateOK($s){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);return $d && $d->format('Y-m-d')===$s && substr($s,0,4)>='1000';}
    function filters($data){
        $f=[];foreach(['q','customer','status','from','to'] as $k)$f[$k]=self::str($data,$k);
        if(($f['from']!==''&&!self::dateOK($f['from']))||($f['to']!==''&&!self::dateOK($f['to']))||($f['from']!==''&&$f['to']!==''&&$f['from']>$f['to']))throw new DomainException('Khoảng ngày lập không hợp lệ.');
        return $f;
    }
    function change($data,$code,$action){
        try{
            if(!in_array($action,['edit','cancel','delete'],true))throw new DomainException('Thao tác không hợp lệ.');
            $due='';$rows=[];$version=self::str($data,'version');
            if($action==='edit'){
                $due=self::str($data,'NgayQuaHan');if(!self::dateOK($due))throw new DomainException('Ngày quá hạn không hợp lệ.');
                $keys=['MaHang','SoLuong','DonGia','ChietKhau'];foreach($keys as $k)if(!is_array($data[$k]??null))throw new DomainException('Đơn phải có ít nhất một mặt hàng.');
                if(count($data['MaHang'])>200)throw new DomainException('Tối đa 200 dòng hàng.');
                $seen=[];foreach($data['MaHang'] as $i=>$raw){
                    $mh=self::str($data['MaHang'],$i);$qty=self::str($data['SoLuong'],$i);$price=self::str($data['DonGia'],$i);$ck=self::str($data['ChietKhau'],$i);
                    if($mh===''||isset($seen[$mh]))throw new DomainException('Mặt hàng không hợp lệ hoặc bị trùng.');$seen[$mh]=true;
                    if(!preg_match('/\A[1-9][0-9]{0,9}\z/',$qty)||(float)$qty>2147483647)throw new DomainException('Số lượng phải là số nguyên dương.');
                    if(!preg_match('/\A[0-9]{1,12}(?:\.[0-9]{1,2})?\z/',$price)||(float)$price<=0)throw new DomainException('Đơn giá phải lớn hơn 0, tối đa 2 chữ số thập phân.');
                    if(!preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/',$ck)||(float)$ck>100)throw new DomainException('Chiết khấu phải từ 0 đến 100%.');
                    $rows[]=['MaHang'=>$mh,'SoLuong'=>(int)$qty,'DonGia'=>(float)$price,'ChietKhau'=>(float)$ck];
                }
                if(!$rows)throw new DomainException('Đơn phải có ít nhất một mặt hàng.');
            }
            return (new clsMQuanLyDonBan())->change($code,$action,$due,$rows,$version,($data['confirm_special']??null)==='1');
        }catch(DomainException $e){return ['ok'=>false,'message'=>$e->getMessage()];}
    }
}

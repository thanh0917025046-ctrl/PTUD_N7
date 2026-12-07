<?php
include_once __DIR__ . '/mKetnoi.php';

class clsMPhanQuyen {
    function getCrudPermissions($accountId){
        $p=new clsKetnoi();$c=$p->moketnoi();
        $stmt=$c->prepare('SELECT Quyen FROM TaiKhoanQuyen WHERE MaTaiKhoan=?');$stmt->bind_param('i',$accountId);$stmt->execute();
        $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();$p->dongketnoi($c);
        return array_column($rows,'Quyen');
    }
    function saveCrudPermissions($accountId,$permissions){
        $valid=['SELECT','INSERT','UPDATE','DELETE'];$permissions=array_values(array_unique(array_intersect($valid,$permissions)));
        $p=new clsKetnoi();$c=null;
        try{$c=$p->moketnoi();$c->begin_transaction();
            $stmt=$c->prepare('SELECT MaTaiKhoan FROM TaiKhoan WHERE MaTaiKhoan=? FOR UPDATE');$stmt->bind_param('i',$accountId);$stmt->execute();
            if(!$stmt->get_result()->fetch_assoc())throw new Exception('Tài khoản không tồn tại.');$stmt->close();
            $stmt=$c->prepare('DELETE FROM TaiKhoanQuyen WHERE MaTaiKhoan=?');$stmt->bind_param('i',$accountId);$stmt->execute();$stmt->close();
            if($permissions){$stmt=$c->prepare('INSERT INTO TaiKhoanQuyen(MaTaiKhoan,Quyen) VALUES(?,?)');foreach($permissions as $permission){$stmt->bind_param('is',$accountId,$permission);$stmt->execute();}$stmt->close();}
            $c->commit();$p->dongketnoi($c);return ['ok'=>true,'message'=>'Đã cập nhật quyền thao tác cho tài khoản.'];
        }catch(Throwable $e){if($c){try{$c->rollback();}catch(Throwable $ignore){}$p->dongketnoi($c);}return ['ok'=>false,'message'=>'Cập nhật quyền thất bại. '.$e->getMessage()];}
    }
    function getTaiKhoan(){
        $p=new clsKetnoi();$c=$p->moketnoi();$r=$c->query("SELECT tk.MaTaiKhoan,tk.TenDangNhap,tk.HoTen,tk.MaNhomQuyen,tk.TrangThai,nq.MaQuyen,nq.TenNhomQuyen FROM TaiKhoan tk JOIN NhomQuyen nq ON nq.MaNhomQuyen=tk.MaNhomQuyen ORDER BY tk.MaTaiKhoan")->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($c);return $r;
    }
    function getNhomQuyen(){
        $p=new clsKetnoi();$c=$p->moketnoi();$r=$c->query("SELECT * FROM NhomQuyen ORDER BY MaNhomQuyen")->fetch_all(MYSQLI_ASSOC);$p->dongketnoi($c);return $r;
    }
    function updateRole($maTK,$maNQ){
        $p=new clsKetnoi();$c=null;
        try{
            $c=$p->moketnoi();$c->begin_transaction();
            $stmt=$c->prepare("SELECT MaTaiKhoan FROM TaiKhoan WHERE MaTaiKhoan=? FOR UPDATE");$stmt->bind_param('i',$maTK);$stmt->execute();if(!$stmt->get_result()->fetch_assoc())throw new Exception('Tài khoản không tồn tại.');$stmt->close();
            $stmt=$c->prepare("SELECT MaNhomQuyen FROM NhomQuyen WHERE MaNhomQuyen=?");$stmt->bind_param('i',$maNQ);$stmt->execute();if(!$stmt->get_result()->fetch_assoc())throw new Exception('Nhóm quyền không hợp lệ.');$stmt->close();
            $stmt=$c->prepare("UPDATE TaiKhoan SET MaNhomQuyen=? WHERE MaTaiKhoan=?");$stmt->bind_param('ii',$maNQ,$maTK);$stmt->execute();$stmt->close();
            $c->commit();$p->dongketnoi($c);return ['ok'=>true,'message'=>'Phân quyền thành công.'];
        }catch(Throwable $e){if($c){try{$c->rollback();}catch(Throwable $ignore){}$p->dongketnoi($c);}return ['ok'=>false,'message'=>'Cập nhật quyền thất bại. '.$e->getMessage()];}
    }

    function searchAccounts($filters = []) {
        $p=new clsKetnoi();$c=$p->moketnoi();
        $q=trim((string)($filters['q']??''));$role=(int)($filters['role']??0);$status=(string)($filters['status']??'');
        $sql="SELECT tk.MaTaiKhoan,tk.TenDangNhap,tk.HoTen,tk.MaNhomQuyen,tk.TrangThai,tk.Mota,nq.MaQuyen,nq.TenNhomQuyen,(SELECT GROUP_CONCAT(tq.Quyen ORDER BY FIELD(tq.Quyen,'SELECT','INSERT','UPDATE','DELETE') SEPARATOR ', ') FROM TaiKhoanQuyen tq WHERE tq.MaTaiKhoan=tk.MaTaiKhoan) AS QuyenThaoTac FROM TaiKhoan tk JOIN NhomQuyen nq ON nq.MaNhomQuyen=tk.MaNhomQuyen WHERE (?='' OR tk.TenDangNhap LIKE CONCAT('%',?,'%') OR tk.HoTen LIKE CONCAT('%',?,'%')) AND (?=0 OR tk.MaNhomQuyen=?) AND (?='' OR tk.TrangThai=?) ORDER BY tk.MaTaiKhoan";
        $stmt=$c->prepare($sql);$stmt->bind_param('sssiiss',$q,$q,$q,$role,$role,$status,$status);$stmt->execute();$r=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();$p->dongketnoi($c);return $r;
    }

    function saveAccount($d,$action) {
        $id=(int)($d['MaTaiKhoan']??0);$username=trim((string)($d['TenDangNhap']??''));$name=trim((string)($d['HoTen']??''));$role=(int)($d['MaNhomQuyen']??0);$desc=trim((string)($d['Mota']??''));$password=(string)($d['MatKhau']??'');
        if(!preg_match('/^[A-Za-z0-9_.-]{3,60}$/',$username))return ['ok'=>false,'message'=>'Tên đăng nhập phải dài 3–60 ký tự, chỉ gồm chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.'];
        if($name===''||mb_strlen($name)>120||mb_strlen($desc)>255)return ['ok'=>false,'message'=>'Vui lòng nhập họ tên hợp lệ và mô tả tối đa 255 ký tự.'];
        if($role<=0)return ['ok'=>false,'message'=>'Vui lòng chọn nhóm quyền.'];
        if($action==='create'&&strlen($password)<5)return ['ok'=>false,'message'=>'Mật khẩu cần có ít nhất 5 ký tự.'];
        if($password!==''&&strlen($password)<5)return ['ok'=>false,'message'=>'Mật khẩu mới cần có ít nhất 5 ký tự.'];
        $p=new clsKetnoi();$c=null;
        try{$c=$p->moketnoi();
            $stmt=$c->prepare('SELECT MaNhomQuyen FROM NhomQuyen WHERE MaNhomQuyen=?');$stmt->bind_param('i',$role);$stmt->execute();if(!$stmt->get_result()->fetch_assoc())throw new Exception('Nhóm quyền không hợp lệ.');$stmt->close();
            if($action==='create'){$stmt=$c->prepare('INSERT INTO TaiKhoan(TenDangNhap,MatKhau,HoTen,MaNhomQuyen,TrangThai,Mota) VALUES(?,?,?,?,?,?)');$active='Hoạt động';$hash=md5($password);$stmt->bind_param('sssiss',$username,$hash,$name,$role,$active,$desc);$stmt->execute();$stmt->close();$message='Đã tạo tài khoản.';}
            else {if($id<=0)throw new Exception('Tài khoản không hợp lệ.');$stmt=$c->prepare('SELECT MaTaiKhoan FROM TaiKhoan WHERE MaTaiKhoan=?');$stmt->bind_param('i',$id);$stmt->execute();if(!$stmt->get_result()->fetch_assoc())throw new Exception('Tài khoản không tồn tại.');$stmt->close();
                if($password!==''){$hash=md5($password);$stmt=$c->prepare('UPDATE TaiKhoan SET TenDangNhap=?,HoTen=?,MaNhomQuyen=?,Mota=?,MatKhau=? WHERE MaTaiKhoan=?');$stmt->bind_param('ssissi',$username,$name,$role,$desc,$hash,$id);}else{$stmt=$c->prepare('UPDATE TaiKhoan SET TenDangNhap=?,HoTen=?,MaNhomQuyen=?,Mota=? WHERE MaTaiKhoan=?');$stmt->bind_param('ssisi',$username,$name,$role,$desc,$id);}$stmt->execute();$stmt->close();$message='Đã cập nhật tài khoản.';}
            $p->dongketnoi($c);return ['ok'=>true,'message'=>$message];
        }catch(Throwable $e){if($c)$p->dongketnoi($c);$msg=$e instanceof mysqli_sql_exception&&$e->getCode()===1062?'Tên đăng nhập đã được sử dụng.':$e->getMessage();return ['ok'=>false,'message'=>$msg];}
    }

    function toggleAccount($id,$actorId){
        if($id<=0)return ['ok'=>false,'message'=>'Tài khoản không hợp lệ.'];if($id===$actorId)return ['ok'=>false,'message'=>'Bạn không thể khóa tài khoản đang đăng nhập.'];
        $p=new clsKetnoi();$c=$p->moketnoi();try{$stmt=$c->prepare("UPDATE TaiKhoan SET TrangThai=IF(TrangThai='Hoạt động','Khóa','Hoạt động') WHERE MaTaiKhoan=?");$stmt->bind_param('i',$id);$stmt->execute();$n=$stmt->affected_rows;$stmt->close();$p->dongketnoi($c);return $n?['ok'=>true,'message'=>'Đã cập nhật trạng thái tài khoản.']:['ok'=>false,'message'=>'Không tìm thấy tài khoản hoặc trạng thái không đổi.'];}catch(Throwable $e){$p->dongketnoi($c);return ['ok'=>false,'message'=>$e->getMessage()];}
    }

    function deleteAccount($id,$actorId){
        if($id<=0)return ['ok'=>false,'message'=>'Tài khoản không hợp lệ.'];if($id===$actorId)return ['ok'=>false,'message'=>'Không thể xóa tài khoản đang đăng nhập.'];
        $p=new clsKetnoi();$c=$p->moketnoi();try{$stmt=$c->prepare('DELETE FROM TaiKhoan WHERE MaTaiKhoan=?');$stmt->bind_param('i',$id);$stmt->execute();$n=$stmt->affected_rows;$stmt->close();$p->dongketnoi($c);return $n?['ok'=>true,'message'=>'Đã xóa tài khoản.']:['ok'=>false,'message'=>'Không tìm thấy tài khoản.'];}catch(Throwable $e){$p->dongketnoi($c);$message=$e instanceof mysqli_sql_exception&&$e->getCode()===1451?'Tài khoản đã được dùng trong chứng từ. Hãy khóa tài khoản để giữ lịch sử nghiệp vụ.':$e->getMessage();return ['ok'=>false,'message'=>$message];}
    }
}

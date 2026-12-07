<?php
include_once __DIR__ . '/../Controller/cPhanQuyen.php';
$c=new clsCPhanQuyen();$error='';$okMessage='';$action=$_POST['uc_action']??'';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(in_array($action,['create_account','edit_account'],true)){$r=$c->luuTaiKhoan($_POST,$action==='create_account'?'create':'edit');if($r['ok']){setFlash('success',$r['message']);header('Location: index.php?page=taikhoan');exit;}$error=$r['message'];}
 elseif($action==='toggle_account'||$action==='delete_account'){$r=$action==='toggle_account'?$c->doiTrangThai($_POST,(int)$_SESSION['user_id']):$c->xoaTaiKhoan($_POST,(int)$_SESSION['user_id']);if($r['ok']){setFlash('success',$r['message']);header('Location: index.php?page=taikhoan');exit;}$error=$r['message'];}
}
$roles=$c->layNhomQuyen();$accounts=$c->danhSachTaiKhoan($_GET);$editId=(int)($_GET['edit']??0);$editing=null;
foreach($accounts as $a)if((int)$a['MaTaiKhoan']===$editId)$editing=$a;
$filter='&q='.rawurlencode($_GET['q']??'').'&role='.(int)($_GET['role']??0).'&status='.rawurlencode($_GET['status']??'');
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<div class="card">
 <div class="section-head"><div><h2><?=$editing?'Sửa thông tin tài khoản':'Thêm tài khoản'?></h2><p>Quản trị tài khoản, nhóm quyền và trạng thái đăng nhập.</p></div><?php if($editing):?><a class="btn btn-light" href="index.php?page=taikhoan">Hủy sửa</a><?php endif;?></div>
 <form method="post" class="stack-form"><input type="hidden" name="uc_action" value="<?=$editing?'edit_account':'create_account'?>"><?php if($editing):?><input type="hidden" name="MaTaiKhoan" value="<?=e($editing['MaTaiKhoan'])?>"><?php endif;?>
  <div class="form-grid"><div class="field"><label>Tên đăng nhập</label><input required maxlength="60" name="TenDangNhap" value="<?=e($editing['TenDangNhap']??($_POST['TenDangNhap']??''))?>" autocomplete="off"></div>
  <div class="field"><label>Họ tên</label><input required maxlength="120" name="HoTen" value="<?=e($editing['HoTen']??($_POST['HoTen']??''))?>"></div>
  <div class="field"><label><?=$editing?'Mật khẩu mới (để trống nếu giữ nguyên)':'Mật khẩu'?></label><input <?=$editing?'':'required'?> minlength="5" type="password" name="MatKhau" autocomplete="new-password"></div>
  <div class="field"><label>Nhóm quyền</label><select required name="MaNhomQuyen"><?php foreach($roles as $r):?><option value="<?=e($r['MaNhomQuyen'])?>" <?=((int)($editing['MaNhomQuyen']??($_POST['MaNhomQuyen']??0))===(int)$r['MaNhomQuyen'])?'selected':''?>><?=e($r['TenNhomQuyen'].' ('.$r['MaQuyen'].')')?></option><?php endforeach;?></select></div>
  <div class="field" style="grid-column:1/-1"><label>Mô tả</label><input maxlength="255" name="Mota" value="<?=e($editing['Mota']??($_POST['Mota']??''))?>"></div></div>
  <div class="actions"><button class="btn btn-primary" type="submit"><?=$editing?'Lưu thông tin':'Tạo tài khoản'?></button></div>
 </form>
</div>
<div class="card"><div class="section-head"><div><h2>Báo cáo danh sách tài khoản</h2><p><?=count($accounts)?> tài khoản phù hợp với điều kiện lọc.</p></div><a class="btn btn-secondary" href="index.php?page=taikhoan&export=csv<?=$filter?>">Tải báo cáo CSV</a></div>
 <form method="get" class="toolbar"><input type="hidden" name="page" value="taikhoan"><input name="q" placeholder="Tên đăng nhập hoặc họ tên" value="<?=e($_GET['q']??'')?>">
  <select name="role"><option value="0">Tất cả nhóm quyền</option><?php foreach($roles as $r):?><option value="<?=e($r['MaNhomQuyen'])?>" <?=((int)($_GET['role']??0)===(int)$r['MaNhomQuyen'])?'selected':''?>><?=e($r['TenNhomQuyen'])?></option><?php endforeach;?></select>
  <select name="status"><option value="">Mọi trạng thái</option><option value="Hoạt động" <?=($_GET['status']??'')==='Hoạt động'?'selected':''?>>Hoạt động</option><option value="Khóa" <?=($_GET['status']??'')==='Khóa'?'selected':''?>>Khóa</option></select>
  <button class="btn btn-primary">Tìm kiếm</button><a class="btn btn-light" href="index.php?page=taikhoan">Xóa lọc</a></form>
 <div class="table-wrap"><table><thead><tr><th>ID</th><th>Tên đăng nhập</th><th>Họ tên</th><th>Nhóm quyền</th><th>Quyền thao tác</th><th>Trạng thái</th><th>Mô tả</th><th>Thao tác</th></tr></thead><tbody>
 <?php if(!$accounts):?><tr><td colspan="8" class="empty-state">Không tìm thấy tài khoản phù hợp.</td></tr><?php endif;?>
 <?php foreach($accounts as $a):?><tr>
 <td><?=e($a['MaTaiKhoan'])?></td><td class="text-blue"><?=e($a['TenDangNhap'])?></td><td><?=e($a['HoTen'])?></td>
 <td><?=e($a['TenNhomQuyen'].' ('.$a['MaQuyen'].')')?></td><td><?=e($a['QuyenThaoTac']?:'Không có quyền')?></td>
 <td><span class="badge <?=$a['TrangThai']==='Hoạt động'?'badge-green':'badge-red'?>"><?=e($a['TrangThai'])?></span></td><td><?=e($a['Mota'])?></td>
 <td><div style="display:flex;gap:5px;flex-wrap:wrap;min-width:190px"><a class="btn btn-light btn-sm" href="index.php?page=taikhoan&edit=<?=e($a['MaTaiKhoan'])?><?=$filter?>">Sửa</a>
 <form method="post"><input type="hidden" name="uc_action" value="toggle_account"><input type="hidden" name="MaTaiKhoan" value="<?=e($a['MaTaiKhoan'])?>"><button class="btn btn-secondary btn-sm" onclick="return confirmAction('Xác nhận <?=$a['TrangThai']==='Hoạt động'?'khóa':'mở khóa'?> tài khoản này?')"><?=$a['TrangThai']==='Hoạt động'?'Khóa':'Mở khóa'?></button></form>
 <form method="post"><input type="hidden" name="uc_action" value="delete_account"><input type="hidden" name="MaTaiKhoan" value="<?=e($a['MaTaiKhoan'])?>"><button class="btn btn-danger btn-sm" onclick="return confirmAction('Xóa vĩnh viễn tài khoản này?')">Xóa</button></form></div></td></tr><?php endforeach;?>
 </tbody></table></div>
</div>

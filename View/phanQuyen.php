<?php
include_once __DIR__ . '/../Controller/cPhanQuyen.php';
$c=new clsCPhanQuyen();$error='';$savedPermissions=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=$_POST['uc_action']??'';
    if($action==='update_permissions'){
        $res=$c->capNhatQuyen($_POST);
        if($res['ok'])$res=$c->capNhatQuyenThaoTac($_POST);
    }
    else $res=null;
    if($res){if($res['ok']){setFlash('success',$res['message']);header('Location: index.php?page=phanquyen');exit;}$error=$res['message'];}
    $savedPermissions=$_POST['QuyenThaoTac']??[];
}
$accounts=$c->layTaiKhoan();$roles=$c->layNhomQuyen();
$selectedId=(int)($_POST['MaTaiKhoan']??$_GET['account']??($accounts[0]['MaTaiKhoan']??0));
$selectedAccount=null;foreach($accounts as $account)if((int)$account['MaTaiKhoan']===$selectedId)$selectedAccount=$account;
$currentPermissions=$selectedAccount?$c->layQuyenThaoTac($selectedId):[];
$permissionsToShow=$savedPermissions?:$currentPermissions;
$labels=['SELECT'=>'Xem dữ liệu (SELECT)','INSERT'=>'Thêm dữ liệu (INSERT)','UPDATE'=>'Cập nhật dữ liệu (UPDATE)','DELETE'=>'Xóa dữ liệu (DELETE)'];
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<div class="hint"><b>Phân quyền tài khoản:</b> chọn nhóm vai trò và cấp riêng các quyền xem, thêm, cập nhật, xóa dữ liệu.</div>
<div class="card">
 <div class="section-head"><div><h2>Phân quyền người dùng</h2><p>Quyền thao tác được áp dụng riêng cho tài khoản đã chọn.</p></div></div>
 <form method="post" class="stack-form" id="pqForm">
   <div class="field"><label for="pqAccount">Chọn tài khoản cần phân quyền</label><select name="MaTaiKhoan" id="pqAccount" required><?php foreach($accounts as $a):?><option value="<?=e($a['MaTaiKhoan'])?>" <?=((int)$a['MaTaiKhoan']===$selectedId?'selected':'')?>><?=e($a['TenDangNhap'].' - '.$a['HoTen'].' | '.$a['TenNhomQuyen'])?></option><?php endforeach;?></select></div>
   <div class="field"><label for="pqRole">Nhóm quyền</label><select name="MaNhomQuyen" id="pqRole" required><?php foreach($roles as $r):?><option value="<?=e($r['MaNhomQuyen'])?>" <?=($selectedAccount&&(int)$r['MaNhomQuyen']===(int)$selectedAccount['MaNhomQuyen']?'selected':'')?>><?=e($r['TenNhomQuyen'].' ('.$r['MaQuyen'].')')?></option><?php endforeach;?></select></div>
   <div class="field"><label>Quyền thao tác</label><div class="form-grid"><?php foreach($labels as $key=>$label):?><label class="info-pill" style="display:flex;gap:10px;align-items:center"><input type="checkbox" name="QuyenThaoTac[]" value="<?=e($key)?>" <?=in_array($key,$permissionsToShow,true)?'checked':''?>> <?=e($label)?></label><?php endforeach;?></div></div>
   <div class="actions" style="justify-content:flex-start;gap:10px"><button class="btn btn-primary" name="uc_action" value="update_permissions">Cập nhật phân quyền</button></div>
 </form>
</div>
<div class="card"><div class="section-head"><div><h2>Danh sách tài khoản</h2></div></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Tên đăng nhập</th><th>Họ tên</th><th>Mã quyền</th><th>Nhóm quyền</th><th>Quyền thao tác</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php foreach($accounts as $a):$grants=$c->layQuyenThaoTac((int)$a['MaTaiKhoan']);?><tr><td><?=e($a['MaTaiKhoan'])?></td><td class="text-blue"><?=e($a['TenDangNhap'])?></td><td><?=e($a['HoTen'])?></td><td><span class="badge badge-gray"><?=e($a['MaQuyen'])?></span></td><td><b><?=e($a['TenNhomQuyen'])?></b></td><td><?=e(implode(', ',$grants)?:'Không có quyền')?></td><td><span class="badge <?=$a['TrangThai']==='Hoạt động'?'badge-green':'badge-red'?>"><?=e($a['TrangThai'])?></span></td><td><a class="btn btn-light btn-sm" href="index.php?page=phanquyen&amp;account=<?=e($a['MaTaiKhoan'])?>">Chọn</a></td></tr><?php endforeach;?>
</tbody></table></div></div>
<script>document.getElementById('pqAccount').addEventListener('change',e=>{location.href='index.php?page=phanquyen&account='+encodeURIComponent(e.target.value)});</script>

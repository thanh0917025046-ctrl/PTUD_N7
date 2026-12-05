<?php
if(!defined('APP_ENTRY')){http_response_code(403);exit;}
require_once __DIR__.'/../Controller/cQuanLyDonBan.php';
$qlModel=new clsMQuanLyDonBan();$qlController=new clsCQuanLyDonBan();
$qlOptions=$qlModel->filters();$qlError='';$qlRows=[];
try{$qlFilters=$qlController->filters($_GET);$qlRows=$qlModel->search($qlFilters);}catch(DomainException $ex){$qlError=$ex->getMessage();$qlFilters=[];foreach(['q','customer','status','from','to'] as $k)$qlFilters[$k]=clsCQuanLyDonBan::str($_GET,$k);}
$qlOpen=clsCQuanLyDonBan::str($_GET,'show_filters')==='1'||$qlError!==''||count(array_filter($qlFilters,static fn($v)=>$v!==''))>0;
?>
<div class="card" id="danhsachdon">
 <div class="section-head"><div><h2>3. Danh sách đơn bán hàng</h2><p>Tra cứu, Sửa, Hủy, Xóa đơn hàng.</p></div><button type="button" class="btn btn-primary" id="qlToggle" aria-controls="qlFilterPanel" aria-expanded="<?=$qlOpen?'true':'false'?>"><?=$qlOpen?'Thu gọn bộ lọc':'Tra cứu đơn hàng'?></button></div>
 <div id="qlFilterPanel" <?=$qlOpen?'':'hidden'?>>
 <form method="get" action="index.php#danhsachdon" style="margin-bottom:18px">
 <input type="hidden" name="show_filters" value="1">
 <input type="hidden" name="page" value="donban">
 <div class="form-grid">
 <div class="field"><label for="qlSearch">Tìm kiếm đơn hàng</label><input id="qlSearch" name="q" placeholder="Tên khách hàng, mã KH hoặc số đơn" value="<?=e($qlFilters['q'])?>"></div>
 <div class="field"><label for="qlCustomer">Khách hàng</label><select id="qlCustomer" name="customer"><option value="">Tất cả khách hàng</option><?php foreach($qlOptions['customers'] as $kh):?><option value="<?=e($kh['MaKH'])?>" <?=$qlFilters['customer']===$kh['MaKH']?'selected':''?>><?=e($kh['MaKH'].' - '.$kh['TenKH'])?></option><?php endforeach;?></select></div>
 <div class="field"><label for="qlFrom">Ngày lập từ</label><input id="qlFrom" type="date" name="from" value="<?=e($qlFilters['from'])?>"></div>
 <div class="field"><label for="qlTo">Ngày lập đến</label><input id="qlTo" type="date" name="to" value="<?=e($qlFilters['to'])?>"></div>
 <div class="field"><label for="qlStatus">Trạng thái đơn</label><select id="qlStatus" name="status"><option value="">Tất cả trạng thái</option><?php foreach($qlOptions['statuses'] as $st):?><option value="<?=e($st)?>" <?=$qlFilters['status']===$st?'selected':''?>><?=e($st)?></option><?php endforeach;?></select></div>
 <div class="actions" style="align-self:end;margin-top:0"><a class="btn btn-light" href="index.php?page=donban&amp;show_filters=1#danhsachdon">Đặt lại</a><button class="btn btn-primary" type="submit">Tìm kiếm / Lọc</button></div>
 </div></form></div>
 <?php if($qlError):?><div class="alert alert-error"><?=e($qlError)?></div><?php endif;?>
 <div class="table-wrap"><table><thead><tr><th>Số đơn</th><th>Khách hàng</th><th>Nhân viên</th><th>Ngày lập</th><th>Ngày quá hạn</th><th class="text-right">Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
 <?php if(!$qlRows):?><tr><td colspan="8" class="empty-state">Không tìm thấy đơn bán hàng phù hợp.</td></tr><?php endif;?>
 <?php foreach($qlRows as $r):$base='index.php?page=chitietdonban&id='.rawurlencode($r['SoDonHang']);$can=$r['TrangThai']==='Chờ thanh toán';$canDelete=in_array($r['TrangThai'],['Chờ thanh toán','Đã hủy'],true);$color=match($r['TrangThai']){'Đã thanh toán'=>'green','Đã hủy'=>'red',default=>'orange'};?>
 <tr><td><a class="text-blue" href="<?=e($base)?>"><?=e($r['SoDonHang'])?></a></td><td><?=e($r['TenKH'])?></td><td><?=e($r['NhanVien'])?></td><td><?=e($r['NgayLap'])?></td><td><?=e($r['NgayQuaHan'])?></td><td class="text-right"><b><?=money($r['TongTien'])?></b></td><td><span class="badge badge-<?=e($color)?>"><?=e($r['TrangThai'])?></span></td><td><div style="display:flex;gap:5px;flex-wrap:wrap;min-width:184px"><a class="btn btn-light btn-sm" href="<?=e($base)?>">Xem</a><?php if($can):?><a class="btn btn-primary btn-sm" href="<?=e($base.'&mode=edit')?>">Sửa</a><?php endif;?><?php if($can):?><a class="btn btn-light btn-sm" style="color:#9a3412;background:#ffedd5" href="<?=e($base.'&mode=cancel')?>">Hủy</a><?php endif;?><?php if($canDelete):?><a class="btn btn-danger btn-sm" href="<?=e($base.'&mode=delete')?>">Xóa</a><?php endif;?></div></td></tr>
 <?php endforeach;?>
 </tbody></table></div>
</div>
<script>
(()=>{
 const button=document.getElementById('qlToggle');
 const panel=document.getElementById('qlFilterPanel');
 button.addEventListener('click',()=>{
  panel.hidden=!panel.hidden;
  button.setAttribute('aria-expanded',String(!panel.hidden));
  button.textContent=panel.hidden?'Tra cứu đơn hàng':'Thu gọn bộ lọc';
  if(!panel.hidden)document.getElementById('qlSearch').focus();
 });
})();
</script>

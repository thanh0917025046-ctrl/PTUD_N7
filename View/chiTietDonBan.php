<?php
if(!defined('APP_ENTRY')){http_response_code(403);exit;}
require_once __DIR__.'/../Controller/cQuanLyDonBan.php';
require_once __DIR__.'/../Controller/cDonBan.php';
$model=new clsMQuanLyDonBan();$controller=new clsCQuanLyDonBan();
$_SESSION['csrf_quanlydonban']??=bin2hex(random_bytes(32));
$code=clsCQuanLyDonBan::str($_GET,'id');$mode=clsCQuanLyDonBan::str($_GET,'mode');
if(!in_array($mode,['edit','cancel','delete'],true))$mode='view';
$d=$model->detail($code);$error='';
if(!$d){http_response_code(404);echo '<div class="alert alert-error">Không tìm thấy đơn hàng.</div><a class="btn btn-light" href="index.php?page=donban#danhsachdon">Quay lại</a>';return;}
$canChange=$d['TrangThai']==='Chờ thanh toán';
$legacy=empty($d['MaKho']);
$canDelete=in_array($d['TrangThai'],['Chờ thanh toán','Đã hủy'],true);
$specialDelete=empty($d['MaKho'])||$d['TrangThai']==='Đã hủy';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $token=$_POST['csrf']??null;
    if(!is_string($token)||!hash_equals($_SESSION['csrf_quanlydonban'],$token)){http_response_code(403);$error='Phiên gửi biểu mẫu không hợp lệ.';}
    elseif(!(($mode==='edit'&&$canChange)||($mode==='cancel'&&$canChange)||($mode==='delete'&&$canDelete))){$error='Không được sửa, hủy hoặc xóa đơn này.';}
    else{$res=$controller->change($_POST,$code,$mode);if($res['ok']){setFlash('success',$res['message']);header('Location: index.php?page=donban#danhsachdon',true,303);exit;}$error=$res['message'];}
}
$edit=$mode==='edit'&&$canChange;$cancel=$mode==='cancel'&&$canChange;$delete=$mode==='delete'&&$canDelete;$destructive=$cancel||$delete;
$version=clsMQuanLyDonBan::version($d,$d['rows']);
// Khi lỗi, giữ phiên bản cũ để tránh ghi đè thay đổi của phiên khác.
if($_SERVER['REQUEST_METHOD']==='POST'&&is_string($_POST['version']??null))$version=$_POST['version'];
$action='index.php?page=chitietdonban&id='.rawurlencode($code).'&mode='.$mode;
$products=$edit&&!$legacy?(new clsCDonBan())->layHangHoa():[];
$rows=array_map(fn($r)=>['MaHang'=>$r['MaHang'],'SoLuong'=>$r['SoLuong'],'DonGia'=>$r['DonGia'],'ChietKhau'=>$r['ChietKhauPhanTram'],'ThueSuat'=>$r['ThueSuat']],$d['rows']);
if($edit&&$_SERVER['REQUEST_METHOD']==='POST'&&is_array($_POST['MaHang']??null)){
    $rows=[];foreach(array_slice($_POST['MaHang'],0,200,true) as $i=>$v){$rows[]=['MaHang'=>clsCQuanLyDonBan::str($_POST['MaHang'],$i),'SoLuong'=>clsCQuanLyDonBan::str(is_array($_POST['SoLuong']??null)?$_POST['SoLuong']:[],$i),'DonGia'=>clsCQuanLyDonBan::str(is_array($_POST['DonGia']??null)?$_POST['DonGia']:[],$i),'ChietKhau'=>clsCQuanLyDonBan::str(is_array($_POST['ChietKhau']??null)?$_POST['ChietKhau']:[],$i)];}
}
$due=$edit&&$_SERVER['REQUEST_METHOD']==='POST'?clsCQuanLyDonBan::str($_POST,'NgayQuaHan'):$d['NgayQuaHan'];
?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<div class="card">
 <div class="section-head"><div><h2><?=e($edit?'Sửa đơn bán hàng':($cancel?'Xác nhận hủy đơn':($delete?'Xác nhận xóa đơn':'Chi tiết đơn bán hàng')))?> - <?=e($code)?></h2><p>Kiểm tra thông tin đơn trước khi thực hiện thao tác.</p></div><a class="btn btn-light" href="index.php?page=donban#danhsachdon">← Quay lại</a></div>
 <?php if(!$canChange&&!$destructive):?><div class="hint">Đơn không ở trạng thái Chờ thanh toán; không được sửa.</div><?php endif;?>
 <form method="post" action="<?=e($action)?>" id="frmEditOrder">
 <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_quanlydonban'])?>"><input type="hidden" name="version" value="<?=e($version)?>">
 <div class="form-grid">
 <?php foreach(['Số đơn hàng'=>$code,'Ngày lập'=>$d['NgayLap'],'Khách hàng'=>$d['MaKH'].' - '.$d['TenKH'],'Nhân viên lập'=>$d['NhanVien'],'Kho xuất'=>$d['MaKho']?($d['MaKho'].' - '.$d['TenKho']):'Chưa xác định','Trạng thái'=>$d['TrangThai']] as $label=>$val):?><div class="field"><label><?=e($label)?></label><input value="<?=e($val)?>" readonly></div><?php endforeach;?>
 <div class="field"><label for="editDue">Ngày quá hạn</label><input id="editDue" type="date" name="NgayQuaHan" value="<?=e($due)?>" min="<?=e($d['NgayLap'])?>" <?=$edit?'required':'readonly'?>></div>
 </div>
 <?php if($edit&&$legacy):?>
 <div class="section-head" style="margin-top:22px"><h2>Chi tiết đơn hàng</h2></div>
 <div class="hint" style="margin-bottom:12px">Có thể sửa ngày quá hạn, đơn giá và chiết khấu. Mặt hàng và số lượng được giữ nguyên do chưa xác định kho xuất. Khi thay đổi giá hoặc chiết khấu, hệ thống tính lại tiền theo công thức hiện tại và điều chỉnh nợ trong hạn. Không thay đổi tồn kho.</div>
 <div class="table-wrap"><table><thead><tr><th>Hàng hóa</th><th>Số lượng</th><th>Đơn giá</th><th>Chiết khấu %</th><th>Thuế %</th><th>Tiền thuế</th><th>Thành tiền</th></tr></thead><tbody id="legacyRows">
 <?php foreach($d['rows'] as $r):$submitted=null;foreach($rows as $candidate){if($candidate['MaHang']===$r['MaHang']){$submitted=$candidate;break;}}?>
 <tr data-old-price="<?=e($r['DonGia'])?>" data-old-discount="<?=e($r['ChietKhauPhanTram'])?>" data-rate="<?=e($r['ThueSuat'])?>" data-old-tax="<?=e($r['TienThue'])?>" data-old-line="<?=e($r['ThanhTien'])?>">
 <td><?=e($r['MaHang'].' - '.$r['TenHang'])?><input type="hidden" name="MaHang[]" value="<?=e($r['MaHang'])?>"></td>
 <td><input class="table-input" name="SoLuong[]" type="number" value="<?=e($r['SoLuong'])?>" readonly></td>
 <td><input class="table-input" name="DonGia[]" type="number" min="0.01" max="999999999999.99" step="0.01" required value="<?=e($submitted['DonGia']??$r['DonGia'])?>"></td>
 <td><input class="table-input" name="ChietKhau[]" type="number" min="0" max="100" step="0.01" required value="<?=e($submitted['ChietKhau']??$r['ChietKhauPhanTram'])?>"></td>
 <td><?=e($r['ThueSuat'])?></td><td class="legacy-tax"><?=money($r['TienThue'])?></td><td class="legacy-line"><?=money($r['ThanhTien'])?></td>
 </tr><?php endforeach;?>
 </tbody></table></div><div class="finance-total"><span>TỔNG TIỀN</span><span id="legacyTotal"><?=money($d['TongTien'])?></span></div>
 <?php elseif($edit):?>
 <div class="section-head" style="margin-top:22px"><h2>Chi tiết đơn hàng</h2><button type="button" class="btn btn-primary" id="editAdd">+ Thêm mặt hàng</button></div>
 <div class="table-wrap"><table><thead><tr><th>Hàng hóa</th><th>Số lượng</th><th>Đơn giá</th><th>Chiết khấu %</th><th>Thuế %</th><th>Tiền thuế</th><th>Thành tiền</th><th></th></tr></thead><tbody id="editRows"></tbody></table></div>
 <div class="finance-total"><span>TỔNG TIỀN</span><span id="editTotal">0 ₫</span></div>
 <p style="margin:12px 0;color:#64748b">Khi lưu, hệ thống hoàn lại phân bổ FIFO cũ, xuất lại theo thứ tự FIFO và điều chỉnh công nợ trong cùng giao dịch. Thuế suất của mặt hàng cũ được giữ nguyên.</p>
 <?php else:?>
 <div class="table-wrap" style="margin-top:20px"><table><thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Số lượng</th><th>Đơn giá</th><th>Chiết khấu %</th><th>Tiền thuế</th><th>Thành tiền</th></tr></thead><tbody>
 <?php foreach($d['rows'] as $r):?><tr><td><?=e($r['MaHang'])?></td><td><?=e($r['TenHang'])?></td><td><?=e($r['SoLuong'])?></td><td><?=money($r['DonGia'])?></td><td><?=e($r['ChietKhauPhanTram'])?></td><td><?=money($r['TienThue'])?></td><td><?=money($r['ThanhTien'])?></td></tr><?php endforeach;?>
 </tbody></table></div><div class="finance-total"><span>TỔNG TIỀN</span><span><?=money($d['TongTien'])?></span></div>
 <?php endif;?>
 <?php if($destructive):?>
 <div class="hint" style="margin-top:15px">
 <?php if($cancel):?><b>Hủy đơn hàng?</b> Đơn sẽ chuyển thành Đã hủy, giữ nguyên chi tiết và lịch sử xuất lô.
 <?php else:?><b>Xóa vĩnh viễn đơn hàng?</b> Đơn, chi tiết và lịch sử xuất lô sẽ bị xóa khỏi database. Không thể khôi phục bằng giao diện.<?php endif;?>
 <?php if($d['TrangThai']==='Đã hủy'):?>
 <p>Không hoàn kho hoặc giảm nợ lần nữa. Chỉ tiếp tục nếu đơn đã được hủy thành công và đã đảo tồn kho/công nợ.</p>
 <label style="display:flex;gap:8px;align-items:center;margin-top:10px"><input style="width:auto" type="checkbox" name="confirm_special" value="1" required> Tôi xác nhận tồn kho và công nợ đã được xử lý khi hủy.</label>
 <?php elseif(empty($d['MaKho'])):?>
 <p>Đơn cũ không có kho xuất. Hệ thống chỉ giảm nợ trong hạn, không hoàn tồn. Chỉ sử dụng cho dữ liệu test đã đối soát: hàng không cần hoàn và toàn bộ giá trị đơn đang nằm trong nợ trong hạn.</p>
 <label style="display:flex;gap:8px;align-items:center;margin-top:10px"><input style="width:auto" type="checkbox" name="confirm_special" value="1" required> Tôi xác nhận đã đối soát cả tồn kho và công nợ theo điều kiện trên.</label>
 <?php else:?>
 <p>Hệ thống hoàn tồn FIFO và giảm nợ trong hạn trước khi <?=$cancel?'hủy':'xóa'?>. Chỉ xác nhận nếu hàng chưa giao hoặc đã được trả lại, và toàn bộ giá trị đơn chưa thanh toán đang nằm trong nợ trong hạn.</p>
 <?php endif;?>
 </div><?php endif;?>
 <div class="actions"><a class="btn btn-light" href="index.php?page=donban#danhsachdon"><?=$edit||$destructive?'Hủy bỏ':'Quay lại'?></a><?php if($edit):?><button class="btn btn-primary" type="submit">Lưu thay đổi</button><?php elseif($destructive):?><button class="btn btn-danger" type="submit"><?=$cancel?'Xác nhận hủy đơn':'Xác nhận xóa đơn'?></button><?php endif;?></div>
 </form>
</div>
<?php if($edit&&$legacy):?>
<script>
(()=>{
const body=document.getElementById('legacyRows');
const originalTotal=<?=json_encode((float)$d['TongTien'])?>;
const round2=x=>Math.round((x+Number.EPSILON)*100)/100;
function calc(){
 const rows=Array.from(body.rows);
 const changed=rows.some(tr=>Number(tr.querySelector('[name="DonGia[]"]').value)!==Number(tr.dataset.oldPrice)||Number(tr.querySelector('[name="ChietKhau[]"]').value)!==Number(tr.dataset.oldDiscount));
 let total=0;
 for(const tr of rows){
  const base=round2(Number(tr.querySelector('[name="SoLuong[]"]').value)*Number(tr.querySelector('[name="DonGia[]"]').value));
  const ck=round2(base*Number(tr.querySelector('[name="ChietKhau[]"]').value)/100);
  const tax=changed?round2((base-ck)*Number(tr.dataset.rate)/100):Number(tr.dataset.oldTax);
  const line=changed?round2(base-ck+tax):Number(tr.dataset.oldLine);
  tr.querySelector('.legacy-tax').textContent=formatMoney(tax);tr.querySelector('.legacy-line').textContent=formatMoney(line);total+=line;
 }
 document.getElementById('legacyTotal').textContent=formatMoney(changed?round2(total):originalTotal);
}
body.addEventListener('input',calc);calc();
})();
</script>
<?php elseif($edit):?>
<script>
(()=>{
const products=<?=json_encode($products,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const rows=<?=json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const oldTaxes=<?=json_encode(array_column($d['rows'],'ThueSuat','MaHang'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_FORCE_OBJECT)?>;
const body=document.getElementById('editRows');
const round2=x=>Math.round((x+Number.EPSILON)*100)/100;
function calc(){let total=0;for(const tr of body.rows){const p=products.find(x=>x.MaHang===tr.querySelector('select').value);const rate=Number(oldTaxes[tr.querySelector('select').value]??p?.ThueSuat??0);const base=round2(Number(tr.querySelector('[name="SoLuong[]"]').value)*Number(tr.querySelector('[name="DonGia[]"]').value));const ck=round2(base*Number(tr.querySelector('[name="ChietKhau[]"]').value)/100);const tax=round2((base-ck)*rate/100);const line=round2(base-ck+tax);tr.querySelector('.edit-rate').textContent=rate;tr.querySelector('.edit-tax').textContent=formatMoney(tax);tr.querySelector('.edit-line').textContent=formatMoney(line);total+=line;}document.getElementById('editTotal').textContent=formatMoney(round2(total));}
function add(r){const tr=document.createElement('tr');let opts='<option value="">-- Chọn hàng --</option>'+products.map(p=>`<option value="${escapeHtml(p.MaHang)}" ${p.MaHang===r.MaHang?'selected':''}>${escapeHtml(p.MaHang+' - '+p.TenHang)}</option>`).join('');if(r.MaHang&&!products.some(p=>p.MaHang===r.MaHang))opts+=`<option selected value="${escapeHtml(r.MaHang)}">${escapeHtml(r.MaHang)} (không hoạt động)</option>`;
tr.innerHTML=`<td><select required class="table-input select-wide" name="MaHang[]">${opts}</select></td><td><input required class="table-input" type="number" min="1" max="2147483647" step="1" name="SoLuong[]" value="${escapeHtml(r.SoLuong)}"></td><td><input required class="table-input" type="number" min="0.01" max="999999999999.99" step="0.01" name="DonGia[]" value="${escapeHtml(r.DonGia)}"></td><td><input required class="table-input" type="number" min="0" max="100" step="0.01" name="ChietKhau[]" value="${escapeHtml(r.ChietKhau)}"></td><td class="edit-rate"></td><td class="edit-tax"></td><td class="edit-line"></td><td><button type="button" class="btn btn-danger btn-sm">Xóa dòng</button></td>`;
tr.querySelector('select').addEventListener('change',()=>{const p=products.find(p=>p.MaHang===tr.querySelector('select').value);if(p)tr.querySelector('[name="DonGia[]"]').value=p.DonGiaBan;calc();});tr.addEventListener('input',calc);tr.querySelector('button').addEventListener('click',()=>{tr.remove();calc();});body.append(tr);calc();}
rows.forEach(add);document.getElementById('editAdd').addEventListener('click',()=>add({MaHang:'',SoLuong:1,DonGia:'',ChietKhau:0}));document.getElementById('frmEditOrder').addEventListener('submit',ev=>{if(!body.rows.length){ev.preventDefault();alert('Đơn hàng phải có ít nhất một mặt hàng.');}});calc();
})();
</script>
<?php endif;?>

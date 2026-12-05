import fs from 'node:fs/promises';
import { Workbook, SpreadsheetFile } from '@oai/artifact-tool';

const outDir = new URL('.', import.meta.url).pathname.replace(/^\//, '').replaceAll('/', '\\');
const cases = [
['PN-01','Lập phiếu nhập','Lập phiếu theo đơn đang chờ nhận','Có tài khoản Thủ kho; đơn DN000001 đang Chờ nhận hàng; H1 đặt 11; tồn kho ban đầu đã ghi nhận.','DN000001; H1: 5; giá nhập > 0; kho đúng kho dự kiến.','Mở Lập phiếu nhập; chọn đơn; nhập 5 cho H1; lưu phiếu.','Tạo phiếu trạng thái Đã duyệt; chi tiết H1 = 5; tồn kho và lô nhập tăng 5; đơn chuyển Đã nhận một phần.','Cao'],
['PN-02','Lập phiếu nhập','Nhận đủ phần còn lại sau lần nhập trước','PN-01 đã thành công; DN000001 còn H1 = 6.','DN000001; H1: 6; kho và giá hợp lệ.','Tạo phiếu mới từ DN000001; nhập H1 = 6; lưu.','Lưu thành công; tồn kho tăng 6; tổng đã nhập H1 = 11; đơn chuyển Đã nhận đủ và không còn trong danh sách đơn chờ nhận.','Cao'],
['PN-03','Lập phiếu nhập','Chặn số lượng vượt số lượng đặt','Có đơn còn nhận H1 = 11, chưa có phiếu nhập cho H1.','DN000001; H1: 12.','Nhập 12 cho H1 rồi lưu phiếu.','Hệ thống từ chối; không tạo phiếu, không tăng tồn kho và không đổi trạng thái đơn.','Cao'],
['PN-04','Lập phiếu nhập','Chặn nhập vượt phần còn lại sau lần nhận một phần','Đơn đặt H1 = 11; đã duyệt nhập H1 = 5.','Phiếu mới nhập H1: 7.','Chọn đơn; nhập 7; lưu.','Bị từ chối vì tổng nhập 12 vượt 11; dữ liệu tồn và phiếu không thay đổi.','Cao'],
['PN-05','Lập phiếu nhập','Chặn lưu khi chưa chọn đơn đặt nhập','Đang ở màn hình lập phiếu; chưa chọn đơn.','Đơn đặt nhập để trống.','Nhập thông tin dòng hàng nếu giao diện cho phép; bấm lưu.','Hiển thị yêu cầu chọn đơn; không tạo phiếu hoặc cập nhật tồn.','Cao'],
['PN-06','Lập phiếu nhập','Chặn phiếu không có mặt hàng','Chọn đơn đang chờ nhận hợp lệ.','Không có dòng hàng.','Bấm lưu phiếu khi chưa thêm mặt hàng.','Hiển thị lỗi phiếu phải có ít nhất một mặt hàng; không phát sinh phiếu và tồn kho giữ nguyên.','Cao'],
['PN-07','Lập phiếu nhập','Chặn số lượng bằng 0 hoặc âm','Chọn đơn hợp lệ và sản phẩm thuộc đơn.','H1: 0; lặp lại với H1: -1.','Nhập từng giá trị và lưu phiếu.','Cả hai lần bị từ chối; không ghi phiếu/chi tiết và không tăng tồn.','Cao'],
['PN-08','Lập phiếu nhập','Chặn số lượng lẻ','Chọn đơn hợp lệ; hàng được quản lý theo số nguyên.','H1: 1,5.','Nhập số lượng lẻ rồi lưu.','Bị từ chối vì số lượng phải là số nguyên dương; dữ liệu không đổi.','Cao'],
['PN-09','Lập phiếu nhập','Chặn giá nhập bằng 0 hoặc âm','Chọn đơn hợp lệ; số lượng nhập là số nguyên dương.','Giá nhập = 0; lặp lại với -100.','Lưu lần lượt với từng giá trị giá nhập.','Bị từ chối; không tạo phiếu hoặc cập nhật tồn.','Cao'],
['PN-10','Lập phiếu nhập','Chặn trùng mã hàng trong các dòng phiếu','Chọn đơn có H1.','Hai dòng cùng mã H1, mỗi dòng số lượng dương.','Thêm hai dòng H1 rồi lưu.','Bị từ chối do mã hàng trùng; không tạo phiếu hoặc cập nhật tồn.','Cao'],
['PN-11','Lập phiếu nhập','Chặn kho nhận khác kho dự kiến','Chọn đơn có kho dự kiến K3; có thể chọn một kho khác.','H1 nhập vào kho khác K3.','Chọn kho khác trên dòng hàng; lưu.','Bị từ chối vì kho nhập không đúng kho dự kiến; tồn các kho không đổi.','Cao'],
['PN-12','Lập phiếu nhập','Chặn mặt hàng không thuộc đơn đặt nhập','Chọn đơn chỉ có H1; chọn thêm mã hàng hợp lệ trong danh mục nhưng không có trong đơn.','Một dòng có mã hàng ngoài đơn.','Thêm mặt hàng ngoài đơn vào phiếu rồi lưu.','Bị từ chối; không tạo phiếu hoặc cập nhật tồn.','Cao'],
['PN-13','Lập phiếu nhập','Chặn giá trị khuyến mãi/thuế dòng âm','Chọn đơn và hàng hợp lệ.','SlProm, AmtProm hoặc TaxAmtDong lần lượt = -1.','Thử lưu với từng trường âm.','Mỗi trường hợp bị từ chối; không ghi phiếu.','Trung bình'],
['PN-14','Lập phiếu nhập','Kiểm tra biên tỷ lệ chiết khấu, khuyến mãi, hoa hồng và thuế','Chọn đơn có dòng hàng hợp lệ.','Từng tỷ lệ ở 0% và 100%; sau đó thử -0,01% và 100,01%.','Lưu các trường hợp biên hợp lệ rồi thử từng trường hợp ngoài biên.','0% và 100% được chấp nhận; tỷ lệ âm hoặc trên 100% bị từ chối. Tổng tiền tính theo tiền hàng trừ các khoản giảm/hoa hồng cộng thuế.','Cao'],
['PN-15','Lập phiếu nhập','Tự sinh mã phiếu và tính tổng tiền','Chọn đơn hợp lệ; phiếu chưa có mã.','Một mặt hàng; SL 2; giá 100.000; tỷ lệ giảm/thuế 0%.','Tạo và lưu phiếu; mở danh sách phiếu.','Mã phiếu được sinh theo mẫu PN-ngày-số thứ tự; tổng tiền = 200.000; phiếu hiển thị Đã duyệt.','Trung bình'],
['HUY-01','Hủy phiếu','Hủy phiếu hợp lệ chưa xuất bán','Phiếu đã duyệt; lô của phiếu chưa được xuất bán; tồn kho đủ.','Phiếu có H1 số lượng 5 tại K3.','Bấm Hủy; xác nhận hộp thoại; kiểm tra trạng thái, tồn kho, lô và đơn đặt.','Trạng thái thành Đã hủy; tồn K3 giảm 5; lượng còn của lô giảm 5; trạng thái đơn được tính lại.','Cao'],
['HUY-02','Hủy phiếu','Chặn hủy phiếu đã bị hủy','Có phiếu ở trạng thái Đã hủy.','Mã phiếu đã hủy.','Gửi lại thao tác hủy cùng mã phiếu.','Hệ thống báo phiếu đã hủy; không trừ tồn lần thứ hai.','Cao'],
['HUY-03','Hủy phiếu','Chặn hủy khi hàng của phiếu đã xuất bán','Có phiếu đã duyệt và ít nhất một lô hàng đã được xuất bán.','Mã phiếu có bản ghi xuất kho từ lô của phiếu.','Thực hiện hủy phiếu.','Hệ thống từ chối; trạng thái phiếu và tồn kho giữ nguyên.','Cao'],
['HUY-04','Hủy phiếu','Chặn hủy mã phiếu không tồn tại','Không có phiếu với mã thử nghiệm.','Mã PN-KHONGTONTAI.','Gửi thao tác hủy mã này.','Thông báo không tìm thấy phiếu; dữ liệu kho không đổi.','Trung bình'],
['HUY-05','Hủy phiếu','Rollback nếu tồn hiện tại không đủ để đảo phiếu','Có phiếu duyệt chưa xuất bán nhưng tồn hiện tại thấp hơn số lượng cần trừ (chuẩn bị dữ liệu có kiểm soát).','Phiếu H1 nhập 5; tồn hiện tại H1 tại kho nhận < 5.','Thực hiện hủy phiếu.','Thao tác thất bại nguyên tử; trạng thái phiếu không thành Đã hủy và các dòng tồn/lô không bị cập nhật dở dang.','Cao'],
['SUA-01','Sửa phiếu','Tăng số lượng phiếu trong phần đặt còn lại','Phiếu đã duyệt, chưa xuất bán; đơn còn đủ số lượng cho phép tăng.','H1 tăng từ 5 lên 6; giá và kho hợp lệ.','Mở Sửa; đổi SL thành 6; lưu; kiểm tra chi tiết, tổng tiền, tồn và lô.','Lưu thành công; chi tiết cập nhật; tồn và lô tăng thêm 1; tổng tiền và trạng thái đơn được tính lại.','Cao'],
['SUA-02','Sửa phiếu','Giảm số lượng phiếu','Phiếu đã duyệt, hàng chưa xuất bán; tồn/lô đủ để giảm.','H1 giảm từ 5 xuống 3.','Sửa số lượng thành 3 rồi lưu.','Lưu thành công; tồn và lượng lô còn giảm 2; chi tiết và tổng tiền cập nhật.','Cao'],
['SUA-03','Sửa phiếu','Chặn sửa phiếu đã xuất bán','Có phiếu đã duyệt với lô đã được xuất bán.','Mã phiếu có xuất kho theo lô.','Mở sửa và thử đổi số lượng/giá; lưu.','Hệ thống từ chối sửa; dữ liệu phiếu và tồn giữ nguyên.','Cao'],
['SUA-04','Sửa phiếu','Chặn sửa phiếu đã hủy','Có phiếu ở trạng thái Đã hủy.','Mã phiếu đã hủy.','Gửi thao tác sửa phiếu đã hủy.','Hệ thống chỉ cho sửa phiếu Đã duyệt; không đổi chi tiết hoặc tồn.','Cao'],
['SUA-05','Sửa phiếu','Chặn sửa phiếu không tồn tại','Không có phiếu với mã thử nghiệm.','Mã PN-KHONGTONTAI.','Gửi thao tác sửa.','Thông báo không tìm thấy phiếu; dữ liệu kho không đổi.','Trung bình'],
['SUA-06','Sửa phiếu','Bắt buộc giữ ít nhất một dòng hàng','Phiếu đã duyệt chưa xuất bán.','Danh sách chi tiết rỗng.','Xóa toàn bộ dòng hàng trong modal sửa rồi lưu.','Bị từ chối; dữ liệu gốc và tồn kho được giữ nguyên.','Cao'],
['SUA-07','Sửa phiếu','Chặn dòng hàng trùng hoặc thiếu mã hàng','Phiếu sửa được; chưa xuất bán.','Hai dòng trùng H1; thử lại với một dòng mã hàng để trống.','Lưu riêng từng bộ dữ liệu.','Mỗi trường hợp bị từ chối; không cập nhật chi tiết/tồn.','Cao'],
['SUA-08','Sửa phiếu','Chặn giá trị chi tiết không hợp lệ','Phiếu sửa được; chưa xuất bán.','SL = 0, SL lẻ, giá = 0/âm, SlProm/AmtProm/TaxAmt âm.','Lưu riêng từng trường hợp dữ liệu lỗi.','Tất cả trường hợp bị từ chối; dữ liệu cũ và tồn kho giữ nguyên.','Cao'],
['SUA-09','Sửa phiếu','Chặn thay kho khác kho dự kiến','Phiếu thuộc đơn có kho dự kiến K3; chưa xuất bán.','Đổi MaKho của dòng sang kho khác K3.','Lưu thay đổi kho nhận.','Bị từ chối vì kho dòng phải trùng kho dự kiến; tồn không đổi.','Cao'],
['SUA-10','Sửa phiếu','Chặn tăng vượt số lượng đặt sau khi tính các phiếu khác','Đơn đặt H1 = 11; phiếu đang sửa có 5; các phiếu khác đã duyệt nhận thêm 5.','Sửa phiếu hiện tại lên 7, tổng sẽ là 12.','Mở sửa và lưu số lượng 7.','Bị từ chối do vượt số lượng đặt còn lại; phiếu, tồn và lô không đổi.','Cao'],
['SUA-11','Sửa phiếu','Chặn các khoản giảm/thuế header âm','Phiếu đã duyệt chưa xuất bán.','DiscAmt, PromAmt, ComAmt hoặc TaxAmt = -1.','Thử lưu riêng từng khoản âm.','Bị từ chối; không cập nhật header, chi tiết hoặc tồn.','Trung bình'],
['SUA-12','Sửa phiếu','Chặn giảm số lượng nếu tồn/lô không đủ','Phiếu đã duyệt; số lượng đã được tiêu thụ ở nghiệp vụ khác làm tồn hoặc lô còn ít hơn lượng cần giảm.','Giảm SL từ 5 xuống 2 nhưng lượng tồn/lô khả dụng < 3.','Thực hiện lưu sửa.','Giao dịch bị rollback; phiếu và các bảng tồn/lô không bị cập nhật một phần.','Cao'],
['BC-01','Báo cáo','Mở báo cáo chưa chọn bộ lọc','Có thể có dữ liệu phiếu nhập trong hệ thống.','Mở trang Báo cáo danh sách nhập kho không truyền bộ lọc.','Truy cập trang báo cáo.','Hiện hướng dẫn chọn bộ lọc; chưa hiện bảng kết quả hoặc tổng hợp trước khi bấm Xem báo cáo.','Thấp'],
['BC-02','Báo cáo','Lọc báo cáo theo tháng','Có phiếu ở ít nhất hai tháng khác nhau.','Chọn tháng YYYY-MM có dữ liệu.','Chọn tháng; bấm Xem báo cáo.','Chỉ hiện phiếu trong tháng chọn; số lượng phiếu và tổng giá trị khớp các dòng hợp lệ.','Cao'],
['BC-03','Báo cáo','Lọc báo cáo theo nhà cung cấp','Có phiếu từ ít nhất hai nhà cung cấp.','Chọn một mã nhà cung cấp.','Chọn nhà cung cấp; bấm Xem báo cáo.','Chỉ hiện phiếu thuộc nhà cung cấp đã chọn.','Cao'],
['BC-04','Báo cáo','Kết hợp lọc tháng và nhà cung cấp','Có phiếu phù hợp và không phù hợp với cả hai điều kiện.','Một tháng cụ thể và một nhà cung cấp.','Chọn cả hai bộ lọc; xem báo cáo.','Kết quả chỉ chứa phiếu đồng thời thỏa tháng và nhà cung cấp.','Cao'],
['BC-05','Báo cáo','Xóa bộ lọc báo cáo','Đang xem kết quả với bộ lọc tháng/nhà cung cấp.','Đang có ít nhất một bộ lọc được chọn.','Bấm Xóa lọc.','Quay về trang báo cáo ban đầu; các bộ lọc được xóa.','Thấp'],
['BC-06','Báo cáo','Hiển thị đúng trạng thái khi không có kết quả','Chọn tháng/nhà cung cấp không có phiếu tương ứng.','Bộ lọc trả về 0 phiếu.','Bấm Xem báo cáo.','Hiển thị thông báo không có phiếu phù hợp; số phiếu và giá trị là 0; không báo lỗi.','Trung bình'],
['BC-07','Báo cáo','Đối chiếu tổng số phiếu và tổng giá trị','Có cả phiếu Đã duyệt và Đã hủy trong bộ lọc.','Dữ liệu gồm 2 phiếu duyệt có tổng 100.000 và 1 phiếu hủy 50.000.','Xem báo cáo và đối chiếu các dòng với thẻ thống kê.','Tổng số phiếu = 3; số bị hủy = 1; tổng giá trị nhập kho loại trừ phiếu hủy = 100.000.','Cao'],
['BC-08','Báo cáo','Xuất Excel theo đúng bộ lọc đang chọn','Đã xem báo cáo có kết quả; có quyền truy cập báo cáo.','Bộ lọc tháng và/hoặc nhà cung cấp đang áp dụng.','Bấm Xuất file báo cáo Excel (.xlsx); mở file tải về.','Tải được tệp .xlsx mở được; nội dung, số dòng và số liệu thống kê khớp kết quả đã lọc trên trang.','Cao'],
['BC-09','Danh sách phiếu','Lọc danh sách phiếu theo mã phiếu/đơn/NCC/ngày/trạng thái','Có phiếu nhập để tìm kiếm, gồm nhiều giá trị khác nhau.','Lần lượt dùng MaPhieuNhap, SoDonNhap, TenNCC, MaNCC, Ngay, Thang, Nam, TuNgay/DenNgay và TrangThai.','Nhập từng bộ lọc trên danh sách phiếu; bấm tìm kiếm; kiểm tra dòng trả về.','Mỗi kết quả chỉ gồm phiếu thỏa bộ lọc; không có kết quả khi khoảng ngày từ lớn hơn đến.','Trung bình'],
['BC-10','Danh sách phiếu','Xuất CSV chi tiết danh sách phiếu nhập','Có kết quả danh sách phiếu gồm ít nhất một phiếu nhiều dòng hàng.','Một bộ lọc hợp lệ; có phiếu có chi tiết hàng.','Bấm Xuất báo cáo CSV; mở bằng Excel.','Tệp CSV có UTF-8 BOM và các cột mã phiếu/đơn/ngày/NCC/kho/trạng thái/mã hàng/tên hàng/số lượng/giá/thành tiền; mỗi dòng hàng khớp chi tiết.','Trung bình'],
['PQ-01','Phân quyền','Chỉ vai trò được phép truy cập thao tác lập/sửa/hủy','Có tài khoản Thủ kho và tài khoản vai trò không được cấp quyền phiếu nhập.','Thử truy cập trực tiếp page=phieunhap và gửi action sửa/hủy bằng tài khoản không quyền.','Đăng nhập lần lượt bằng hai vai trò; truy cập URL trực tiếp.','Thủ kho truy cập được; vai trò không được phép bị chặn bởi kiểm tra quyền, không thay đổi dữ liệu phiếu/tồn.','Cao'],
['PQ-02','Phân quyền','Xác nhận phạm vi xem báo cáo của Thủ kho','Có tài khoản Thủ kho.','Vai trò THUKHO.','Đăng nhập và mở Báo cáo danh sách nhập kho.','Thủ kho truy cập báo cáo được; bộ lọc và xuất Excel dùng được.','Trung bình'],
];

const wb = Workbook.create();
const ws = wb.worksheets.add('Test Cases');
const title = 'TEST CASE THỦ KHO: PHIẾU NHẬP VÀ BÁO CÁO';
ws.getRange('B2:J2').merge();
ws.getRange('B2').values = [[title]];
ws.getRange('B3').values = [['Test Cases']];
ws.getRange('B5:J5').merge();
ws.getRange('B5').values = [['Phạm vi: lập, sửa, hủy phiếu nhập; danh sách và báo cáo nhập kho; phân quyền. Trạng thái ban đầu là Chưa chạy. Các ca thay đổi tồn kho cần bộ dữ liệu kiểm thử riêng và đối chiếu tồn/lô trước, sau khi chạy.']];
const headers = ['ID','Nhóm chức năng','Mục tiêu kiểm thử','Điều kiện tiên quyết','Dữ liệu kiểm thử','Các bước thực hiện','Kết quả mong đợi','Ưu tiên','Trạng thái'];
ws.getRange('B6:J6').values = [headers];
ws.getRange(`B7:J${6+cases.length}`).values = cases.map(r => [...r, 'Chưa chạy']);
ws.getRange(`B6:J${6+cases.length}`).format.font = { name: 'Helvetica Neue', size: 10, color: '#172B4D' };
ws.getRange('B2:J2').format = { fill: '#233B50', font: { name: 'Helvetica Neue', size: 16, bold: true, color: '#FFFFFF' }, horizontalAlignment: 'left', verticalAlignment: 'center', borders: { bottom: { style: 'thin', color: '#336B87' } } };
ws.getRange('B2:J2').format.rowHeight = 30;
ws.getRange('B3:J3').format = { font: { name: 'Helvetica Neue', size: 10, italic: true, color: '#64748B' }, horizontalAlignment: 'left' };
ws.getRange('B5:J5').format = { fill: '#EAF0F4', font: { name: 'Helvetica Neue', size: 10, italic: true, color: '#334155' }, wrapText: true, verticalAlignment: 'center' };
ws.getRange('B5:J5').format.rowHeight = 32;
ws.getRange('B6:J6').format = { fill: '#336B87', font: { name: 'Helvetica Neue', size: 10, bold: true, color: '#FFFFFF' }, horizontalAlignment: 'center', verticalAlignment: 'center', wrapText: true };
ws.getRange('B6:J6').format.rowHeight = 30;
ws.getRange(`B7:J${6+cases.length}`).format.wrapText = true;
ws.getRange(`B7:J${6+cases.length}`).format.verticalAlignment = 'top';
ws.getRange(`B7:B${6+cases.length}`).format.font = { name: 'Helvetica Neue', size: 10, bold: true, color: '#233B50' };
ws.getRange(`I7:J${6+cases.length}`).format.horizontalAlignment = 'center';
ws.getRange(`J7:J${6+cases.length}`).format.fill = '#FFF2CC';
ws.getRange('A:A').format.columnWidth = 2.83;
ws.getRange('B:B').format.columnWidth = 11;
ws.getRange('C:C').format.columnWidth = 20;
ws.getRange('D:D').format.columnWidth = 26;
ws.getRange('E:F').format.columnWidth = 36;
ws.getRange('G:H').format.columnWidth = 48;
ws.getRange('I:I').format.columnWidth = 12;
ws.getRange('J:J').format.columnWidth = 15;
ws.getRange(`B7:J${6+cases.length}`).format.rowHeight = 68;
ws.showGridLines = false;
ws.freezePanes.freezeRows(6);
ws.tables.add(`B6:J${6+cases.length}`, true, 'TestCaseTable');

wb.recalculate();
const inspect = await wb.inspect({ kind: 'sheet,table', maxChars: 1500, tableMaxRows: 4, tableMaxCols: 9 });
console.log(inspect.ndjson);
const png = await wb.render({ sheetName: 'Test Cases', range: 'A1:J12', scale: 1, format: 'png' });
await fs.writeFile(`${outDir}preview.png`, new Uint8Array(await png.arrayBuffer()));
const xlsx = await SpreadsheetFile.exportXlsx(wb);
await xlsx.save(`${outDir}TestCase_ThuKho_PhieuNhap_BaoCao.xlsx`);
console.log(`Created ${cases.length} test cases`);

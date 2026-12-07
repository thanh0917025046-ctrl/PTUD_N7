<?php
include_once __DIR__ . '/../Model/mPhanQuyen.php';

class clsCPhanQuyen {
    function layTaiKhoan() { return (new clsMPhanQuyen())->getTaiKhoan(); }
    function layNhomQuyen() { return (new clsMPhanQuyen())->getNhomQuyen(); }
    function layQuyenThaoTac($accountId) { return (new clsMPhanQuyen())->getCrudPermissions((int)$accountId); }
    function capNhatQuyenThaoTac($data) {
        $id=(int)($data['MaTaiKhoan']??0);$permissions=$data['QuyenThaoTac']??[];
        if(!is_array($permissions))$permissions=[];
        return (new clsMPhanQuyen())->saveCrudPermissions($id,$permissions);
    }
    function capNhatQuyen($data) {
        $maTK = (int)($data['MaTaiKhoan'] ?? 0);
        $maNQ = (int)($data['MaNhomQuyen'] ?? 0);
        if ($maTK <= 0 || $maNQ <= 0) return ['ok' => false, 'message' => 'Vui lòng chọn tài khoản và nhóm quyền.'];
        return (new clsMPhanQuyen())->updateRole($maTK, $maNQ);
    }
    function danhSachTaiKhoan($filters = []) { return (new clsMPhanQuyen())->searchAccounts($filters); }
    function luuTaiKhoan($data, $action) { return (new clsMPhanQuyen())->saveAccount($data, $action); }
    function doiTrangThai($data, $actorId) { return (new clsMPhanQuyen())->toggleAccount((int)($data['MaTaiKhoan'] ?? 0), $actorId); }
    function xoaTaiKhoan($data, $actorId) { return (new clsMPhanQuyen())->deleteAccount((int)($data['MaTaiKhoan'] ?? 0), $actorId); }
}

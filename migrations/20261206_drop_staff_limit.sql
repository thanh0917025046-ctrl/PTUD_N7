-- Run after 20261206_staff_salary.sql. Existing base salaries are preserved.
ALTER TABLE NhanVien
    DROP COLUMN IF EXISTS HanMuc;

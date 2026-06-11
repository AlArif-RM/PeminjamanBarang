# Update Database: Stored Procedure & Function

Project ini sudah diupdate agar beberapa proses transaksi memakai **stored procedure** & **stored function** MySQL.

## Cara pakai (MySQL 8.x)

1) Import database seperti biasa:
- `desa_pinjam_barang(4).sql` **atau** `desa_pinjam_barang_with_sp.sql`

2) Jika kamu import yang **tanpa** SP, jalankan file ini setelahnya:
- `db_sp_functions.sql`

> File `desa_pinjam_barang_with_sp.sql` sudah berisi schema + data + SP/FUNCTION, sedangkan `db_sp_functions.sql` hanya SP/FUNCTION.

## Bagian kode yang sudah memakai SP/FUNCTION

- Petugas approve booking: `CALL sp_booking_setujui(...)`
- Petugas tolak booking: `CALL sp_booking_tolak(...)`
- Konversi booking -> peminjaman: `CALL sp_booking_convert_to_peminjaman(...)`
- Petugas setujui peminjaman: `CALL sp_peminjaman_setujui(...)`
- Petugas serah alat: `CALL sp_peminjaman_serah_alat(...)`
- Petugas konfirmasi pengembalian (per item + finalize):
  - `CALL sp_pengembalian_konfirmasi_detail(...)`
  - `CALL sp_pengembalian_finalize(...)`
- Pembayaran denda: `CALL sp_bayar_denda(...)`

- Cek akun aktif/blokir memakai stored function:
  - `fn_sisa_denda_user(id_user)`
  - `fn_is_user_aktif(id_user)`


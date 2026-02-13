# 📖 USER GUIDE - CASANDRA HRMS

Panduan lengkap penggunaan sistem HRMS Casandra untuk semua pengguna.

---

## 📱 Cara Mengakses Aplikasi

### Web Browser
Buka browser dan akses: `http://your-domain.com` atau `http://localhost:5173` (development)

### Progressive Web App (PWA)
1. Buka aplikasi di browser (Chrome/Safari)
2. Klik menu browser (⋮)
3. Pilih "Install App" atau "Add to Home Screen"
4. Aplikasi akan ter-install seperti aplikasi native

---

## 🔐 Login

1. Masukkan **Username** dan **Password**
2. (Opsional) Centang "Remember Me" untuk login otomatis
3. Klik tombol **Login**

**Lupa Password?**
Hubungi administrator untuk reset password.

---

## 🏠 Dashboard

Dashboard menampilkan informasi penting:

- **Statistik Hari Ini**: Total karyawan, hadir, terlambat, cuti
- **Grafik Kehadiran**: Visualisasi kehadiran bulanan
- **Quick Actions**: Akses cepat ke fitur utama
- **Recent Activities**: Aktivitas terkini

---

## ⏰ PRESENSI (ATTENDANCE)

### Melakukan Presensi Masuk

1. Klik menu **Presensi** atau tombol **Check In** di dashboard
2. **Izinkan akses lokasi** saat diminta browser
3. **Ambil foto selfie** menggunakan kamera
4. Sistem akan:
   - ✅ Verifikasi lokasi GPS (harus dalam radius kantor)
   - ✅ Verifikasi wajah dengan Face Recognition
   - ✅ Catat waktu presensi
5. Klik **Submit**

**Tips:**
- Pastikan GPS aktif dan akurat
- Foto dengan pencahayaan yang cukup
- Posisi wajah menghadap kamera

### Melakukan Presensi Keluar

1. Klik menu **Presensi**
2. Klik tombol **Check Out**
3. Ulangi proses seperti presensi masuk
4. Sistem akan menghitung total jam kerja

### Mode Offline

Jika tidak ada internet:
- Presensi tetap dapat dilakukan
- Data tersimpan lokal di device
- Akan otomatis tersinkron saat online

### Melihat Rekap Presensi

1. Menu **Presensi** > **Rekap Presensi**
2. Pilih **Tanggal Mulai** dan **Tanggal Akhir**
3. Klik **Filter**
4. Data presensi akan ditampilkan dalam tabel
5. Klik **Export Excel** untuk download data

**Informasi yang ditampilkan:**
- Tanggal
- Jam masuk & keluar
- Lokasi presensi
- Foto presensi
- Total jam kerja
- Status (Hadir/Terlambat/Tidak Hadir)

---

## 🌴 CUTI & IZIN (LEAVE MANAGEMENT)

### Mengajukan Cuti

1. Menu **Cuti & Izin** > **Pengajuan Cuti**
2. Klik **Tambah Cuti**
3. Isi form:
   - **Jenis Cuti**: Pilih jenis (tahunan, sakit, dll)
   - **Tanggal Mulai**: Kapan cuti dimulai
   - **Tanggal Selesai**: Kapan cuti berakhir
   - **Alasan**: Jelaskan alasan cuti
   - **Lampiran**: Upload dokumen jika diperlukan (misal: surat dokter)
4. Klik **Submit**
5. Tunggu persetujuan atasan/HRD

**Status Pengajuan:**
- 🟡 **Pending**: Menunggu persetujuan
- 🟢 **Approved**: Disetujui
- 🔴 **Rejected**: Ditolak
- ⚫ **Cancelled**: Dibatalkan

### Melihat Saldo Cuti

1. Menu **Cuti & Izin** > **Saldo Cuti**
2. Lihat informasi:
   - Kuota cuti tahunan
   - Cuti terpakai
   - Sisa cuti

### Membatalkan Cuti

1. Buka detail pengajuan cuti
2. Klik **Batalkan** (hanya untuk status Pending)

---

## 💰 SLIP GAJI (PAYSLIPS)

### Melihat Slip Gaji

1. Menu **Penggajian** > **Slip Gaji Saya**
2. Pilih **Periode** (bulan & tahun)
3. Klik pada slip gaji untuk melihat detail

**Informasi Slip Gaji:**
- Gaji pokok
- Tunjangan (transport, makan, jabatan, dll)
- Potongan (BPJS, pajak, dll)
- Gaji kotor (gross salary)
- Gaji bersih (net salary)
- Ringkasan kehadiran

### Download Slip Gaji

1. Buka detail slip gaji
2. Klik **Download PDF**
3. File PDF akan terdownload

---

## 👤 PROFIL SAYA

### Melihat & Edit Profil

1. Klik **avatar** di pojok kanan atas
2. Pilih **Profil Saya**
3. Lihat informasi pribadi:
   - Data diri
   - Kontak
   - Jabatan & departemen
   - Status kepegawaian

### Ganti Password

1. Menu **Profil** > **Keamanan**
2. Masukkan password lama
3. Masukkan password baru
4. Konfirmasi password baru
5. Klik **Simpan**

### Setup Face Recognition

1. Menu **Profil** > **Face Recognition**
2. Klik **Register Wajah**
3. Ikuti instruksi di layar
4. Ambil foto wajah dari berbagai sudut
5. Klik **Simpan**

**Tips untuk Face Recognition yang baik:**
- Pencahayaan cukup
- Wajah menghadap kamera
- Lepas kacamata/masker
- Daftar ulang jika ada perubahan penampilan signifikan

---

## ⚙️ PENGATURAN (Untuk Admin/HRD)

### Pengaturan Perusahaan

1. Menu **Pengaturan** > **Info Perusahaan**
2. Edit:
   - Nama perusahaan/aplikasi
   - Logo
   - Alamat & kontak
3. Klik **Simpan**

### Pengaturan Presensi

1. Menu **Pengaturan** > **Pengaturan Presensi**
2. Konfigurasi:
   - **Jam Kerja**: Jam masuk & pulang standar
   - **Toleransi Terlambat**: Berapa menit dianggap terlambat
   - **Wajib Face Recognition**: Aktifkan/nonaktifkan
   - **Radius Geofencing**: Jarak maksimal dari lokasi

### Kelola Lokasi Presensi

1. Menu **Presensi** > **Lokasi Presensi**
2. Klik **Tambah Lokasi**
3. Isi:
   - Nama lokasi
   - Alamat
   - Pilih titik di peta (GPS)
   - Radius (meter)
   - Jam kerja khusus (opsional)
4. Klik **Simpan**

### Kelola Karyawan

1. Menu **Karyawan** > **Data Karyawan**
2. Klik **Tambah Karyawan**
3. Isi data lengkap:
   - **Informasi Pribadi**: Nama, email, telepon, dll
   - **Kepegawaian**: NIP, departemen, jabatan, atasan
   - **Kontrak**: Jenis, tanggal mulai/akhir
   - **Gaji**: Gaji pokok & komponen
4. Klik **Simpan**

### Approval Cuti

1. Menu **Cuti & Izin** > **Persetujuan Cuti**
2. Lihat daftar pengajuan cuti pending
3. Klik **Detail** pada pengajuan
4. Review informasi cuti
5. Pilih:
   - **Setujui**: Jika cuti disetujui
   - **Tolak**: Jika cuti ditolak (beri alasan)

### Proses Penggajian

1. Menu **Penggajian** > **Proses Gaji**
2. Pilih **Periode** (bulan & tahun)
3. Klik **Generate Gaji**
4. Sistem akan:
   - Hitung kehadiran otomatis
   - Terapkan komponen gaji
   - Hitung pajak & BPJS
   - Generate slip gaji untuk semua karyawan
5. Review & **Approve**
6. Tandai sebagai **Paid** setelah transfer

---

## 📊 LAPORAN (REPORTS)

### Laporan Kehadiran

1. Menu **Laporan** > **Laporan Presensi**
2. Pilih filter:
   - Periode
   - Departemen
   - Karyawan
3. Klik **Generate**
4. Export ke **Excel** atau **PDF**

**Metrik yang ditampilkan:**
- Total hari kerja
- Hadir
- Terlambat
- Tidak hadir
- Tingkat kehadiran (%)

### Laporan Payroll

1. Menu **Laporan** > **Laporan Payroll**
2. Pilih periode
3. Lihat breakdown:
   - Total gaji per departemen
   - Komponen gaji
   - Pajak & BPJS
4. Export laporan

---

## 🔔 NOTIFIKASI

Aplikasi akan mengirim notifikasi untuk:

- ⏰ **Reminder Presensi**: 5 menit sebelum jam kerja
- ✅ **Cuti Disetujui/Ditolak**: Status pengajuan cuti
- 📄 **Kontrak Akan Habis**: 30 hari sebelum kontrak berakhir
- 💰 **Gaji Sudah Ditransfer**: Notifikasi payroll

**Mengaktifkan Notifikasi:**
1. Izinkan notifikasi saat diminta browser
2. Atau: Menu **Pengaturan** > **Notifikasi**

---

## 🌐 BAHASA (LANGUAGE)

Aplikasi mendukung 2 bahasa:
- 🇮🇩 **Bahasa Indonesia** (Default)
- 🇬🇧 **English**

**Mengganti Bahasa:**
1. Klik icon **🌐** di toolbar atas
2. Pilih bahasa yang diinginkan
3. Aplikasi akan otomatis ganti bahasa

---

## 🎨 TEMA (THEME)

Aplikasi mendukung Dark Mode:

**Mengganti Tema:**
1. Klik icon **☀️/🌙** di toolbar atas
2. Toggle antara Light & Dark mode

---

## ❓ FAQ (Frequently Asked Questions)

### Q: Presensi gagal, "di luar radius"?
**A:** Pastikan Anda berada dalam radius lokasi presensi. Hubungi admin jika lokasi GPS tidak akurat.

### Q: Face Recognition tidak berfungsi?
**A:** 
- Pastikan kamera diizinkan
- Pencahayaan cukup
- Daftar ulang wajah di Profil

### Q: Data tidak muncul?
**A:** 
- Refresh halaman (F5)
- Cek koneksi internet
- Logout & login kembali

### Q: Cuti ditolak?
**A:** Lihat catatan penolakan dari approver. Hubungi atasan/HRD untuk klarifikasi.

### Q: Slip gaji belum ada?
**A:** Slip gaji akan tersedia setelah HRD melakukan proses penggajian. Biasanya awal bulan.

---

## 📞 DUKUNGAN

Butuh bantuan? Hubungi:
- **HRD**: hrm@perusahaan.com
- **IT Support**: support@perusahaan.com
- **Telepon**: (021) 1234-5678

---

## 🔒 KEAMANAN & PRIVASI

- Semua data terenkripsi
- Password di-hash dengan algoritma aman
- Data wajah disimpan sebagai descriptor numerik (bukan foto)
- Akses dibatasi sesuai role pengguna
- Activity log dicatat untuk audit

**Tips Keamanan:**
- Gunakan password kuat (min 8 karakter, kombinasi)
- Jangan share akun dengan orang lain
- Logout setelah selesai menggunakan
- Laporkan aktivitas mencurigakan

---

**Terima kasih telah menggunakan Casandra HRMS! 🎉**

*Dokumen ini akan terus diperbarui seiring penambahan fitur baru.*

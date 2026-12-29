# Panduan Lengkap Alur & Penggunaan E-Meeting Enterprise Portal

Dokumen ini menjelaskan alur kerja (*end-to-end*), pembagian hak akses (RBAC), serta langkah penggunaan fitur untuk seluruh peran pengguna di **E-Meeting Enterprise Portal**.

---

## 1. Akun Demo & Pembagian Role

Berdasarkan data awal pada [02_seed_demo.sql](database/migrations_sqlserver/02_seed_demo.sql) dan akun demo pada [04_demo_users.sql](database/migrations_sqlserver/04_demo_users.sql) (jangan dijalankan di instalasi asli), sistem memiliki **3 role pengguna terautentikasi** serta **1 mode layar publik (Kiosk)**:

| Role ID | Kode Role | Nama Peran | Akun Demo (`username` / `email`) | Password Demo | Fokus Tanggung Jawab |
| :---: | :--- | :--- | :--- | :--- | :--- |
| `1` | `superadmin` | **Super Admin** | `admin` / `admin@demo.local` | `admin123` | Kontrol penuh seluruh sistem, struktur organisasi (Divisi, Jabatan, Akun User), Master Ruangan/Cabang, Pengaturan Sistem, dan seluruh rapat. |
| `3` | `admin_ga` | **Admin HR / HRGA** | `hrga` / `hrga@demo.local` | `demo123` | Pengelolaan operasional fasilitas (Master Cabang & Ruang Rapat), pemantauan **Semua Rapat**, cetak **Slip QR Pintu**, dan **Pengaturan Sistem**. |
| `2` | `employee` | **Employee (Karyawan)** | `employee` / `employee@demo.local` | `demo123` | Pemesanan ruang rapat, manajemen rapat sendiri (sebagai *Host* atau *Peserta*), penulisan notulensi, dan pengerjaan *Task / Action Items*. |
| — | *Tanpa Login* | **Kiosk Display TV/Tablet** | Akses URL `/display` | — | Layar informasi status ruangan *real-time* di depan pintu ruang rapat *(modul Enterprise)*. |

---

## 2. Matriks Hak Akses Menu per Role

| Modul / Menu | Route | Super Admin (`1`) | Admin HRGA (`3`) | Employee (`2`) |
| :--- | :--- | :---: | :---: | :---: |
| **Jadwal Ruangan (Dashboard)** | `/dashboard` | Penuh | Penuh | Lihat & Booking |
| **Rapat Saya** | `/my-bookings` | Penuh + Cetak Slip | Penuh + Cetak Slip | Penuh *(khusus rapatnya)* |
| **Semua Rapat** | `/all-meetings` | Penuh + Cetak Slip | Penuh + Cetak Slip | Tidak ada akses |
| **Task Saya** | `/tasks` | Penuh | Penuh | Penuh *(tugas miliknya)* |
| **Kotak Masuk (Inbox)** | `/inbox` | Penuh | Penuh | Penuh *(notifikasi miliknya)* |
| **Master Cabang** | `/master/branch` | Tambah, Ubah, Nonaktifkan | Tambah, Ubah, Nonaktifkan | Tidak ada akses |
| **Master Ruang Rapat** | `/master/room` | Tambah, Ubah, Nonaktifkan | Tambah, Ubah, Nonaktifkan | Tidak ada akses |
| **Master Divisi** | `/master/division` | Tambah, Ubah, Nonaktifkan | Tidak ada akses | Tidak ada akses |
| **Master Jabatan** | `/master/position` | Tambah, Ubah, Nonaktifkan | Tidak ada akses | Tidak ada akses |
| **Manajemen Pengguna** | `/master/user` | Tambah, Ubah, Reset PW, Nonaktifkan | Tidak ada akses | Tidak ada akses |
| **Hak Akses & Role** | `/master/access` | Penuh (CRUD Role & Matriks Checkbox) | Tidak ada akses | Tidak ada akses |
| **Pengaturan Sistem** | `/system-settings` | Lihat & Ubah | Lihat & Ubah | Tidak ada akses |
| **Profil Saya & Bahasa (ID/EN)** | `/profile` | Penuh (termasuk ubah nama) | Penuh | Ubah WA, Bio, Foto, Password |

---

## 3. Diagram Alur Siklus Rapat (*End-to-End Lifecycle*)

```mermaid
flowchart TD
    A["1. Setup Awal (Super Admin / Admin HRGA) - Cabang, Divisi, Jabatan, Ruangan & Akun"] --> B["2. Cek Slot & Booking Ruangan (Semua Role) - Pilih Ruangan, Jam, Peserta & Materi"]
    B --> C{"Validasi Kebijakan & Bentrok (sp_getapplock Mutex)"}
    C -- "Bentrok / Di Luar Batas Waktu" --> B
    C -- "Tersedia & Valid" --> D["3. Rapat Terkonfirmasi (Upcoming) - Notifikasi masuk ke Inbox seluruh Peserta"]
    D --> E{"Kondisi Sebelum / Saat Rapat"}
    E -- "Batal sebelum mulai" --> F["Host / Admin Membatalkan Rapat - Slot kembali kosong & Peserta ternotifikasi"]
    E -- "Jam rapat tiba" --> G["4. Rapat Berlangsung (Ongoing) - Status ruangan MERAH di Dashboard & Kiosk"]
    G -- "Selesai lebih cepat" --> H["Klik Selesai (Finish Early) - Ruangan langsung bebas dipakai tim lain"]
    G -- "Selesai sesuai jadwal" --> I["Status: Menunggu Notulensi (Pending Minutes)"]
    H --> I
    I --> J["5. Tindak Lanjut Pasca-Rapat (Host / Admin) - Isi Notulensi Resmi & Bagi Task ke PIC"]
    J --> K["6. Status Rapat: Selesai Resmi (Completed) - Notifikasi notulensi & tugas terkirim"]
    K --> L["7. Eksekusi Tugas oleh Peserta (/tasks atau /inbox) - Menunggu -> Dikerjakan -> Selesai"]
```

---

## 4. Cara Penggunaan Lengkap Berdasarkan Role

### A. Alur Kerja Super Admin (`Role 1`)
Super Admin menyiapkan fondasi organisasi sebelum sistem digunakan karyawan:

1. **Menyiapkan Struktur Organisasi:**
   - Buka **MasterData -> Master Cabang** (`/master/branch`): tambahkan cabang kantor (kode cabang unik, nama, kota, alamat).
   - Buka **MasterData -> Master Divisi** (`/master/division`): tambahkan departemen/divisi perusahaan.
   - Buka **MasterData -> Master Jabatan** (`/master/position`): tambahkan jabatan beserta *level* hierarki (`1–10`).
2. **Menyiapkan Ruang Rapat & Fasilitas:**
   - Buka **MasterData -> Master Ruang Rapat** (`/master/room`): klik **Tambah Ruangan Baru**, pilih cabang, isi kode, nama ruangan, lantai, kapasitas, warna kalender, serta daftar fasilitas (misal: *Proyektor (1)*, *Smart TV (1)*).
3. **Mengelola Akun Pengguna:**
   - Buka **MasterData -> Manajemen Pengguna** (`/master/user`):
     - Klik **Tambah Pengguna** untuk membuat akun karyawan/admin, pilih Divisi, Jabatan, Cabang, dan Role (`Super Admin`, `Admin HR`, atau `Employee`).
     - Gunakan tombol **Kunci (Reset Password)** bila ada karyawan lupa kata sandi.
     - Gunakan tombol **Toggle Aktif/Nonaktif** untuk mencabut akses karyawan yang sudah tidak aktif *(sistem otomatis menolak menonaktifkan atau menurunkan role akun Super Admin milik sendiri)*.
   > [!IMPORTANT]
   > Sistem menjaga integritas referensi aktif: Cabang tidak bisa dinonaktifkan selama masih memiliki ruangan aktif; Divisi dan Jabatan tidak bisa dinonaktifkan selama masih dipakai karyawan aktif; Ruangan tidak bisa dinonaktifkan selama masih memiliki jadwal rapat mendatang.
4. **Mengelola Role & Matriks Hak Akses (`/master/access`):**
   - Buka **MasterData -> Hak Akses & Role** (`/master/access`):
     - Klik **`+ Tambah Role Baru`** untuk menambah peran baru (misal *Manager*, *Resepsionis*, *Auditor*), mengubah nama role, atau menghapus role kustom yang tidak terpakai.
     - Pilih salah satu role di panel kiri, lalu centang/cabut matriks **`Read` | `Create` | `Update` | `Delete` | `Print`** per menu aplikasi dan klik **Simpan Perubahan**.
5. **Mengatur Branding & Kebijakan Sistem:**
   - Buka **Akun -> Pengaturan Sistem** (`/system-settings`):
     - Ubah **Nama Perusahaan**, unggah **Logo Perusahaan** (tampil di halaman login & loader), **Logo Aplikasi** (sidebar), dan **Icon / Favicon** (PNG/JPG/WEBP/ICO/SVG aman maks 2MB).
     - Atur **Batas Minimum Pemesanan Sebelum Rapat (Menit)** *(contoh: `15` menit sebelum jam mulai)* dan **Batas Maksimum Reservasi ke Depan (Hari)** *(contoh: maks `30` hari ke depan)*.

---

### B. Alur Kerja Admin HR / HRGA (`Role 3`)
Admin HRGA mengelola operasional harian ruang rapat dan fasilitas tanpa menyentuh data sensitif SDM/akun pengguna:

1. **Kelola Cabang & Ruangan (`/master/branch` & `/master/room`):**
   - Menambah ruangan baru, memperbarui fasilitas ruangan yang rusak/bertambah, atau menonaktifkan ruangan yang sedang direnovasi.
2. **Monitoring Seluruh Rapat Perusahaan (`/all-meetings`):**
   - Melihat daftar seluruh agenda rapat lintas divisi dan cabang dalam satu tabel terpusat (filter berdasarkan status: *Semua*, *Menunggu Notulensi*, *Mendatang*, *Selesai Resmi*, *Dibatalkan*).
   - Membantu menyelesaikan sesi rapat lebih awal (*Finish Early*) apabila ruangan sudah ditinggalkan peserta tetapi belum di-*checkout* oleh penyelenggara.
   - Membantu mengunggah notulensi atau membatalkan jadwal rapat jika penyelenggara berhalangan.
3. **Mencetak Slip Pintu Rapat QR 80mm (`/my-bookings/print/{id}`):**
   - Pada menu **Semua Rapat** atau **Rapat Saya**, klik ikon **Cetak Slip** untuk mencetak kartu penanda pintu ukuran memo/thermal 80mm lengkap dengan **QR Code** yang mengarah ke detail rapat *(modul Enterprise)*.
4. **Menyesuaikan Kebijakan Booking (`/system-settings`):**
   - Mengubah batas menit minimum dan hari maksimum reservasi sesuai kebutuhan operasional gedung/kantor.

---

### C. Alur Kerja Employee / Karyawan (`Role 2`) *(Berlaku juga saat Admin membuat/mengikuti rapat)*

#### 1. Login & Navigasi Dasar
- Masuk melalui halaman `/` menggunakan **Username atau Email** dan **Password** (centang *Ingat Saya* bila ingin sesi bertahan 30 hari).
- Di pojok kanan atas (**Topbar**), pengguna dapat mengganti bahasa antarmuka (**Bahasa Indonesia / English**) kapan saja, serta memantau **Lonceng Notifikasi** yang tersinkronisasi otomatis.

#### 2. Memantau Ketersediaan & Memesan Ruang Rapat (`/dashboard`)
1. Saat membuka **Jadwal Ruangan**, filter cabang otomatis menyesuaikan **cabang kantor pengguna** (dapat diubah ke cabang lain atau *Semua Cabang*).
2. Panel **Status Ruangan Real-Time** di bagian atas menampilkan ruangan yang **Tersedia Sekarang** (Hijau) dan **Sedang Digunakan** (Merah).
3. Untuk memesan ruangan:
   - Klik tombol **Booking Ruangan**, klik **Pakai Sekarang** pada kartu ruangan kosong, atau klik langsung tanggal/slot pada kalender.
   - Pilih **Ruangan** (kapasitas, lantai, dan fasilitas langsung tampil otomatis), **Tanggal**, serta **Jam Mulai & Selesai**. Sistem langsung memeriksa ketersediaan slot secara *live* (`check_slot`) dan menolak waktu lampau atau di luar kebijakan menit/hari reservasi.
   - Isi **Judul Rapat**, **Agenda**, **Persiapan Peserta (`Yang Perlu Dibawa`)** bila ada, serta pilih **Peserta Rapat** (bisa dicari per nama/departemen).
   - *(Opsional)* Unggah **Lampiran Materi Rapat** (`.pdf, .doc, .docx, .xls, .xlsx, .ppt, .pptx, .zip, .png, .jpg, .jpeg`, maks 20MB).
   - Klik **Konfirmasi**. Seluruh peserta undangan otomatis menerima notifikasi di lonceng & Kotak Masuk.

#### 3. Saat Rapat Berlangsung & Pembatalan (`/dashboard` & `/my-bookings`)
- **Melihat Materi & Persiapan:** Peserta klik jadwal rapat di kalender atau klik **Lihat Jadwal Rapat** dari Inbox untuk melihat detail ruangan, catatan persiapan, dan mengunduh lampiran materi.
- **Membatalkan Rapat (Khusus Host sebelum rapat dimulai):** Buka **Rapat Saya** (`/my-bookings`) -> klik **Batalkan** -> masukkan alasan pembatalan. Slot ruangan langsung terbuka kembali dan peserta menerima notifikasi pembatalan beserta alasannya.
- **Check-in Ruangan:** Mulai 10 menit sebelum rapat, Host atau salah satu peserta menekan tombol **Check-in** pada agenda hari ini di dashboard atau di **Rapat Saya**. Jika belum ada yang check-in sampai batas waktu yang tampil di tombol (15 menit setelah mulai pada data demo), rapat dibatalkan dan ruangan bebas dipesan lagi. Jika tanggal, jam mulai, atau ruangan diubah, check-in perlu diulang.
- **Menyelesaikan Rapat Lebih Awal (*Finish Early*):** Jika rapat dijadwalkan pukul `10:00–12:00` namun selesai pukul `11:00`, Host dapat menekan tombol **Selesai** pada kartu rapat yang sedang berlangsung agar ruangan langsung berstatus **Tersedia** untuk rekan kerja lain.

#### 4. Menulis Notulensi & Membagi Tugas Pasca-Rapat (`/my-bookings` atau Modal Detail Rapat)
1. Setelah rapat berlangsung/selesai, Host membuka **Rapat Saya** -> filter **Menunggu Notulensi** -> klik tombol **Notulensi**.
2. Tulis poin pembahasan dan keputusan rapat, lalu klik **Simpan Notulensi**.
   - Status rapat otomatis berubah menjadi **Selesai Resmi** (`completed`).
   - Seluruh peserta otomatis mendapat notifikasi bahwa notulensi resmi telah terbit.
3. Untuk menugaskan tindak lanjut (*Action Items*):
   - Klik tombol **Task** pada rapat tersebut (atau tab **Task** pada detail rapat di Dashboard).
   - Isi **Judul Tugas**, **Deskripsi**, pilih **PIC Peserta**, dan tentukan **Deadline**, lalu simpan. PIC langsung mendapat notifikasi **Tugas Baru**.

#### 5. Mengerjakan Tugas / Action Items (`/tasks` & `/inbox`)
- Karyawan yang mendapat tugas dapat membuka menu **Task Saya** (`/tasks`):
  - Klik **Kerjakan** saat mulai menindaklanjuti (`Menunggu` -> `Sedang Dikerjakan`).
  - Klik **Selesaikan** setelah tugas tuntas (`Selesai`), atau langsung klik tombol cepat **Tandai Selesai** dari halaman **Kotak Masuk** (`/inbox`).
  - Indikator warna otomatis memberi peringatan merah (**Terlewat / Overdue**) bila melewati tenggat tanggal, atau kuning (**Hari Ini**) bila jatuh tempo hari ini.

#### 6. Mengelola Profil & Keamanan Akun (`/profile`)
- Buka **Akun -> Profil Saya**:
  - Lihat ringkasan statistik rapat yang dibuat, dihadiri, dan progres tugas.
  - Unggah **Foto Profil** (JPG/PNG/WEBP maks 10MB; foto beresolusi besar dari kamera HP otomatis dikompresi di browser sebelum diunggah).
  - Perbarui **Nomor Telepon/WhatsApp** dan **Bio Singkat**.
  - **Ganti Kata Sandi**: saat kata sandi berhasil diganti, seluruh token sesi *Remember Me* / API aktif pada perangkat lain otomatis dicabut demi keamanan.

---

### D. Mode Kiosk Display Depan Pintu Ruangan (`/display`) *(Modul Enterprise)*
Digunakan pada perangkat Tablet / Smart TV yang dipasang di depan pintu ruang rapat:
1. Buka URL `http://<alamat-server>/display` di browser tablet tanpa perlu login. Tanpa kunci, layar hanya menampilkan "Terpakai" beserta jamnya. Agar judul dan penyelenggara rapat tampil, isi `display.accessKey` di `.env`, lalu buka `/display?key=<kunci>`.
2. Pilih ruangan yang sesuai dengan lokasi tablet (pilihan terakhir otomatis disimpan di perangkat tersebut dan diprioritaskan di urutan pertama).
3. Layar masuk ke tampilan **Digital Door Signage** (`/display/room/{id}`):
   - Klik tombol **Layar Penuh (Fullscreen)** di pojok kanan atas.
   - Panel utama berwarna **Hijau (RUANGAN TERSEDIA)** beserta info jadwal rapat berikutnya, atau otomatis berubah **Merah (SEDANG DIGUNAKAN)** saat rapat dimulai lengkap dengan judul rapat, jam berakhir, nama penyelenggara, dan daftar antrean rapat hari itu (diperbarui otomatis setiap 15 detik).

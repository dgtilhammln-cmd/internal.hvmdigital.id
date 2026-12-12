# Arsitektur Keamanan Berlapis — HVM Digital Internal App

Dokumen ini merangkum seluruh mekanisme keamanan yang diterapkan pada `internal.hvmdigital.id` untuk melindungi sistem dari serangan bot otomatis/AI, credential stuffing, session hijacking, maupun percobaan bypass hak akses dari akun internal.

---

## 1. Pertahanan Pra-Login (Anti-Bot & Anti-Brute-Force)

1. **Dual Rate Limiter (`AuthController` & `routes/web.php`)**
   - **Per-Route:** Endpoint `POST /login` dibatasi `throttle:15,1` (maksimal 15 request/menit per IP).
   - **Per-Username + IP:** Maksimal 5x salah password per kombinasi `username|IP` (jeda 60 detik).
   - **Global Per-Account Lockout (Lintas IP):** Maksimal **10x gagal login** untuk akun yang sama dari **IP mana pun** (melindungi dari bot AI dengan rotasi proxy residensial). Jika tercapai, akun dikunci 15 menit dan dicatat di `security_logs` (`login_lockout`).
2. **Validasi Status Akun Aktif**
   - Akun dengan `status = 'inactive'` langsung ditolak saat login maupun saat masih memiliki sesi/cookie aktif.
3. **Password Hashing & Regenerasi Sesi**
   - Password disimpan menggunakan `Hash::make()` (bcrypt) dan verifikasi via `Hash::check()`.
   - Setiap login sukses memanggil `$request->session()->regenerate()` untuk mencegah Session Fixation.

---

## 2. Keamanan Sesi, Cookie, & App Lock

1. **Cookie Stay-Login Terenkripsi + `token_version`**
   - Cookie `hvm_stay_token` dienkripsi menggunakan `Crypt::encryptString()` dengan flag `HttpOnly` dan `SameSite=Lax`.
   - Kolom `teams.token_version` menyimpan versi token aktif. Setiap kali password, role, status, atau hak akses diubah (atau saat terjadi `auto_freeze`), `token_version` dinaikkan sehingga seluruh cookie & sesi lama di perangkat lain otomatis hangus (`token_revoked`).
2. **App Lock (PIN & Pola 3x3) Tanpa Bocoran Aturan**
   - Hash PIN/Pola disimpan terenkripsi (`Hash::make`) di `teams.app_lock_hash`.
   - Layar kunci (`resources/views/layouts/app.blade.php`) tidak membocorkan panjang minimal PIN maupun jumlah titik minimal pola.
   - Verifikasi `POST /dashboard/lock/verify` dilindungi rate limiter (`throttle:20,1`) serta cooldown bertingkat di server (30 detik hingga 15 menit jika gagal 5x).

---

## 3. Kontrol Akses Halaman Kustom (`PageAccess` & Anti-Bypass URL)

1. **Ceklis Akses per Akun (`teams.allowed_pages`)**
   - Super Admin dapat mengatur halaman apa saja yang boleh dibuka oleh setiap akun `Staff` / `Admin` di menu **Teams**.
   - Akun `super_admin` selalu memiliki akses ke seluruh halaman.
2. **Enforce di 3 Lapisan Sekaligus:**
   - **Lapisan Database & Cache Live (`App\Support\PageAccess`):** Hak akses dibaca dari DB (`teams.allowed_pages`, `role`, `status`, `token_version`) dan cache langsung dihapus (`PageAccess::forgetCache`) setiap kali data tim diperbarui.
   - **Lapisan Middleware (`EnsurePageAccess`, `EnsureSuperAdmin`, `EnsureTeamAuthenticated`):** Setiap route halaman, form `POST`/`PUT`/`DELETE`, export, PDF, maupun endpoint AJAX/JSON dijaga oleh middleware `page.access:<key>`. Percobaan tembak URL langsung akan ditolak `403 Forbidden`.
   - **Lapisan UI & Data:**
     - Sidebar desktop, bottom navbar mobile, drawer `Menu`, dan shortcut dashboard menyembunyikan seluruh halaman yang tidak diizinkan.
     - `DashboardController` men-nol-kan data finansial (`achieved`, `expenseMonth`, `recentPayments`, grafik arus kas) untuk akun tanpa akses `payment`/`performance`, sehingga angka sensitif tidak pernah dikirim ke HTML/DOM.

---

## 4. Deteksi Intrusi (`security_logs`), Auto-Freeze, & Security Headers

1. **Audit Log Keamanan (`App\Support\SecurityAudit` & tabel `security_logs`)**
   - Setiap insiden (`login_lockout`, `bypass_attempt`, `auto_freeze`, `token_revoked`) dicatat lengkap dengan `team_id`, `actor_name`, `target_url`, `ip_address`, `user_agent`, dan timestamp.
   - Super Admin dapat memantau **20 log terbaru** secara langsung di **Settings -> Keamanan**.
2. **Auto-Freeze Akun Internal**
   - Jika suatu akun melakukan **5x percobaan bypass (`403`) dalam 5 menit**, sistem otomatis membekukan akun (`status = 'inactive'`), menaikkan `token_version`, mencatat `auto_freeze`, dan memutus sesi seketika.
3. **HTTP Security Headers Global (`App\Http\Middleware\SecurityHeaders`)**
   - `X-Frame-Options: SAMEORIGIN` & `Content-Security-Policy` (`frame-ancestors 'self'`) untuk mencegah clickjacking & membatasi sumber skrip.
   - `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, dan `Strict-Transport-Security` (saat HTTPS).

---

## 5. Rekomendasi Infrastruktur Tambahan (Edge / Server)

Untuk perlindungan maksimal di level jaringan sebelum menyentuh aplikasi Laravel:
1. Aktifkan **Cloudflare Proxy (Orange Cloud)** + **Bot Fight Mode** pada domain `internal.hvmdigital.id`.
2. Tambahkan aturan **Cloudflare WAF Rate Limiting** pada path `/login` untuk memblokir serangan bot terdistribusi di edge.
3. Pastikan file `.env` produksi memiliki `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan backup database rutin.

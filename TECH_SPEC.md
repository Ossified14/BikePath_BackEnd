# Technical Spec — Project BikePath

## Stack
- Backend: Laravel (versi: [isi versi Laravel kamu, cek composer.json])
- Database: MySQL
- Auth: Laravel Sanctum (token-based)
- Struktur: Modular pakai package nwidart/laravel-modules
- Frontend: React (react-leaflet untuk peta) dan Flutter (flutter_map untuk peta)
  — backend TIDAK perlu tahu detail frontend, cukup kirim JSON

## Autentikasi (WAJIB dipakai semua modul)
- Semua endpoint yang butuh login pakai middleware `auth:sanctum`
- Ambil data user yang sedang login lewat `$request->user()`, JANGAN bikin
  sistem auth sendiri di modul masing-masing
- Role tersedia: `user`, `admin` — ambil dari `$request->user()->role`
- Middleware `role:admin` sudah tersedia di app utama (app/Http/Middleware/CheckRole.php)
  untuk endpoint yang khusus admin, contoh pemakaian:
  Route::middleware(['auth:sanctum', 'role:admin'])->group(...)

## Format Response API (WAJIB konsisten di semua modul)
Semua endpoint HARUS pakai Laravel API Resource (bukan return Model langsung),
supaya format JSON konsisten untuk dikonsumsi React & Flutter.

Format response sukses:
{
  "data": { ... }      // untuk single resource
}
atau
{
  "data": [ ... ]       // untuk collection/list
}

Format response error (validasi):
{
  "message": "...",
  "errors": { "field_name": ["pesan error"] }
}
-> pakai Form Request class (StoreXxxRequest) untuk validasi, bukan validasi
   manual di controller

## Konvensi Penamaan
- Nama tabel: snake_case, plural (contoh: routes, reports, bike_types)
- Nama kolom foreign key: <nama_tabel_singular>_id (contoh: user_id), KECUALI
  kalau ada lebih dari 1 relasi ke tabel yang sama dalam 1 tabel (contoh di
  tabel reports ada reporter_id dan verified_by, keduanya reference ke users)
- Nama route: resource-based, plural (GET /routes, POST /reports, dst)
- Nama Controller: <Nama>Controller (contoh: ReportController)
- Nama Model: singular (contoh: Report, bukan Reports)

## Struktur Modul (WAJIB diikuti kalau bikin modul baru)
Modules/<NamaModul>/
├── app/Http/Controllers/
├── app/Http/Requests/
├── app/Http/Resources/
├── app/Models/
├── database/migrations/
└── routes/api.php          <- di-require dari routes/api.php di app utama

## Tabel yang sudah ada (shared, JANGAN dibuat ulang)
- users (id, name, email, password, role) — dikelola app utama
- bike_types (id, name) — dikelola app utama
- bike_type_user (pivot) — dikelola app utama

Kalau modul kamu butuh relasi ke users, cukup pakai:
  belongsTo(\App\Models\User::class, 'kolom_fk_di_tabel_kamu')
JANGAN bikin migration yang mengubah tabel users.

## Environment
File .env TIDAK di-commit ke Git (sudah ada di .gitignore). Pakai .env.example
sebagai referensi kolom yang dibutuhkan, lalu isi sendiri sesuai setup lokal
masing-masing (DB_DATABASE, DB_USERNAME, dst).

## Sebelum Pull Request
- Jalankan `php artisan route:list --path=api` dan pastikan tidak ada route
  yang bentrok/duplikat dengan modul lain
- Jalankan `php artisan migrate:fresh` dari kosong, pastikan semua migration
  (termasuk punya modul lain) tetap jalan tanpa error
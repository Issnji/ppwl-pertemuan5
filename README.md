# Panduan Perintah Terminal (SSH) Deploy Laravel di Hostinger

Dokumentasi ini berisi daftar perintah terminal untuk mengatur struktur folder, *symlink* subdomain (yang berada di dalam `public_html`), hingga proses *deploy* dan *redeploy* aplikasi Laravel di Hostinger.

---

## Struktur Folder yang Disarankan

Agar file sensitif seperti `.env` aman dari akses publik, letakkan proyek Laravel di luar `public_html` dan jadikan folder subdomain sebagai *symlink* ke folder `public` milik Laravel.

```text
~/domains/namadomain.com/
├── laravel_sso/            # Seluruh proyek Laravel (app, config, .env, vendor, dll.)
│   └── public/             # Folder yang diakses publik
└── public_html/
    └── sso -> ~/domains/namadomain.com/laravel_sso/public  # Symlink subdomain
```

---

## 1. Navigasi & Cek Direktori

| Perintah | Fungsi |
| :--- | :--- |
| `pwd` | Menampilkan jalur (*path*) lokasi folder Anda saat ini agar tidak salah tempat. |
| `cd ~/domains/namadomain.com/public_html` | Berpindah masuk ke folder `public_html` milik domain utama. |
| `cd ..` | Mundur satu tingkat ke folder di atasnya. |
| `ls -la` | Menampilkan seluruh isi folder (termasuk file tersembunyi seperti `.env` dan `.htaccess`), izin akses, serta arah panah *symlink*. |

---

## 2. Pengaturan Folder & Symlink

> **Peringatan:** Selalu jalankan `pwd` sebelum mengetik `rm -rf`. Pastikan Anda hanya menghapus folder subdomain yang kosong (`sso`), **bukan** folder `public_html` domain utama.

| Perintah | Fungsi |
| :--- | :--- |
| `git clone https://github.com/username/repo.git laravel_sso` | Mengunduh kode dari repositori GitHub ke folder `laravel_sso` di luar `public_html`. |
| `rm -rf sso` | Menghapus folder `sso` bawaan beserta seluruh isinya secara permanen sebelum diganti menjadi *symlink*. |
| `ln -s ~/domains/namadomain.com/laravel_sso/public sso` | Membuat *symlink* (pintasan) bernama `sso` di dalam `public_html` yang mengarah ke folder `public` proyek Laravel. |
| `unlink sso` | Menghapus *symlink* `sso` jika salah arah, **tanpa** menghapus file asli di dalam folder `laravel_sso/public`. |

---

## 3. Setup & Deploy Proyek Laravel

Jalankan perintah-perintah berikut setelah masuk ke folder proyek Laravel (`cd ~/domains/namadomain.com/laravel_sso`):

| Perintah | Fungsi |
| :--- | :--- |
| `composer install --optimize-autoloader --no-dev` | Menginstal seluruh dependensi/library Laravel khusus untuk mode produksi (*production*). |
| `cp .env.example .env` | Menyalin file contoh konfigurasi menjadi file `.env` yang aktif. |
| `nano .env` | Membuka editor teks di terminal untuk mengisi kredensial database dan `APP_URL` (`Ctrl+O` lalu `Enter` untuk simpan, `Ctrl+X` untuk keluar). |
| `php artisan key:generate --force` | Membuat `APP_KEY` enkripsi secara otomatis ke dalam file `.env`. |
| `php artisan migrate --force` | Membuat tabel-tabel database sesuai file migrasi pada mode produksi. |
| `php artisan db:seed --force` | Menjalankan *seeder* database (opsional, jika aplikasi membutuhkan data awal seperti akun admin). |
| `php artisan storage:link` | Menghubungkan folder `storage/app/public` ke `public/storage` agar gambar/file upload bisa diakses di browser. |
| `php artisan optimize` | Menyimpan *cache* konfigurasi, *route*, dan *view* agar waktu muat website lebih cepat. |
| `chmod -R 775 storage bootstrap/cache` | Memberikan izin tulis (*write permission*) agar Laravel tidak memunculkan *error permission* saat menyimpan log atau *cache*. |

---

## 4. Memperbarui Aplikasi (Redeploy)

Jalankan perintah ini di dalam folder `laravel_sso` setiap kali ada pembaruan kode yang sudah di-*push* ke GitHub:

| Perintah | Fungsi |
| :--- | :--- |
| `php artisan down` | Mengaktifkan mode *maintenance* sementara saat proses update berlangsung. |
| `git pull origin main` | Menarik perubahan kode terbaru dari branch `main` di GitHub. |
| `composer install --no-dev --optimize-autoloader` | Memperbarui *package* jika ada penambahan di `composer.json`. |
| `php artisan migrate --force` | Menjalankan migrasi database terbaru jika ada. |
| `php artisan optimize` | Memperbarui *cache* konfigurasi, *route*, dan *view*. |
| `php artisan queue:restart` | Memulai ulang *queue worker* agar memakai kode terbaru. |
| `php artisan up` | Menonaktifkan mode *maintenance* sehingga website bisa diakses kembali. |

## 1. Eloquent ORM (Dasar)

Menggunakan Model (contoh: model `User` untuk tabel `users`).

### Mengambil Semua & Satu Data
```php
use App\Models\User;

// Ambil semua data
$users = User::all();

// Ambil berdasarkan primary key (id)
$user = User::find(1);

// Ambil berdasarkan id, lempar error 404 jika tidak ditemukan
$user = User::findOrFail(1);

// Ambil baris pertama yang cocok
$user = User::where('email', 'budi@example.com')->first();

// Ambil baris pertama atau lempar error 404
$user = User::where('email', 'budi@example.com')->firstOrFail();
```

### Filter & Kondisi (`where`)
```php
// Kondisi dasar (=)
$users = User::where('status', 'active')->get();

// Dengan operator perbandingan (>, <, >=, !=, LIKE)
$users = User::where('age', '>=', 18)->get();
$users = User::where('name', 'LIKE', '%budi%')->get();

// Kondisi AND & OR
$users = User::where('status', 'active')
    ->where('role', 'admin')
    ->orWhere('is_superadmin', true)
    ->get();

// Kondisi dalam array (IN) & rentang (BETWEEN)
$users = User::whereIn('id', [1, 2, 3])->get();
$users = User::whereBetween('age', [20, 30])->get();

// Cek nilai NULL / NOT NULL
$users = User::whereNull('deleted_at')->get();
$users = User::whereNotNull('email_verified_at')->get();
```

### Memilih Kolom Tertentu
```php
// Ambil kolom spesifik saja
$users = User::select('id', 'name', 'email')->get();

// Ambil daftar nilai dari satu kolom saja (hasilnya Collection)
$names = User::pluck('name'); // ['Budi', 'Siti', ...]
$emailsById = User::pluck('email', 'id'); // [1 => 'budi@...', 2 => 'siti@...']

// Ambil satu nilai tunggal dari satu kolom
$email = User::where('id', 1)->value('email');
```

### Urutan (Abjad & Waktu), Limit, & Pagination
```php
// Urut abjad A - Z (default adalah 'asc')
$users = User::orderBy('name', 'asc')->get();
$users = User::orderBy('name')->get();

// Urut abjad terbalik Z - A
$users = User::orderBy('name', 'desc')->get();

// Urutkan dari yang terbaru / terlama (berdasarkan created_at)
$users = User::latest()->get();
$users = User::oldest()->get();

// Batasi jumlah data (LIMIT & OFFSET)
$users = User::take(5)->get(); // atau ->limit(5)
$users = User::skip(5)->take(5)->get(); // offset 5, limit 5

// Kombinasi Filter, Urutan, dan Pagination (10 data per halaman)
$users = User::where('status', 'active')
    ->orderBy('name', 'asc')
    ->paginate(10);
```

### Agregasi
```php
$total = User::count();
$maxAge = User::max('age');
$avgAge = User::avg('age');
$totalSalary = User::sum('salary');
$exists = User::where('email', 'budi@example.com')->exists(); // true / false
```

---

## 2. Filter & Kondisi Lanjutan

```php
// Filter kondisional (hanya jalan jika parameter bernilai truthy)
$users = User::when($request->role, function ($query, $role) {
    return $query->where('role', $role);
})->get();

// Filter berdasarkan tanggal, bulan, atau tahun
$orders = Order::whereDate('created_at', '2026-12-08')->get();
$orders = Order::whereMonth('created_at', '12')
    ->whereYear('created_at', '2026')
    ->get();

// Membandingkan dua kolom dalam satu tabel
$users = User::whereColumn('updated_at', '>', 'created_at')->get();

// Cari kecocokan di beberapa kolom sekaligus (Laravel 10.47+ / 11+)
$users = User::whereAny(['name', 'email', 'phone'], 'LIKE', '%budi%')->get();

// Filter data di dalam kolom bertipe JSON
$users = User::whereJsonContains('options->languages', 'id')->get();
```

---

## 3. Query Relasi & Eager Loading

```php
// Ambil data beserta relasinya (menghindari masalah N+1 Query)
$users = User::with('posts')->get();
$users = User::with(['posts', 'profile'])->get();

// Ambil user yang punya minimal 1 post
$users = User::has('posts')->get();

// Ambil user yang punya post dengan syarat tertentu
$users = User::whereHas('posts', function ($query) {
    $query->where('status', 'published');
})->get();

// Ambil user yang TIDAK punya post
$users = User::doesntHave('posts')->get();

// Hitung jumlah atau total relasi tanpa mengambil seluruh data relasinya
$users = User::withCount('posts')->get(); // akses via $user->posts_count
$users = User::withSum('orders', 'total_price')->get();
```

---

## 4. Variasi Pencarian, Urutan & Collection

```php
// Shortcut where + first
$user = User::firstWhere('email', 'budi@example.com');

// Ambil beberapa data berdasarkan array ID
$users = User::findMany([1, 2, 3]);

// Pastikan hanya ada TEPAT 1 data (lempar error jika 0 atau > 1)
$user = User::where('email', 'budi@example.com')->sole();

// Hilangkan data duplikat
$cities = User::distinct()->pluck('city');

// Urutan acak
$randomUser = User::inRandomOrder()->first();

// Reset urutan sebelumnya dan ganti dengan urutan baru
$users = User::orderBy('name')->reorder('email', 'desc')->get();

// Mengurutkan Collection (jika data sudah terlanjur diambil ke memori)
// Catatan: Untuk performa terbaik pada data besar, utamakan orderBy() di query database.
$users = User::all()->sortBy('name'); // A - Z
$users = User::all()->sortByDesc('name'); // Z - A
```

---

## 5. Menangani Data Besar (Hemat Memori)

Gunakan metode ini untuk tabel dengan puluhan ribu hingga jutaan baris agar tidak kehabisan RAM:

```php
// Ambil per 100 data secara bertahap
User::chunk(100, function ($users) {
    foreach ($users as $user) {
        // proses data
    }
});

// Menggunakan LazyCollection (lebih hemat RAM)
foreach (User::lazy() as $user) {
    // proses data
}

// Menggunakan PHP generator (hanya 1 query, 1 model di memori per iterasi)
foreach (User::cursor() as $user) {
    // proses data
}
```

---

## 6. Soft Deletes

Jika model menggunakan trait `Illuminate\Database\Eloquent\SoftDeletes`:

```php
// Ambil semua data termasuk yang sudah di-soft delete
$users = User::withTrashed()->get();

// Ambil HANYA data yang sudah di-soft delete (tong sampah)
$users = User::onlyTrashed()->get();
```

---

## 7. Query Builder (`DB::table`)

Cocok untuk query yang lebih ringan tanpa overhead Model atau query `JOIN` yang kompleks.

```php
use Illuminate\Support\Facades\DB;

// Ambil semua data
$users = DB::table('users')->get();

// Urut abjad A - Z dan Z - A
$usersAsc = DB::table('users')->orderBy('name', 'asc')->get();
$usersDesc = DB::table('users')->orderBy('name', 'desc')->get();

// Filter & ambil satu data
$user = DB::table('users')->where('id', 1)->first();

// Join antar tabel
$data = DB::table('users')
    ->join('posts', 'users.id', '=', 'posts.user_id')
    ->select('users.name', 'posts.title')
    ->get();

// Group By & Having
$stats = DB::table('orders')
    ->select('status', DB::raw('count(*) as total'))
    ->groupBy('status')
    ->having('total', '>', 5)
    ->get();
```

---

## 8. Raw SQL (`DB::select`)

Digunakan untuk query SQL mentah yang sangat spesifik. Selalu gunakan *parameter binding* (`?` atau `:nama`) untuk mencegah SQL Injection.

```php
use Illuminate\Support\Facades\DB;

// Dengan positional binding (?)
$users = DB::select('SELECT * FROM users WHERE status = ? AND age > ?', ['active', 18]);

// Dengan named binding (:nama)
$users = DB::select('SELECT * FROM users WHERE email = :email', ['email' => 'budi@example.com']);
```


## 1. Persiapan di hPanel Hostinger

1. **Buat Subdomain:** Buka menu **Domain → Tambah subdomain**, lalu isi nama subdomain (misalnya `sso`). Hostinger akan otomatis membuat folder `/public_html/sso`.
2. **Buat Database MySQL:** Buka menu **Database → Buat database**, isi nama database, username, dan password. Catat nama lengkap beserta awalan akun Hostinger (contoh: `u123456789_sso`).
3. **Atur Versi PHP:** Buka **Tingkat lanjut → Konfigurasi PHP**, pilih PHP 8.3 atau lebih baru (sesuaikan dengan versi Laravel), lalu aktifkan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, dan `intl`.
4. **Aktifkan SSH:** Buka **Tingkat lanjut → SSH Access**, aktifkan status SSH, lalu catat IP, Port (`65002`), dan Username.

---

## 2. Login SSH & Clone Repositori ke Folder Subdomain

Buka terminal di laptop lalu masuk ke server Hostinger:

```bash
ssh -p 65002 u123456789@IP_SERVER
```

Setelah masuk ke server, arahkan ke folder subdomain lalu *clone* repositori langsung ke dalamnya:

```bash
# 1. Masuk ke folder subdomain di dalam public_html
cd ~/domains/namadomain.com/public_html/sso

# 2. Pastikan folder kosong (hapus file bawaan Hostinger seperti default.php jika ada)
ls -la
rm -f default.php

# 3. Clone repo langsung ke folder ini (pakai tanda titik di akhir)
# Jika repo private, gunakan Personal Access Token GitHub sebagai password
git clone https://github.com/USERNAME/NAMA-REPO.git .

# 4. Install dependency untuk production
composer install --no-dev --optimize-autoloader
```

*(Jika muncul error versi PHP saat `composer install`, gunakan path lengkap PHP sesuai versi hosting, misalnya `/opt/alt/php83/usr/bin/php $(which composer) install --no-dev --optimize-autoloader`)*

---

## 3. Konfigurasi File `.env` Production

Salin file contoh lalu edit menggunakan `nano` (simpan: `Ctrl+O` lalu `Enter`, keluar: `Ctrl+X`):

```bash
cp .env.example .env
nano .env
```

Pastikan variabel berikut sudah disesuaikan dengan lingkungan *production*:

```env
APP_NAME="SSO Login App"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://sso.namadomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456789_sso
DB_USERNAME=u123456789_sso
DB_PASSWORD=password_database_anda

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

GOOGLE_CLIENT_ID=isi_client_id_anda
GOOGLE_CLIENT_SECRET=isi_client_secret_anda
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

*(Sesuaikan juga konfigurasi `MAIL_*` jika menggunakan SMTP Hostinger atau Gmail App Password)*

---

## 4. Generate Key, Migrasi, dan Optimasi

Jalankan perintah Artisan berikut masih di dalam folder `~/domains/namadomain.com/public_html/sso`:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
chmod -R 775 storage bootstrap/cache
```

---

## 5. Buat `.htaccess` Pengaman & Pengalihan ke `public/`

Buat file `.htaccess` tepat di root folder subdomain (`~/domains/namadomain.com/public_html/sso/.htaccess`):

```bash
nano .htaccess
```

Isi dengan konfigurasi berikut, lalu simpan:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On

    # 1. Blokir akses langsung ke file tersembunyi (.env, .git) dan file konfigurasi
    RewriteRule ^(\.|composer\.json|composer\.lock|artisan|package\.json|phpunit\.xml) - [F,L]

    # 2. Blokir akses langsung ke folder sensitif Laravel
    RewriteRule ^(app|bootstrap|config|database|resources|routes|storage|tests|vendor)(/.*)?$ - [F,L]

    # 3. Arahkan semua request lainnya ke folder public/
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

### Verifikasi Keamanan (Wajib)
1. Buka `https://sso.namadomain.com` di browser — halaman aplikasi Laravel harus langsung tampil tanpa `/public`.
2. Buka `https://sso.namadomain.com/.env` — browser **wajib** menampilkan **403 Forbidden** (bukan isi file `.env`).

---

## 6. Atur Cron Job & Google OAuth

* **Cron Job (untuk Queue/Email):** Buka hPanel → **Tingkat lanjut → Cron Job**, pilih tipe **Kustom**, atur jadwal **Sekali per menit (`* * * * *`)**, lalu masukkan perintah:
  ```bash
  cd /home/u123456789/domains/namadomain.com/public_html/sso && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
  ```
* **Google Cloud Console:** Daftarkan `https://sso.namadomain.com` pada **Authorized JavaScript origins** dan `https://sso.namadomain.com/auth/google/callback` pada **Authorized redirect URIs**.

---

## 7. Cara Update / Redeploy

Setiap kali ada pembaruan kode yang sudah di-*push* ke GitHub, masuk via SSH lalu jalankan:

```bash
cd ~/domains/namadomain.com/public_html/sso
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()
    ->withoutOverlapping();
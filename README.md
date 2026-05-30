# Reverb Laravel Chat Application

README ini menjelaskan cara kerja aplikasi Laravel Reverb, terutama alur chat real-time menggunakan Livewire, model `ChatMessage`, event broadcasting, dan konfigurasi frontend.

## Ringkasan Aplikasi

Aplikasi Reverb adalah aplikasi Laravel yang menyediakan fitur chat antar pengguna dengan:

- autentikasi pengguna bawaan Laravel,
- antarmuka chat menggunakan Livewire,
- penyimpanan pesan di tabel `chat_messages`,
- broadcasting real-time menggunakan event `MessageSent` dan Laravel Echo.

## Struktur Utama

### 1. Routing

File: `routes/web.php`

- Route `/chat` menunjuk langsung ke komponen Livewire `App\Livewire\Chat`.
- Route ini dilindungi middleware `auth`, artinya hanya pengguna yang masuk yang bisa mengakses chat.

```php
use App\Livewire\Chat;

Route::get('chat', Chat::class)
    ->middleware(['auth'])
    ->name('chat');
```

### 2. Model Pesan

File: `app/Models/ChatMessage.php`

Model ini merepresentasikan setiap pesan chat yang disimpan di database. Hanya kolom `sender_id`, `receiver_id`, dan `message` yang boleh diisi secara massal.

```php
protected $fillable = [
    'sender_id',
    'receiver_id',
    'message',
];
```

Relasi hubungan pengguna:

- `sender()` mengarah ke `User` yang mengirim pesan.
- `receiver()` mengarah ke `User` yang menerima pesan.

### 3. Migrasi Database

File: `database/migrations/2026_05_29_041316_create_chat_messages_table.php`

Tabel `chat_messages` memiliki kolom:

- `id`
- `sender_id`
- `receiver_id`
- `message`
- `created_at` dan `updated_at`

Kedua kolom `sender_id` dan `receiver_id` disimpan sebagai `foreignId`, jadi struktur database siap untuk menghubungkan pesan dengan pengguna.

## Alur Livewire Chat

File: `app/Livewire/Chat.php`

Komponen Livewire ini menangani:

1. menampilkan daftar pengguna selain pengguna terautentikasi,
2. mengambil pesan antara pengguna yang sedang dipilih dan pengguna login,
3. mengirim pesan baru,
4. menerima pesan real-time melalui broadcast.

### `mount()`

Pada inisialisasi komponen, aplikasi:

- mengambil semua pengguna kecuali `Auth::id()`;
- memilih pengguna pertama sebagai penerima default;
- memuat pesan antar pengguna;
- menyimpan `loginId` untuk listener broadcast.

### `loadMessage()`

Mengambil pesan dengan query dua arah:

- pesan yang dikirim oleh pengguna saat ini ke pengguna terpilih,
- pesan yang dikirim oleh pengguna terpilih ke pengguna saat ini.

Query ini memastikan tampilan chat menampilkan seluruh history percakapan antara dua pengguna.

### `selectUser($userId)`

Ketika pengguna di sebelah kiri diklik, method ini mengganti pengguna yang dipilih dan memuat ulang pesan untuk percakapan baru.

### `submit()`

Saat form chat disubmit:

- jika `newMessage` kosong, tidak melakukan apa-apa;
- membuat row baru di `chat_messages` dengan `sender_id`, `receiver_id`, dan `message`;
- menambahkan pesan yang baru dibuat ke koleksi `$messages` untuk tampil segera;
- membersihkan input pesan;
- mem-broadcast event `MessageSent` ke pengguna lain dengan `toOthers()`.

### Event listener broadcast

Method `getListeners()` mengikat listener Livewire ke event broadcast private:

```php
"echo-private:chat.{$this->loginId},MessageSent" => 'newChatMessageNotification',
```

Artinya, setiap pesan yang masuk untuk channel privat `chat.{loginId}` akan memicu method `newChatMessageNotification()`.

### `newChatMessageNotification($message)`

- method ini menerima payload broadcast message,
- hanya menambahkan pesan baru jika sender adalah pengguna yang sedang dipilih,
- lalu memuat model `ChatMessage` berdasarkan `id` dan mendorongnya ke koleksi `$messages`.

## Broadcasting Real-Time

File: `app/Events/MessageSent.php`

Event ini menggunakan interface `ShouldBroadcastNow`, sehingga broadcast terjadi segera tanpa queue.

### Channel broadcast

```php
return [
    new PrivateChannel('chat.' . $this->message->receiver_id),
];
```

Event dikirim ke channel privat `chat.{receiver_id}`, sehingga hanya penerima pesan yang dituju yang dapat mendengarkan event ini.

### Payload broadcast

Dengan method `broadcastWith()`, event hanya mengirim data yang dibutuhkan:

- `id`
- `sender_id`
- `receiver_id`
- `message`

## Frontend dan Laravel Echo

File: `resources/js/echo.js`

Aplikasi ini menggunakan `laravel-echo` dan `pusher-js` untuk koneksi WebSocket. Konfigurasi default ditentukan oleh environment variable Vite:

- `VITE_REVERB_APP_KEY`
- `VITE_REVERB_HOST`
- `VITE_REVERB_PORT`
- `VITE_REVERB_SCHEME`

Contoh konfigurasi:

```js
window.Echo = new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? "http") === "https",
    enabledTransports: ["ws", "wss"],
});
```

File `resources/js/app.js` dan `resources/js/bootstrap.js` memuat `./echo`, sehingga Echo tersedia di frontend.

## Tampilan Livewire Chat

File: `resources/views/livewire/chat.blade.php`

View ini melakukan:

- list pengguna di sisi kiri;
- menampilkan informasi pengguna yang sedang dipilih;
- render daftar pesan dengan styling berbeda untuk pengirim dan penerima;
- form input teks yang terikat dengan `wire:model="newMessage"`;
- submit form memanggil method Livewire `submit()`.

## Cara Menjalankan

1. Salin file `.env.example` menjadi `.env`.
2. Atur database dan konfigurasi broadcast pada `.env`.
3. Jalankan:

```bash
composer install
npm install
npm run dev
php artisan migrate
php artisan serve
```

4. Pastikan server Reverb/WebSocket berjalan jika Anda menggunakan broadcaster custom `reverb`.

## Catatan Khusus

- Aplikasi ini menggunakan Livewire untuk interaksi UI tanpa refresh halaman.
- Semua data pesan disimpan di tabel `chat_messages`.
- Broadcast event dilakukan ke channel privat, sehingga fitur chat berjalan real-time untuk pengguna target.
- Jika broadcast tidak terhubung, pastikan konfigurasi `VITE_REVERB_*` sudah benar dan server WebSocket tersedia.

## Files Penting

- `routes/web.php`
- `app/Livewire/Chat.php`
- `app/Models/ChatMessage.php`
- `app/Events/MessageSent.php`
- `database/migrations/2026_05_29_041316_create_chat_messages_table.php`
- `resources/views/livewire/chat.blade.php`
- `resources/js/echo.js`

---

Dokumentasi ini fokus pada bagaimana alur chat Laravel Reverb bekerja secara teknis di dalam kode aplikasi.

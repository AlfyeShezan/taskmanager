# 🚀 TaskFlow — Task Management App

Aplikasi manajemen task modern berbasis **Laravel 12 + Vue.js 3 + MySQL** dengan fitur Kanban board, real-time notifications, dan laporan produktivitas.

---

## 🛠 Tech Stack

| Layer    | Teknologi |
|----------|-----------|
| Backend  | Laravel 12, PHP 8.2 |
| Auth     | Laravel Sanctum (Token-based) |
| Roles    | Spatie Laravel Permission |
| Frontend | Vue.js 3, Pinia, Vue Router 4 |
| Styling  | Tailwind CSS 3 |
| Build    | Vite 7 |
| Database | MySQL 8 |
| Realtime | Pusher (broadcast) |
| Queue    | Laravel Database Queue |

---

## ✨ Fitur

- ✅ Authentication (Login, Register, Logout)
- ✅ Role-based access control (Admin / Member)
- ✅ Project management dengan warna & deadline
- ✅ Kanban Board dengan drag & drop
- ✅ Task dengan prioritas, deadline, assignee, labels
- ✅ Komentar & balasan pada task
- ✅ Notifikasi real-time (task assigned, deadline reminder)
- ✅ Dashboard dengan statistik & ringkasan
- ✅ Laporan produktivitas per user
- ✅ Manajemen anggota project (owner, manager, member, viewer)
- ✅ Pencarian & filter task/project
- ✅ Profil user & ganti password
- ✅ REST API + dokumentasi Swagger/OpenAPI
- ✅ Soft delete untuk project & task

---

## 🚀 Cara Menjalankan

### Prasyarat
- PHP 8.2+
- Composer 2+
- Node.js 18+
- MySQL 8+
- XAMPP / Laragon / server lokal

### 1. Clone & Install Dependencies

```bash
# Backend
composer install

# Frontend
npm install
```

### 2. Setup Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` sesuaikan:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=taskmanager
DB_USERNAME=root
DB_PASSWORD=

# Untuk Pusher realtime (opsional)
PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-app-key
PUSHER_APP_SECRET=your-app-secret
PUSHER_APP_CLUSTER=mt1
```

### 3. Migrate & Seed Database

```bash
php artisan migrate:fresh --seed
```

### 4. Build Frontend

```bash
# Production
npm run build

# Development (dengan hot reload)
npm run dev
```

### 5. Jalankan Server

```bash
php artisan serve
```

Buka: **http://localhost:8000**

---

## 📋 Demo Credentials

| Role  | Email                      | Password  |
|-------|---------------------------|-----------|
| Admin | admin@taskmanager.com      | password  |
| Member| budi@example.com           | password  |
| Member| sari@example.com           | password  |
| Member| andi@example.com           | password  |

---

## 📖 API Documentation

Setelah server berjalan, buka:

```
http://localhost:8000/api-docs/
```

### Base URL
```
http://localhost:8000/api/v1
```

### Autentikasi
```
POST /api/v1/auth/login
→ Response: { token: "..." }

Authorization: Bearer {token}
```

### Endpoint Utama

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| POST | /auth/register | Registrasi |
| POST | /auth/login | Login |
| POST | /auth/logout | Logout |
| GET | /auth/me | Profil user |
| GET | /dashboard | Dashboard stats |
| GET | /dashboard/productivity | Laporan produktivitas |
| GET | /projects | Daftar project |
| POST | /projects | Buat project |
| GET | /projects/{id}/kanban | Kanban board |
| GET | /projects/{id}/tasks | Daftar task |
| POST | /projects/{id}/tasks | Buat task |
| PUT | /tasks/{id} | Update task |
| DELETE | /tasks/{id} | Hapus task |
| POST | /tasks/{id}/comments | Tambah komentar |
| GET | /notifications | Notifikasi |

---

## 🗂 Struktur Direktori

```
taskmanager/
├── app/
│   ├── Console/Commands/      # Artisan commands (deadline reminders)
│   ├── Events/                # Broadcast events (TaskUpdated, etc)
│   ├── Http/Controllers/Api/  # API Controllers
│   ├── Models/                # Eloquent models
│   └── Notifications/         # Notifikasi (TaskAssigned, Deadline)
├── database/
│   ├── migrations/            # Skema database
│   └── seeders/               # Data awal
├── resources/
│   ├── css/app.css            # Tailwind CSS
│   └── js/
│       ├── App.vue
│       ├── layouts/           # AppLayout
│       ├── pages/             # Halaman Vue
│       │   ├── auth/          # Login, Register
│       │   ├── projects/      # Project pages
│       │   └── tasks/         # Task pages
│       ├── router/            # Vue Router config
│       ├── services/api.js    # Axios instance
│       └── stores/            # Pinia stores
├── routes/
│   ├── api.php                # API routes
│   └── web.php                # SPA fallback route
└── public/
    └── api-docs/              # Swagger UI docs
```

---

## 🔄 Real-time dengan Pusher

Setup akun di [pusher.com](https://pusher.com), buat app baru, lalu isi kredensial di `.env`.

Events yang di-broadcast:
- `task.updated` — saat task diperbarui (channel: `project.{id}`)
- `comment.added` — saat komentar ditambahkan (channel: `task.{id}`)

---

## 📅 Scheduled Commands

```bash
# Kirim pengingat deadline (auto via scheduler)
php artisan tasks:send-deadline-reminders

# Jalankan scheduler (untuk produksi)
php artisan schedule:work
```

---

## 🚀 Deploy ke Production

### Persiapan
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
npm run build
```

### Platform yang Disarankan
- **Railway** — gratis, mudah deploy
- **Render** — free tier tersedia
- **VPS** (Ubuntu + Nginx + PHP-FPM)

---

## 📜 License

MIT License — bebas digunakan untuk portfolio.

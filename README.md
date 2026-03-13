<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).






# 📱 WhatsApp API Panel

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.x-red?style=for-the-badge&logo=laravel" />
  <img src="https://img.shields.io/badge/Filament-5.x-orange?style=for-the-badge" />
  <img src="https://img.shields.io/badge/PHP-8.2+-blue?style=for-the-badge&logo=php" />
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" />
</p>

<p align="center">
  WhatsApp mesajlarını veritabanı üzerinden yönetmek için geliştirilmiş çok kiracılı (multi-tenant) bir yönetim panelidir.
  <br/>
  A multi-tenant admin panel built to manage WhatsApp messages via database connections.
</p>

---

## 🇹🇷 Türkçe

### 📋 Özellikler

- 🔌 **Çoklu DB Bağlantısı** — MySQL, PostgreSQL, SQL Server gibi farklı veritabanlarına bağlanabilir
- 📲 **WhatsApp Entegrasyonu** — QR kod ile oturum açma, bağlantı yönetimi
- 📨 **Mesaj Kuyruğu** — Bekleyen mesajları otomatik veya manuel olarak gönderir
- 👥 **Çok Kiracılı Yapı** — Her firma için ayrı bağlantı ve oturum yönetimi
- 🎛️ **Filament Admin Panel** — Modern ve kullanıcı dostu arayüz
- 🔐 **Rol & Yetki Yönetimi** — Spatie Permission ile gelişmiş yetkilendirme
- 📊 **Canlı İstatistikler** — Bağlantı durumu ve mesaj istatistikleri widget'ları
- ⚙️ **PM2 Entegrasyonu** — Servis başlatma/durdurma panelden yönetilebilir

### 🗂️ Proje Yapısı

```
app/
├── WhatsApp/          → WhatsApp modülü
│   ├── Models/
│   ├── Jobs/
│   ├── Connectors/
│   ├── Services/
│   └── Filament/
├── Core/              → Ortak modüller (User, Tenant)
│   ├── Models/
│   └── Filament/
├── Console/           → Artisan komutları
├── Http/
└── Providers/
```

### 🚀 Kurulum

#### Gereksinimler

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL / PostgreSQL

#### Adımlar

```bash
# 1. Repoyu klonla
git clone https://github.com/yunusgormus/apipanel.git
cd apipanel

# 2. Bağımlılıkları yükle
composer install
npm install

# 3. Ortam dosyasını oluştur
cp .env.example .env
php artisan key:generate

# 4. .env dosyasını düzenle
# DB_CONNECTION, DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 5. Migrate et
php artisan migrate

# 6. Admin kullanıcı oluştur
php artisan make:filament-user

# 7. Uygulamayı başlat
composer run dev
```

#### Ortam Değişkenleri (.env)

```env
NODE_SERVICE_URL=http://127.0.0.1:3000
NODE_INTERNAL_TOKEN=supersecrettoken123
```

### 📡 API Dokümantasyonu

Panel, Node.js tabanlı bir WhatsApp servisine HTTP istekleri atar.

#### Session Başlat

```http
POST /api/session/start
Content-Type: application/json

{
  "tenant_id": "connection_1"
}
```

#### Mesaj Gönder

```http
POST /api/send
Authorization: Bearer {NODE_INTERNAL_TOKEN}
Content-Type: application/json

{
  "tenant_id": "connection_1",
  "to": "905321234567",
  "message": "Merhaba!"
}
```

#### Dosya ile Mesaj Gönder

```http
POST /api/send
Authorization: Bearer {NODE_INTERNAL_TOKEN}
Content-Type: application/json

{
  "tenant_id": "connection_1",
  "to": "905321234567",
  "message": "Dosya ektedir.",
  "file_base64": "...",
  "file_mimetype": "image/jpeg",
  "file_filename": "resim.jpg"
}
```

#### Session Sil

```http
DELETE /api/session/{tenant_id}
Authorization: Bearer {NODE_INTERNAL_TOKEN}
```

### 🖼️ Ekran Görüntüleri

> Ekran görüntülerini `screenshots/` klasörüne ekleyip aşağıdaki bölümü güncelleyebilirsiniz.

| DB Bağlantıları | Mesaj Kuyruğu |
|----------------|---------------|
| ![connections](screenshots/connections.png) | ![messages](screenshots/messages.png) |

---

## 🇬🇧 English

### 📋 Features

- 🔌 **Multiple DB Connections** — Connect to MySQL, PostgreSQL, SQL Server and more
- 📲 **WhatsApp Integration** — QR-based session login and connection management
- 📨 **Message Queue** — Send pending messages automatically or manually
- 👥 **Multi-Tenant Architecture** — Separate connections and sessions per company
- 🎛️ **Filament Admin Panel** — Modern and user-friendly UI
- 🔐 **Role & Permission Management** — Advanced authorization via Spatie Permission
- 📊 **Live Statistics** — Connection status and message stats widgets
- ⚙️ **PM2 Integration** — Start/stop services directly from the panel

### 🚀 Installation

#### Requirements

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL / PostgreSQL

#### Steps

```bash
# 1. Clone the repository
git clone https://github.com/yunusgormus/apipanel.git
cd apipanel

# 2. Install dependencies
composer install
npm install

# 3. Create environment file
cp .env.example .env
php artisan key:generate

# 4. Edit .env file
# DB_CONNECTION, DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 5. Run migrations
php artisan migrate

# 6. Create admin user
php artisan make:filament-user

# 7. Start the application
composer run dev
```

#### Environment Variables (.env)

```env
NODE_SERVICE_URL=http://127.0.0.1:3000
NODE_INTERNAL_TOKEN=supersecrettoken123
```

### 📡 API Documentation

The panel communicates with a Node.js-based WhatsApp service via HTTP.

#### Start Session

```http
POST /api/session/start
Content-Type: application/json

{
  "tenant_id": "connection_1"
}
```

#### Send Message

```http
POST /api/send
Authorization: Bearer {NODE_INTERNAL_TOKEN}
Content-Type: application/json

{
  "tenant_id": "connection_1",
  "to": "905321234567",
  "message": "Hello!"
}
```

#### Send Message with File

```http
POST /api/send
Authorization: Bearer {NODE_INTERNAL_TOKEN}
Content-Type: application/json

{
  "tenant_id": "connection_1",
  "to": "905321234567",
  "message": "Please find the file attached.",
  "file_base64": "...",
  "file_mimetype": "image/jpeg",
  "file_filename": "image.jpg"
}
```

#### Delete Session

```http
DELETE /api/session/{tenant_id}
Authorization: Bearer {NODE_INTERNAL_TOKEN}
```

### 🖼️ Screenshots

> Add screenshots to the `screenshots/` folder and update the section below.

| DB Connections | Message Queue |
|----------------|---------------|
| ![connections](screenshots/connections.png) | ![messages](screenshots/messages.png) |

---

## 🛠️ Tech Stack

| Technology | Version |
|-----------|---------|
| Laravel | 12.x |
| Filament | 5.x |
| PHP | 8.2+ |
| Spatie Permission | 7.x |
| Stancl Tenancy | 3.x |

---

## 📄 License / Lisans

MIT License — [LICENSE](LICENSE)

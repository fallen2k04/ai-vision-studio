# 🤖 AI Vision Studio

> Hệ thống web phân tích ảnh bằng AI — OCR nhận dạng văn bản & nhận diện cảnh quan tự động.

---

## 🛠 Công Nghệ Sử Dụng

| Lớp | Công nghệ | Phiên bản |
|-----|-----------|-----------|
| **Backend** | Laravel | 12.x |
| **Ngôn ngữ** | PHP | 8.2+ |
| **Database** | MySQL | 8.0+ |
| **Frontend** | Tailwind CSS | 4.x (CDN) |
| **Frontend JS** | Alpine.js | 3.x |
| **Template** | Blade Templates | — |
| **OCR Engine** | Tesseract OCR | 5.x |
| **AI Vision** | Google Cloud Vision API | v1 |
| **Export PDF** | jsPDF | 2.5.x |
| **HTTP Client** | Guzzle HTTP | 7.x |
| **Storage** | Laravel Filesystem (local) | — |
| **Font** | Inter (Google Fonts) | — |

---

## 📋 Yêu Cầu Hệ Thống

### Bắt buộc
- **PHP** >= 8.2 với các extension:
  - `pdo_mysql`
  - `mbstring`
  - `openssl`
  - `fileinfo`
  - `gd` hoặc `imagick` (xử lý ảnh)
  - `curl`
  - `zip`
- **Composer** >= 2.x
- **MySQL** >= 8.0 (chạy trên port **3307**)
- **XAMPP** >= 8.2 hoặc Laravel Herd

### Tuỳ chọn (để có kết quả AI thực tế)
- **Tesseract OCR** >= 5.0 — nhận dạng văn bản thực tế
- **Google Cloud Vision API Key** — nhận diện cảnh quan thực tế

> ⚠️ Nếu không cài Tesseract hoặc không có Google API Key, hệ thống sẽ tự động chạy ở **Demo Mode** với dữ liệu mẫu.

---

## 📦 Cài Đặt

### Bước 1 — Cài Composer (nếu chưa có)

```bash
# Windows (dùng XAMPP)
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php -r "unlink('composer-setup.php');"
# Chạy bằng: php composer.phar <command>
```

### Bước 2 — Clone hoặc Tạo Project

```bash
# Clone từ Git
git clone <your-repo-url> ai-vision-studio
cd ai-vision-studio

# Hoặc tạo mới (đã có sẵn tại d:\2\ai-vision-studio)
cd d:\2\ai-vision-studio
```

### Bước 3 — Cài Dependencies PHP

```bash
composer install
# Hoặc nếu dùng php composer.phar:
php C:\xampp\php\composer.phar install
```

### Bước 4 — Cấu Hình Environment

```bash
cp .env.example .env
php artisan key:generate
```

Mở file `.env` và chỉnh sửa:

```env
APP_NAME="AI Vision Studio"
APP_URL=http://localhost:8000

# MySQL — port 3307 (XAMPP mặc định tuỳ chỉnh)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=ai_vision_studio
DB_USERNAME=root
DB_PASSWORD=

# Google Vision API (tuỳ chọn)
GOOGLE_VISION_API_KEY=your_key_here
```

### Bước 5 — Tạo Database MySQL

```bash
# Dùng MySQL CLI
mysql -u root -P 3307 --protocol=TCP -e "CREATE DATABASE IF NOT EXISTS ai_vision_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Hoặc mở phpMyAdmin tại http://localhost/phpmyadmin
# Tạo database tên: ai_vision_studio
```

### Bước 6 — Chạy Migration

```bash
php artisan migrate
```

Kết quả mong đợi:
```
  create_users_table .................... DONE
  create_cache_table .................... DONE
  create_jobs_table ..................... DONE
  create_image_analyses_table ........... DONE
```

### Bước 7 — Tạo Storage Link

```bash
php artisan storage:link
```

> Lệnh này tạo symlink từ `public/storage` → `storage/app/public` để phục vụ file ảnh.

### Bước 8 — Khởi Động Server

```bash
php artisan serve --port=8000
```

✅ Truy cập: **http://127.0.0.1:8000**

---

## 🔍 Cài Tesseract OCR (để OCR thực tế)

### Windows
1. Download tại: https://github.com/UB-Mannheim/tesseract/wiki
2. Chạy file `.exe` cài đặt
3. **Quan trọng**: Trong bước chọn component, tick chọn ngôn ngữ **Vietnamese**
4. Cài vào đường dẫn mặc định: `C:\Program Files\Tesseract-OCR\`
5. Thêm vào PATH (tuỳ chọn):
   ```
   C:\Program Files\Tesseract-OCR\
   ```

### Ubuntu / Debian
```bash
sudo apt update
sudo apt install tesseract-ocr tesseract-ocr-vie tesseract-ocr-eng
```

### macOS
```bash
brew install tesseract
brew install tesseract-lang  # Cài thêm ngôn ngữ
```

### Kiểm tra
```bash
tesseract --version
tesseract --list-langs  # Phải có "vie" và "eng"
```

---

## 🌐 Cài Google Cloud Vision API (để nhận diện cảnh quan thực tế)

1. Truy cập: https://console.cloud.google.com
2. Tạo project mới hoặc chọn project có sẵn
3. Vào **APIs & Services** → **Enable APIs** → Tìm **Cloud Vision API** → Enable
4. Vào **APIs & Services** → **Credentials** → **Create Credentials** → **API Key**
5. Copy API Key và thêm vào `.env`:
   ```env
   GOOGLE_VISION_API_KEY=AIzaSy...your_key_here
   ```

---

## 🗄 Cấu Trúc Database

### Bảng `image_analyses`

| Cột | Kiểu | Mô tả |
|-----|------|--------|
| `id` | bigint PK | ID tự tăng |
| `original_filename` | varchar | Tên file gốc |
| `stored_filename` | varchar | Tên file lưu (UUID) |
| `file_path` | varchar | Đường dẫn trong storage |
| `file_size` | int | Kích thước (bytes) |
| `mime_type` | varchar | image/jpeg, image/png... |
| `ocr_text` | longtext | Văn bản trích xuất |
| `ocr_language` | varchar | vie, eng, vie+eng |
| `ocr_confidence` | float | Độ tin cậy OCR (0-100%) |
| `landscape_label` | varchar | Biển, núi, rừng... |
| `landscape_confidence` | float | Độ tin cậy (0-100%) |
| `landscape_descriptions` | json | Danh sách nhãn chi tiết |
| `status` | enum | pending/processing/completed/failed |
| `error_message` | text | Lỗi nếu có |
| `ip_address` | varchar | IP người dùng |
| `created_at` | timestamp | Thời gian tạo |

---

## 🔌 API Endpoints

| Method | Endpoint | Mô tả |
|--------|----------|--------|
| `POST` | `/api/upload-image` | Upload ảnh lên server |
| `POST` | `/api/analyze` | Chạy OCR + nhận diện cảnh quan |
| `GET` | `/api/history` | Lấy lịch sử (có filter + phân trang) |
| `GET` | `/api/analysis/{id}` | Chi tiết một bản ghi |
| `DELETE` | `/api/analysis/{id}` | Xoá bản ghi và file ảnh |
| `GET` | `/export/txt/{id}` | Export kết quả ra file TXT |

---

## ✅ Tính Năng

- ✅ Upload ảnh drag & drop hoặc click chọn
- ✅ OCR đa ngôn ngữ (Tiếng Việt, English, Việt + English)
- ✅ Nhận diện cảnh quan AI (biển, núi, rừng, thành phố...)
- ✅ Hiển thị độ tin cậy % cho từng kết quả
- ✅ Export kết quả ra TXT và PDF
- ✅ Dark mode / Light mode toggle
- ✅ Lịch sử phân tích với phân trang và tìm kiếm
- ✅ Modal xem chi tiết từng bản ghi
- ✅ Loading animation (dots) khi AI xử lý
- ✅ Toast notifications (success/error/info)
- ✅ Responsive layout (sidebar + main content)
- ✅ Validate và bảo mật file upload (MIME check thực tế)
- ✅ Demo mode khi chưa cài Tesseract / chưa có API Key

---

## 📁 Cấu Trúc Project

```
ai-vision-studio/
├── app/
│   ├── Http/Controllers/
│   │   └── ImageController.php        # Upload, analyze, history, export
│   ├── Models/
│   │   └── ImageAnalysis.php          # Model với accessors & scopes
│   └── Services/
│       ├── OcrService.php             # Tesseract OCR + Mock fallback
│       └── LandscapeService.php       # Google Vision + Mock fallback
├── database/
│   └── migrations/
│       └── ..._create_image_analyses_table.php
├── resources/views/
│   ├── layouts/app.blade.php          # Layout chính (sidebar, dark mode, toast)
│   ├── dashboard.blade.php            # Trang upload & kết quả
│   └── history.blade.php             # Lịch sử phân tích
├── routes/
│   └── web.php                        # Web routes + API routes
├── storage/app/public/uploads/        # Thư mục lưu ảnh upload
└── .env                               # Cấu hình môi trường
```

---

## 🚀 Deploy VPS (Production)

```bash
# 1. Clone project
git clone <repo> /var/www/ai-vision-studio
cd /var/www/ai-vision-studio

# 2. Cài dependencies (không có dev packages)
composer install --no-dev --optimize-autoloader

# 3. Cấu hình .env production
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# 4. Chạy migration
php artisan migrate --force

# 5. Storage link
php artisan storage:link

# 6. Tối ưu cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Set quyền thư mục
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 8. Cài Tesseract
sudo apt install tesseract-ocr tesseract-ocr-vie

# 9. Nginx config — trỏ root vào /var/www/ai-vision-studio/public
```

---

## 💡 Gợi Ý Cải Tiến

| Tính năng | Công nghệ đề xuất |
|-----------|-------------------|
| Xử lý ảnh nền (không block UI) | Laravel Queue + Redis |
| Cập nhật tiến trình real-time | Pusher / Laravel Echo WebSocket |
| Upload nhiều ảnh cùng lúc | Multiple file input + batch queue |
| Xác thực người dùng | Laravel Sanctum / Breeze |
| Lưu ảnh cloud | AWS S3 / Cloudflare R2 |
| Tăng độ chính xác OCR | Image preprocessing (sharpen, contrast) |

---

> **AI Vision Studio** — Built with ❤️ using Laravel 12 + Alpine.js + Tailwind CSS 4
> Powered by Tesseract OCR & Google Cloud Vision API

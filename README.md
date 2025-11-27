# StokPro - Depo Envanter ve Stok Yönetim Sistemi

Modern, responsive ve kullanıcı dostu bir depo envanter ve stok yönetim sistemi.

## 📋 Özellikler

### Ana Özellikler
- ✅ Ürün yönetimi (CRUD işlemleri)
- ✅ Kategori ve tedarikçi yönetimi
- ✅ Stok giriş/çıkış takibi
- ✅ Kritik stok uyarıları
- ✅ Dashboard ve istatistikler
- ✅ Grafiksel raporlama (Chart.js)
- ✅ Dark/Light tema desteği
- ✅ Responsive tasarım (Mobile-first)
- ✅ RESTful API desteği
- ✅ CSV export fonksiyonları

### Güvenlik
- 🔒 CSRF token koruması
- 🔒 XSS koruması
- 🔒 SQL Injection koruması (Prepared Statements)
- 🔒 Şifre hashleme (password_hash)
- 🔒 Session yönetimi
- 🔒 Giriş denemesi limiti

## 🛠️ Teknolojiler

- **Backend:** PHP 8+
- **Veritabanı:** MySQL
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Grafikler:** Chart.js
- **UI:** Custom CSS (Utility-based yaklaşım)

## 📦 Kurulum

### Gereksinimler
- PHP 8.0+
- MySQL 5.7+ veya MariaDB 10.3+
- Apache/Nginx web sunucusu
- PDO MySQL extension

### Adımlar

1. **Dosyaları yükleyin:**
   ```bash
   git clone https://github.com/username/stokpro.git
   cd stokpro
   ```

2. **Veritabanını oluşturun:**
   ```bash
   mysql -u root -p < install/schema.sql
   ```

3. **Veritabanı bağlantısını yapılandırın:**
   `db.php` dosyasında aşağıdaki değişkenleri güncelleyin:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'stok_yonetim');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Logs klasörü için yazma izni verin:**
   ```bash
   mkdir -p logs
   chmod 755 logs
   ```

5. **Web sunucusunu yapılandırın:**
   Document root'u proje klasörüne yönlendirin.

6. **Admin paneline giriş yapın:**
   ```
   URL: http://localhost/admin/login.php
   Kullanıcı: admin
   Şifre: admin123
   ```

## 📁 Proje Yapısı

```
stokpro/
├── admin/                  # Admin panel sayfaları
│   ├── layout/            # Header, sidebar, topbar
│   ├── login.php
│   ├── dashboard.php
│   ├── products.php
│   ├── categories.php
│   ├── suppliers.php
│   ├── stock-movements.php
│   ├── users.php
│   └── settings.php
├── api/                    # RESTful API endpoints
│   ├── products.php
│   ├── stock.php
│   └── export.php
├── assets/
│   ├── css/               # Stil dosyaları
│   ├── js/                # JavaScript dosyaları
│   └── img/               # Görseller
├── install/
│   └── schema.sql         # Veritabanı şeması
├── logs/                   # Error logları
├── db.php                  # Veritabanı bağlantısı
├── index.php              # Public ürün kataloğu
├── product.php            # Ürün detay sayfası
└── README.md
```

## 🔌 API Kullanımı

### Endpoints

| Method | Endpoint | Açıklama |
|--------|----------|----------|
| GET | `/api/products.php` | Ürün listesi |
| GET | `/api/products.php/{id}` | Tek ürün |
| POST | `/api/products.php` | Yeni ürün ekle |
| PUT | `/api/products.php/{id}` | Ürün güncelle |
| DELETE | `/api/products.php/{id}` | Ürün sil |
| GET | `/api/stock.php` | Stok hareketleri |
| POST | `/api/stock.php/add` | Stok girişi |
| POST | `/api/stock.php/remove` | Stok çıkışı |

### Kimlik Doğrulama
API istekleri için `X-API-Token` header'ı gereklidir.

```bash
curl -X GET "http://localhost/api/products.php" \
  -H "X-API-Token: your-api-token"
```

## 🎨 Tema Özelleştirme

CSS değişkenleri ile tema renklerini değiştirebilirsiniz:

```css
:root {
    --accent: #6366f1;        /* Ana renk */
    --bg: #f8fafc;            /* Arkaplan */
    --card: #ffffff;          /* Kart arkaplanı */
    --text: #1e293b;          /* Metin rengi */
    --success: #22c55e;       /* Başarı */
    --warning: #f59e0b;       /* Uyarı */
    --danger: #ef4444;        /* Tehlike */
}
```

## 📊 Veritabanı Tabloları

- `admins` - Yönetici kullanıcıları
- `categories` - Ürün kategorileri
- `suppliers` - Tedarikçiler
- `products` - Ürünler
- `stock_movements` - Stok hareketleri
- `activity_logs` - Aktivite logları
- `settings` - Sistem ayarları
- `api_tokens` - API erişim tokenları

## 🔧 Yapılandırma

### Ayarlar Sayfasından
- Şirket adı
- Para birimi
- KDV oranı
- Düşük stok eşiği
- Sayfa başına öğe sayısı
- Tarih formatı

### db.php Dosyasından
- Veritabanı bağlantı bilgileri
- Uygulama sabitleri
- Zaman dilimi

## 📝 Lisans

Bu proje MIT lisansı altında lisanslanmıştır.

## 👨‍💻 Geliştirici

Aldal Ajans - Modern web çözümleri

---

**Not:** Üretim ortamında kullanmadan önce:
1. Varsayılan admin şifresini değiştirin
2. HTTPS kullanın
3. Hata gösterimini kapatın (`display_errors = 0`)
4. Güvenlik duvarı kurallarını yapılandırın


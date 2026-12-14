# RKS kartochkalar serveri (Laravel)

Ekskavator, sort va samosval (garaj) kartochkalarini chop etish hamda **raqam → ArUco marker ID** jadvalini yuritish uchun alohida veb-ilova.
Kamera kompyuteridagi veb-ilova (`rks_recorder`) jadvalni shu serverdan o'zi olib turadi.

| Qism | Manzil | Kirish |
|---|---|---|
| Chop etish (ro'yxat, oldindan ko'rish, chop etish) | `/` | **login shart emas** |
| Raqamlarni boshqarish (qo'shish, faol / zaxira / olib tashlash) | `/admin` | **login kerak** |
| Foydalanuvchilar (login va parol yaratish, almashtirish, o'chirish) | `/admin/foydalanuvchilar` | **faqat `admin` logini** |
| Kamera veb-ilovasi uchun jadval | `/api/v1/jadval` | `Authorization: Bearer <RKS_API_TOKEN>` |
| Server ishlayaptimi | `/up` | ochiq |

Ma'lumot faqat bir yo'nalishda oqadi: kamera kompyuteri serverdan **o'qiydi**. Server kamera kompyuterida hech narsa bajara olmaydi.

---

## 1. Talablar

- **PHP 8.3 yoki yangiroq** (Laravel 13), kengaytmalar: `pdo_sqlite` (yoki `pdo_mysql`), `mbstring`, `openssl`, `ctype`, `fileinfo`, `tokenizer`, `xml`, `curl`.
- **Composer** — faqat bir marta, kutubxonalarni (`vendor`) yuklab olish uchun.
- Veb-server: Apache, nginx yoki IIS. Sinov uchun `php artisan serve` ham yetadi.
- Ma'lumotlar bazasi: odatiy holatda **SQLite** (alohida server kerak emas). Xohlasangiz MySQL.

## 2. O'rnatish

### 2.1 Kutubxonalarni yuklash (internet bor kompyuterda)

Server internetga chiqmasa, bu qadamni internet bor kompyuterda bajaring va papkani to'liq (`vendor` bilan) serverga ko'chiring:

```
cd rks-kartochka
composer install --no-dev --optimize-autoloader
```

### 2.2 Serverda sozlash

```
cd rks-kartochka
copy .env.example .env              (Linux: cp .env.example .env)
php artisan key:generate
```

SQLite bazasi faylini yarating (bo'sh fayl):

```
type nul > database\database.sqlite      (Linux: touch database/database.sqlite)
```

Jadvallarni yaratib, boshlang'ich ma'lumotni yuklang:

```
php artisan migrate --force --seed
```

Bu `database/data/boshlangich.json` dagi 1020 ta raqamni yuklaydi (2026-12-14 holati, marker ID lar kamera kompyuteridagidek):

| Tur | Faol | Zaxira | Olib tashlangan |
|---|---|---|---|
| Ekskavator | 16 | 83 | 0 |
| Sort | 7 | 13 | 0 |
| Garaj | 54 | 846 | 1 (63) |

`admin` foydalanuvchisini yarating (parol so'raladi). Qolganlarga login va parolni `admin` saytning o'zida, `/admin/foydalanuvchilar` da yaratadi:

```
php artisan rks:foydalanuvchi admin --ism="Familiya Ism"
```

Kamera veb-ilovasi uchun API token yarating (`.env` ga yoziladi va ekranga chiqadi):

```
php artisan rks:token
```

Ishlab chiqarishda tezlashtirish:

```
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 2.3 Veb-server

Veb-server **`public`** papkasiga qaratilishi kerak (loyiha ildiziga emas!).

- **Apache:** `DocumentRoot .../rks-kartochka/public`, `AllowOverride All` (`public/.htaccess` bor).
- **nginx:**
  ```
  root /var/www/rks-kartochka/public;
  index index.php;
  location / { try_files $uri $uri/ /index.php?$query_string; }
  location ~ \.php$ { include fastcgi_params; fastcgi_pass unix:/run/php/php8.3-fpm.sock;
                      fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; }
  ```
- **IIS (Windows):** IIS da **CGI** va **Management Scripts and Tools** qismlari, **URL Rewrite** moduli va PHP (`php-cgi.exe` bilan) kerak. Keyin administrator PowerShell da loyiha papkasidan:
  ```
  powershell -ExecutionPolicy Bypass -File .\iis-ornatish.ps1 -PhpDir C:\php -Port 80
  ```
  Skript 2.2-bo'limdagi qadamlarni (foydalanuvchi yaratishdan tashqari), IIS sayti, papka ruxsatlari va firewall qoidasini o'zi sozlaydi hamda saytni tekshiradi.
- **Tez sinov:** `php artisan serve --host=0.0.0.0 --port=8000` → `http://<server-IP>:8000`

Veb-server foydalanuvchisi `storage`, `bootstrap/cache` va `database` papkalariga **yoza olishi** kerak.

## 3. Kamera kompyuterini ulash

Kamera kompyuteridagi `rks_recorder\config.json` da (veb-ilova **to'xtatilgan** holda tahrirlang):

```json
"kartochka_server": "http://<server-IP>",
"kartochka_token": "<rks:token chiqargan token>",
"kartochka_sinx_sek": 120
```

`start.bat` bilan qayta ishga tushiring. Oynada shu qatorlar chiqadi:

```
Kartochka jadvali markaziy serverdan olinadi: http://<server-IP> (har 120 s)
Kartochka jadvali serverdan yangilandi (versiya ...): ekskavator 99, sort 20, garaj 900
```

Shundan keyin:
- 8080 dagi **Kartochkalar** tabida "Raqamlar markaziy serverda boshqariladi" degan yozuv chiqadi, mahalliy qo'shish va olib tashlash o'chadi. **⟳ Hozir yangilash** tugmasi bor.
- Serverda qo'shilgan **faol** raqam ko'pi bilan 2 daqiqada `spravochnik.json` ga tushadi. `6_oquvchi` uni o'zi qayta o'qiydi.
- Server ishlamay qolsa, kamera kompyuteri **oxirgi olingan nusxa** bilan ishlashda davom etadi.
- 8081 dagi eski chop etish sahifasi kerak bo'lmasa: `"kartochka_port": 0`.
- `kartochka_server` ni bo'sh qoldirsangiz, avvalgidek hammasi kamera kompyuterida yuritiladi.

## 4. Holatlar va qoidalar

| Holat | Ma'nosi |
|---|---|
| **faol** | Haqiqiy raqam. Kamera spravochnikiga kiradi, o'qilgan raqam shu ro'yxat bilan tekshiriladi |
| **zaxira** | Oldindan yaratilgan (ekskavator 1–99, sort 1–20, garaj 100–999). Chop etish mumkin, spravochnikka kirmaydi |
| **olib** | Ro'yxatlarda ko'rinmaydi, marker ID si band qoladi |

- Marker ID bir marta beriladi va **hech qachon o'zgarmaydi**. Kartochka qayta bosilmaydi.
- Yangi raqam `/admin` da qo'shilsa, eng kichik bo'sh ID oladi. Sort N, agar N < 50 bo'lsa, ID N ni oladi. 4×4 da ID 124 berilmaydi (u ko'zguda 70 ga aylanadi).
- Faol raqam "olib tashlangan" qilinsa, kamera spravochnikidan **o'chirilmaydi**. Bu o'qish tarixini va tekshiruvni buzmaslik uchun qilingan.
- Raqamlarda harf bo'lishi mumkin: `25е` → `25E` (kirillcha o'xshash harflar lotinga o'giriladi), `25г` → `25Г`.
- Lug'atlar avtomatik tanlanadi:
  - ekskavator va sort: `DICT_4X4_50` → `_250`;
  - garaj: `DICT_5X5_100` → `_250` → `_1000`.
  Kichik lug'at kattasining boshlang'ich qismi bo'lgani uchun eski kartochkalar yaroqli qoladi.

## 5. Buyruqlar

| Buyruq | Vazifasi |
|---|---|
| `php artisan rks:foydalanuvchi <login>` | Mutaxassis yaratish yoki parolini almashtirish |
| `php artisan rks:foydalanuvchi <login> --ochir` | Mutaxassisni o'chirish |
| `php artisan rks:token` | Yangi API token (kamera `config.json` ini ham yangilang) |
| `php artisan rks:import spravochnik.json kartochka_royxat.json --majburiy` | Jadvalni kamera kompyuteridagi joriy fayllardan **qayta** yuklash (serverdagi o'zgarishlar o'chadi!) |

`rks:import` faqat bir holatda kerak: server ishga tushgunga qadar kamera kompyuterida (8080) yangi raqam qo'shilgan bo'lsa. Ikkala faylni kamera kompyuteridan olib ishlating.

## 6. Zaxira nusxa

Barcha ma'lumot bitta faylda: `database/database.sqlite`. Uni muntazam nusxalang.
Kamera kompyuterida ham to'liq nusxa bor: `spravochnik.json` → `marker_jadval`.

## 7. API

`GET /api/v1/jadval`, sarlavha: `Authorization: Bearer <token>`

```json
{
  "versiya": "6f323eabdc002f77",
  "vaqt": "2026-12-14 09:10:31",
  "lugat": {"ekskavator": "DICT_4X4_250", "sort": "DICT_4X4_50", "garaj": "DICT_5X5_1000"},
  "raqamlar": {
    "ekskavator": [{"raqam": "54", "marker": 19, "holat": "faol"}],
    "sort":       [{"raqam": "6",  "marker": 6,  "holat": "faol"}],
    "garaj":      [{"raqam": "690","marker": 47, "holat": "faol"}]
  }
}
```

`versiya` jadval o'zgargandagina o'zgaradi. Kamera kompyuteri faqat versiya yangi bo'lsa yozadi.

## 8. Tuzilma

```
app/Rks/Kartochka.php        raqam tekshiruvi, lug'at, SVG chizish (kamera tomonidagi kartochka_lib.py bilan bir xil)
app/Rks/Aruco.php            OpenCV DICT_4X4_250 va DICT_5X5_1000 jadvallari
app/Rks/RaqamXizmati.php     qo'shish, holat, ro'yxat, API jadvali
app/Rks/Import.php           spravochnik.json + kartochka_royxat.json → jadval
app/Http/Controllers/        ChopController (ochiq), AdminController (login), AuthController, Api/JadvalController
resources/views/             layout, chop, admin, login
database/data/boshlangich.json  boshlang'ich jadval
```

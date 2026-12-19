# Micro-SaaS Invoice Generator

> Thai-first invoicing SaaS for freelancers and small businesses — automatic VAT 7% and withholding tax, bilingual Thai/English PDFs, and share links with view tracking.

ระบบออกใบแจ้งหนี้และใบกำกับภาษีสำหรับฟรีแลนซ์และ SME ไทย คำนวณ VAT และภาษีหัก ณ ที่จ่ายถูกต้องตามกฎหมาย ออก PDF สองภาษาได้ในใบเดียว ไม่ต้องใช้ Excel template ที่คำนวณผิดบ่อยอีกต่อไป

## ฟีเจอร์หลัก

- **Tax engine** คำนวณ VAT 7% (ทั้งแบบราคารวมและไม่รวม VAT), ภาษีหัก ณ ที่จ่าย (1%, 3%, 5%), ส่วนลดรายบรรทัดและส่วนลดท้ายบิล
- **PDF สองภาษา** ไทย + อังกฤษในใบเดียว มี 5 template (Modern, Classic, Minimal, Corporate, Creative) render ด้วย headless Chrome ทำให้ฟอนต์ไทยแสดงผลถูกต้อง
- **ค้นหาข้อมูลบริษัทจากเลขนิติบุคคล** ผ่าน DBD Open API ไม่ต้องพิมพ์ชื่อและที่อยู่ลูกค้าซ้ำ
- **AI autofill** แนะนำรายการสินค้า/บริการจากประวัติการออกใบแจ้งหนี้ (Claude API)
- **Share link + viewed tracking** ส่งลิงก์ให้ลูกค้าเปิดดู และรู้ว่าลูกค้าเปิดแล้วหรือยัง
- **สถานะใบแจ้งหนี้** draft → sent → viewed → paid (หรือ cancelled) พร้อมเปลี่ยนเป็น overdue อัตโนมัติทุกวัน และบันทึก activity log
- **จัดการลูกค้าและสินค้า** พร้อมเลขที่เอกสารแบบ running number ตาม prefix ของบริษัท
- **Dashboard** สรุปยอดขายและสถานะใบแจ้งหนี้
- **Subscription billing** ผ่าน Omise (แผน Free / Pro / Business)
- **Demo account** กดปุ่ม "ลอง Demo" เพื่อทดลองใช้ด้วยข้อมูลตัวอย่างโดยไม่ต้องสมัคร บัญชี demo ถูกลบอัตโนมัติหลัง 24 ชั่วโมง

## แผนราคา

| แผน | ราคา/เดือน | Invoice/เดือน | Templates | AI + Tracking | Users |
|---|---|---|---|---|---|
| Free | ฿0 | 5 | 1 | – | 1 |
| Pro | ฿199 | ไม่จำกัด | 5 + โลโก้ | ✓ | 1 |
| Business | ฿499 | ไม่จำกัด | 5 + custom | ✓ | 3 |

## Tech stack

| Layer | ที่ใช้ |
|---|---|
| Backend | Laravel 12, PHP 8.2+, Sanctum, Socialite (Google login), Horizon |
| Frontend | Vue 3, Inertia.js, Tailwind CSS, Chart.js |
| PDF | Spatie Browsershot + Puppeteer (headless Chrome) |
| Storage | Spatie Media Library, S3-compatible storage (Cloudflare R2) |
| Data | MySQL 8, Redis (queue และ cache) |
| External | Claude API, Omise, DBD Open API, Resend |
| Tooling | PHPUnit, PHPStan/Larastan, Pint, Laravel Sail, Azure Pipelines |

## เริ่มต้นใช้งาน (local)

### สิ่งที่ต้องมี

- PHP 8.2+ และ Composer
- Node.js 20+ และ npm (Puppeteer ต้องใช้ Node ในการสร้าง PDF)
- MySQL 8 หรือ SQLite, Redis

### ติดตั้ง

```bash
git clone https://github.com/Sakeerin/micro-saas-invoice-generator.git
cd micro-saas-invoice-generator

composer setup   # install dependencies, สร้าง .env, generate key, migrate, build assets
composer dev     # รัน server, queue worker, log viewer และ Vite พร้อมกัน
```

เปิด http://localhost:8000 แล้วกดปุ่ม "ลอง Demo" เพื่อดูระบบพร้อมข้อมูลตัวอย่าง

### ใช้ Docker (Laravel Sail)

```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install && ./vendor/bin/sail npm run dev
```

### Environment variables

นอกจากค่ามาตรฐานของ Laravel (`APP_*`, `DB_*`, `REDIS_*`, `MAIL_*`, `AWS_*`) ให้ตั้งค่าต่อไปนี้ใน `.env` ตามฟีเจอร์ที่ต้องการใช้

| ตัวแปร | ใช้กับ |
|---|---|
| `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL` | AI autofill |
| `OMISE_PUBLIC_KEY`, `OMISE_SECRET_KEY`, `OMISE_WEBHOOK_SECRET` | Subscription billing |
| `DBD_API_KEY`, `DBD_API_URL` | ค้นหาข้อมูลบริษัทจากเลขนิติบุคคล |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URL` | Login ด้วย Google |
| `RESEND_API_KEY` | ส่งอีเมลใบแจ้งหนี้ |
| `BROWSERSHOT_NODE_BINARY`, `BROWSERSHOT_NPM_BINARY`, `BROWSERSHOT_CHROME_BINARY` | path ของ Node, npm และ Chrome สำหรับสร้าง PDF (ถ้าไม่อยู่ที่ค่า default) |

ฟีเจอร์ที่ไม่ได้ตั้งค่า key ไว้จะถูกข้ามไป เช่น ถ้าไม่มี `DBD_API_KEY` ระบบจะไม่ค้นหาข้อมูลบริษัทให้ ใน environment `local` สามารถทดสอบการค้นหาด้วยเลข `0000000000001` ได้

### Scheduler และ queue

- การสร้าง PDF และส่งอีเมลทำงานผ่าน queue ต้องรัน `php artisan queue:work` (หรือ `php artisan horizon` บน production)
- ต้องตั้ง cron ให้เรียก `php artisan schedule:run` ทุกนาที เพื่อให้งานตามเวลาทำงาน:
  - `invoices:check-overdue` ทุกวันเวลา 00:01 เปลี่ยนใบแจ้งหนี้ที่เลยกำหนดเป็น overdue
  - `model:prune` ทุกชั่วโมง ลบบัญชี demo ที่เก่ากว่า 24 ชั่วโมงพร้อมข้อมูลทั้งหมด

## Testing

```bash
composer test                 # PHPUnit
./vendor/bin/phpstan analyse  # static analysis
./vendor/bin/pint             # code style
```

## โครงสร้างที่สำคัญ

```
app/Services/
  TaxEngineService.php     คำนวณ VAT / WHT / ส่วนลด
  InvoicePdfService.php    HTML → PDF ด้วย Browsershot
  DbtLookupService.php     ค้นหาบริษัทจาก DBD
  AiAutofillService.php    แนะนำ line items ด้วย Claude
  OmiseService.php         subscription billing
resources/views/pdf/templates/   template PDF ทั้ง 5 แบบ
resources/js/Pages/              หน้า Vue (Invoices, Clients, Products, Settings, Dashboard)
```

แผนการพัฒนาและรายละเอียดการออกแบบทั้งหมดอยู่ใน [implementation-plan.md](implementation-plan.md)

## ข้อจำกัดความรับผิดชอบ

ระบบนี้ช่วยคำนวณภาษีตามหลักเกณฑ์ทั่วไปของกรมสรรพากร แต่ไม่ใช่คำแนะนำทางภาษีหรือกฎหมาย กรณีที่ซับซ้อนควรตรวจสอบกับนักบัญชีหรือผู้เชี่ยวชาญ

## License

Proprietary — สงวนสิทธิ์ทั้งหมด เผยแพร่ซอร์สโค้ดเพื่อให้อ่านและประเมินเท่านั้น ห้ามนำไปใช้ แก้ไข เผยแพร่ หรือเปิดให้บริการโดยไม่ได้รับอนุญาตเป็นลายลักษณ์อักษร ดูรายละเอียดใน [LICENSE](LICENSE)

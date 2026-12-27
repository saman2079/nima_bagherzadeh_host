# سایت نیما باقرزاده (نسخه‌ی هاست: PHP + MySQL)

همان سایت [نسخه‌ی Next.js](https://github.com/saman2079/nima_bagherzadeh)، بازنویسی‌شده برای هاست DirectAdmin بدون Node.js.

## راه‌اندازی دیپلوی (فقط یک بار)

هر بار که کد روی `main` برود، GitHub Actions آن را روی هاست آپلود می‌کند.

### ۱. ساب‌دامین تست

در DirectAdmin از بخش **Subdomain Management** ساب‌دامین `test` را بساز و برایش SSL رایگان را فعال کن.

بعد در **File Manager** ببین پوشه‌اش کجاست. معمولاً این است:
`domains/<دامنه>/public_html/test`

### ۲. اکانت FTP

بهتر است یک اکانت FTP جدا بسازی که پوشه‌ی ریشه‌اش `domains/<دامنه>` باشد (نه کل اکانت هاست).

### ۳. تنظیمات GitHub

در ریپو: **Settings → Secrets and variables → Actions**

تب **Secrets**:

| اسم | مقدار |
| --- | --- |
| `FTP_HOST` | آدرس FTP، ترجیحاً همان اسم سروری که گواهی SSL دارد |
| `FTP_USER` | نام کاربری FTP |
| `FTP_PASSWORD` | رمز FTP |

تب **Variables** (مسیرها نسبت به ریشه‌ی همان اکانت FTP):

| اسم | مقدار |
| --- | --- |
| `FTP_APP_DIR` | `nima_app` |
| `FTP_PUBLIC_DIR` | `public_html/test` |

رمز را هیچ‌وقت داخل کد یا چت نگذار.

### ۴. اجرا

تب **Actions → Deploy to host → Run workflow**. بعد `https://test.<دامنه>` را باز کن.
آدرس `https://test.<دامنه>/health` باید صفحه‌ی «سلام» با نسخه‌ی PHP را نشان بدهد.
(خود سایت بعد از راه‌اندازی دیتابیس، پایین‌تر، بالا می‌آید.)

## راه‌اندازی دیتابیس (فقط یک بار)

1. در DirectAdmin از **MySQL Management** یک دیتابیس و کاربرش را بساز. (تست باید دیتابیس جدا از سایت اصلی داشته باشد.)
2. در **File Manager** برو به `nima_app`، از `config.example.php` یک کپی به اسم `config.php` بساز.
3. داخلش اسم دیتابیس، کاربر و رمز را بنویس. برای `setup_key` یک متن تصادفی حداقل ۱۶ حرفی بگذار.
4. در مرورگر [خروجی سایت فعلی](https://nima-bagherzadeh.vercel.app/api/public/content) را باز کن و با اسم `content.json` ذخیره کن.
5. برو به `https://test.<دامنه>/setup`، کلید را بزن، فایل را انتخاب کن و «اجرا» را بزن.
برای ساخت حساب پنل، در همان فرم ایمیل و رمز (حداقل ۱۲ کاراکتر) را هم بنویس. بعد پنل در `/admin` باز می‌شود.
اگر رمز را فراموش کردی، دوباره `setup_key` را بگذار و همان ایمیل را با رمز جدید بفرست.

6. بعد از موفقیت، `setup_key` را در `config.php` خالی کن: `''`. صفحه‌ی `/setup` غیرفعال می‌شود.

فقط محتوای منتشرشده منتقل می‌شود؛ پیش‌نویس‌ها، ویدیوهای مخفی و حساب ادمین نه.
فایل‌های عکس و ویدیو فعلاً روی همان سرور قبلی می‌مانند (مرحله‌ی ۶).

## اگر خطا داد

| خطا | معنی |
| --- | --- |
| Timeout یا Connection refused | احتمالاً هاست IP خارج از ایران (سرورهای GitHub) را بسته |
| Certificate verification | `FTP_HOST` با گواهی SSL سرور یکی نیست؛ از پشتیبانی هاست اسم سرور را بپرس |
| Login incorrect | نام کاربری یا رمز FTP |
| `Application folder not found` در سایت | `FTP_APP_DIR` جای درستی نیست؛ باید بیرون از `public_html` و بالای پوشه‌ی ساب‌دامین باشد |

## ساختار

| پوشه | روی هاست | کار |
| --- | --- | --- |
| `public/` | پوشه‌ی وب (`public_html/test`) | فقط `index.php` و فایل‌های استاتیک |
| `styles/` | آپلود نمی‌شود | منبع CSS؛ در GitHub Actions ساخته می‌شود |
| `app/` | `nima_app` (بیرون از وب) | کد PHP، صفحه‌ها، تنظیمات |

## اجرا روی کامپیوتر خودت

**یک بار نصب کن:** [Git](https://git-scm.com/downloads)، [Node.js](https://nodejs.org) (نسخه‌ی ۲۰ به بالا) و
[XAMPP](https://www.apachefriends.org) (PHP و MySQL را با هم دارد).

بعد XAMPP Control Panel را باز کن و فقط جلوی **MySQL** دکمه‌ی **Start** را بزن، و در ترمینال:

```bash
git clone https://github.com/saman2079/nima_bagherzadeh_host
cd nima_bagherzadeh_host
node tools/local.mjs
```

وقتی نوشت `Starting`، باز کن: <http://127.0.0.1:8000>

- پنل: <http://127.0.0.1:8000/admin> با ایمیل `admin@example.com` و رمز `local-admin-1234` (فقط روی کامپیوتر خودت).
- بار اول چند دقیقه طول می‌کشد. خاموش کردن: `Ctrl+C`.
- برای دیدن تغییرات جدید: `git pull` و دوباره همان دستور.
- اگر MySQL تو رمز دارد، رمز را در `app/config.php` بنویس (بار اول خودش ساخته می‌شود).

# مستندات API احراز هویت — Register و Login

در این سند دو اندپوینت عمومی احراز هویت PlayVerse مستند شده‌اند. هر دو
اندپوینت در `routes/api.php` تعریف شده و توسط
`app/Http/Controllers/Api/AuthController.php` سرویس می‌شوند.

- **پیشوند URL:** تمام مسیرها با `api` شروع می‌شوند (مثال:
  `http://localhost:8000/api/auth/register`)
- **فرمت ورودی:** JSON — هدر `Content-Type: application/json` الزامی است
- **فرمت خروجی:** JSON — همه‌ی پاسخ‌ها (موفقیت و خطا) با `Content-Type:
  application/json` برمی‌گردانند
- **احراز هویت:** این دو اندپوینت **عمومی** هستند و نیاز به تोकین ندارند
- **نوع توكین:** Laravel Sanctum (Personal Access Token) — توكین در
  خروجی به‌صورت `plain text` یک‌بار برگردانده می‌شود؛ در درخواست‌های
  بعدی با هدر `Authorization: Bearer <token>` ارسال کنید

---

## 1. ثبت‌نام — `POST /api/auth/register`

ایجاد حساب کاربری جدید. با ثبت‌نام، یک پروفایل (`Profile`) نیز به‌صورت
خودکار برای کاربر ساخته می‌شود و بلافاصله توكین احراز هویت صادر
می‌گردد.

### ورودی (Request Body — JSON)

| فیلد       | نوع     | الزامی | قیدها                            |
| ---------- | ------- | ------ | -------------------------------- |
| `name`     | string  | ✅     | حداکثر ۲۵۵ کاراکتر              |
| `email`    | string  | ✅     | باید ایمیل معتبر و یکتا باشد     |
| `password` | string  | ✅     | حداقل ۸ کاراکتر                 |

#### نمونه‌ی درخواست

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ali Reza",
    "email": "ali@example.com",
    "password": "SuperSecret123"
  }'
```

### خروجی موفق — `201 Created`

| فیلد        | نوع     | توضیح                                                    |
| ----------- | ------- | ------------------------------------------------------- |
| `message`   | string  | پیام موفقیت (فارسی): «ایجاد کاربر موفق»                |
| `user`      | object  | مدل User (`password` و `remember_token` مخفی‌اند)        |
| `profile`   | object  | پروفایل تازه‌ساخته‌ی کاربر                               |
| `token`     | string  | توكین Sanctum (plain text، فقط یک‌بار)                   |

#### نمونه‌ی پاسخ

```json
{
    "message": "ایجاد کاربر موفق",
    "user": {
        "id": 1,
        "name": "Ali Reza",
        "email": "ali@example.com",
        "email_verified_at": null,
        "created_at": "2026-12-14T10:00:00.000000Z",
        "updated_at": "2026-12-14T10:00:00.000000Z"
    },
    "profile": {
        "id": 1,
        "user_id": 1,
        "username": "Ali Reza",
        "avatar": null,
        "total_games": 0,
        "wins": 0,
        "losses": 0,
        "draws": 0,
        "xp": 0,
        "rank": null,
        "level": null,
        "played_time": 0,
        "created_at": "2026-12-14T10:00:00.000000Z",
        "updated_at": "2026-12-14T10:00:00.000000Z"
    },
    "token": "1|AbCdEfGhIjKlMnOpQrStUvWxYz1234567890"
}
```

### خطاها

#### `422 Unprocessable Entity` — اعتبارسنجی ناموفق

پاسخ استاندارد Laravel Validation:

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "email": [
            "The email has already been taken."
        ],
        "password": [
            "The password must be at least 8 characters."
        ]
    }
}
```

- `message`: string — پیام کلی خطا
- `errors`: object — کلیدها نام فیلدهای نامعتبر و مقادیر آرایه‌ی string از پیام‌های خطا هستند (فقط فیلدهای خطادار وجود دارند)

#### `500 Internal Server Error`

در صورت خطای غیرمنتظره‌ی سرور (مثلاً خطای دیتابیس).

---

## 2. ورود — `POST /api/auth/login`

ورود با ایمیل و پسورد. در صورت موفقیت، توكین Sanctum صادر می‌شود.

### ورودی (Request Body — JSON)

| فیلد       | نوع     | الزامی | قیدها                     |
| ---------- | ------- | ------ | ------------------------- |
| `email`    | string  | ✅     | باید ایمیل معتبر باشد      |
| `password` | string  | ✅     | حداقل ۱ کاراکتر (مقادیر پسورد معمولی در عمل باید ≥ ۸ باشند) |

#### نمونه‌ی درخواست

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "ali@example.com",
    "password": "SuperSecret123"
  }'
```

### خروجی موفق — `200 OK`

| فیلد      | نوع     | توضیح                                                     |
| --------- | ------- | -------------------------------------------------------- |
| `message` | string  | پیام موفقیت (فارسی): «ورود موفق»                         |
| `user`    | object  | مدل User (`password` و `remember_token` مخفی‌اند)          |
| `token`   | string  | توكین Sanctum (plain text، فقط یک‌بار)                     |

#### نمونه‌ی پاسخ

```json
{
    "message": "ورود موفق",
    "user": {
        "id": 1,
        "name": "Ali Reza",
        "email": "ali@example.com",
        "email_verified_at": null,
        "created_at": "2026-12-14T10:00:00.000000Z",
        "updated_at": "2026-12-14T10:00:00.000000Z"
    },
    "token": "2|KlMnOpQrStUvWxYzAbCdEfGhIj1234567890"
}
```

### خطاها

#### `401 Unauthorized` — ایمیل یا پسورد نادرست

```json
{
    "message": "شما وارد نشدید"
}
```

#### `422 Unprocessable Entity` — اعتبارسنجی ناموفق

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "email": [
            "The email field is required."
        ],
        "password": [
            "The password field is required."
        ]
    }
}
```

#### `500 Internal Server Error`

در صورت خطای غیرمنتظره‌ی سرور.

---

## نکات مشترک

- **فرمت خطای اعتبارسنجی** در هر دو اندپوینت یکسان است: کد `422` همراه با
  آبجکت `errors` به‌شکل `{ "فیلد": ["پیام خطا", ...] }`.
- **توکین Sanctum** فقط هنگام ثبت‌نام/ورود به‌صورت plain text برگردانده
  می‌شود؛ بعد از آن قابل بازیابی نیست. برای استفاده در اندپوینت‌های
  محافظت‌شده (مثل `POST /api/auth/logout` یا `GET /api/auth/me`) آن را در
  هدر `Authorization: Bearer <token>` بفرستید.
- فیلدهای `password` و `remember_token` در آبجکت `user` هرگز
  سریالیزه نمی‌شوند.
- در صورتی که فیلدی در Body JSON وجود نداشته باشد یا `null` باشد، خطای
  `required` در همان فرمت `422` برمی‌گردد.

# Authentication API Documentation

PlayVerse Authentication API

## Base URL

```
http://localhost:8000/api
```

## Authentication Overview

بازی **PlayVerse** از **Laravel Sanctum** برای authentication استفاده می‌کند. این سیستم از bearer tokens برای حفظ session کاربران استفاده می‌کند.

> **💡 نکته:** تمام endpoints غیر-public برای اعتبار‌سنجی، از middleware `auth:sanctum` استفاده می‌کنند.

---

## Endpoints

---

### 1. Register (Sign Up)

```http
POST /api/auth/register
```

**Description:** ثبت نام کاربر جدید در سیستم PlayVerse

**Security:** Public

**Request Headers:**
```http
Content-Type: application/json
Accept: application/json
```

**Request Body:**
```json
{
  "name": "string (required)",
  "email": "string (required, email format)",
  "password": "string (required, min 8 characters)"
}
```

**Validation Rules:**
| Field | Rule | Description |
|-------|------|-------------|
| name | required, string, max:255 | نام کاربری |

---

### 2. Login

```http
POST /api/auth/login
```

**Description:** ورود سایه‌ی کاربر به سیستم و دریافت access token

**Security:** Public

**Request Headers:**
```http
Content-Type: application/json
Accept: application/json
```

**Request Body:**
```json
{
  "email": "string (required, email format)",
  "password": "string (required)"
}
```

**Validation Rules:**
| Field | Rule | Description |
|-------|------|-------------|
| email | required, email | ایمیل کاربر |
| password | required | رمز عبور سرور |

**Response Codes:**
- **200 OK** - ورود با موفقیت انجام شد
- **401 Unauthorized** - ایمیل یا رمز عبور نامعتبر است

---

### 3. Get Current User

```http
GET /api/auth/me
```

**Description:** دریافت اطلاعات کاربر احراز هویت شده

**Security:** Protected (Requires Bearer Token)

**Request Headers:**
```http
Authorization: Bearer {your_access_token}
Content-Type: application/json
Accept: application/json
```

**Success Response (200 OK):**
```json
{
  "user": {
    "id": "integer",
    "name": "string",
    "email": "string",
    "email_verified_at": "nullable timestamp",
    "created_at": "timestamp",
    "updated_at": "timestamp"
  }
}
```

**Error Response (401 Unauthorized):**
```json
{
  "message": "Unauthenticated",
  "error": "شما وارد نشدید"
}
```

---

### 4. Logout

```http
POST /api/auth/logout
```

**Description:** خروج کاربر از سیستم و حذف access token

**Security:** Protected (Requires Bearer Token)

**Request Headers:**
```http
Authorization: Bearer {your_access_token}
Content-Type: application/json
Accept: application/json
```

**Success Response (200 OK):**
```json
{
  "message": "خروج موفق"
}
```

**Error Response (401 Unauthorized):**
```json
{
  "message": "Unauthenticated"
}
```

---

## JWT Token Handling

### How Authentication Works

1. **Register/Login:**
   - وقتی کاربر ثبت‌نام یا ورود می‌کند، Laravel Sanctum یک access token جدید تولید می‌کند
   - این token به همراه اطلاعات کاربر به فرانت‌اند برمی‌گردد
   - فرانت‌اند باید این token را ذخیره کند (برای مثال در localStorage)

2. **Making Protected Requests:**
   - فرانت‌اند باید باندری token را در هدر درخواست قرار دهد:
   ```http
   Authorization: Bearer {access_token}
   ```
   - اگر token معتبر باشد، درخواست پردازش می‌شود

3. **Token Management:**
   - هر User می‌تواند چندین token دارد (multiple sessions)
   - برای logout کردن، باید یک انتخابی token را حذف کرد (فعلی token در درخواست ارسال می‌شود)

### Token Security Best Practices

✅ **مینیمم Stores:**
- حتماً چندجا ذخیره نکنید (localStorage، sessionStorage، cookie همزمان)
- بهترین روش: localStorage فقط برای توسعه، cookie برای production

✅ **Secure Usage:**
- فقط برای requests ضروری استفاده کنید
- هر بار از token استفاده کنید، به جای تغییر request-hz

✅ **Token Revocation:**
- logout همیشه حتما token را حذف کند
- اگر مطلقاً secure نیست، یک قبل از token یا چند هفته آزاده

---

## Request & Response Examples

### 1️⃣ Example: Register

**Request:**
```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ali",
    "email": "ali@example.com",
    "password": "password123"
  }'
```

**Response (201 Created):**
```json
{
  "message": "ایجاد کاربر موفق",
  "user": {
    "id": 1,
    "name": "Ali",
    "email": "ali@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-13T12:00:00.000000Z",
    "updated_at": "2026-11-13T12:00:00.000000Z"
  },
  "profile": {
    "id": 1,
    "user_id": 1,
    "username": "Ali",
    "avatar": null,
    "total_games": 0,
    "wins": 0,
    "losses": 0,
    "draws": 0,
    "xp": 0,
    "rank": "Bronze",
    "level": 1,
    "played_time": 0,
    "created_at": "2026-11-13T12:00:00.000000Z",
    "updated_at": "2026-11-13T12:00:00.000000Z"
  },
  "token": "1|xxx"
}
```

---

### 2️⃣ Example: Login

**Request:**
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "ali@example.com",
    "password": "password123"
  }'
```

**Response (200 OK):**
```json
{
  "message": "ورود موفق",
  "user": {
    "id": 1,
    "name": "Ali",
    "email": "ali@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-13T12:00:00.000000Z",
    "updated_at": "2026-11-13T12:00:00.000000Z"
  },
  "token": "2|xxx"
}
```

**Error Response (401 Unauthorized):**
```json
{
  "message": "شما وارد نشدید"
}
```

---

### 3️⃣ Example: Get Current User

**Request:**
```bash
curl -X GET http://localhost:8000/api/auth/me \
  -H "Authorization: Bearer 1|xxx"
```

**Response (200 OK):**
```json
{
  "user": {
    "id": 1,
    "name": "Ali",
    "email": "ali@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-13T12:00:00.000000Z",
    "updated_at": "2026-11-13T12:00:00.000000Z"
  }
}
```

---

### 4️⃣ Example: Logout

**Request:**
```bash
curl -X POST http://localhost:8000/api/auth/logout \
  -H "Authorization: Bearer 2|xxx"
```

**Response (200 OK):**
```json
{
  "message": "خروج موفق"
}
```

---

## Error Responses

### 422 Validation Error

**When:** اپرات‌پاها نامعتبر ارسال شده باشند (در register یا login)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "Email field is required.",
      "Email field must have a valid email address."
    ],
    "password": [
      "Password field is required."
    ]
  }
}
```

### 429 Rate Limit Exceeded

**When:** بیش از حد درخواست به سرور ارسال شده باشد

```json
{
  "message": "Too many requests."
}
```

---

## Rate Limiting

هسته‌ی Laravel Sanctum دارای rate limiting است. برای توسعه محلی:

- Authorized users: 60 requests per minute
- Not authenticated: 4 requests per minute

برای production، می‌توانید از middleware rate limiter برای هر endpoint استفاده کنید.

---

## Φ Orchestrate

### Post-Generated / Implementation

#### 1. ایجاد Middleware برای Validation (اختیاری)

برای افزودن validation نهایی هر endpoint:

```bash
php artisan make:request LoginRequest
php artisan make:request RegisterRequest
```

#### 2. تست با PHPUnit

```bash
php artisan test --filter AuthTest
```

#### 3. تست با Postman / Insomnia

- **Register Test:** POST /api/auth/register
- **Login Test:** POST /api/auth/login
- **Get Profile Test:** GET /api/auth/me (با Authorization header)
- **Logout Test:** POST /api/auth/logout

---

## Security Notes

⚠️ **Important Security Considerations:**

1. **Password Hashing:** Passwordها با bcrypt hash می‌شوند (round 12)

2. **Token Security:** Access tokens جدا هستند و هر کاربر باید فقط activity خودش را نشان دهد

3. **HTTPS in Production:** حتماً از HTTPS در production استفاده کنید

4. **Email Verification (Optional):** در migrationها `email_verified_at` تعریف شده اما برای development email verification فعال نیست

5. **Rate Limiting:** endpoints اصلی باید دارای rate limiting باشند

6. **Sensitive Fields:** nooit در responseهای JSON حذف می‌شوند (هم در model و هم در serializer)

7. **Auth Middleware:** فقط endpoints مربوط به player تعریف شده‌اند (matchmaking, games, rooms)

---

## Technical Details

### Middleware Stack

```
HTTP Request
  ↓
Read Request
  ↓
Auth Middleware (auth:sanctum)
  ↓
Controller Logic
  ↓
Response
```

### Database Schema

**users table:**
```sql
id, name, email (unique), email_verified_at, password,
remember_token, created_at, updated_at
```

**profiles table:**
```sql
id, user_id (FK), username (unique), avatar, total_games,
wins, losses, draws, xp, rank, level, played_time,
created_at, updated_at
```

Relationship: `User hasOne Profile` and `Profile belongsTo User`

---

## Known Limitations

1. Email verification هنوز پیاده‌سازی نشده است
2. Forgot password endpoint هنوز ساخته نشده است
3. Social login (Google, GitHub, etc.) هنوز پیاده‌سازی نشده است
4. Password reset flow هنوز ساخته نشده است
5. Two-factor authentication هنوز پیاده‌سازی نشده است

---

## Conclusion

Authentication endpoints در PlayVerse بر روی **Laravel Sanctum** توسعه داده شده‌اند. این سیستم دارای features زیر است:

✅ **Authentication:**
- Register
- Login
- Logout
- Get current user

✅ **Features:**
- JWT-based authentication
- Multiple sessions support
- Bearer token management

❌ **Pending:**
- Email verification
- Password reset
- Social login
- Two-factor authentication

---

**Generated with [Claude Code](https://claude.com/claude-code)**
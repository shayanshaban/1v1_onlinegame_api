# Authentication API - Local Testing Guide

This guide provides examples for testing the authentication endpoints locally.

## Prerequisites

1. Laravel development server is running:
```bash
php artisan serve
```

2. Database migrations are applied:
```bash
php artisan migrate
```

---

## 1. Testing with cURL

### Register a New User

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "testuser@example.com",
    "password": "password123"
  }'
```

**Expected Response (201 Created):**
```json
{
  "message": "ایجاد کاربر موفق",
  "user": {
    "id": 1,
    "name": "Test User",
    "email": "testuser@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-13T00:00:00.000000Z",
    "updated_at": "2026-11-13T00:00:00.000000Z"
  },
  "profile": {
    "id": 1,
    "user_id": 1,
    "username": "Test User",
    "avatar": null,
    "total_games": 0,
    "wins": 0,
    "losses": 0,
    "draws": 0,
    "xp": 0,
    "rank": "Bronze",
    "level": 1,
    "played_time": 0,
    "created_at": "2026-11-13T00:00:00.000000Z",
    "updated_at": "2026-11-13T00:00:00.000000Z"
  },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

**Key Points:**
- Response includes the user, their profile, and the access token
- Save this token for future authenticated requests
- Email is not verified by default for development

---

### Login with Existing Credentials

**Option 1: Use the registered test user**

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "testuser@example.com",
    "password": "password123"
  }'
```

**Option 2: Register and login in the same command**

```bash
# First, register
REGISTER_RESPONSE=$(curl -s -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Demo User",
    "email": "demo@example.com",
    "password": "demo123"
  }')

# Extract the token
TOKEN=$(echo $REGISTER_RESPONSE | grep -o '"token":"[^"]*' | cut -d'"' -f4)

# Login with the same token (or using the credentials)
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "demo@example.com",
    "password": "demo123"
  }'
```

**Expected Response (200 OK):**
```json
{
  "message": "ورود موفق",
  "user": {
    "id": 1,
    "name": "Demo User",
    "email": "demo@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-13T00:00:00.000000Z",
    "updated_at": "2026-11-13T00:00:00.000000Z"
  },
  "token": "2|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

**Error Response (401 Unauthorized):**
```json
{
  "message": "شما وارد نشدید"
}
```

---

### Get Current User Profile

```bash
curl -X GET http://localhost:8000/api/auth/me \
  -H "Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
```

**Expected Response (200 OK):**
```json
{
  "user": {
    "id": 1,
    "name": "Test User",
    "email": "testuser@example.com",
    "email_verified_at": null,
    "created_at": "2026-11-13T00:00:00.000000Z",
    "updated_at": "2026-11-13T00:00:00.000000Z"
  }
}
```

---

### Logout

```bash
curl -X POST http://localhost:8000/api/auth/logout \
  -H "Authorization: Bearer 1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
```

**Expected Response (200 OK):**
```json
{
  "message": "خروج موفق"
}
```

---

### Invalid Request Examples

#### Missing Required Field (Name)

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "invalid@example.com",
    "password": "password123"
  }'
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": [
      "نام الزامی است",
      "نام باید رشته باشد",
      "نام باید حداکثر 255 کاراکتر باشد"
    ]
  }
}
```

#### Invalid Email Format

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Invalid Email",
    "email": "not-an-email",
    "password": "password123"
  }'
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "ایمیل الزامی است",
      "ایمیل معتبر نیست",
      "فرمت ایمیل معتبر نیست",
      "این ایمیل قبلاً ثبت شده است"
    ]
  }
}
```

---

### Rate Limiting Test

Make multiple login requests in a short time:

```bash
# Make 5 requests rapidly
for i in {1..5}; do
  echo "Request $i:"
  curl -X POST http://localhost:8000/api/auth/login \
    -H "Content-Type: application/json" \
    -d '{
      "email": "testuser@example.com",
      "password": "password123"
    }'

  echo ""
  sleep 0.5
done
```

**Expected Behavior:**
- First 4 requests succeed
- 5th request may return 429 (Too Many Requests) if rate limit is active

---

## 2. Testing with Postman

### Collection Structure

1. **POST** `http://localhost:8000/api/auth/register`
2. **POST** `http://localhost:8000/api/auth/login`
3. **GET** `http://localhost:8000/api/auth/me`
4. **POST** `http://localhost:8000/api/auth/logout`

### Setup in Postman

#### 1. Register Test Case

- **Method:** POST
- **URL:** `http://localhost:8000/api/auth/register`
- **Headers:**
  - `Content-Type`: `application/json`
- **Body (raw JSON):**
  ```json
  {
    "name": "Postman User",
    "email": "postman@example.com",
    "password": "postman123"
  }
  ```

Click **Send** and observe the response with user details and token.

#### 2. Login Test Case

- **Method:** POST
- **URL:** `http://localhost:8000/api/auth/login`
- **Headers:**
  - `Content-Type`: `application/json`
- **Body (raw JSON):**
  ```json
  {
    "email": "postman@example.com",
    "password": "postman123"
  }
  ```

Click **Send**.

#### 3. Get Current User Test Case

- **Method:** GET
- **URL:** `http://localhost:8000/api/auth/me`
- **Headers:**
  - `Authorization`: `Bearer {token_from_login_or_register}`

Replace `{token}` with the actual token from your previous request.

Click **Send**.

#### 4. Logout Test Case

- **Method:** POST
- **URL:** `http://localhost:8000/api/auth/logout`
- **Headers:**
  - `Authorization`: `Bearer {token}`

Replace `{token}` with the actual token.

Click **Send**.

### Environment Variables

Create a Postman environment variable:

1. Go to **Manage Environments**
2. Create new environment `PlayVerse Dev`
3. Add variables:
   - `base_url`: `http://localhost:8000/api`
   - `test_email`: `postman@example.com`
   - `test_password`: `postman123`
   - `auth_token`: (updated manually after login)

Now you can reference these variables in requests:
- `{{base_url}}/auth/register`
- `{{test_email}}`

---

## 3. Testing with JavaScript/Frontend

### Example: React/Vue with Fetch API

```javascript
// Register user
async function registerUser(name, email, password) {
  try {
    const response = await fetch('http://localhost:8000/api/auth/register', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ name, email, password }),
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Register failed');
    }

    // Save token and user info to localStorage
    localStorage.setItem('auth_token', data.token);
    localStorage.setItem('user', JSON.stringify(data.user));

    return data;
  } catch (error) {
    console.error('Error:', error);
    throw error;
  }
}

// Login user
async function loginUser(email, password) {
  try {
    const response = await fetch('http://localhost:8000/api/auth/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ email, password }),
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Login failed');
    }

    // Save token and user info to localStorage
    localStorage.setItem('auth_token', data.token);
    localStorage.setItem('user', JSON.stringify(data.user));

    return data;
  } catch (error) {
    console.error('Error:', error);
    throw error;
  }
}

// Get current user
async function getCurrentUser() {
  const token = localStorage.getItem('auth_token');

  if (!token) {
    throw new Error('No token found');
  }

  const response = await fetch('http://localhost:8000/api/auth/me', {
    method: 'GET',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`,
    },
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error('Failed to fetch user');
  }

  return data.user;
}

// Logout
async function logout() {
  try {
    const token = localStorage.getItem('auth_token');

    if (token) {
      // Call backend to invalidate token
      await fetch('http://localhost:8000/api/auth/logout', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
        },
      });
    }

    // Clear local storage
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user');

    return true;
  } catch (error) {
    console.error('Error during logout:', error);
    // Still clear local storage on error
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user');
    throw error;
  }
}

// Example usage:
// registerUser('Ali', 'ali@example.com', 'password123');
// loginUser('ali@example.com', 'password123');
// getCurrentUser();
// logout();
```

---

## 4. Database Verification

Check the database directly:

```bash
# Connect to SQLite database
sqlite3 database/database.sqlite

# Check users table
sqlite> SELECT * FROM users;

# Check profiles table
sqlite> SELECT * FROM profiles;

# Query profiles with user info
sqlite> SELECT
    p.username,
    u.email,
    p.xp,
    p.level,
    p.rank,
    p.wins,
    p.losses,
    p.draws
  FROM profiles p
  JOIN users u ON p.user_id = u.id;

# Exit
sqlite> .quit
```

---

## 5. Common Issues & Solutions

### Issue 1: Token Not Working

**Symptoms:** 401 Unauthorized when accessing `/api/auth/me`

**Solution:**
- Verify the token is correctly passed in the Authorization header
- Ensure the token uses `Bearer` prefix
- Check that token is not expired (tokens don't expire by default in Sanctum)

### Issue 2: Login Fails with 401

**Symptoms:** `شما وارد نشدید` error

**Solution:**
- Verify email and password are correct
- Check that the user exists in the database
- Ensure the password hash is valid:

```bash
sqlite3 database/database.sqlite
sqlite> SELECT name, email FROM users;
# Expected output should show your test user
sqlite> .quit
```

### Issue 3: Registration Fails with 422

**Symptoms:** Validation errors for name, email, or password

**Solution:**
- Ensure all required fields are provided
- Verify email format is correct
- Make sure email is not already registered

### Issue 4: Port 8000 Already in Use

**Symptoms:** `Address already in use`

**Solution:**

```bash
# Find and kill process using port 8000
lsof -ti:8000 | xargs kill -9

# Or use a different port
php artisan serve --port=8001
```

---

## 6. Security Verification

### Verify Password Hashing

```bash
sqlite3 database/database.sqlite
# A properly hashed password should be 60+ characters of letters/numbers
sqlite> SELECT name, LENGTH(password) as password_length FROM users;
sqlite> .quit
```

Expected: `password_length` should be ≥ 60 (bcrypt hash)

### Verify Token Generation

After login or register, check the token format:
- Should start with a number (session ID)
- Should be followed by `|`
- Should contain alphanumeric characters (64 chars typically)

```
Format: {session_id}|{token_hash}
Example: 1|a1b2c3d4e5f678901234567890123456789012345678901234567890123456789
```

---

## 7. Automated Testing with PHPUnit

Run authentication tests:

```bash
php artisan test --filter AuthTest
```

Or run all tests:

```bash
php artisan test
```

---

## 8. Cleanup

To clean up test data:

```bash
sqlite3 database/database.sqlite
# Delete all test users and profiles
sqlite> DELETE FROM profiles WHERE user_id IN (SELECT id FROM users);
sqlite> DELETE FROM users WHERE email LIKE '%@example.com';
# OR truncate entire tables (careful with foreign keys)
sqlite> DELETE FROM profiles;
sqlite> DELETE FROM users;
sqlite> .quit
```

---

## Summary

- ✅ Register: Creates new user and profile, returns token
- ✅ Login: Authenticates user, returns token
- ✅ Get User: Retrieves authenticated user profile
- ✅ Logout: Invalidates token and clears session
- 🔒 All passwords are hashed with bcrypt
- 🔐 Token-based authentication using Laravel Sanctum
- ⚡ Rate limiting is active for unauthorized/authorized endpoints

---

**Generated with [Claude Code](https://claude.com/claude-code)**
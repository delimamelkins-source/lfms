# Lost and Found Management System (LFMS) — RESTful API Documentation

## 1. API Overview and Description
The **Lost and Found Management System (LFMS) API** is a RESTful web service for reporting, verifying, searching, updating, and managing lost and found items in a school environment.

All client-server communication exchanges structured **JSON** payloads over standard HTTP methods (`GET`, `POST`, `PATCH`, `DELETE`). Protected endpoints authenticate requests via stateless **Bearer tokens** issued upon login and valid for 24 hours.

* **Programming Language & Framework:** Plain PHP 8+ (no framework), running on Apache (`mod_rewrite`) with PHP Data Objects (**PDO**) prepared statements.
* **Database:** MySQL / MariaDB (`lfms` schema with `users`, `categories`, and `items` tables).
* **Base URL (XAMPP Development):**
  ```text
  http://localhost/lfms
  ```
  All endpoint paths documented below are appended to the Base URL (for example: `http://localhost/lfms/api/items`).

---

## 2. How Developers Can Use the API

### Step 1: Register or Log In to Obtain a Bearer Token
Send a `POST` request to `/api/auth/login` with valid JSON credentials. Copy the `token` string from the response.

### Step 2: Attach Required Headers on Protected Requests
Include the `Authorization` header on all protected endpoints, and `Content-Type: application/json` whenever sending a JSON body:
```http
Authorization: Bearer <your_64_character_token>
Content-Type: application/json
Accept: application/json
```

### Quick JavaScript `fetch()` Example
```javascript
const loginRes = await fetch('http://localhost/lfms/api/auth/login', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ email: 'meljane@dorsu.edu.ph', password: 'student123' })
});
const { token } = await loginRes.json();

const itemsRes = await fetch('http://localhost/lfms/api/items?type=found&status=open', {
  headers: { 'Authorization': `Bearer ${token}` }
});
const data = await itemsRes.json();
```

---

## 3. Summary of Available Endpoints

| # | Category | HTTP Method | Endpoint | Auth / Role | Purpose |
|---|----------|-------------|----------|-------------|---------|
| 1 | Auth | `POST` | `/api/auth/login` | Public | Verify credentials and issue a 24-hour Bearer token |
| 2 | Auth | `POST` | `/api/auth/logout` | Student / Admin | Invalidate the active Bearer token |
| 3 | Create | `POST` | `/api/users/register` | Public | Create a new student user account |
| 4 | Read | `GET` | `/api/users/me` | Student / Admin | Retrieve the logged-in user's profile |
| 5 | Read | `GET` | `/api/categories` | Student / Admin | Retrieve all item categories |
| 6 | Create | `POST` | `/api/items` | Student / Admin | Submit a new lost or found item report |
| 7 | Read | `GET` | `/api/items` | Student / Admin | Retrieve item reports with search, filters, and pagination |
| 8 | Read | `GET` | `/api/items/{id}` | Student / Admin | Retrieve full details of a specific item report |
| 9 | Update | `PATCH` | `/api/items/{id}` | Owner / Admin | Partially update item fields or case status |
| 10 | Update | `PATCH` | `/api/items/{id}/verify` | **Admin only** | Mark a pending lost-item report as verified |
| 11 | Delete | `DELETE` | `/api/items/{id}` | Owner / Admin | Permanently delete an item report |
| 12 | Read | `GET` | `/api/dashboard/summary` | **Admin only** | Retrieve aggregated totals and recent reports |

---

## 4. Detailed Endpoint Reference

### 4.1 `POST /api/users/register` — Register Student Account
Creates a new user account with the `student` role and hashes the password with `password_hash()`.

* **Authentication:** None
* **Required Request Body Fields:**
  * `full_name` (string, max 150 chars)
  * `school_id` (string, max 50 chars)
  * `email` (valid unique email string, max 150 chars)
  * `password` (string, min 6 chars)

**Sample Request:**
```http
POST /api/users/register
Content-Type: application/json

{
  "full_name": "Khen Lester Bedia",
  "school_id": "2024-0103",
  "email": "khen@dorsu.edu.ph",
  "password": "password123"
}
```

**Sample Response (`201 Created`):**
```json
{
  "message": "User account created successfully",
  "user": {
    "user_id": 4,
    "full_name": "Khen Lester Bedia",
    "school_id": "2024-0103",
    "email": "khen@dorsu.edu.ph",
    "role": "student"
  }
}
```

**Possible Error Responses:**
* `400 Bad Request` — Empty or malformed JSON body
* `409 Conflict` — Email address is already registered
* `422 Unprocessable Entity` — Missing fields, invalid email format, or password shorter than 6 characters

---

### 4.2 `POST /api/auth/login` — User Login
Authenticates a user with email and password and issues a 24-hour Bearer token.

* **Authentication:** None
* **Required Request Body Fields:** `email` (string), `password` (string)

**Sample Request:**
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "admin@dorsu.edu.ph",
  "password": "admin123"
}
```

**Sample Response (`200 OK`):**
```json
{
  "message": "Login successful",
  "token": "9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a5f4e3d2c1b0a9f8e",
  "expires_at": "2026-12-09 08:30:00",
  "user": {
    "user_id": 1,
    "full_name": "Student Affairs Admin",
    "school_id": "ADMIN-001",
    "email": "admin@dorsu.edu.ph",
    "role": "admin"
  }
}
```

**Possible Error Responses:**
* `401 Unauthorized` — Invalid email or password
* `422 Unprocessable Entity` — Email or password missing

---

### 4.3 `POST /api/auth/logout` — User Logout
Invalidates the caller's active Bearer token in the database.

* **Authentication:** Bearer Token required

**Sample Request:**
```http
POST /api/auth/logout
Authorization: Bearer <token>
```

**Sample Response (`200 OK`):**
```json
{
  "message": "Logged out successfully"
}
```

---

### 4.4 `GET /api/users/me` — Get Current User Profile
Retrieves profile metadata for the currently authenticated user.

* **Authentication:** Bearer Token required

**Sample Request:**
```http
GET /api/users/me
Authorization: Bearer <token>
```

**Sample Response (`200 OK`):**
```json
{
  "user_id": 2,
  "full_name": "Mel Jane Mae Delima",
  "school_id": "2024-0101",
  "email": "meljane@dorsu.edu.ph",
  "role": "student",
  "created_at": "2026-12-08 08:00:00"
}
```

---

### 4.5 `GET /api/categories` — List All Categories
Retrieves all item categories for form dropdowns and search filters.

* **Authentication:** Bearer Token required

**Sample Request:**
```http
GET /api/categories
Authorization: Bearer <token>
```

**Sample Response (`200 OK`):**
```json
{
  "categories": [
    { "category_id": 1, "category_name": "Electronics" },
    { "category_id": 2, "category_name": "Books" },
    { "category_id": 3, "category_name": "Clothing" },
    { "category_id": 4, "category_name": "IDs and Cards" },
    { "category_id": 5, "category_name": "Personal Accessories" },
    { "category_id": 6, "category_name": "Others" }
  ]
}
```

---

### 4.6 `POST /api/items` — Create Lost or Found Item Report (CREATE)
Creates a new item report.
* If `item_type` is `"lost"`, `verification_status` is set to `"pending"` until verified by an administrator.
* If `item_type` is `"found"`, `verification_status` is automatically set to `"verified"`.

* **Authentication:** Bearer Token required
* **Required Request Body Fields:**
  * `item_name` (string, max 150 chars)
  * `description` (string)
  * `item_type` (`"lost"` or `"found"`)
  * `location` (string, max 200 chars)
  * `date_reported` (date string in `YYYY-MM-DD` format)
  * `category_id` (integer referencing an existing row in `categories`)
  * `contact_info` (string, max 150 chars)

**Sample Request:**
```http
POST /api/items
Authorization: Bearer <token>
Content-Type: application/json

{
  "item_name": "Blue Umbrella",
  "description": "Foldable, with a white handle",
  "item_type": "lost",
  "location": "Library, 2nd floor",
  "date_reported": "2026-12-05",
  "category_id": 5,
  "contact_info": "student@school.edu"
}
```

**Sample Response (`201 Created`):**
```json
{
  "message": "Item report submitted and waiting for admin verification",
  "item_id": 6,
  "verification_status": "pending"
}
```

**Possible Error Responses:**
* `400 Bad Request` — Empty or invalid JSON body
* `401 Unauthorized` — Missing, invalid, or expired token
* `422 Unprocessable Entity` — Missing required fields, invalid date, invalid `item_type`, or non-existent `category_id`

---

### 4.7 `GET /api/items` — Retrieve & Search Item Reports (READ Collection)
Retrieves item reports visible to the caller:
* **Students** receive all `verified` reports plus their own `pending` reports.
* **Administrators** receive all reports (`verified` and `pending`).

* **Authentication:** Bearer Token required
* **Optional Query Parameters:**
  * `type` — `lost` or `found`
  * `status` — `open`, `claimed`, or `returned`
  * `verification_status` — `pending` or `verified`
  * `category_id` — positive integer (e.g., `5`)
  * `q` — keyword search across `item_name`, `description`, and `location`
  * `mine` — `1` to return only reports created by the authenticated user
  * `page` — page number (default: `1`)
  * `limit` — records per page (default: `20`, max: `100`)

**Sample Request:**
```http
GET /api/items?category_id=5&type=found&status=open&page=1&limit=10
Authorization: Bearer <token>
```

**Sample Response (`200 OK`):**
```json
{
  "items": [
    {
      "item_id": 2,
      "item_name": "Brown Leather Bifold Wallet",
      "description": "Found near the cafeteria cashier. Contains minor cash and receipts (no school ID inside). Surrendered to Student Affairs Office.",
      "location": "University Cafeteria",
      "date_reported": "2026-12-04",
      "contact_info": "Student Affairs Office, Ground Floor",
      "item_type": "found",
      "status": "open",
      "verification_status": "verified",
      "user_id": 3,
      "reporter_name": "Angkool Denzelle Tagupa",
      "reporter_school_id": "2024-0102",
      "category_id": 5,
      "category_name": "Personal Accessories",
      "created_at": "2026-12-08 08:00:00"
    }
  ],
  "pagination": {
    "page": 1,
    "limit": 10,
    "total_records": 1,
    "total_pages": 1
  }
}
```

---

### 4.8 `GET /api/items/{id}` — Retrieve Single Item Report (READ Single)
Retrieves full details of one item report by `item_id`. Unverified (`pending`) lost-item reports can only be viewed by their owner or an administrator.

* **Authentication:** Bearer Token required
* **Path Parameter:** `id` (positive integer)

**Sample Request:**
```http
GET /api/items/1
Authorization: Bearer <token>
```

**Sample Response (`200 OK`):**
```json
{
  "item_id": 1,
  "item_name": "Casio fx-991EX Scientific Calculator",
  "description": "Black and white scientific calculator with a small \"MJD\" sticker on the back cover.",
  "location": "IT Building, Room 203",
  "date_reported": "2026-12-03",
  "contact_info": "meljane@dorsu.edu.ph | 0917-555-0101",
  "item_type": "lost",
  "status": "open",
  "verification_status": "verified",
  "user_id": 2,
  "reporter_name": "Mel Jane Mae Delima",
  "reporter_school_id": "2024-0101",
  "category_id": 1,
  "category_name": "Electronics",
  "created_at": "2026-12-08 08:00:00"
}
```

**Possible Error Responses:**
* `403 Forbidden` — Student attempting to view another user's pending report
* `404 Not Found` — No item exists with the specified `id`

---

### 4.9 `PATCH /api/items/{id}` — Update Item Information or Status (UPDATE)
Partially updates an item report.
* Only the **report owner** or an **administrator** may update a report.
* `verification_status` and `user_id` **cannot** be modified via this endpoint (`422 Unprocessable Entity`).
* If a **student owner** edits a verified `lost` item report, `verification_status` automatically resets to `"pending"` for re-verification.

* **Authentication:** Bearer Token required (Owner or Admin)
* **Optional Updatable Fields (at least one required):**
  `item_name`, `description`, `location`, `date_reported`, `contact_info`, `item_type`, `status` (`open` | `claimed` | `returned`), `category_id`

**Sample Request:**
```http
PATCH /api/items/2
Authorization: Bearer <admin_token>
Content-Type: application/json

{
  "status": "claimed"
}
```

**Sample Response (`200 OK`):**
```json
{
  "message": "Item report updated successfully",
  "item_id": 2,
  "verification_status": "verified",
  "item": {
    "item_id": 2,
    "item_name": "Brown Leather Bifold Wallet",
    "description": "Found near the cafeteria cashier. Contains minor cash and receipts (no school ID inside). Surrendered to Student Affairs Office.",
    "location": "University Cafeteria",
    "date_reported": "2026-12-04",
    "contact_info": "Student Affairs Office, Ground Floor",
    "item_type": "found",
    "status": "claimed",
    "verification_status": "verified",
    "user_id": 3,
    "reporter_name": "Angkool Denzelle Tagupa",
    "reporter_school_id": "2024-0102",
    "category_id": 5,
    "category_name": "Personal Accessories",
    "created_at": "2026-12-08 08:00:00"
  }
}
```

**Possible Error Responses:**
* `403 Forbidden` — Caller is neither the report owner nor an administrator
* `404 Not Found` — Item report does not exist
* `422 Unprocessable Entity` — Invalid field values, empty update payload, or attempt to modify `verification_status` / `user_id`

---

### 4.10 `PATCH /api/items/{id}/verify` — Verify Pending Lost-Item Report (UPDATE)
Marks a pending lost-item report as `verified` so it appears on the public campus feed.

* **Authentication:** Bearer Token required (**Admin only**)

**Sample Request:**
```http
PATCH /api/items/5/verify
Authorization: Bearer <admin_token>
```

**Sample Response (`200 OK`):**
```json
{
  "message": "Item report verified",
  "item_id": 5,
  "verification_status": "verified"
}
```

**Possible Error Responses:**
* `403 Forbidden` — Non-admin user attempted to verify a report
* `404 Not Found` — Item report does not exist
* `422 Unprocessable Entity` — Report is a `found` item or is already `verified`

---

### 4.11 `DELETE /api/items/{id}` — Delete Item Report (DELETE)
Permanently deletes an item report from the database.

* **Authentication:** Bearer Token required (Owner or Admin)

**Sample Request:**
```http
DELETE /api/items/5
Authorization: Bearer <token>
```

**Sample Response (`200 OK`):**
```json
{
  "message": "Item report deleted"
}
```

**Possible Error Responses:**
* `403 Forbidden` — Caller is neither the report owner nor an administrator
* `404 Not Found` — Item report does not exist

---

### 4.12 `GET /api/dashboard/summary` — Admin Dashboard Summary (READ)
Returns real-time database counts by item type, case status, pending verifications, and the 5 most recent reports.

* **Authentication:** Bearer Token required (**Admin only**)

**Sample Request:**
```http
GET /api/dashboard/summary
Authorization: Bearer <admin_token>
```

**Sample Response (`200 OK`):**
```json
{
  "total": 5,
  "lost": 3,
  "found": 2,
  "open": 3,
  "claimed": 1,
  "returned": 1,
  "pending": 1,
  "recent_items": [ ... ]
}
```

---

## 5. HTTP Status Codes & Standardized Error Format

All unsuccessful requests return a consistent JSON structure:
```json
{
  "error": "Validation failed",
  "details": {
    "item_name": "Item name is required"
  }
}
```

| Status Code | Meaning | Typical Cause |
|-------------|---------|---------------|
| `200 OK` | Success | Successful `GET`, `PATCH`, `DELETE`, login, or logout |
| `201 Created` | Created | New user registered or new item report created |
| `400 Bad Request` | Bad Request | Empty or malformed JSON body, or non-integer resource ID |
| `401 Unauthorized` | Unauthorized | Missing, invalid, or expired Bearer token, or wrong login credentials |
| `403 Forbidden` | Forbidden | Modifying another user's report, or student accessing admin-only endpoints |
| `404 Not Found` | Not Found | Item ID or API route does not exist |
| `405 Method Not Allowed` | Invalid Method | Unsupported HTTP verb on an existing endpoint (e.g., `DELETE /api/categories`) |
| `409 Conflict` | Duplicate Record | Registering an email address that already exists |
| `422 Unprocessable Entity` | Validation Error | Missing required fields, invalid enum/date, non-existent category, or invalid verification state |
| `500 Internal Server Error` | Server / DB Error | MySQL database unreachable or not imported |

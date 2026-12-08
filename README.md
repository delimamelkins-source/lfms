# Lost and Found Management System (LFMS)
*A Web-Based, API-Driven Application for Managing Lost and Found Items in a School Environment*

* **Group Name:** Angkool and Friends
* **Members:** Angkool Denzelle Tagupa, Leopoldo Dumadangon III, Khen Lester Bedia, Mel Jane Mae Delima, Peejay D. Perucho
* **Course & Section:** Bachelor of Science in Information Technology – 3A
* **Institution:** Davao Oriental State University
* **Instructor:** Clint Laurence Mabandos Duenas

---

## 1. Project Overview
LFMS is a three-tier web application built with **plain PHP (PDO)**, **MySQL**, and **HTML5/CSS3/JavaScript (`fetch`)** without any frontend or backend frameworks. The frontend communicates exclusively with the MySQL database through a RESTful JSON API implementing full **CRUD** operations, Bearer token authentication, role-based access control (`student` and `admin`), and admin verification for lost-item reports.

## 2. Project Folder Structure
```text
lfms/
├── api/
│   ├── .htaccess                     # Apache URL rewriting & Authorization header pass-through
│   ├── config.php                    # PDO MySQL database connection settings
│   ├── helpers.php                   # JSON response, validation, and Bearer token helpers
│   └── index.php                     # RESTful API router and endpoint controllers
├── database/
│   └── lfms.sql                      # MySQL database schema and seeded sample data
├── frontend/
│   ├── css/styles.css                # Application styling
│   ├── js/
│   │   ├── api.js                    # Frontend fetch() API wrapper and token session helper
│   │   ├── auth.js                   # Login and registration page logic
│   │   ├── items.js                  # Campus feed, search/filter, and CRUD modals
│   │   └── admin.js                  # Admin dashboard, verification queue, and status control
│   ├── index.html                    # Sign-in & Student Registration page
│   ├── items.html                    # Campus Lost & Found Portal
│   └── admin.html                    # Administrator Dashboard
├── postman/
│   └── LFMS_Postman_Collection.json  # Ready-to-import Postman / Thunder Client test suite
├── API_DOCUMENTATION.md              # Complete developer endpoint documentation
├── index.php                         # Redirects http://localhost/lfms to frontend/index.html
├── router.php                        # Optional router for PHP's built-in CLI server
└── README.md                         # Installation and execution instructions
```

---

## 3. Prerequisites
* **XAMPP** (with **Apache** and **MySQL** modules enabled, PHP 8.0 or newer)
* A web browser (Chrome, Edge, or Firefox)
* **Postman**, **Insomnia**, or **Thunder Client** (VS Code extension) for API endpoint testing

---

## 4. Installation and Execution Instructions (XAMPP)

### Step 1: Copy Project Folder to `htdocs`
Copy or move the `lfms` folder into your XAMPP `htdocs` directory so its path is:
```text
C:\xampp\htdocs\lfms
```

### Step 2: Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** next to both **Apache** and **MySQL**.

### Step 3: Import the Database (`database/lfms.sql`)
1. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin) in your browser.
2. Click the **Import** tab at the top.
3. Choose the file `C:\xampp\htdocs\lfms\database\lfms.sql` and click **Import / Go**.
   *(The script automatically creates the `lfms` database, the `users`, `categories`, and `items` tables, and seeds categories, demo accounts, and sample reports.)*

### Step 4: Verify Database Credentials (If Customized)
By default, `api/config.php` uses standard XAMPP MySQL credentials:
* **Host:** `127.0.0.1` (Port `3306`)
* **Database:** `lfms`
* **User:** `root`
* **Password:** *(empty string)*

If your local MySQL root user has a password, update `DB_PASS` in `api/config.php`.

### Step 5: Open the Application
* **Web Interface:** [http://localhost/lfms](http://localhost/lfms)
* **API Health Check:** [http://localhost/lfms/api](http://localhost/lfms/api)

---

## 5. Seeded Demo Accounts

| Role | Email | Password | Capabilities |
|------|-------|----------|--------------|
| **Administrator** | `admin@dorsu.edu.ph` | `admin123` | View Admin Dashboard, verify pending lost items, update/delete any report |
| **Student 1** | `meljane@dorsu.edu.ph` | `student123` | Report lost/found items, search verified feed, edit/delete own reports |
| **Student 2** | `angkool@dorsu.edu.ph` | `student123` | Report lost/found items, search verified feed, edit/delete own reports |

---

## 6. Testing the RESTful API (Postman / Thunder Client)

1. Open **Postman** (or Thunder Client) and click **Import**.
2. Select `postman/LFMS_Postman_Collection.json`.
3. Run **1. Login (Admin)** and **2. Login (Student)** first—the Postman test scripts automatically save `admin_token` and `student_token` into collection variables!
4. Execute both sections of the collection to capture your **Testing Evidence screenshots**:
   * **Successful CRUD Requests:** Register (`201`), Login (`200`), Create Lost Item (`201`), Read All & Filtered Items (`200`), Read Single Item (`200`), Admin Verify Item (`200`), Update Status/Details (`200`), Admin Dashboard Summary (`200`), Delete Item (`200`), Logout (`200`).
   * **Unsuccessful / Validation Requests:** Missing required fields (`422`), Duplicate email (`409`), Missing Bearer token (`401`), Student accessing Admin verify/dashboard or editing another user's item (`403`), Non-existent item ID (`404`), Unsupported HTTP method (`405`), Malformed JSON (`400`).

For full endpoint specifications, parameters, and JSON schemas, see `API_DOCUMENTATION.md`.

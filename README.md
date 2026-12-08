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
│   ├── .htaccess         # Apache URL rewriting & Authorization header pass-through
│   ├── config.php        # PDO MySQL database connection settings
│   ├── helpers.php       # JSON response, validation, and Bearer token helpers
│   └── index.php         # RESTful API router and endpoint controllers
├── database/
│   └── lfms.sql          # MySQL database schema and seeded sample data
├── frontend/
│   ├── css/styles.css    # Application styling
│   ├── js/
│   │   ├── api.js        # Frontend fetch() API wrapper and token session helper
│   │   ├── auth.js       # Login and registration page logic
│   │   ├── items.js      # Campus feed, search/filter, and CRUD modals
│   │   └── admin.js      # Admin dashboard, verification queue, and status control
│   ├── index.html        # Sign-in & Student Registration page
│   ├── items.html        # Campus Lost & Found Portal
│   └── admin.html        # Administrator Dashboard
├── index.php             # Redirects http://localhost/lfms to frontend/index.html
└── README.md             # Installation and execution instructions
```

---

## 3. Prerequisites
* **XAMPP** (with **Apache** and **MySQL** modules enabled, PHP 8.0 or newer)
* A web browser (Chrome, Edge, or Firefox)
* **Postman**, **Insomnia**, or **Thunder Client** for API endpoint testing

---

## 4. Installation and Execution Instructions (XAMPP)

### Step 1: Copy Project Folder to `htdocs`
Clone or copy the `lfms` folder into your XAMPP `htdocs` directory so its path is:
```text
C:\xampp\htdocs\lfms
```

### Step 2: Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** next to both **Apache** and **MySQL**.

### Step 3: Import the Database (`database/lfms.sql`)
1. Open `http://localhost/phpmyadmin` in your browser.
2. Click the **Import** tab at the top.
3. Choose the file `C:\xampp\htdocs\lfms\database\lfms.sql` and click **Import / Go**.
   *(The script automatically creates the `lfms` database, the `users`, `categories`, and `items` tables, and seeds categories, demo accounts, and sample reports.)*

### Step 4: Verify Database Credentials (If Customized)
By default, `api/config.php` connects to `127.0.0.1` (`root` with empty password) and automatically supports standard XAMPP MySQL ports (`3306` and `3307`). If your local MySQL `root` user has a password, update `DB_PASS` in `api/config.php`.

### Step 5: Open the Application
* **Web Interface:** `http://localhost/lfms`
* **API Health Check:** `http://localhost/lfms/api`

---

## 5. Seeded Demo Accounts

| Role | Email | Password | Capabilities |
|------|-------|----------|--------------|
| **Administrator** | `admin@dorsu.edu.ph` | `admin123` | View Admin Dashboard, verify pending lost items, update/delete any report |
| **Student 1** | `meljane@dorsu.edu.ph` | `student123` | Report lost/found items, search verified feed, edit/delete own reports |
| **Student 2** | `angkool@dorsu.edu.ph` | `student123` | Report lost/found items, search verified feed, edit/delete own reports |

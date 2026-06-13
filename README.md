# Athena - Modern Library Management System

Athena is a high-performance, aesthetically stunning Library Management System built with **PHP**, **MySQL (phpMyAdmin)**, and native **AWS S3 Cloud Uploads** (with automatic local storage fallback).

---

## 🚀 Key Features

* **Beautiful Glassmorphic Design**: Curated dark palette with indigo and magenta glowing gradients, micro-animations, and responsive layouts.
* **4-Table Coordinate System**: Maps books to physical shelf locations (Floor, Section, Shelf Number, Row Number).
* **Double-Storage Strategy**: Supports AWS S3 uploading for images using a pure-PHP client (V4 signature-signed PUT request). Falls back to local storage automatically if S3 keys are not provided.
* **Secure Auth Workflow**: User signup and sign-in with robust `password_hash()` (bcrypt) validation.
* **Role-Based Permissions**: 
  * **User & Guests**: Read-only access to browse, search by keyword/year, filter by category, and quick preview coordinates inside a detailed pop-up modal.
  * **Admin**: full CRUD actions (Add, Edit, Delete Books, Categories, and Coordinates).

---

## 📁 Project Architecture

```
library_management_system/
│
├── config/
│   ├── db.php             # Database connection, automatic DB creation & seeding
│   └── s3.php             # AWS S3 uploader class & upload helper wrapper
│
├── assets/
│   └── css/
│       └── style.css      # Custom global CSS stylesheet
│
├── includes/
│   ├── header.php         # Global navigation and session detector
│   └── footer.php         # Footer component
│
├── admin/
│   ├── dashboard.php      # Admin panel and telemetry dashboard
│   ├── add-book.php       # Add book + coordinate form
│   ├── edit-book.php      # Edit book + coordinate form
│   ├── delete-book.php    # Delete book action
│   └── categories.php     # Category CRUD manager
│
├── uploads/               # Local images storage directory (auto-created)
├── index.php              # Public landing page
├── books.php              # Searchable catalog with coordinate preview
├── book-detail.php        # JSON endpoint for catalog preview
├── login.php              # Login screen
├── register.php           # Registration screen
├── logout.php             # Session clear page
├── schema.sql             # SQL database script for manual import
└── README.md              # Project documentation
```

---

## 🛢️ Database Setup (phpMyAdmin)

Athena uses a smart database connector. When you load the application for the first time, it will:
1. Connect to MySQL (`127.0.0.1:3306`).
2. Create the database `library_db` if it doesn't exist.
3. Construct all 4 tables (`category`, `book`, `book_location`, `user`) with constraints.
4. Seed default categories, sample books, coordinate mappings, and test accounts.

### Manual Import Option
If you prefer to load it manually, import [schema.sql](file:///Applications/XAMPP/xamppfiles/htdocs/library_management_system/schema.sql) in phpMyAdmin:
1. Open phpMyAdmin (`http://localhost/phpmyadmin`).
2. Click **Import** at the top.
3. Select `schema.sql` from the project root and click **Go**.

---

## 🔐 Default Test Accounts

| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@library.com` | `Admin123` |
| **User** | `user@library.com` | `User123` |

*You can also create your own User accounts using the **Register** button. Admin accounts are managed directly in the database for security.*

---

## ☁️ AWS S3 Upload Setup

To configure cloud storage for book cover images, open [config/s3.php](file:///Applications/XAMPP/xamppfiles/htdocs/library_management_system/config/s3.php) and enter your AWS S3 details:

```php
define('S3_KEY', 'YOUR_AWS_ACCESS_KEY_ID');
define('S3_SECRET', 'YOUR_AWS_SECRET_ACCESS_KEY');
define('S3_REGION', 'your-s3-region'); // e.g. 'us-east-1'
define('S3_BUCKET', 'your-bucket-name');
```

> [!NOTE]
> If any of these constants are left blank, Athena will automatically fall back to local storage inside the `uploads/` directory, saving a relative link in the database. When you plug in valid credentials, S3 uploads will begin working instantly.

---

## 🖥️ Running Locally

1. Start Apache and MySQL inside your **XAMPP Control Panel**.
2. Place the project folder inside `/Applications/XAMPP/xamppfiles/htdocs/library_management_system`.
3. Open your browser and navigate to:
   [http://localhost/library_management_system/index.php](http://localhost/library_management_system/index.php)

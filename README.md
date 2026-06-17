# Athena - Modern Library Management System

Athena is a high-performance, aesthetically stunning Library Management System built with **PHP**, **MySQL (phpMyAdmin)**, and native **AWS S3 Cloud Uploads** (with automatic local storage fallback).

---

## 🚀 Key Features

* **Beautiful Glassmorphic Design**: Curated dark palette with indigo and magenta glowing gradients, micro-animations, and responsive layouts.
* **4-Table Coordinate System**: Maps books to physical shelf locations (Floor, Section, Shelf Number, Row Number).
* **Local Server Storage**: Cover images are uploaded directly to the local `uploads/` directory on the web server.
* **Secure Auth Workflow**: User signup and sign-in with robust security validation.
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
│   └── upload.php         # Local image uploader configuration helper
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
│   ├── categories.php     # Category CRUD manager
│   └── locations.php      # Location coordinate CRUD manager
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

## 📂 Local Image Upload Setup

Athena uploads cover images directly to the `/uploads/` folder in the project root.

> [!NOTE]
> Ensure the `/uploads/` folder is write-accessible by Apache/XAMPP. The application will attempt to create this folder automatically if it is missing during the first upload.

---

## 🖥️ Running Locally

1. Start Apache and MySQL inside your **XAMPP Control Panel**.
2. Place the project folder inside `/Applications/XAMPP/xamppfiles/htdocs/library_management_system`.
3. Open your browser and navigate to:
   [http://localhost/library_management_system/index.php](http://localhost/library_management_system/index.php)

---

## 🔄 Project Workflow Diagram

### System Flowchart (ASCII)
```text
                     [  Start  ]
                          │
                          ▼
                /───────────────────\
               <  Have an account?   >─────── No ───────┐
                \───────────────────/                   │
                          │                             ▼
                         Yes                       [  Sign Up  ] ◄─────┐
                          │                             │              │
                          │                             ▼              │
                          │                   /───────────────────\    │
                          │                  < Is sign up success? >── No ┘
                          │                   \───────────────────/
                          │                             │
                          │                            Yes
                          │                             │
                          └─────────────┬───────────────┘
                                        │
                                        ▼
                                    [  Login  ] ◄──────────────────────┐
                                        │                              │
                                        ▼                              │
                            [ Input email, password ]                  │
                                        │                              │
                                        ▼                              │
                              /───────────────────\                    │
                             < Login successful?   >───────── No ──────┘
                              \───────────────────/
                                         │
                                         Yes
                                         │
                                         ▼
                               /───────────────────\
                              <   Check User Role   >
                               \───────────────────/
                                /                 \
                           Admin (role=1)      User (role=2)
                              /                     \
                             ▼                       ▼
                    [ Admin Dashboard ]      [ Library Catalog ]
                   (admin/dashboard.php)         (books.php)
```

---

## 🔍 Catalog & Book Preview Flow

### 1. Step-by-Step Flow Logic
- **Start**: User or Guest visits the Library Catalog (`books.php`).
- **Filter Check**: User applies a search keyword, selects a category, or sorts the books.
- **Filter Processing**: The script dynamically filters the catalog display according to chosen criteria.
- **Display**: The browser displays the list of matching books in a styled grid.
- **Preview Modal**:
  - The user clicks **Quick Preview**.
  - Javascript triggers an AJAX fetch to `book-detail.php?id=book_id`.
  - The endpoint retrieves coordinate and category details.
  - The popup modal dynamically populates the coordinate fields (Floor, Section, Shelf Number, Row Number) for the user to view.

### 2. Workflow Diagram
```text
                     [  Start  ]
                          │
                          ▼
                 [ Catalog (books.php) ]
                          │
                          ▼
                /───────────────────\
               < Apply search/filter?>────── Yes ─────► [ Filter by Category, ]
                \───────────────────/                  [   Author, or Year   ]
                          │                                     │
                         No                                     ▼
                          │                            [ Apply filter rules ]
                          │                                     │
                          └─────────────┬───────────────────────┘
                                        │
                                        ▼
                             [ Render Book Grid ]
                                        │
                                        ▼
                             [ Click Quick Preview ]
                                        │
                                        ▼
                             [ Trigger AJAX Fetch ]
                                        │
                                        ▼
                            [ Retrieve book details  ]
                                        │
                                        ▼
                            [ Render popup modal with ]
                            [  shelf location mapping ]
```

---

## 🛠️ Admin Books & Coordinates CRUD Flow

### 1. Step-by-Step Flow Logic
- **Start**: Admin accesses the Admin Dashboard (`admin/dashboard.php`).
- **Choice of Action**: Add a new book, edit a book, or delete a book.
- **Add / Edit Book Flow**:
  - Admin fills out book details, selects a category, chooses a shelf location from the pre-defined dropdown, and uploads a cover image (saved to `/uploads/`).
  - Book registration is initiated.
  - The book information and its coordinate mappings are saved.
  - Changes are saved on success; otherwise, they are discarded.
- **Delete Book Flow**:
  - Admin clicks delete on a book.
  - The system sends a delete request to `admin/delete-book.php`.
  - Deleting the book automatically removes its coordinate mapping details.

### 2. Workflow Diagram
```text
                     [  Start  ]
                          │
                          ▼
               [ Admin Dashboard (.php) ]
                          │
                          ▼
                /───────────────────\
               <    Select Action    >
                \───────────────────/
                 /        │        \
             Add Book  Edit Book  Delete Book
               /          │          \
              ▼           ▼           ▼
        [ add-book ] [ edit-book ] [ delete-book.php ]
              │           │           │
              ▼           ▼           ▼
        [ Fill fields, select  ]   [    Delete book    ]
        [ category & location  ]      │
              │                       ▼
              ▼              [  Remove coordinates  ]
        [ Choose cover image ]        │
              │                       │
              ▼                       │
     /───────────────────\            │
    <   Save changes?     >           │
     \───────────────────/            │
       /               \              │
     Yes               No             │
     /                   \            │
    ▼                     ▼           │
[ Save changes ]  [ Discard changes ] │
    │                     │           │
    └──────────┬──────────┘           │
               │                      │
               ▼                      ▼
         [ Redirect back to Admin Dashboard ]
```

---

## 🏷️ Admin Category Management Flow

### 1. Step-by-Step Flow Logic
- **Start**: Admin visits the Category Manager page (`admin/categories.php`).
- **Choice of Action**: Add a new category, edit an existing category, or delete a category.
- **Add / Edit Category**:
  - Admin inputs or updates the category name.
  - The system registers the category name and saves the changes.
- **Delete Category**:
  - Admin requests deletion of a category.
  - The system checks if any books are currently assigned to this category.
  - If assigned, deletion is blocked (showing an error) to protect catalog integrity.
  - If not assigned, the category is deleted.

### 2. Workflow Diagram
```text
                     [  Start  ]
                          │
                          ▼
                [ categories.php ]
                          │
                          ▼
                /───────────────────\
               <    Select Action    >
                \───────────────────/
                 /        │        \
         Add Category  Edit Category  Delete Category
            /             │             \
           ▼              ▼              ▼
   [ Input name ]  [ Fetch current ]  /───────────────────\
         │         [ category name ] < Category assigned? >──── Yes ──► [ Block & Show ]
         │                │           \───────────────────/             [  Error Message ]
         │                ▼                    │
         │         [ Modify name ]             No
         │                │                    │
         ▼                ▼                    ▼
   [       Save changes      ] ◄─── [  Delete category  ]
         │
         ▼
   [ Refresh Table List ]
```

---

## 📍 Admin Location Management Flow

### 1. Step-by-Step Flow Logic
- **Start**: Admin visits the Location Manager page (`admin/locations.php`).
- **Choice of Action**: Add a new location, edit an existing location, or delete a location.
- **Add / Edit Location**:
  - Admin inputs the physical coordinate parameters: Floor, Section, Shelf Number, and Row Number.
  - The system registers the coordinates and saves the changes.
- **Delete Location**:
  - Admin clicks delete.
  - The system checks if any books in the catalog are currently assigned to this specific shelf location.
  - If books are assigned, deletion is blocked to prevent coordinate mismatches.
  - If no books are assigned, the location coordinate combination is safely removed.

### 2. Workflow Diagram
```text
                     [  Start  ]
                          │
                          ▼
                 [  locations.php  ]
                          │
                          ▼
                /───────────────────\
               <    Select Action    >
                \───────────────────/
                 /        │        \
             Add Location │       Delete Location
               /        Edit      /
              ▼       Location   ▼
        [ Input Floor, ]  │   /───────────────────\
        [ Section, Row ]  │  <  Books assigned?   >──── Yes ──► [ Block & Show ]
              │           │   \───────────────────/             [  Error Message ]
              ▼           ▼            │
        [    Save Location    ]        No
              │                        │
              ▼                        ▼
     [ Refresh Table List ] ◄──── [ Delete Location ]
```

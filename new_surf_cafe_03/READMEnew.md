# Bat Cave Cafe - Reservation & Management System

> A complete web-based reservation and management system for **Bat Cave Cafe**, a late-night study and social spot near Batangas State University Malvar Campus.

[![PHP Version](https://img.shields.io/badge/PHP-7.4+-blue.svg)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange.svg)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active-success.svg)]()

---

## Table of Contents

- [System Overview](#-system-overview)
- [Features](#-features)
- [Technologies Used](#️-technologies-used)
- [Installation Guide](#-installation-guide)
- [Running the System](#-running-the-system)
- [Folder Structure](#-folder-structure)
- [How the System Works](#️-how-the-system-works)
- [Responsive Design](#-responsive-design)
- [Known Issues & Fixes](#-known-issues--fixes)
- [License](#-license)

---

## System Overview

The Bat Cave Cafe system streamlines cafe operations with three main components:

### 🌐 **Public Website**
-  Homepage with cafe information, mission, and vision
-  Interactive menu display organized by categories
-  Upcoming events showcase
-  Room reservation booking system with real-time cost calculation
-  Contact information and operating hours

###  **Admin Panel**
-  Secure authentication system
-  Reservation management (approve, cancel, delete)
-  Conflict detection for overlapping bookings
-  Capacity management (20-person maximum)
-  Event management (create, view, delete)
-  Menu management (add, view, delete items)
-  Real-time dashboard with statistics

###  **Reservation System**
-  Date and time validation
-  Purpose-based pricing (Study vs Event/Gathering)
-  Equipment rental options (Projector, Speaker & Mic)
-  Automatic cost calculation with minimum fee enforcement
-  Conflict detection to prevent double-booking
-  Capacity enforcement across overlapping reservations
-  Reference number generation for tracking

---

##  Features

###  **Public Website Features**

| Feature | Description |
|---------|-------------|
|  **Homepage** | Hero section, feature cards, mission/vision, upcoming events, contact information |
|  **Menu Page** | Categorized menu items with prices (Coffee, Snacks, Beverages) |
|  **Booking Page** | Interactive reservation form with real-time cost calculator |
|  **Responsive Design** | Fully responsive across desktop, tablet, and mobile devices |
|  **Modern UI** | Dark theme with accent colors, smooth animations, icon integration |

###  **Admin Panel Features**

#### Dashboard
-  View all reservations with filtering (status, date)
-  Statistics cards (Pending, Upcoming counts)
-  Approve/Cancel/Delete reservation actions
-  Responsive table layout with mobile card view

####  Events Management
-  Add new events with title, description, and date
-  View all events in table format
-  Delete events

####  Menu Management
-  Add menu items with name, category, and price
-  View all menu items organized by category
-  Delete menu items

####  Security
-  Password-protected admin access
-  Session management
-  Password visibility toggle

###  **Reservation System Logic**

```
 Operating Hours: 1:00 PM - 1:00 AM

 Pricing Structure:
├──  Study: ₱50/hour (minimum ₱75 for < 2 hours)
├──  Events/Gatherings: ₱1,000/hour
└──  Equipment: ₱150/hour per item

 Conflict Detection:
├── Events cannot overlap with ANY reservation
└── Study sessions can overlap if total ≤ 20 people

 Status Workflow: PENDING → APPROVED/CANCELLED
```

---

##  Technologies Used

### **Frontend**
```
 HTML5
 CSS3 (Custom variables, Grid, Flexbox)
 JavaScript (ES6+)
 Lucide Icons - Icon library Google Fonts (Poppins, Inter)
```

### **Backend**
```
 PHP 7.4+
 MySQL/MariaDB
 PDO (PHP Data Objects)
```

### **Server Requirements**
```
 Apache (via XAMPP recommended)
 PHP 7.4 or higher
 MySQL 5.7 or higher
```

---

##  Installation Guide

### ** Prerequisites**
- [XAMPP](https://www.apachefriends.org/download.html) installed on your system

---

### ** Step 1: Download the Project**
1. Download or clone the project files
2. Extract the files if downloaded as ZIP

---

### ** Step 2: Place Project in XAMPP**

1. Locate your XAMPP installation directory
   ```
   Windows: C:\xampp\
   Mac: /Applications/XAMPP/
   Linux: /opt/lampp/
   ```

2. Navigate to the `htdocs` folder

3. Create a new folder named `new_malvar_cafe`

4. Copy all project files into this folder

** Directory structure should be:**
```
C:\xampp\htdocs\new_malvar_cafe\
├── 📁 admin/
├── 📁 assets/
├── 📁 sql/
├── 📄 index.php
├── 📄 config.php
└── ...
```

---

### ** Step 3: Start XAMPP Services**

1. Open **XAMPP Control Panel**
2. ▶ Start **Apache** service
3. ▶ Start **MySQL** service

```
 Apache Running on Port 80
 MySQL Running on Port 3306
```

---

### ** Step 4: Create Database**

1. Open web browser
2. Navigate to: `http://localhost/phpmyadmin`
3. Click **"New"** in left sidebar
4. Create database:
   ```
   Database Name: batcafe_db
   Collation: utf8mb4_unicode_ci
   ```
5. Click **"Create"**

---

### ** Step 5: Import Database Schema**

1. Select `batcafe_db` database
2. Click **"Import"** tab
3. Click **"Choose File"**
4. Select: `sql/batcave_seed.sql`
5. Click **"Go"** to import

**Database will automatically create:**
```
settings table (system rates and fees)
admins table (default admin account)
menu_items table (sample menu items)
events table (sample events)
reservations table (customer bookings)
 reservation_equipment table (equipment selections)
```

---

### ** Step 6: Configure Database Connection (Optional)**

If you need to change database credentials, open `config.php`:

```php
<?php
define('DB_HOST', 'localhost');  //  Usually 'localhost'
define('DB_NAME', 'batcafe_db'); //  Database name
define('DB_USER', 'root');       //  Default XAMPP user
define('DB_PASS', '');           //  Default XAMPP password is empty
?>
```

---

### ** Step 7: Verify Installation**

Navigate to: `http://localhost/new_malvar_cafe/`

** You should see the homepage!**

---

##  Running the System

### **🌐 Access Public Website**

```bash
http://localhost/new_malvar_cafe/
```

** Available Pages:**
| Page | URL |
|------|-----|
|  Homepage | `http://localhost/new_malvar_cafe/index.php` |
|  Menu | `http://localhost/new_malvar_cafe/menu.php` |
|  Booking | `http://localhost/new_malvar_cafe/booking.php` |

---

### ** Access Admin Panel**

```bash
http://localhost/new_malvar_cafe/admin/
```

**Default Login Credentials:**
```
Username: admin
Password: admin123
```

**Admin Pages:**
| Page | URL | Description |
|------|-----|-------------|
|  Dashboard | `admin/dashboard.php` | Manage reservations |
|  Events | `admin/events.php` | Manage events |
|  Menu | `admin/menu.php` | Manage menu items |

---

### ** Security Recommendations**

>  **IMPORTANT:** Change the default admin password immediately after installation!

**Method 1: Via phpMyAdmin**
1. Access `http://localhost/phpmyadmin`
2. Navigate to `batcafe_db` → `admins` table
3. Edit the admin row
4. Generate new password hash using PHP:
   ```php
   <?php echo password_hash('your_new_password', PASSWORD_DEFAULT); ?>
   ```

---

## Folder Structure

```
batcafe/
│
├── 📁 admin/                       # Admin panel files
│   ├── 📄 action.php               # Reservation actions (approve/cancel/delete)
│   ├── 📄 dashboard.php            # Main reservation dashboard
│   ├── 📄 events.php               # Event management page
│   ├── 📄 events_action.php        # Event actions (add/delete)
│   ├── 📄 index.php                # Admin login page
│   ├── 📄 logout.php               # Logout handler
│   ├── 📄 menu.php                 # Menu management page
│   └── 📄 menu_action.php          # Menu actions (add/delete)
│
├── 📁 assets/                      # Static resources
│   ├── 📁 css/
│   │   └── 📄 style.css            # Main stylesheet (all pages)
│   └── 📁 js/
│       └── 📄 booking.js           # Booking form logic and validation
│
├── 📁 sql/
│   └── 📄 batcave_seed.sql         # Database schema and seed data
│
├── 📄 booking.php                  # Reservation booking form
├── 📄 config.php                   # Database connection and helpers
├── 📄 index.php                    # Homepage
├── 📄 menu.php                     # Menu display page
├── 📄 message.php                  # Dynamic message display page
└── 📄 reservation_submit.php       # Reservation form submission handler
```

---

## How the System Works

### **1. Menu System**

```
Flow:
┌─────────────────┐
│  menu_items DB  │
└────────┬────────┘
         │
    ┌────▼─────┐
    │  menu.php │  ◄── Public View
    └──────────┘
         │
    ┌────▼──────────┐
    │ admin/menu.php │  ◄── Admin Manage
    └───────────────┘
```

- Menu items stored in `menu_items` table
- Organized by categories: Coffee, Snacks, Beverages
- Admin can add/delete items via `admin/menu.php`
- Public users view the menu on `menu.php`
- Each item displays name and price in PHP format

---

### ** 2. Upcoming Events**

```
 Flow:
┌─────────────┐
│  events DB  │
└──────┬──────┘
       │
   ┌───▼────────┐
   │ index.php  │  ◄── Shows on Homepage
   └────────────┘
       │
   ┌───▼──────────────┐
   │ admin/events.php │  ◄── Admin Manage
   └──────────────────┘
```

-  Events stored in `events` table
-  Only **future events** appear on homepage
-  Admin can add/delete events
-  Events auto-displayed if available

---

### **3. Reservation Module**

#### **Booking Process:**

```
1️ User fills form (booking.php)
        ↓
2️ JavaScript calculates cost in real-time
        ↓
3️ Client-side validation (date, time, capacity)
        ↓
4️ Form submitted to reservation_submit.php
        ↓
5️ Server-side validation
        ↓
6️ Conflict detection runs
        ↓
7️ If valid → Save as PENDING
        ↓
8️ User receives confirmation + reference number
```

---

#### ** Pricing Logic:**

```php
 Study Session:
├── Base Rate: ₱50/hour
├── Minimum Fee: ₱75 (if booking < 2 hours)
└── Equipment: +₱150/hour per item

 Events/Gatherings:
├── Base Rate: ₱1,000/hour
└── Equipment: +₱150/hour per item
```

**Example Calculation:**
```
Study Session: 3 hours + Projector
= (3 × ₱50) + (3 × ₱150)
= ₱150 + ₱450
= ₱600
```

---

#### **Conflict Detection:**

```
Time Overlap Check:
┌──────────────────────────────────────┐
│ New Booking vs Existing Reservations │
└──────────────────────────────────────┘
                 │
        ┌────────▼────────┐
        │ Time Overlaps?  │
        └────────┬────────┘
                 │
         ┌───────▼───────┐
         │ YES │    │ NO │
         └─────┘    └────┴──► ✅ Allow Booking
           │
    ┌──────▼──────┐
    │ Event Type? │
    └──────┬──────┘
           │
    ┌──────▼──────────────────┐
    │ Event/Gathering?        │
    ├─────────────────────────┤
    │ YES → ❌ BLOCK          │
    │ NO  → Check Capacity    │
    │       └─► If ≤20 ✅     │
    │           If >20 ❌     │
    └─────────────────────────┘
```

---

#### ** Operating Hours Validation:**

```
 Valid Hours:
├── 13:00 - 23:59 (1:00 PM - 11:59 PM)
└── 00:00 - 01:00 (12:00 AM - 1:00 AM)

 Invalid Hours:
└── 02:00 - 12:59 (2:00 AM - 12:59 PM)
```

---

### ** 4. Admin Management**

#### ** Dashboard Workflow:**

```
1️ Admin logs in (admin/index.php)
        ↓
2️ Session created
        ↓
3️ Dashboard displays all reservations
        ↓
4️ Filter by: Status / Date
        ↓
5️ Available Actions:
    ├── ✅ Approve (validates conflicts first)
    ├── ❌ Cancel (changes status)
    └── 🗑️ Delete (permanent removal)
```

---

#### ** Approval Validation:**

```
Admin clicks "Approve"
        ↓
Check overlapping approved reservations
        ↓
┌───────────────────────────────┐
│ Overlap with Event/Gathering? │
├───────────────────────────────┤
│ YES → ❌ Block Approval       │
│ NO  → Continue...             │
└───────────────┬───────────────┘
                ↓
┌───────────────────────────────┐
│ Overlap with Study sessions?  │
├───────────────────────────────┤
│ YES → Check total capacity    │
│       ├─► If ≤20 → ✅ Approve │
│       └─► If >20 → ❌ Block   │
│ NO  → ✅ Approve              │
└───────────────────────────────┘
```

---

##  Responsive Design

### ** Breakpoint Strategy**

```
 Desktop (1025px+)
├── Multi-column layouts
├── Full navigation with text
├── Side-by-side form + calculator
└── Table view for admin

 Tablet (768px - 1024px)
├── Adjusted columns
├── Simplified navigation
├── Stacked form sections
└── Maintained table structure

 Mobile (320px - 767px)
├── Single-column layouts
├── Icon-only navigation
├── Stacked form elements
├── Card-based table view
└── Touch-optimized buttons
```

---

### ** Responsive Features**

| Feature | Implementation |
|---------|----------------|
|  Layout | CSS Grid + Flexbox |
|  Approach | Mobile-first |
|  Breakpoints | 360px, 480px, 768px, 1024px |
|  Touch Targets | Minimum 44px |
|  Typography | Responsive font sizes |

---

### ** Admin Table Responsiveness**

**Desktop View:**
```
┌──────────────────────────────────────────┐
│ Ref # │ Date │ Time │ ... │ Actions     │
├──────────────────────────────────────────┤
│ Data  │ Data │ Data │ ... │ ✅ ❌ 🗑️   │
└──────────────────────────────────────────┘
```

**Mobile View (Card Layout):**
```
┌────────────────────────┐
│ REF #                  │
│ RES-ABC123             │
├────────────────────────┤
│ DATE                   │
│ Jan 15, 2025           │
├────────────────────────┤
│ TIME                   │
│ 2:00 PM                │
├────────────────────────┤
│ ACTIONS                │
│ [Approve Button]       │
│ [Cancel Button]        │
│ [Delete Button]        │
└────────────────────────┘
```

---

##  Known Issues & Fixes

### ** Issue 1: Time Validation (FIXED)**

**Problem:** 
Original validation rejected valid times between 1 PM - 1 AM.

**Fix Applied** in `reservation_submit.php`:

```php
// CORRECT validation for 1:00 PM - 1:00 AM
if (!(($hour >= 13 && $hour <= 23) || ($hour >= 0 && $hour <= 1))) {
    // Show error
}
```

**Logic:**
- Accepts hours 13-23 (1 PM - 11:59 PM)
- Accepts hours 0-1 (12 AM - 1:00 AM)

---

### **Issue 2: Mobile Table Layout (FIXED)**

**Problem:** 
Admin dashboard table not responsive on mobile.

**Fix Applied** in `style.css`:

```css
@media (max-width: 1024px) {
    /* Convert table to cards */
    .admin-table tbody tr {
        display: block;
        border: 1px solid var(--border);
        border-radius: var(--radius);
    }
    
    .admin-table td {
        display: grid;
        grid-template-columns: 140px 1fr;
    }
    
    .admin-table td::before {
        content: attr(data-label);
        font-weight: 600;
    }
}
```

---

### **Issue 3: Menu Item 'Available' Field (FIXED)**

**Problem:** 
New menu items had undefined `available` status.

**Fix Applied** in `admin/menu_action.php`:

```php
// Explicitly set available = 1
$stmt = $pdo->prepare("
    INSERT INTO menu_items 
    (name, category, price_php, available, created_at) 
    VALUES (?, ?, ?, 1, NOW())
");
```

---

### **Issue 4: Action Button Alignment (FIXED)**

**Problem:** 
Desktop action buttons displayed horizontally, causing misalignment.

**Fix Applied** in `style.css`:

```css
/* Desktop actions - vertical stack */
.admin-table .desktop-actions {
    display: flex !important;
    flex-direction: column !important;
    gap: 0.5rem !important;
}
```

**Result:**
- All action buttons stack vertically
- Consistent width and alignment
- Better UX on all devices

---

### **Issue 5: Events Section Responsiveness (FIXED)**

**Problem:** 
Events section overflowed on mobile devices.

**Fix Applied** in `style.css`:

```css
@media (max-width: 768px) {
    .event-card {
        flex-direction: column;
        padding: 1.5rem;
    }
    
    .event-card h3,
    .event-card p {
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
}
```

---

## 📄 License

This project is licensed under the **MIT License**.

```
MIT License

Copyright (c) 2025 Bat Cave Cafe

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

---

## Developer Notes

### **System Design Philosophy**

```
 Clean, maintainable code structure
 PDO prepared statements (SQL injection prevention)
 Session-based authentication
 Server-side validation for all inputs
 Mobile-first responsive design
```

---

### ** Future Enhancement Opportunities**

| Enhancement | Description |
|-------------|-------------|
|  Email Notifications | Reservation confirmations |
|  Customer Dashboard | Track booking history |
|  Payment Integration | Online payment support |
|  SMS Notifications | Booking updates |
|  Analytics | Advanced reporting |
|  Calendar View | Visual reservation calendar |
|  User Registration | Customer account system |

---

### ** Database Maintenance**

```
 Regular Tasks:
├──  Backup batcafe_db database weekly
├──  Archive old reservations monthly
├──  Monitor table sizes for performance
└──  Review error logs regularly
```

---

##  Credits

**Developed for:** Bat Cave Cafe, Malvar, Batangas  
**Near:** Batangas State University Malvar Campus  

**Technologies:**
-  Icons: [Lucide Icons](https://lucide.dev/)
-  Fonts: [Google Fonts](https://fonts.google.com/)

---

##  Support

For support or questions, contact the cafe directly or refer to the documentation above.

---

<div align="center">

**Made with  for Bat Cave Cafe**

</div>
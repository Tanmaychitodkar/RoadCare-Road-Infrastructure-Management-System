# RoadCare Reporting System

A comprehensive web-based Road Infrastructure Management System developed as a B.Tech 5th Semester DBMS Project.

## 📋 Project Overview

RoadCare is a citizen-centric platform that enables citizens to report road infrastructure issues, track their status, and allows administrators and repair crews to manage and resolve these issues efficiently.

## ✨ Features

### For Citizens
- **User Registration & Login** - Secure authentication system
- **Report Submission** - Submit road issues with photos, location, and details
- **Issue Types** - Potholes, Streetlights, Road Cracks, Flooding, Sign Damage, Garbage
- **Real-time Tracking** - Track report status from submission to resolution
- **Location Services** - GPS integration for accurate location reporting
- **Image Upload** - Attach photos of road issues
- **Dashboard** - View statistics and recent reports

### For Admin
- **Report Management** - View, filter, and manage all reports
- **Status Updates** - Change report status and severity
- **Work Order Creation** - Create and assign work orders to repair crews
- **User Management** - View and manage all system users
- **Crew Management** - Manage repair crews and their details
- **Analytics Dashboard** - View system-wide statistics and metrics

### For Staff/Crew Members
- **Assigned Work Orders** - View all assigned work orders
- **Status Updates** - Update work order progress
- **Maintenance History** - Log maintenance activities, materials, and hours
- **Location Access** - View issue locations on maps
- **Cost Tracking** - Record estimated and actual costs

## 🛠️ Technologies Used

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Icons**: Font Awesome 6
- **Server**: XAMPP (Apache + MySQL)

## 📦 Installation

### Prerequisites
- XAMPP (with Apache and MySQL)
- Web browser (Chrome, Firefox, Edge, etc.)
- Git (optional)

### Step-by-Step Setup

1. **Install XAMPP**
   - Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
   - Start Apache and MySQL services from XAMPP Control Panel

2. **Setup Project Files**
   ```
   The project is already in: C:\xampp\htdocs\road\
   ```

3. **Create Database**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Click on "Import" tab
   - Choose file: `C:\xampp\htdocs\road\database\roadcare.sql`
   - Click "Go" to import the database

4. **Configure Database Connection** (Already configured)
   - File: `config/database.php`
   - Default settings:
     ```php
     DB_HOST: localhost
     DB_USER: root
     DB_PASS: (empty)
     DB_NAME: roadcare
     ```

5. **Access the Application**
   - Open browser and navigate to: http://localhost/road/
   - The home page should load successfully

## 👥 Default User Accounts

| Username | Password | Role | Description |
|----------|----------|------|-------------|
| admin | password123 | Admin | Full system access |
| john_doe | password123 | Citizen | Can submit reports |
| jane_smith | password123 | Citizen | Can submit reports |
| staff1 | password123 | Staff | Can manage work orders |

## 📂 Project Structure

```
road/
├── admin/                  # Admin panel pages
│   ├── reports.php         # Manage all reports
│   ├── view_report.php     # View report details
│   ├── edit_report.php     # Edit report
│   ├── create_work_order.php # Create work orders
│   ├── users.php           # User management
│   └── crews.php           # Crew management
├── assets/                 # Static assets
│   ├── css/
│   │   └── style.css       # Main stylesheet
│   └── js/
│       └── script.js       # JavaScript functions
├── auth/                   # Authentication
│   ├── login.php           # Login page
│   ├── register.php        # Registration page
│   └── logout.php          # Logout handler
├── citizen/                # Citizen portal
│   ├── report.php          # Submit new report
│   ├── my_reports.php      # View my reports
│   └── view_report.php     # View report details
├── config/                 # Configuration files
│   ├── config.php          # Main config
│   └── database.php        # Database connection
├── database/               # Database files
│   └── roadcare.sql        # Database schema & sample data
├── includes/               # Reusable components
│   ├── header.php          # Header template
│   └── footer.php          # Footer template
├── staff/                  # Staff portal
│   ├── work_orders.php     # View work orders
│   ├── view_work_order.php # View details
│   └── update_work_order.php # Update status
├── uploads/                # Uploaded images (auto-created)
├── index.php               # Homepage
├── dashboard.php           # Main dashboard
└── README.md               # This file
```

## 🗃️ Database Schema

### Main Tables
- **Users** - User accounts and authentication
- **Reports** - Road issue reports submitted by citizens
- **Locations** - Geographic details of reported issues
- **IssueTypes** - Categories of road issues
- **Statuses** - Report and work order statuses
- **Work_Orders** - Repair work assignments
- **Repair_Crews** - Maintenance crews
- **Crew_Members** - Crew-user relationships
- **Maintenance_History** - Work logs and updates
- **Damage_Claims** - Citizen damage claims (optional)

## 🔧 Configuration

### Changing Database Credentials
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'roadcare');
```

### Upload Settings
Edit `config/config.php`:
```php
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']);
```

## 📱 User Guide

### For Citizens

1. **Register an Account**
   - Click "Register" from homepage
   - Fill in all required details
   - Submit to create account

2. **Submit a Report**
   - Login and click "New Report"
   - Select issue type
   - Set severity level (1-10)
   - Describe the issue
   - Add location details
   - Optionally use GPS location
   - Upload a photo
   - Submit report

3. **Track Reports**
   - Go to "My Reports"
   - View status of all your reports
   - Click "View" for detailed information

### For Admin

1. **Manage Reports**
   - View all reports from "All Reports"
   - Filter by status or issue type
   - Click "View" to see details
   - Click "Edit" to update report details

2. **Create Work Orders**
   - Open a report
   - Click "Create Work Order"
   - Assign crew
   - Set start date and estimated cost
   - Submit to create work order

3. **Manage Users & Crews**
   - View all users from "Users" menu
   - View all crews from "Crews" menu

### For Staff

1. **View Work Orders**
   - Login and go to "Work Orders"
   - View all assigned work orders

2. **Update Status**
   - Open a work order
   - Click "Update"
   - Change status
   - Add maintenance record (action, materials, hours)
   - Set completion date and actual cost
   - Submit update

## 🎨 Features Implemented

- ✅ User authentication and authorization
- ✅ Role-based access control (Citizen, Admin, Staff)
- ✅ Report submission with image upload
- ✅ GPS location integration
- ✅ Status tracking system
- ✅ Work order management
- ✅ Maintenance history logging
- ✅ Dashboard with statistics
- ✅ Responsive design
- ✅ Form validation
- ✅ Session management
- ✅ SQL injection protection
- ✅ XSS protection

## 🔒 Security Features

- Password hashing using PHP's password_hash()
- Prepared statements to prevent SQL injection
- Input sanitization
- Session-based authentication
- CSRF protection (basic)
- Role-based access control
- File upload validation

## 🐛 Troubleshooting

### Database Connection Error
- Ensure MySQL is running in XAMPP
- Verify database credentials in `config/database.php`
- Check if database 'roadcare' exists

### Images Not Uploading
- Check if `uploads/` folder exists
- Verify folder has write permissions (777)
- Check file size and type restrictions

### Login Issues
- Clear browser cookies and session
- Verify user exists in database
- Check password matches default: `password123`

## 📈 Future Enhancements

- Email notifications
- SMS alerts
- Real-time chat support
- Mobile application
- Advanced analytics and reporting
- GIS map integration
- Payment gateway for damage claims
- Multi-language support

## 👨‍💻 Development Team

**B.Tech DBMS Project**
- Database Design & Implementation
- Full-Stack Web Development
- UI/UX Design
- Testing & Documentation

## 📝 License

This project is developed for educational purposes as part of B.Tech 5th Semester DBMS coursework.

## 📞 Support

For issues or questions:
- Check the troubleshooting section
- Review the database schema
- Verify all files are in correct locations
- Ensure XAMPP services are running

---

**© 2025 RoadCare Reporting System - B.Tech DBMS Project**

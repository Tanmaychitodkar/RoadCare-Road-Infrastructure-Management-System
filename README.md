# 🚧 RoadCare – Road Infrastructure Reporting & Management System

### Report. Track. Manage. Improve.

**Making roads better through technology.**

RoadCare is a web-based platform designed to simplify road infrastructure issue reporting and management. It connects citizens, administrators, and repair staff through one system, making it easier to report problems, monitor progress, and coordinate repair activities.

---

## ✨ Key Features

| Module | Features |
|---|---|
| 👤 Citizen Portal | Register, report road issues, upload images and track complaints. |
| 🛡️ Admin Panel | Manage users, review reports, assign staff and create work orders. |
| 🧰 Staff Panel | View assigned tasks and update repair progress. |
| 📊 Dashboard | Monitor complaints, statuses and repair activities. |
| 🤖 AI Integration | Optional AI-based issue prediction with manual fallback. |

## 🔄 How It Works

**Report → Review → Assign → Repair → Track**

1. Citizens submit road-related complaints.
2. Administrators review reported issues.
3. Repair tasks are assigned to staff.
4. Staff update work progress.
5. Citizens track complaint status.

## 🛠️ Technology Stack

- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5
- **Backend:** PHP
- **Database:** MySQL / MariaDB
- **Development:** XAMPP
- **Additional:** Optional Python-based AI service

## 🚀 Getting Started

**Requirements:** XAMPP, PHP, MySQL and a web browser.

1. Clone or download this repository.
2. Place the project folder inside `C:\xampp\htdocs\`.
3. Start Apache and MySQL in XAMPP.
4. Open phpMyAdmin and import `database/roadcare.sql`.
5. Copy `.env.example` to `.env`.
6. Configure database settings in `.env`.
7. Visit `http://localhost/road/` (replace `road` with your folder name if different).

## 🔐 Demo Login

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `RoadCareDemo@2026` |
| Staff | `staff1` | `RoadCareDemo@2026` |
| Citizen | `john_doe` | `RoadCareDemo@2026` |

*Sample credentials are for local demonstration only. Change them before real deployment.*

## 📁 Project Structure

- `admin/` – Administration and management
- `citizen/` – Issue reporting and complaint tracking
- `staff/` – Work-order management
- `auth/` – Login and registration
- `config/` – Application configuration
- `database/` – SQL schema and migrations
- `assets/` – Stylesheets, scripts and images
- `includes/` – Shared components
- `uploads/` – Report image storage

## 🎓 Academic Project

**Degree:** B.Tech Computer Engineering  
**Institute:** SVKM's Institute of Technology, Dhule  
**Academic Year:** 2026–2027

## 👨‍💻 Developer

**Tanmay Chitodkar**

[LinkedIn](https://www.linkedin.com/in/tanmay-chitodkar-892983249/) · [GitHub](https://github.com/)

---

*Built with technology, focused on better roads. 🚧*

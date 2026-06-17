## College Administration Management System
A PHP and MySQL-based web application developed to automate and simplify academic and administrative activities within a college environment. Built as a final-year BCA project at **Srinivas University, Mangalore** (2023–2026).

## 🔗 Live Demo

> 🌐 **Live Site:** https://nova-crest-university.infy.click/college_admin_system/index.php
> 

> ⚠️ Note: Best viewed on desktop. Mobile users will see a compatibility banner.
> 

---

## 📌 About the Project

The **College Administration Manager (CAM)** is a centralized web-based platform for managing all key college operations — from student records and faculty details to examination hall allocation, seating arrangements, and marks management. It features **role-based access** for three user types: Admin, Faculty, and Student.

---

## 🛠️ Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Server:** Apache (via XAMPP)
- **Tools:** Visual Studio Code, XAMPP

---

## 📁 Project Structure

```
college-administration-management-system/
├── academics/
├── assets/branding/
├── attendance/
├── disciplinary/
├── exams/
├── faculty/
├── fees/
├── hall_tickets/
├── includes/
├── portal/
├── projects/
├── students/
├── timetable/
├── uploads/
├── college_admin_system.sql
├── dashboard.php
├── db.php
├── index.php
└── logout.php
```

---

## ✨ Features

### 👨‍💼 Admin Portal

- Manage Students — add, edit, delete student records
- Manage Faculty — maintain faculty profiles and assignments
- Attendance Management — record and monitor student attendance
- Examination Management — schedule exams and manage exam details
- Hall Allocation — auto-assign students to examination halls
- Seating Arrangement — generate seating with register numbers and room details
- Hall Ticket Generation — automated hall ticket generation
- Marks Management — enter and manage student marks records
- 2D & 3D Hall View — visual seating layout viewer
- Dashboard — overview of attendance, exams, student statistics

### 👨‍🏫 Faculty Portal

- View and manage student records
- Handle attendance marking
- View examination schedules
- Access hall allocation and seating arrangements
- Faculty dashboard with relevant academic info

### 🎓 Student Portal

- View personal attendance records
- View examination schedule
- Check seating arrangement
- Download/view hall ticket
- View marks and academic performance
- Student dashboard with academic summary

---

## 🗃️ Database Tables

| Table | Description |
| --- | --- |
| admin | Admin user credentials and profile |
| students | Student records and academic info |
| faculty | Faculty details and assignments |
| attendance | Student attendance records |
| exams | Examination schedules and details |
| exam_halls | Exam hall definitions and capacity |
| exam_seating | Seating assignments per exam |
| hall_tickets | Generated hall ticket records |
| subjects | Subject/course listings |
| marks | Student marks per subject and exam |

---

## 🚀 Local Setup

1. Clone this repository
    
    ```
    git clone https://github.com/moosadot/college-administration-management-system.git
    ```
    
2. Move the project folder to your XAMPP `htdocs` directory
3. Start **Apache** and **MySQL** in XAMPP Control Panel
4. Import the database:
    - Open `phpMyAdmin` → Create a new database (e.g. `college_admin`)
    - Import `college_admin_system.sql`
5. Update `db.php` with your database credentials if needed
6. Open in browser: `http://localhost/college-administration-management-system/`

---

## 🔐 Default Login Credentials

### 👨‍💼 Admin

| Field | Value |
| --- | --- |
| Username | `admin` |
| Password | `admin123` |

### 👨‍🏫 Faculty

| Field | Value |
| --- | --- |
| Username (Email) | `ravi.shetty@faculty.com` |
| Password | `password123` |

### 🎓 Student

| Field | Value |
| --- | --- |
| Username (Email) | `aarav.gowda01@gmail.com` |
| Password | `Aarav@101` |

---

## 📷 Screenshots

> Screenshots are available in the `/screenshots` folder in the repository.
> 
- Home Page
- Login Page
- Admin Dashboard
- Student Management
- Faculty Management
- Attendance Page
- Examination Page
- Hall Ticket Page
- Marks Page
- Faculty Dashboard
- Student Dashboard

---

## 👥 Contributors

- **Moosa Mubasir**
- **Mohammad Afeez**

---

## 📜 License

This project is an academic submission. All rights reserved by the authors.

# Smart Mess Management System

A web-based mess management system developed using PHP and MySQL. It helps students and mess contractors manage daily mess activities through a centralized platform.

## About the Project

Smart Mess Management System is designed to simplify mess operations in a university. Students can access menus, book meals, submit feedback, raise complaints, and check fee and payment records.

Contractors can manage menus, view meal bookings, respond to complaints, manage fees, and publish announcements.

## Features

### Student Module
- Student registration and login
- View daily breakfast, lunch, and dinner menus
- Meal booking (Yes/No)
- Anonymous weekly feedback
- Submit and track complaints
- View mess fee details
- View payment history
- View announcements

### Contractor Module
- Contractor login and dashboard
- Add, edit, and delete meal menus
- View student meal bookings
- View student feedback
- Manage complaints
- Manage mess fees
- View payment records
- Publish announcements

### Owner Module
- Owner login and dashboard
- Register universities and colleges
- Create contractor accounts

## Technologies Used

- Frontend: HTML, CSS
- Backend: PHP
- Database: MySQL
- Local Server: XAMPP
- Code Editor: Visual Studio Code

## Project Structure

```text
Smart_Mess/
│
├── config/
│   ├── database.php
│   └── auth.php
│
├── owner/
├── contractor/
├── student/
├── admin/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── includes/
├── index.php
├── logout.php
└── README.md
```

## Installation and Setup

1. Install XAMPP.
2. Clone or download this repository.
3. Place the project folder inside `C:\xampp\htdocs\`.
4. Start Apache and MySQL from XAMPP.
5. Open phpMyAdmin.
6. Create a database named `smart_mess`.
7. Import the project database SQL file.
8. Configure database credentials in `config/database.php`.
9. Open the project in your browser:

```text
http://localhost/Smart_Mess/
```

## Project Status

The project is currently under development. It is being tested locally using XAMPP.

## Future Improvements

- Online payment gateway integration
- Improved security and validation
- Database backup system
- Deployment on a PHP-supported hosting platform

## Author

Developed as an academic software project.

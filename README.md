# Barber Shop Booking System

A web application built with PHP and MySQL for booking barber shop appointments online.

**University:** Jamhuriya University of Science & Technology  
**Faculty:** Computer Science & IT  
**Course:** Web Application Development (PHP & MySQL)  
**Class:** CA236

## Group Members (Group 12)

| No. | Name | ID |
|-----|------|----|
| 1 | Abdishakur Abdirshid Mohamed | C1230720 |
| 2 | Abdinor Mohamed Ahmed | C1230234 |
| 3 | Abdirahman Isse Abdi | C1230576 |
| 4 | Ismail Abdukadir Mohamud | C1230483 |

## Project Description

Customers create an account, login and book an appointment by choosing a service, a barber,
a date and a time. Staff manage the bookings. The admin manages the whole website from the
control panel. All website content is read from the database.

## Features

- Public home page with header, horizontal navigation, left sidebar, content area and footer
- User registration with profile picture, user type and status
- Login with "Remember me", logout and forgot password
- Sessions and cookies for authentication and access control
- Automatic session expiry after 5 minutes of inactivity
- Dashboard with select, insert, update and delete functions
- Online booking that prevents double booking of a barber
- Form validation, hashed passwords, prepared statements and CSRF protection
- ## Our Work

Our group set up, ran, checked and published this project on GitHub.
AI (Claude by Anthropic) built the code, database and documentation and guided us.

## User Roles

| Role | Access |
|------|--------|
| Admin | Users, bookings, services, barbers, pages, sidebar, header and footer |
| Staff | All bookings (account must be activated by the admin) |
| Customer | Own bookings only |

## Technologies

PHP, MySQL, HTML, CSS, XAMPP

## Database Tables

`users`, `services`, `barbers`, `bookings`, `pages`, `sidebar`, `settings`

## Project Structure

```
barber/
├── index.php          Public home page
├── register.php       User registration
├── login.php          Login
├── logout.php         Logout
├── forgot.php         Password reset
├── dashboard.php      Control panel
├── manage.php         Select, insert, update, delete
├── database.sql       Database file
├── README.md          Project documentation
├── assets/style.css   External style sheet
├── includes/
│   ├── db.php         Database connection
│   ├── functions.php  Sessions, cookies, validation
│   ├── header.php     Header, navigation, sidebar
│   └── footer.php     Footer
└── uploads/           Uploaded images
```

## How to Run

1. Copy the `barber` folder into `C:\xampp\htdocs\`
2. Start Apache and MySQL in XAMPP
3. Open `http://localhost/phpmyadmin`, click **Import** and choose `database.sql`
4. Open `http://localhost/barber`

   

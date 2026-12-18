# RecruitTrack – Recruitment Management System

RecruitTrack is a web-based Recruitment Management System built using Core PHP and MySQL. It helps administrators manage job openings, candidate profiles, applications, and recruitment progress through a centralized dashboard.

## Features

### Admin Authentication
- Admin registration and login
- Secure password hashing
- Session-based authentication
- Logout functionality

### Dashboard
- Recruitment statistics
- Total jobs, candidates, and applications
- Pending, shortlisted, and hired application counts
- Application analytics with Chart.js
- Quick actions for common tasks

### Job Management
- Create, view, edit, and delete jobs
- Activate or close job openings
- Search and pagination

### Candidate Management
- Add and manage candidate profiles
- Upload and access resumes
- Edit and delete candidate records
- Search and pagination

### Application Management
- Create and view applications
- Track application status
- Shortlist, reject, hire, or review candidates
- Delete applications
- Search, filter, and pagination

### Admin Profile
- View and update profile information
- Change account password

## Technologies Used

- PHP 8.x
- MySQL 8.x
- HTML5
- Custom CSS3
- Vanilla JavaScript
- Chart.js
- PDO for database connectivity

## Project Structure

```text
RecruitTrack/
├── admin/
├── applications/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
├── candidates/
├── config/
├── database/
│   └── recruittrack.sql
├── includes/
├── jobs/
├── uploads/
│   └── resumes/
├── .gitignore
├── index.php
└── README.md
```

## Installation and Setup

### 1. Requirements

- XAMPP
- PHP 8.x
- MySQL
- Web browser

### 2. Clone the Repository

```bash
git clone https://github.com/Vrajj39/RecruitTrack.git
```

### 3. Move the Project

Move the downloaded project into your XAMPP `htdocs` directory.

### 4. Create the Database

1. Start Apache and MySQL from XAMPP.
2. Open phpMyAdmin.
3. Create a database named `recruittrack`.
4. Select the database.
5. Import `database/recruittrack.sql`.


### 5. Configure Database Connection

1. Navigate to the `config` folder.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Open `database.php`.
5. Update the database username and password according to your local MySQL configuration.

Example:

- Database name: `recruittrack`
- Username: `root`
- Password: Your local MySQL password

The actual `database.php` file is excluded from GitHub to protect local database credentials.

### 6. Run the Application

Open your browser and visit:

```text
http://localhost/RecruitTrack/
```

The application will redirect you to the appropriate admin page.

## Database Design

RecruitTrack uses four main database tables:

| Table | Description |
|---|---|
| admins | Stores administrator accounts |
| jobs | Stores job openings |
| candidates | Stores candidate information |
| applications | Stores candidate job applications |

The SQL export contains the database structure without personal records. Register the first administrator through the application's registration page.

## Security Features

- Password hashing using PHP password functions
- PDO prepared statements
- Session-based authentication
- CSRF protection
- Input validation and output escaping
- Protected application pages
- Resume upload validation
- Git ignore rules for uploaded resumes and sensitive files

## Screenshots

Screenshots of the dashboard, jobs, candidates, applications, and profile pages will be added here.

## Project Status

Main application modules have been implemented and tested locally.

## Future Improvements

- Email notifications
- Interview scheduling
- Resume parsing
- Advanced recruitment analytics
- Multiple administrator roles

## Author

**Vrajj39**

GitHub: [@Vrajj39](https://github.com/Vrajj39)

---

If you find this project useful, consider giving the repository a star!

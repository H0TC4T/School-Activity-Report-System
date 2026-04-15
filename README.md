# School Activity Report System

A comprehensive web-based platform for educational institutions to manage and track school activities and student participation.

## Introduction

### Overview

In modern educational institutions, tracking student participation in extracurricular activities is crucial for holistic student development assessment. However, many schools still rely on manual, paper-based systems that are time-consuming, error-prone, and difficult to maintain. The **School Activity Report System** addresses these challenges by providing a centralized, digital solution that transforms how schools manage, track, and report student activities.

This web-based application leverages modern PHP technology stack, MySQL database management, and responsive design principles to deliver an intuitive, efficient, and scalable platform accessible from any device with a web browser.

### (a) Application Name

**School Activity Report System (SARS)**

A comprehensive web-based management platform designed specifically for educational institutions to streamline activity tracking and student participation monitoring.

### (b) Objective of the Application

The School Activity Report System was developed to address critical pain points in traditional activity management workflows within educational institutions. The primary objectives include:

**1. Digital Transformation of Activity Management**
- Replace manual, paper-based record-keeping with a centralized digital database
- Reduce administrative overhead and minimize human error in data entry
- Ensure data integrity and consistency across all records

**2. Enhanced Visibility and Transparency**
- Provide real-time insights into student participation patterns
- Enable administrators to identify underperforming areas or underserved student groups
- Create transparent reporting mechanisms for stakeholders (teachers, parents, administrators)

**3. Data-Driven Decision Making**
- Generate comprehensive analytics and visualizations for activity trends
- Support evidence-based planning for future activities and resource allocation
- Track key performance indicators (KPIs) such as participation rates and activity diversity

**4. Improved Efficiency and Productivity**
- Automate report generation to save hours of manual work
- Enable bulk data operations through Excel integration
- Streamline workflows with intuitive user interfaces and search capabilities

**5. Collaboration and Access Control**
- Support multiple users with role-based permissions (administrators and teachers)
- Facilitate team collaboration through teacher groups
- Maintain data security while ensuring appropriate access levels

**6. Professional Documentation**
- Generate presentation-quality PDF reports for official documentation
- Provide standardized templates for consistency
- Archive historical data for accreditation and audit purposes

### (c) Functionality of the Application

The School Activity Report System is architected around eight interconnected modules, each designed to address specific aspects of activity management. The comprehensive functionality includes:

#### 1. Student Management Module
**Purpose:** Centralized repository for student information with comprehensive data management capabilities.

**Key Features:**
- **CRUD Operations:** Complete Create, Read, Update, Delete functionality for student records
- **Comprehensive Student Profiles:** Store detailed information including student ID, full name (English and Chinese), class, gender, race, religion, and contact email
- **Bulk Import/Export:** Excel-based batch operations for efficient data migration and backup
- **Advanced Search & Filtering:** Multi-criteria search functionality to quickly locate student records
- **Data Validation:** Built-in validation to ensure data integrity and prevent duplicate entries
- **Scalability:** Designed to handle large student populations efficiently

**Benefits:** Eliminates redundant data entry, ensures data consistency, and provides quick access to student information for activity enrollment.

#### 2. Activity Management Module
**Purpose:** Comprehensive toolkit for creating, organizing, and managing school activities across various categories.

**Key Features:**
- **Activity Creation Wizard:** User-friendly interface for defining new activities with rich metadata
- **Categorization System:** Support for multiple activity types (Academic Competitions, Sports Events, Cultural Programs, Community Service, Leadership Activities, Arts & Music, STEM Projects, and more)
- **Timeline Management:** Define activity duration with start and end dates for better scheduling
- **Visibility Control:** Toggle between public and private activities based on administrative requirements
- **Activity Description:** Rich text descriptions to provide complete context and objectives
- **Activity Lifecycle Tracking:** Monitor activities from planning through completion

**Benefits:** Streamlines activity planning, prevents scheduling conflicts, and maintains organized records of all institutional activities.

#### 3. Participation Tracking Module
**Purpose:** Record and monitor student engagement in various activities with detailed participation history.

**Key Features:**
- **Student-Activity Linking:** Associate students with specific activities they participate in
- **Participation Records:** Maintain comprehensive logs of all student involvements
- **Historical Data:** Access complete participation history for each student
- **Activity Rosters:** View all participants for any given activity
- **Individual Student Reports:** Generate detailed activity portfolios for individual students
- **Participation Analytics:** Track engagement levels and identify participation trends

**Benefits:** Provides holistic view of student involvement, supports co-curricular transcript generation, and helps identify students needing encouragement to participate.

#### 4. Report Generation Module
**Purpose:** Automated creation of professional, presentation-ready reports for various stakeholders.

**Key Features:**
- **PDF Export:** Generate high-quality PDF documents suitable for official use
- **Presentation-Style Formatting:** Professional layouts designed for formal presentations
- **Customizable Report Content:** Select specific activities, students, or date ranges
- **Preview Functionality:** Review reports before finalizing to ensure accuracy
- **Visibility Toggle:** Control whether reports are publicly accessible or restricted
- **Report Archiving:** Maintain historical reports for auditing and accreditation purposes
- **Batch Report Generation:** Create multiple reports simultaneously for efficiency

**Benefits:** Saves countless hours of manual report creation, ensures consistency in documentation, and provides professional outputs for stakeholders.

#### 5. Data Analytics & Visualization Module
**Purpose:** Transform raw data into actionable insights through interactive dashboards and visual analytics.

**Key Features:**
- **Comprehensive Dashboard:** At-a-glance overview with key performance indicators (total students, activities, reports, participation count)
- **Interactive Charts:** Dynamic visualizations including bar charts, line graphs, and pie charts
- **Trend Analysis:** Identify patterns in activity participation over time
- **Multi-Dimensional Filtering:** Analyze data by month, activity type, teacher, or individual student
- **Statistical Summaries:** Automatic calculation of participation rates and engagement metrics
- **Export Capabilities:** Download analytics data for further analysis in external tools

**Benefits:** Enables evidence-based decision making, identifies areas needing improvement, and demonstrates program effectiveness to stakeholders.

#### 6. Teacher Management Module
**Purpose:** Multi-user platform with role-based access control ensuring security and appropriate permissions.

**Key Features:**
- **User Authentication System:** Secure login with password hashing and session management
- **Role-Based Access Control (RBAC):** Differentiate between administrator and regular teacher privileges
- **Admin Privileges:** Full system access including user management and system configuration
- **Teacher Accounts:** Restricted access to own activities and assigned responsibilities
- **Teacher Groups:** Create collaborative groups for department-based or program-based teams
- **Activity Ownership:** Track which teacher created or manages each activity
- **Audit Trail:** Monitor user actions for accountability

**Benefits:** Ensures data security, prevents unauthorized access, supports collaborative work, and maintains clear accountability.

#### 7. Excel Integration Module
**Purpose:** Seamless data exchange between the system and Microsoft Excel for flexibility and convenience.

**Key Features:**
- **Template Download:** Provide standardized Excel templates with pre-defined columns
- **Bulk Import:** Upload student data from Excel files with automatic parsing
- **Data Preview:** Review imported data before committing to database to catch errors
- **Validation Feedback:** Identify and highlight invalid or duplicate entries during import
- **Export Functionality:** Download student lists or activity rosters in Excel format
- **Format Compatibility:** Support for various Excel file formats (.xls, .xlsx)
- **Error Handling:** Comprehensive error messages guide users through data import issues

**Benefits:** Facilitates easy migration from existing systems, supports offline data preparation, and leverages familiar Excel interface.

#### 8. System Administration Module
**Purpose:** Centralized control panel for system configuration and customization.

**Key Features:**
- **School Branding:** Upload and manage school logo for personalized interface
- **Database Configuration:** Manage database connections and settings
- **System Settings:** Configure application-wide preferences and parameters
- **User Management:** Create, modify, and deactivate user accounts
- **Security Settings:** Configure password policies and session timeouts
- **Backup & Restore:** Database maintenance utilities for data protection
- **Activity Type Management:** Customize available activity categories to match school needs

**Benefits:** Allows customization to match institutional requirements, ensures system stability, and maintains data security.

---

### Technical Architecture

**Frontend Technologies:**
- HTML5, CSS3, Bootstrap 5 (Responsive Design)
- JavaScript, jQuery, Chart.js (Interactive Visualizations)
- AJAX (Asynchronous Data Operations)

**Backend Technologies:**
- PHP 7.4+ (Server-Side Logic)
- MySQL/MariaDB (Relational Database Management)
- PHPSpreadsheet (Excel File Processing)
- TCPDF (PDF Generation)

**Security Features:**
- Password hashing with bcrypt
- SQL injection prevention
- Session-based authentication
- XSS protection through input sanitization

**Development Principles:**
- MVC-inspired architecture for code organization
- Modular design for maintainability
- Responsive design for cross-device compatibility
- RESTful API principles for AJAX endpoints

## Requirements

- PHP 7.4 or higher
- MySQL/MariaDB database
- Web server (Apache/Nginx)
- Composer for dependency management

## Installation

1. **Clone or download the project** to your web server directory

2. **Install dependencies** using Composer:
   ```
   composer install
   ```

3. **Create a database** for the application

4. **Import the database schema**:
   ```
   mysql -u username -p your_database_name < database/schema.sql
   ```

5. **Configure database connection**:
   Edit `includes/db_connection.php` with your database credentials:
   ```php
   $host = "localhost";
   $username = "your_db_username";
   $password = "your_db_password";
   $database = "your_database_name";
   ```

6. **Create an admin account**:
   Insert the first teacher record with is_admin=1 in the database:
   ```sql
   INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) 
   VALUES ('ADMIN001', 'Admin', 'User', 'admin@school.com', 'hashed_password', 1);
   ```
   Note: Generate a hashed password using PHP's `password_hash()` function.

7. **Set appropriate file permissions** for uploads directory:
   ```
   chmod -R 755 uploads/
   ```

## Usage

1. Access the application through your web browser
2. Log in with your admin credentials
3. Start adding students, activities, and reports

## Directory Structure

- `/` - Root directory with main pages
- `/ajax` - AJAX request handlers
- `/assets` - CSS, JavaScript, and image files
- `/database` - Database schema and migrations
- `/includes` - PHP includes and functions
- `/uploads` - Uploaded files and generated reports
- `/vendor` - Composer dependencies

## Screenshots

(Add screenshots of key pages here)

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Credits

Developed by [Your Name/Company] 
# Pharmacy Management System (MVP)

A web-based Pharmacy Management System designed to manage essential pharmacy operations, including user access control, branch management, customers, suppliers, and medicine inventory.

**Project Status:** 🚧 Under Development (MVP – 80% Progress)

## Overview

The Pharmacy Management System is being developed as a single-company, multi-branch application to simplify pharmacy operations and centralize business management.

The application follows a structured software architecture with a focus on maintainability, scalability, security, and code quality.

## Technology Stack

| Technology                | Purpose                      |
| ------------------------- | ---------------------------- |
| Laravel 13                | Backend Framework            |
| PHP                       | Server-side Development      |
| MySQL                     | Database Management          |
| Tailwind CSS              | UI Styling                   |
| jQuery                    | Frontend Interactions & AJAX |
| Blade                     | Template Engine              |
| Yajra DataTables          | Data Listing & Management    |
| Spatie Laravel Permission | Role & Permission Management |
| Spatie Activity Log       | Activity Tracking            |
| OpenCode CLI              | AI-assisted Development      |

## Completed Modules

The following modules have been implemented and are currently undergoing development improvements and testing.

### 1. User Management

- User creation and management.
- User information updates.
- User account management.
- Role assignment.

### 2. Role Management

- Create, update, and manage roles.
- Assign permissions to roles.
- Integrate role-based access control.

### 3. Permission Management

- Create and manage system permissions.
- Assign permissions to roles.
- Control access to different application sections.

### 4. Branch Management

- Create and manage pharmacy branches.
- Maintain branch information.
- Manage active and inactive branch statuses.

### 5. Customer Management

- Register and manage customers.
- Maintain customer information.
- Update customer details.

### 6. Supplier Management

- Register and manage suppliers.
- Maintain supplier contact information.
- Update supplier details.

### 7. Medicine Management

- Add and manage medicines.
- Maintain medicine information.
- Organize medicine records.

## Development in Progress

The project is still under active development. Additional functionality and improvements are being implemented.

Planned development areas include:

- Medicine stock and inventory management.
- Purchase management.
- Sales and billing management.
- Stock movement tracking.
- Expiry date management.
- Reporting and dashboard improvements.
- Additional testing and optimization.

## Software Architecture & Development Approach

The application is developed using a structured architecture to maintain separation of concerns and improve code maintainability.

Key architectural practices include:

- Repository Pattern for database operations.
- Interface-based dependency injection.
- Form Request classes for validation.
- Service classes for complex business logic.
- Reusable PHP traits.
- Laravel Eloquent ORM and relationships.
- Database transactions for critical operations.
- AJAX-based CRUD operations.
- Role-based authorization and permission checks.
- Activity logging for tracking important operations.

## AI-Assisted Development

Approximately **80% of the application's code has been generated with the assistance of OpenCode CLI**.

However, the development process involves more than AI-generated code. My responsibilities include:

- Designing and creating the database structure.
- Defining database relationships and constraints.
- Planning and establishing the software architecture.
- Defining application modules and development workflows.
- Reviewing AI-generated code.
- Improving generated code quality and maintainability.
- Refining business logic and application functionality.
- Integrating components and resolving development issues.

OpenCode CLI is used as a development assistant to accelerate implementation while maintaining control over the application's architecture and code quality.

## Project Structure

The application follows Laravel's standard directory structure with additional folders for architectural separation.

```text
app/
├── Http/
│   ├── Controllers/
│   └── Requests/
├── Interfaces/
├── Models/
├── Providers/
├── Repositories/
├── Services/
└── Traits/

database/
├── migrations/
├── seeders/
└── factories/

resources/
├── css/
├── js/
└── views/

routes/
├── web.php
└── api.php
```

## Installation & Setup

### 1. Clone the Repository

```bash
git clone <repository-url>
cd pharmacy-management-system
```

### 2. Install Dependencies

```bash
composer install
npm install
```

### 3. Configure Environment

```bash
cp .env.example .env
```

Update your `.env` file with your MySQL database configuration.

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pharmacy_mvp
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Run Database Migrations

```bash
php artisan migrate
```

### 6. Build Frontend Assets

```bash
npm run build
```

For development:

```bash
npm run dev
```

### 7. Start Laravel Development Server

```bash
php artisan serve
```

Access the application at:

```text
http://127.0.0.1:8000
```

## Current Development Status

| Module                | Status      |
| --------------------- | ----------- |
| User Management       | Implemented |
| Role Management       | Implemented |
| Permission Management | Implemented |
| Branch Management     | Implemented |
| Customer Management   | Implemented |
| Supplier Management   | Implemented |
| Medicine Management   | Implemented |
| Inventory Management  | In Progress |
| Purchase Management   | Planned     |
| Sales & Billing       | Planned     |
| Reporting             | Planned     |

## Project Goals

The primary goal is to develop a maintainable and practical Pharmacy Management System that supports multiple branches under a single company, with centralized user management and controlled access to business operations.

**Note:** This project is an MVP and is not yet a completed production release.

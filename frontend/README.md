# Laravel + Vue 3 SPA with Sanctum Authentication

A full-stack CRUD application built with Laravel 12 and Vue 3, featuring cookie-based authentication using Laravel Sanctum.

## Features

- ✅ Complete CRUD operations for Tasks
- ✅ Laravel Sanctum cookie-based authentication for SPA
- ✅ Clean architecture with Services, Resources, and Request validation
- ✅ Vue 3 SPA with Pinia state management
- ✅ Design with Vuetify
- ✅ Proper error handling and validation
- ✅ RESTful API design

## Tech Stack

### Backend
- Laravel 12
- Laravel Sanctum (Cookie-based authentication)
- MySQL Database

### Frontend
- Vue 3 (Composition API)
- Vue Router 4
- Pinia (State Management)
- Axios (HTTP Client)
- Vite (Build Tool)


## Installation

### Prerequisites
- PHP 8.2 or higher
- Composer
- Node.js 18+ and npm
- MySQL

### Backend Setup

1. Install PHP dependencies:
```bash
composer install
```

2. Copy environment file:
```bash
cp .env.example .env
```

3. Generate application key:
```bash
php artisan key:generate
```

4. Configure your `.env` file with database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1,localhost:5173,localhost:3000,127.0.0.1:8000,localhost:5173,127.0.0.1:5173,::1
SESSION_DOMAIN=localhost
SESSION_DRIVER=cookie
SESSION_SECURE_COOKIE=false
```

5. Run migrations:
```bash
php artisan migrate
```

6. Start Laravel development server:
```bash
php artisan serve
```

### Frontend Setup

1. Install Node dependencies:
```bash
npm install
```

2. Start Vite development server:
```bash
npm run dev
```

The application will be available at:
- Frontend: http://localhost:5173
- Backend API: http://localhost:8000


## License

This project is open-source software licensed under the [MIT license](LICENSE).

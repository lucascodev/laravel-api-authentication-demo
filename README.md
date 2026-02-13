# Laravel RESTful API Demo

> API RESTful desenvolvida com Laravel para demonstração de boas práticas, arquitetura limpa, autenticação stateless, e documentação completa OpenAPI/Swagger.

REST API for user and product management built with Laravel 11, PostgreSQL, and Laravel Sanctum authentication. This project showcases modern PHP development practices, clean code principles, and professional API design patterns.

## Key Features

- ✅ **RESTful API Design** with proper HTTP methods and status codes
- ✅ **UUID Primary Keys** for enhanced security and scalability
- ✅ **Bearer Token Authentication** using Laravel Sanctum
- ✅ **Role-Based Access Control (RBAC)** with Spatie Laravel Permission
- ✅ **OpenAPI 3.0 Documentation** with Swagger UI and ReDoc
- ✅ **Form Request Validation** with custom error responses
- ✅ **API Resources** for consistent JSON serialization
- ✅ **Authorization Policies** (role and ownership-based)
- ✅ **Pagination & Filtering** on list endpoints
- ✅ **Feature Tests** with PHPUnit
- ✅ **Clean Code** following SOLID principles

## Tech Stack

- **PHP** 8.3
- **Laravel** 11
- **PostgreSQL** 16
- **Laravel Sanctum** 4 (Bearer Token authentication)
- **Spatie Laravel Permission** 6 (RBAC - Roles and Permissions)
- **L5 Swagger** (OpenAPI documentation)
- **PHPUnit** 11 (Feature tests)
- **Docker** (database container)

## Requirements

- PHP >= 8.3 with extensions: `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `curl`
- Composer
- Docker & Docker Compose

## Setup

### 1. Clone the repository

```bash
git clone https://github.com/lucascodev/laravel-api-authentication-demo.git
cd laravel-api-authentication-demo
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Update the `.env` file with the database settings:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=laravel
```

### 4. Start the database

```bash
docker compose up -d
```

This starts a PostgreSQL 16 container on port **5433**.

### 5. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

The seeder creates 3 users with different roles for testing:

| Email             | Password    | Role  | Permissions                                          |
| ----------------- | ----------- | ----- | ---------------------------------------------------- |
| admin@example.com | password123 | admin | Can view/create/update/delete all products and users |
| john@example.com  | password123 | user  | Can only manage their own products                   |
| jane@example.com  | password123 | user  | Can only manage their own products                   |

> **Warning:** These credentials are for development/testing only. Never use default passwords in production. Always change credentials and use strong passwords before deploying.

### 6. Start the server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000/api`.

## Roles & Permissions

This project uses **Spatie Laravel Permission** for role-based access control (RBAC).

### Roles

- **admin**: Full access to all resources
- **user**: Limited access to own resources only

### Permissions

| Permission            | Description              | Roles       |
| --------------------- | ------------------------ | ----------- |
| `view-any-products`   | View all products        | admin       |
| `view-own-products`   | View only own products   | user, admin |
| `create-products`     | Create new products      | user, admin |
| `update-any-products` | Update any product       | admin       |
| `update-own-products` | Update only own products | user, admin |
| `delete-any-products` | Delete any product       | admin       |
| `delete-own-products` | Delete only own products | user, admin |

### Authorization Logic

- **Products List**: Admins see all products, regular users see only their own
- **Product View**: Admins can view any product, users can only view their own
- **Product Update/Delete**: Admins can modify any product, users can only modify their own
- **Users List**: Public route (no authentication required)

## API Endpoints

### Public

| Method | Endpoint   | Description                              |
| ------ | ---------- | ---------------------------------------- |
| GET    | /api/users | List users (with filters and pagination) |
| POST   | /api/login | Authenticate and get token               |

### Protected (requires Bearer Token)

| Method | Endpoint           | Description                               | Required Permission     |
| ------ | ------------------ | ----------------------------------------- | ----------------------- |
| GET    | /api/auth/me       | Get authenticated user data               | Authenticated user      |
| POST   | /api/logout        | Revoke current token                      | Authenticated user      |
| GET    | /api/products      | List products (paginated, scoped by role) | view-own/any-products   |
| GET    | /api/products/{id} | Show a product                            | view-own/any-products   |
| POST   | /api/products      | Create a product                          | create-products         |
| PUT    | /api/products/{id} | Update a product (owner or admin)         | update-own/any-products |
| DELETE | /api/products/{id} | Delete a product (owner or admin)         | delete-own/any-products |

### Authentication

All protected endpoints require the `Authorization` header:

```
Authorization: Bearer <token>
```

### Usage Examples

**Login:**

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "admin@example.com", "password": "password123"}'
```

**List users with filters:**

```bash
curl "http://localhost:8000/api/users?name=john&per_page=10"
```

**Create a product:**

```bash
curl -X POST http://localhost:8000/api/products \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"name": "Product One", "value": 29.99, "description": "A sample product"}'
```

**Update a product:**

```bash
curl -X PUT http://localhost:8000/api/products/9e4e2c1a-3b4d-4f5e-8a6b-7c8d9e0f1a2b \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"name": "Updated Product", "value": 39.99}'
```

**Delete a product:**

```bash
curl -X DELETE http://localhost:8000/api/products/9e4e2c1a-3b4d-4f5e-8a6b-7c8d9e0f1a2b \
  -H "Authorization: Bearer <token>"
```

## API Documentation

Generate the documentation:

```bash
php artisan l5-swagger:generate
```

- **Swagger UI**: `http://localhost:8000/api/documentation`
- **ReDoc**: `http://localhost:8000/redoc`

## Testing

### Setup test database

Create the `laravel_testing` database in the same PostgreSQL container:

```bash
docker exec -it laravel-postgres psql -U laravel -c "CREATE DATABASE laravel_testing;"
```

### Run tests

```bash
php artisan test
```

Or run only feature tests:

```bash
php artisan test --testsuite=Feature
```

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php          # Base controller (Swagger config)
│   │   └── Api/
│   │       ├── AuthController.php  # Login / Logout
│   │       ├── UserController.php  # User listing
│   │       └── ProductController.php # Product CRUD
│   ├── Requests/
│   │   ├── Auth/
│   │   │   └── LoginRequest.php
│   │   └── Product/
│   │       ├── StoreProductRequest.php
│   │       └── UpdateProductRequest.php
│   └── Resources/
│       ├── User/
│       │   └── UserResource.php
│       └── Product/
│           └── ProductResource.php
├── Models/
│   ├── User.php
│   └── Product.php
routes/
└── api.php
tests/
└── Feature/
    └── Api/
        ├── AuthTest.php
        ├── UserTest.php
        └── ProductTest.php
```

## Architecture Decisions

- **Form Requests** for input validation, keeping controllers clean
- **API Resources** for consistent JSON response formatting
- **Spatie Laravel Permission** for role-based access control (RBAC)
- **Role and ownership-based authorization** - admins can access all resources, users only their own
- **Pagination** on list endpoints with configurable `per_page` parameter
- **Filters** via query parameters (`name`, `email`) using `ilike` for case-insensitive search
- **Custom exception handling** for consistent JSON error responses (401, 403, 404, 405)
- **UUID Primary Keys** instead of auto-increment integers for better security and scalability
- **Schema References** in OpenAPI documentation for DRY principles
- **Middleware aliases** for permission and role checks on routes

## Contributing

This is a personal portfolio project, but suggestions and feedback are welcome!

## License

This project is open-source and available under the [MIT License](LICENSE).

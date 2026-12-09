# RestoMenu — Restaurant Management System

A Laravel 12 + Tailwind CSS + Vite restaurant management and QR-code ordering application.

## Features

- **Public & QR Table Menu (`/`, `/menus`, `/menu/{public_token}`)**
  - Responsive dish listing with hero section, live search, searchable category dropdown (and mobile category drawer), and sorting (`newest`, `oldest`, `price_asc`, `price_desc`, `name_asc`).
  - Dedicated dish detail & related options page (`/menus/{menu}`).
  - Slide-from-right cart drawer persisted in `localStorage` (`cartList`).
  - Supports both **table QR orders** (auto-selected table via unique `public_token`) and **notice-board / walk-in orders** (optional table).
  - **Live Order Status Tracker** polling `/orders/{order_number}/status` so customers see `Pending`, `Accepted · In Progress`, `Completed`, or `Cancelled` updates in real time.

- **Admin Panel (`/admin/dashboard`)**
  - Role-based access control (`AdminMiddleware`, `role === 'admin'`).
  - **Menus CRUD** (`/admin/menus`) with image upload (`storage/app/public/menu-images`) and searchable category select.
  - **Categories CRUD** (`/admin/categories`) that syncs renames across menus.
  - **Tables & QR Codes CRUD** (`/admin/tables`) with automatic UUID `public_token`, PNG QR code generation (`endroid/qr-code`), printable table tent cards (`/admin/tables/{id}/qr/print`), and inline status updates (`available`, `occupied`, `reserved`).
  - **Orders Management** (`/admin/orders`) with one-click **Accept** and inline status updates (`pending`, `in_progress`, `completed`, `cancelled`).
  - **Users CRUD** (`/admin/users`) and admin-only `/register` route.

## Tech Stack

- PHP 8.2+ / Laravel 12
- Blade + Tailwind CSS v3 + Vite + Vanilla JS / Alpine.js
- `endroid/qr-code` for PNG QR generation
- SQLite or MySQL

## Local Setup

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

2. **Environment & App Key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure `DB_CONNECTION` in `.env` (for SQLite, create `database/database.sqlite` first).

3. **Migrate, Seed & Link Storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Build Assets & Run:**
   ```bash
   npm run build
   php artisan serve
   ```
   Or run with Vite dev server:
   ```bash
   composer run dev
   ```

## Default Seeded Accounts

- **Admin:** `admin@gmail.com` / `admin123`
- **User:** `user@gmail.com` / `user123`

## Running Tests

```bash
php artisan test
```

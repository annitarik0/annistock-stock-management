# ANNISTOCK - Stock Management System

![ANNISTOCK brand identity](brand/readme/00-cover.jpg)

A stock management app for small shops and workshops: products, orders, a signed stock journal and low-stock alerts, built with Laravel.

**Live:** [annistock.alwaysdata.net](https://annistock.alwaysdata.net)

## Visual identity

**The A is a shelf.** Two uprights and two shelves: the top shelf is full, the lower one is what's left, and the orange disc is the count label. The rest of the brand grows from that shelf: an isometric carton, a glass shelf with hanging tags, a level meter with a minimum marker, and a rail of twelve slots.

![Concept: the A is a shelf](brand/readme/03-concept.jpg)

### Colour

Warm paper and ink for everything you read and act on. Orange only for what needs you.

| Token | Hex | Use |
|-------|-----|-----|
| Paper | `#F4F3F0` | Page background |
| Ink | `#141416` | Text, primary buttons |
| Ember | `#B93D0B` | Brand orange, text-safe on paper |
| Flame | `#F06A35` | Highlights, low-stock alerts |
| Kraft | `#E2D8CA` | Cartons, quiet surfaces |
| In stock | `#13733A` | Status |
| Low | `#924308` | Status |
| Out of stock | `#BE1C1C` | Status |
| Info | `#1D4ED8` | Status |

![Colour](brand/readme/05-colour.jpg)

### Type

**Inter** for what you read, **IBM Plex Mono** for what you count (brand material). The app uses Inter throughout, self-hosted.

![Typography](brand/readme/06-typography.jpg)

### Logo system and graphic language

![Logo system](brand/readme/04-logo-system.jpg)

![Graphic language](brand/readme/07-graphic-language.jpg)

### The identity, at work

Light glass panels on warm paper. The dashboard opens on the numbers a shop owner checks first; guests land on a landing page at `/`.

![The product](brand/readme/08-product.jpg)

![Components](brand/readme/09-components.jpg)

![Applications](brand/readme/11-applications.jpg)

The full case study is in [`brand/behance`](brand/behance) (2800 px modules and the Behance upload kit in [`BEHANCE.md`](brand/behance/BEHANCE.md)). The Figma source is the file "ANNISTOCK — Brand".

## Technologies Used

- **PHP 8.2 / Laravel 12** with Eloquent and Blade
- **Tailwind CSS 3** with design tokens as CSS variables (light glass theme on warm paper)
- **Alpine.js** for small interactions (live search, order form, menus)
- **Chart.js 4** for dashboard charts
- **Inter**, self-hosted through `@fontsource-variable`
- **DomPDF** for purchase orders
- **Vite** for the asset build

## Setup Instructions

1. Run `composer install` and `npm install`
2. Copy `.env.example` to `.env`, set your database, then run `php artisan key:generate`
3. Optionally set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` (otherwise a random password is printed once)
4. Run `php artisan migrate --seed` (in the `local` environment this also loads demo products and orders; set `DEMO_EMPLOYEE_EMAIL` and `DEMO_EMPLOYEE_PASSWORD` for the demo employee)
5. Run `php artisan storage:link`
6. Run `npm run build` (or `npm run dev` while developing)
7. Run `php artisan serve`
8. Run the tests with `php artisan test`

## Available Artisan Commands

The following custom Artisan commands are available to help with development and maintenance:

### Create Admin User

```
php artisan app:create-admin --email=you@example.com
```

Creates an admin account. The password is read from `ADMIN_PASSWORD` in `.env`; if that is empty, a random password is generated and printed once. No default credentials ship with the project.

To give an existing account a new random password:

```
php artisan app:reset-admin-password you@example.com
```

### Create Test Data

```
php artisan app:create-test-data
```

Creates sample categories and products for testing purposes.

### Fix Database Tables

```
php artisan app:fix-tables [table]
```

Fixes database table structure and data issues.

Arguments:
- `table`: Specific table to fix (categories, products, orders, order_items, users, all)

### Create Test Orders

```
php artisan app:create-test-order [user_id] [--count=1]
```

Creates test orders with random products.

Arguments:
- `user_id`: The ID of the user to create the order for (optional)

Options:
- `--count=1`: Number of orders to create (default: 1)

## User Roles

The system supports two user roles:

1. **Admin** - Full access to all features
2. **Employee** - Places orders, sees and cancels their own pending orders, browses products

## Features

- User Management
- Product Management
- Category Management
- Order Management (pending, processing, completed, cancelled; stock is reserved on order and returned on cancel)
- Stock movement journal, restock and stocktake adjustment (admin)
- Per-product minimum stock and low-stock alerts
- Dashboard with Analytics
- Search Functionality
- Notifications
- Profile Management

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

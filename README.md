# 🚢 CargoTrace — Global Shipment Visibility & Tracking Platform

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel)](https://laravel.com)
[![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat&logo=php)](https://www.php.net)
[![MySQL 8](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql)](https://www.mysql.com)
[![Tailwind CSS v4](https://img.shields.io/badge/TailwindCSS-v4.0-38B2AC?style=flat&logo=tailwind-css)](https://tailwindcss.com)
[![OpenStreetMap & Leaflet](https://img.shields.io/badge/Map-Leaflet%20OSM-green?style=flat&logo=openstreetmap)](https://leafletjs.com)
[![Sanctum API](https://img.shields.io/badge/API-Laravel%20Sanctum-blue?style=flat)](https://laravel.com/docs/sanctum)
[![Automated Tests](https://img.shields.io/badge/Tests-15%20Passed%20(93%20assertions)-brightgreen?style=flat)]()

**CargoTrace** is an enterprise-grade web application engineered for global supply chain visibility, international cargo monitoring, delay detection, exception tracking, and public milestone visibility. Built for the Web Programming 2 Final Project (UAS) portfolio.

---

## 🎯 Executive Summary & Problem Solving

Global logistics operations typically suffer from fragmented communication, opaque milestone statuses across multimodal carriers, and delayed incident reporting. **CargoTrace** resolves this by consolidating:
1. **End-to-End Visibility**: Real-time interactive map waypoints connecting major international hub routes (e.g. Jakarta, Singapore, Tokyo, Shanghai, Rotterdam, New York, Los Angeles).
2. **Deterministic Delay Detection**: Automated evaluation comparing Estimated Time of Arrival (ETA) against current time and actual delivery, categorizing delays into severity tiers (Low, Medium, High).
3. **Operational Exception Handling**: Incident tracking for customs holds, weather disruptions, damaged goods, port congestions, and misroutes with resolution audit trails.
4. **Role-Based Security & Governance**: Strict multi-tenant backend authorization separating Administrators, Logistics Operators, and Customers.

---

## 🛠️ Technology Stack

| Layer | Component | Description |
|---|---|---|
| **Backend Framework** | Laravel 12.73+ | Thin controllers, service layer architecture, policies, FormRequests |
| **Language** | PHP 8.3.28 | Modern typed properties, attributes, match expressions |
| **Database** | MySQL 8.0+ | Strict foreign keys, indexing, unique tracking constraints, soft deletes |
| **Frontend Templates** | Blade Engine | Reusable layout components, clean navy/teal enterprise design |
| **CSS & Design** | Tailwind CSS v4.0 | Modern utility classes, dark navy `#1e3a5f`, teal `#0d9488`, accent `#f97316` |
| **Mapping Engine** | Leaflet.js + OpenStreetMap | Interactive global waypoints, route polylines, status popups (Simulated GPS) |
| **Analytics Engine** | Chart.js | Dynamic status distributions, carrier reliability metrics |
| **API Layer** | Laravel Sanctum | Bearer token authentication, unified API resources, consistent JSON contracts |
| **Automated Testing** | PHPUnit / Laravel Testing | 15 test suites with 93 assertions covering Auth, Roles, CRUD, ETA, and API |

---

## 👥 Demo Accounts (Credentials)

The database includes pre-seeded demo accounts for instant evaluation:

| Role | Email Address | Password | Permissions & Functions |
|---|---|---|---|
| **Administrator** | `admin@cargotrace.com` | `password123` | Full system control, user management, carrier & location setup, security audit trail |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` | Create & update shipments, append tracking events, report & resolve exceptions |
| **Customer** | `customer@cargotrace.com` | `password123` | Client portal, view own shipments, live map, ETA monitoring, notifications |

---

## 🏗️ System Architecture & Design Pattern

CargoTrace strictly follows software engineering separation of concerns:

```
Browser / HTTP Client / Postman
            │
            ▼
┌──────────────────────────────────────────────┐
│  Routing & Middleware Layer                 │
│  - web.php / api.php                         │
│  - RoleMiddleware (admin, operator, customer)│
│  - auth:sanctum Bearer token validation      │
└──────────────────────┬───────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────┐
│  FormRequest & Policy Layer                 │
│  - Input validation                          │
│  - ShipmentPolicy (View, Create, Update, Del)│
└──────────────────────┬───────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────┐
│  Thin Controller Layer                      │
│  - HTTP response formatting & status codes   │
└──────────────────────┬───────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────┐
│  Business Service Layer                     │
│  - ShipmentService (manifest & generators)   │
│  - TrackingService (waypoint orchestration)  │
│  - EtaService (deterministic delay calculus) │
│  - AuditService (immutable system logging)   │
│  - NotificationService (in-app alerts)       │
└──────────────────────┬───────────────────────┘
                       │
                       ▼
┌──────────────────────────────────────────────┐
│  Eloquent Models & MySQL Database            │
│  - users, shipments, carriers, locations,    │
│    tracking_events, exceptions, audit_logs   │
└──────────────────────────────────────────────┘
```

---

## 📊 Database ERD & Schema

- **`users`**: `id`, `name`, `email`, `password`, `role` (`admin`, `operator`, `customer`), `phone`, `company`, `is_active`, timestamps.
- **`carriers`**: `id`, `name`, `code` (unique), `country`, `service_type` (`sea`, `air`, `land`, `multimodal`), `website`, `is_active`.
- **`locations`**: `id`, `name`, `code`, `city`, `country`, `type` (`port`, `airport`, `warehouse`, etc.), `latitude`, `longitude`, `timezone`.
- **`shipments`**: `id`, `tracking_number` (unique), `reference_number`, `user_id` (FK), `carrier_id` (FK), `origin_id` (FK), `destination_id` (FK), `sender_name`, `receiver_name`, `transport_mode`, `weight_kg`, `status`, `shipping_date`, `estimated_delivery`, `actual_delivery`, `is_delayed`, `delay_hours`, `delay_severity`, `current_lat`, `current_lng`, `current_location_name`.
- **`shipment_items`**: `id`, `shipment_id` (FK), `item_name`, `quantity`, `weight_kg`, `declared_value`, `currency`.
- **`tracking_events`**: `id`, `shipment_id` (FK), `created_by` (FK), `status`, `title`, `description`, `location_name`, `latitude`, `longitude`, `event_time`.
- **`shipment_exceptions`**: `id`, `shipment_id` (FK), `reported_by` (FK), `type`, `severity` (`low`, `medium`, `high`), `status` (`open`, `investigating`, `resolved`, `closed`), `description`, `resolution_notes`, `reported_at`, `resolved_at`.
- **`notifications`**: `id`, `user_id` (FK), `shipment_id` (FK), `title`, `message`, `type`, `is_read`, `action_url`.
- **`audit_logs`**: `id`, `user_id` (FK), `action`, `module`, `description`, `ip_address`, `user_agent`, `payload`.

---

## 🌐 Global International Route Dataset (Seeded)

The platform includes simulated multimodal routes spanning the globe:
1. **Jakarta (IDTPP) &rarr; Singapore (SGSIN)**: Electronics by *Maersk Line* (Status: `IN_TRANSIT` in Malacca Strait).
2. **Surabaya (IDTPS) &rarr; Tokyo (JPTYO)**: Seafood Reefer by *MSC* (Status: `DELIVERED`).
3. **Singapore (SGSIN) &rarr; Rotterdam (NLRTM)**: Machinery by *CMA CGM* (Status: `DELAYED` due to extreme weather hold).
4. **Shanghai (CNSHA) &rarr; Jakarta (IDTPP)**: Raw Textiles by *Maersk Line* (Status: `AT_PORT` with Customs Hold exception).
5. **New York (USNYC) &rarr; Jakarta (CGK)**: Critical Medical Equipment via Air by *DHL Aviation* (Status: `IN_TRANSIT` via Changi).
6. **Jakarta (IDTPP) &rarr; Los Angeles (USLAX)**: Handicraft Wood by *MSC* (Status: `PENDING`).

---

## 🚀 Setup & Installation Instructions

### Prerequisites
- PHP 8.3+ with extensions: `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`
- Composer 2.x
- MySQL 8.x

### Steps
1. **Clone repository & enter directory**:
   ```bash
   git clone <repo_url>
   cd cargotrace
   ```

2. **Environment Configuration**:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

3. **Configure MySQL database in `.env`**:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Run Migrations & Seed Realistic Dataset**:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. **Start Application Server**:
   ```bash
   php artisan serve
   ```
   Access the web interface at `http://127.0.0.1:8000`.

---

## 🧪 Running Automated Tests

Run the complete feature and unit test suite:
```bash
php artisan test
```

Expected result:
```text
PASS  Tests\Unit\ExampleTest
✓ that true is true

PASS  Tests\Feature\AuthTest
✓ login screen can be rendered
✓ admin can authenticate
✓ operator can authenticate
✓ customer can authenticate
✓ users cannot authenticate with invalid password
✓ api login returns token for admin

PASS  Tests\Feature\CargoTraceMasterTest
✓ all demo roles can login with password123
✓ dashboard displays real metrics from database
✓ customer can only view own shipment
✓ operator can create new shipment with tracking number
✓ adding tracking event updates shipment status and coordinates
✓ tracking search finds active shipment
✓ rest api login and shipments access

PASS  Tests\Feature\ExampleTest
✓ the application returns a successful response

Tests:    15 passed (93 assertions)
```

---

## 🔌 REST API Endpoints Overview

All endpoints except public tracking require Bearer Token authorization (`Authorization: Bearer <sanctum_token>`).

### Authentication
- `POST /api/auth/login`: Authenticate and receive Sanctum Bearer token.
- `POST /api/auth/register`: Customer account registration.
- `POST /api/auth/logout`: Revoke active token.
- `GET /api/auth/me`: Get current authenticated profile.

### Shipments
- `GET /api/shipments`: List shipments with server-side filtering and pagination.
- `POST /api/shipments`: Create new shipment (Operator/Admin).
- `GET /api/shipments/{id}`: Detailed shipment manifest with items & timeline.
- `PUT /api/shipments/{id}`: Update shipment properties (Operator/Admin).
- `DELETE /api/shipments/{id}`: Soft delete shipment (Admin only).

### Tracking & Events
- `GET /api/tracking/{trackingNumber}`: Public tracking endpoint returning chronological route milestones.
- `POST /api/shipments/{id}/tracking-events`: Append checkpoint event & update coordinates (Operator/Admin).

### Operations
- `GET /api/carriers`: List global carrier directory.
- `GET /api/locations`: List ports and hubs with coordinates.
- `GET /api/exceptions`: List operational incidents.
- `POST /api/exceptions`: Log new shipment exception.

---

## 📦 Deliverables & Postman Collection

A complete Postman Collection file `CargoTrace_Postman_Collection.json` is located in the root repository folder, pre-configured with environment variables and sample request payloads for all endpoints.

## 📝 License & Attribution
Developed for **Web Programming 2 (UAS Project)**.
- OpenStreetMap © OpenStreetMap contributors
- Leaflet.js © Vladimir Agafonkin
- Chart.js © Chart.js contributors
- Icons adapted from Heroicons

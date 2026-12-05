<div align="center">

# 🛠️ NexusOps

### Facility & Maintenance Management Platform

**One workspace to manage facilities, assets, work orders, preventive maintenance and inventory across multiple sites.**

![Laravel](https://img.shields.io/badge/laravel-%23FF2D20.svg?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/php-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white)
![Vue.js](https://img.shields.io/badge/vue.js-%2335495e.svg?style=for-the-badge&logo=vuedotjs&logoColor=%234FC08D)
![TypeScript](https://img.shields.io/badge/typescript-%23007ACC.svg?style=for-the-badge&logo=typescript&logoColor=white)
![Postgres](https://img.shields.io/badge/postgres-%23316192.svg?style=for-the-badge&logo=postgresql&logoColor=white)
![Redis](https://img.shields.io/badge/redis-%23DD0031.svg?style=for-the-badge&logo=redis&logoColor=white)
![Docker](https://img.shields.io/badge/docker-%230db7ed.svg?style=for-the-badge&logo=docker&logoColor=white)

![Tests](https://img.shields.io/badge/tests-101%20passing-brightgreen.svg)
![Assertions](https://img.shields.io/badge/assertions-382-brightgreen.svg)
![Static Analysis](https://img.shields.io/badge/static%20analysis-PHPStan-blue.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)
![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)

[Features](#-features) · [Architecture](#-architecture) · [Quick Start](#-quick-start) · [Demo Account](#-demo-account) · [Testing](#-testing--code-quality)

</div>

---

<!--
SCREENSHOTS (uncomment and add your images when ready):

## 📸 Screenshots

| Dashboard | Work orders (Kanban) |
|---|---|
| ![Dashboard](docs/dashboard.png) | ![Kanban](docs/kanban.png) |

| Asset detail with QR | Inventory |
|---|---|
| ![Asset](docs/asset.png) | ![Inventory](docs/inventory.png) |
-->

## 📋 Table of Contents

- [Overview](#-overview)
- [Highlights](#-highlights)
- [Features](#-features)
- [Tech Stack](#-tech-stack)
- [Architecture](#-architecture)
- [How Preventive Maintenance Works](#-how-preventive-maintenance-works)
- [Domain Model](#-domain-model)
- [Quick Start](#-quick-start)
- [Getting Started (detailed)](#-getting-started-detailed)
- [Demo Account](#-demo-account)
- [Services & Ports](#-services--ports)
- [Useful Commands](#-useful-commands)
- [Testing & Code Quality](#-testing--code-quality)
- [Known Limitations & Roadmap](#-known-limitations--roadmap)
- [Troubleshooting](#-troubleshooting)
- [Contributing](#-contributing)
- [License](#-license)
- [Author](#-author)

---

## 📌 Overview

**NexusOps** is a web platform that lets an organization manage its facilities, equipment, incidents, technicians, maintenance and inventory in a single place. It is built for companies that operate several buildings or sites, and it keeps each organization's data fully separated.

The repository ships with demo users and seed data, so every module can be explored immediately without starting from an empty database.

---

## 🌟 Highlights

|                                      |                                                                                   |
| ------------------------------------ | --------------------------------------------------------------------------------- |
| 🏢 **Multi-organization**            | Separate workspaces, quick switching, email invitations and role assignment.      |
| 🔑 **Granular permissions**          | Predefined roles plus custom roles with permissions per operation.                |
| 📋 **Complete work order lifecycle** | Priorities, statuses, SLA, costs, comments, attachments, history and Kanban view. |
| 🔁 **Automated maintenance**         | Recurring plans generate work orders automatically via the Scheduler.             |
| ⚡ **Real-time updates**             | Private order events through Laravel Reverb and Echo.                             |
| 🔐 **Modern security**               | Email verification, two-factor authentication and passkeys.                       |
| 📊 **Reporting**                     | Dashboard metrics, CSV export and PDF reports.                                    |
| 🐳 **One-stack Docker setup**        | App, PostgreSQL, Redis, Mailpit, Horizon, Reverb and Scheduler with Laravel Sail. |

---

## ✨ Features

### 🏢 Organizations & Teams

- Create workspaces and switch between them.
- Invite employees by email and assign roles.
- Predefined roles and **custom roles** with permissions for each operation.

### 🏗 Facilities

- Organize **buildings, floors and rooms** in a hierarchical structure.

### 🧰 Assets

- Register equipment with location, category, manufacturer, model, status, criticality, cost and maintenance dates.
- Every asset can have a **QR code** (SVG), attached files and related work orders.

### 📋 Work Orders & Incidents

- Create, assign, prioritize and track by status.
- Due dates, **SLA**, costs, comments, attachments and complete history.
- **Kanban board** view.

### 🔁 Preventive Maintenance

- Schedule recurring plans that automatically generate work orders.
- The system checks due dates and SLAs through the Laravel Scheduler.

### 📦 Inventory & Suppliers

- Track materials, quantities, locations and costs.
- Record stock entries and exits, link them to work orders and receive **low-stock alerts**.

### 📊 Dashboard & Reports

- Open and overdue orders, SLA, resolution times, costs, assets and pending maintenance.
- Export data to **CSV** and generate a **PDF** report.

### 🔔 Notifications & Activity

- In-app notifications.
- Emails for invitations, assignments and reminders.
- Real-time private events for work orders.

### 🔐 Account & Security

- Registration, login, email verification and password recovery.
- **Two-factor authentication** and **passkeys**.
- User profile and appearance settings.

---

## 💻 Tech Stack

| Layer                 | Technology                                                                                                                                     |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| **Backend**           | [PHP 8.3+](https://www.php.net/) and [Laravel 13](https://laravel.com/): business rules, validation, permissions, notifications and exports    |
| **Frontend**          | [Vue 3](https://vuejs.org/) + [TypeScript](https://www.typescriptlang.org/), connected to Laravel through [Inertia.js](https://inertiajs.com/) |
| **Database**          | [PostgreSQL 18](https://www.postgresql.org/)                                                                                                   |
| **Queues & Cache**    | [Redis](https://redis.io/) and [Laravel Horizon](https://laravel.com/docs/horizon) for processing and monitoring background jobs               |
| **Scheduled tasks**   | [Laravel Scheduler](https://laravel.com/docs/scheduling): preventive maintenance, reminders and SLA checks                                     |
| **Real time**         | [Laravel Reverb](https://laravel.com/docs/reverb) + Laravel Echo                                                                               |
| **Files & documents** | Local storage in development, QR codes as SVG, PDF generation with [DomPDF](https://github.com/barryvdh/laravel-dompdf)                        |
| **Testing & quality** | [Pest](https://pestphp.com/), Vue TypeScript check, lint/format and [PHPStan](https://phpstan.org/)                                            |
| **Environment**       | Docker Compose with [Laravel Sail](https://laravel.com/docs/sail)                                                                              |

---

## 🏗 Architecture

```mermaid
flowchart LR
    subgraph Client["Browser"]
        VUE[Vue 3 + TypeScript]
        ECHO[Laravel Echo]
    end

    subgraph App["Laravel 13"]
        INERTIA[Inertia.js<br/>controllers & routes]
        DOM[Business rules<br/>permissions · validation]
        SCHED[Scheduler<br/>preventive · SLA · reminders]
        HZ[Horizon workers<br/>background jobs]
        RV[Reverb<br/>WebSockets]
    end

    PG[(PostgreSQL 18)]
    RD[(Redis<br/>queues & cache)]
    MP[Mailpit<br/>local email]

    VUE <--> INERTIA
    INERTIA --> DOM
    DOM --> PG
    DOM --> RD
    SCHED --> RD
    RD --> HZ
    HZ --> PG
    HZ --> MP
    DOM --> RV
    RV <--> ECHO
```

The Docker Compose setup starts every service the application needs: Laravel, PostgreSQL, Redis, Mailpit, Horizon, Reverb and the Scheduler.

---

## 🔁 How Preventive Maintenance Works

```mermaid
sequenceDiagram
    participant S as Scheduler
    participant A as NexusOps
    participant Q as Redis / Horizon
    participant T as Technician
    participant E as Email / In-app

    S->>A: Review recurring maintenance plans
    A->>A: Generate work orders for due plans
    A->>Q: Queue notifications
    Q->>E: Send assignment and reminder alerts
    E-->>T: Notified of new work order
    S->>A: Check due dates and SLA
    A->>Q: Queue overdue / SLA alerts
    T->>A: Work on and update the order
    A-->>T: Real-time updates via Reverb
```

You can also trigger both steps manually. See [Useful Commands](#-useful-commands).

---

## 🗂 Domain Model

A conceptual view of the main entities and how they relate:

```mermaid
erDiagram
    ORGANIZATION ||--o{ MEMBER : has
    ORGANIZATION ||--o{ ROLE : defines
    ORGANIZATION ||--o{ BUILDING : owns
    BUILDING ||--o{ FLOOR : contains
    FLOOR ||--o{ ROOM : contains
    ROOM ||--o{ ASSET : locates
    ASSET ||--o{ WORK_ORDER : "is subject of"
    ASSET ||--o{ MAINTENANCE_PLAN : "is covered by"
    MAINTENANCE_PLAN ||--o{ WORK_ORDER : generates
    WORK_ORDER ||--o{ COMMENT : has
    WORK_ORDER ||--o{ ATTACHMENT : has
    SUPPLIER ||--o{ INVENTORY_ITEM : supplies
    INVENTORY_ITEM ||--o{ STOCK_MOVEMENT : records
    WORK_ORDER ||--o{ STOCK_MOVEMENT : consumes
```

> This diagram is a simplified conceptual model, not the exact database schema.

---

## ⚡ Quick Start

```bash
git clone https://github.com/dereksxt/NexusOps.git
cd NexusOps
cp .env.example .env
./vendor/bin/sail up -d --build
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Then open **http://localhost:8000** and sign in with the [demo account](#-demo-account).

---

## 🚀 Getting Started (detailed)

### Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) installed and running
- [Git](https://git-scm.com/)

### 1. Clone the repository

```bash
git clone https://github.com/dereksxt/NexusOps.git
cd NexusOps
```

### 2. Create your environment file

If this is the first time you prepare the environment and you don't have a `.env`, create one from the example:

```bash
cp .env.example .env
```

### 3. Start the containers

```bash
./vendor/bin/sail up -d --build
```

### 4. First-time initialization

```bash
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

### 5. Open the application

Visit **http://localhost:8000**.

### Next runs

```bash
./vendor/bin/sail up -d
```

> You do **not** need to run `composer run dev` when using Docker. Compose already starts the app services, queues, scheduler and Reverb. `composer run dev` follows the development workflow defined in `composer.json` and does not replace starting PostgreSQL, Redis and the other containers.

---

## 👤 Demo Account

After running the seeder:

| Field        | Value               |
| ------------ | ------------------- |
| Email        | `demo@nexusops.app` |
| Password     | `NexusOps2026!`     |
| Organization | Nova Center         |

> ⚠️ This is a local demo account. Change the password if you use this data in a shared environment.

---

## 🌐 Services & Ports

| Service     | URL                   | Description                                                        |
| ----------- | --------------------- | ------------------------------------------------------------------ |
| Application | http://localhost:8000 | Main web app                                                       |
| Mailpit     | http://localhost:8025 | Captures local emails (invitations, email verification, reminders) |

To send emails to real addresses, configure an SMTP provider.

---

## 🧪 Useful Commands

```bash
# Check services and their status
./vendor/bin/sail ps

# Follow logs
./vendor/bin/sail logs -f

# Stop containers, keeping data
./vendor/bin/sail down

# Run tests
./vendor/bin/sail artisan test

# Generate preventive work orders manually
./vendor/bin/sail artisan nexusops:generate-preventive

# Check SLAs manually
./vendor/bin/sail artisan nexusops:check-sla
```

> ⚠️ **Be careful:** `migrate:fresh --seed` drops and recreates all tables, deleting existing data. `sail down -v` also removes Docker volumes, including the database. Use them only when you want to start from scratch.

---

## ✅ Testing & Code Quality

| Check                | Status                                                                                  |
| -------------------- | --------------------------------------------------------------------------------------- |
| Pest test suite      | **101 tests, 382 assertions** passing in local CI                                       |
| PHPStan              | Maintains a baseline of pre-existing findings and still detects new problems outside it |
| Vue TypeScript check | Included                                                                                |
| Lint / format        | Included                                                                                |

```bash
./vendor/bin/sail artisan test
```

---

## 🚧 Known Limitations & Roadmap

**Current limitations**

- The Free / Pro / Enterprise plan selection is stored per organization, but **recurring billing is not yet connected** to Stripe or any other provider.
- Files are stored locally in development. For multi-instance deployments, configure shared storage such as **S3**.

**Planned improvements**

- [ ] Connect recurring billing (Stripe or another provider)
- [ ] Shared file storage (S3) for multi-instance deployments
- [ ] Reduce the PHPStan baseline over time

---

## 🩺 Troubleshooting

| Problem                              | Solution                                                                                      |
| ------------------------------------ | --------------------------------------------------------------------------------------------- |
| Port `8000` or `8025` already in use | Stop the process using it, or change the port mapping in the Compose configuration.           |
| App not responding after `up`        | Check container status with `./vendor/bin/sail ps` and logs with `./vendor/bin/sail logs -f`. |
| Missing styles or JS                 | Run `./vendor/bin/sail npm install` and `./vendor/bin/sail npm run build`.                    |
| Emails not arriving                  | Local emails are captured by Mailpit at http://localhost:8025, not delivered to real inboxes. |
| Need a clean database                | Run `./vendor/bin/sail artisan migrate:fresh --seed` (**deletes all data**).                  |

---

## 🤝 Contributing

Contributions, issues and feature requests are welcome! Feel free to check the [issues page](https://github.com/dereksxt/NexusOps/issues).

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'feat: add some AmazingFeature'`)
4. Make sure tests pass (`./vendor/bin/sail artisan test`)
5. Push to the branch (`git push origin feature/AmazingFeature`)
6. Open a Pull Request

---

## 📄 License

This project is licensed under the MIT License — see the [LICENSE](LICENSE) file for details.

---

<div align="center">

**Built with ❤️ by [Derek Serpa](https://github.com/dereksxt)**

⭐ If you find this project useful, consider giving it a star.

</div>

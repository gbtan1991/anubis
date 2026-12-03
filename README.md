# ANUBIS
**Your digital infrastructure guardian.**  
*Monitor. Detect. Protect.*

ANUBIS is a subscription-based (SaaS) website uptime monitoring and infrastructure lifecycle management web application. Designed with a sleek, guardian-inspired aesthetic, ANUBIS helps developers, agencies, and businesses keep a watchful eye over their digital assets—ensuring nothing goes offline or expires unnoticed.

> *"Watch everything. Miss nothing."*

---

## 🎯 Core Philosophy

Inspired by the mythological guardian, the ANUBIS workflow follows a continuous cycle of vigilance without sacrificing modern, developer-centric SaaS usability:

**Watch** $\rightarrow$ **Detect** $\rightarrow$ **Alert** $\rightarrow$ **Protect**

---

## 🚀 Core Modules

ANUBIS is architected around seven core modules to provide complete visibility into your infrastructure health:

* 🖥️ **Uptime Monitoring** — Real-time availability and performance checks for websites, APIs, and web services.
* 🌐 **Domain Watch** — Automated tracking of domain registrations and upcoming expiration dates.
* 🏢 **Hosting Watch** — Lifecycle tracking for server instances and hosting plan renewals.
* 🔐 **SSL Watch** — Continuous monitoring of SSL/TLS certificates to prevent unexpected security warnings and expirations.
* 🔔 **Alerts** — Instant multi-channel notifications for service downtime, degraded performance, and upcoming asset renewals.
* 📊 **Dashboard** — A unified, high-level command center displaying overall infrastructure health at a glance.
* 📝 **Assets** — Centralized inventory management to manually organize and track domains, hosts, services, and metadata.

---

## Tech stack

Laravel 13, Livewire 4, Flux, and Tailwind CSS. Fortify handles authentication. The local development profile uses SQLite and the database queue driver. Laravel also supports a PostgreSQL or MySQL deployment through its database configuration.

---

## 🗺️ Roadmap

* [ ] **Phase 1: Prototype & MVP**
  * [ ] User authentication & multi-tenant workspace setup
  * [ ] Basic HTTP/HTTPS Uptime Monitoring engine
  * [ ] Core Dashboard & Assets CRUD
* [ ] **Phase 2: Lifecycle Watches & Alerts**
  * [ ] SSL Certificate expiration scanner
  * [ ] Domain WHOIS expiration lookup
  * [ ] Manual Hosting renewal reminders
  * [ ] Email & Webhook alert integrations
* [ ] **Phase 3: SaaS & Monetization**
  * [ ] Tiered subscription plans & billing integration
  * [ ] Team member invitations & role-based access control (RBAC)
  * [ ] Public status pages

---

## Getting started

From the repository root, use PHP 8.3 or newer, Composer 2, and Node 22 or newer.

```bash
composer setup
composer dev
```

Register or sign in and verify your email to open the dashboard. The local mail driver writes verification links to `storage/logs/laravel.log`. The first dashboard visit creates a workspace if your account has no memberships. Accounts with multiple memberships can switch from the dashboard.

## Workspace and infrastructure foundation

- `app/Models`, `database/migrations`, and `database/factories` contain workspace membership, monitors and checks, incidents, domains, certificates, hosting accounts, inventory assets, and alert channels and logs.
- `app/Http/Middleware/ResolveWorkspace.php` rechecks the selected workspace against membership on each dashboard request. Use the active workspace's relationships or `forWorkspace($workspace)` for tenant-owned queries. Composite foreign keys enforce workspace consistency between related records.
- `app/Policies/WorkspacePolicy.php` defines member read access, owner and admin management access, and owner billing access. `app/Services/WorkspaceResources.php` applies the plan limits when creating monitors or adding members.

| Plan | Monitors | Seats including owner | Minimum check interval |
| --- | ---: | ---: | ---: |
| Starter | 10 | 1 | 5 minutes |
| Pro | 50 | 5 | 1 minute |
| Agency | 250 | 25 | 1 minute |

Run `php artisan test --filter=WorkspaceTest` for workspace isolation and quota checks. Scheduled checks, notification delivery, and Stripe billing are later phases.

---

## 📄 License

This project is proprietary software. All rights reserved. *(Or update with your preferred open-source license, e.g., MIT).*

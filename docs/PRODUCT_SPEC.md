# Product Specification — ProjectTracker

**Project / Task Management System for Ethiopian Organizations**

| Item | Detail |
|---|---|
| Product name | ProjectTracker (placeholder — rebranding available for white-label) |
| Document status | Draft for proposal / product maturation |
| Version | 1.0 (current build) → 2.0 (mature/enterprise) |
| Stack | PHP 8.x, MySQL/MariaDB, Tailwind CSS, Chart.js, WebSocket |
| Prepared for | Ethiopian companies: banks & insurance, telecom, NGOs/INGOs, manufacturing, construction, universities, tech firms, and government agencies |

> **Legend used throughout this document:** ✅ *Implemented in the current build* · 🔶 *Planned for the mature release (v2.0)*

---

## 1. Executive Summary

ProjectTracker is an all-in-one **project, task, team, and finance management platform** built with PHP and MySQL. It is designed to give Ethiopian organizations a single source of truth for planning work, assigning and tracking tasks, managing teams and departments, controlling budgets, and reporting on performance — **deployed on-premise on the customer's own server** for full data sovereignty.

The product is currently feature-rich and functional (v1.0). This specification defines the **maturation roadmap to a proposal-ready, enterprise-grade product (v2.0)** tailored to the Ethiopian market: Amharic localization, Ethiopian calendar, ETB/ETB-aware multi-currency, compliance with the Ethiopian Personal Data Protection Proclamation No. 1321/2024, offline-tolerant operation, and professional deployment, training, and support packages.

---

## 2. Product Overview

### 2.1 What it is

A modular web-based platform where an organization can:

- Create **projects** and break them into **tasks** with priorities, due dates, story points, dependencies, labels, and file attachments.
- Assign work to **team members** across **departments**, with an **org chart** and clear reporting lines.
- Run **agile sprints** with a task board, backlog, and burndown tracking.
- Track **finance**: income/expense transactions, department and project **budgets**, and client **invoices** with tax and line items.
- Gain visibility through **dashboards, reports, and CSV exports**.
- Receive **real-time notifications** over WebSocket and control notification preferences.
- Control access through **role-based permissions** and a full **audit log**.

### 2.2 What it is not (scope boundaries for v2.0)

The system is a **project management + lightweight financial tracking** tool. It intentionally does **not** replace a full accounting/ERP suite (GL, payroll, tax filing), an HRM suite, or a document management system. Where relevant, integration interfaces (export/import, API) will be provided rather than re-implementing those systems.

### 2.3 Core value proposition

| Pain point in Ethiopian organizations | How ProjectTracker solves it |
|---|---|
| Work tracked in Excel, WhatsApp, and email — no single source of truth | Central, searchable platform for projects, tasks, and status |
| No visibility into who is doing what / where things are blocked | Assignments, dependencies, dashboards, and status pipelines |
| Poor reporting to leadership and funders (NGOs/gov) | Built-in analytics and CSV/Excel export for reports |
| Data stored on foreign cloud servers; concern about data sovereignty | **On-premise deployment** on the client's own server |
| Software that ignores local language and calendar | **Amharic UI + Ethiopian calendar + ETB support (v2.0)** |
| No accountability trail | Full audit log and activity history for every entity |

### 2.4 Target customer segments (Ethiopia)

1. **Banks, microfinance, and insurance** — projectized IT and operations work, strict compliance and audit needs.
2. **Telecom & ICT companies** — development teams needing sprints/agile, budgets, and resource visibility.
3. **NGOs / INGOs** — grant-funded, multi-project, donor reporting, program/activity tracking.
4. **Manufacturing & construction** — project phases, sub-contractor tasks, site-based reporting.
5. **Universities & public institutions** — research and administrative project portfolios; government reporting formats.
6. **Government agencies** — on-prem, data-residency, audit-ready deployments.
7. **Tech startups & SMEs** — affordable, self-hosted alternative to expensive SaaS.

---

## 3. Functional Specification (Current Build — v1.0)

> All items in this section are implemented. Verified against the codebase (`config/database.php`, `modules/*`, `api/*`, top-level pages).

### 3.1 Authentication & Access Control

| Feature | Detail |
|---|---|
| Registration & login | Email + password, role assigned on setup (admin/member) |
| Password security | bcrypt hashing |
| Password reset | Token-based, expiry-enforced, via email |
| Session security | Secure session handling, CSRF tokens on forms |
| Roles | `admin`, `member`, and custom roles via role-permission mapping |
| Permissions | 32+ granular permissions across projects, tasks, team, departments, finance, reports, sprints, settings, notifications |
| SQL injection protection | PDO prepared statements throughout |

### 3.2 Projects

- CRUD (create, view, edit, delete) with rich project pages.
- Status pipeline: `planning → active → on_hold → completed`.
- Priority: `low / medium / high / critical`.
- Start/end dates, budget, description.
- Progress statistics and per-project dashboard.

### 3.3 Tasks

- Full CRUD, rich task detail/edit views.
- Status pipeline: `todo → in_progress → review → done` with completion timestamps.
- Priority levels, due dates, story points (agile sizing).
- **Dependencies** (task blocking) with a **dependency graph** view.
- **Labels** for tagging and filtering.
- **Attachments** (upload, size/mime validation, download).
- Assignment to members with automatic notifications.

### 3.4 Team & Members

- Member profiles: role title, department, phone, avatar, status.
- **Reporting structure** (`reports_to`) and **positions** (hierarchical levels).
- Online/offline **presence** indicators.
- Activity tracking and history.

### 3.5 Departments & Organization

- Hierarchical departments (`parent_id`) with managers and heads.
- Department **budgets** and spending.
- **Org chart** visualization.
- **Positions** table for role/level definitions.

### 3.6 Finance

- **Transactions**: income, expense, transfer; categories, reference numbers, payment methods, status, linked to projects/departments.
- **Budgets**: project-level and department-level tracking.
- **Invoices**: numbered, client info, line items, quantity/unit price, tax rate/amount, totals, status (`draft/sent/paid/overdue/cancelled`), due dates, notes.
- Finance dashboard with summary metrics.

### 3.7 Sprints (Agile / Scrum)

- Sprint CRUD with goals and date ranges; status `planning/active/completed`.
- Task board with drag-and-drop ordering (position column).
- Backlog and **burndown** visualization.
- Story-point tracking per sprint.

### 3.8 Reports & Analytics

- Project completion rates, task status distribution, team performance, department reports.
- **CSV export** for all major report types.

### 3.9 Notifications & Real-Time

- WebSocket server (`ws_server.php`) for live updates.
- Task assignment/completion, project create/update, member-joined notifications.
- Per-user **notification preferences** (in-app and email toggles).
- Email via PHP `mail()` or SMTP (configurable in settings).

### 3.10 System & Administration

- **Settings**: app/company identity, timezone, date format, features toggles, WebSocket host/port, theme color, SMTP email.
- **Users** and **permissions** management screens.
- **Module settings** and a **module marketplace** screen (premium module enablement hooks).
- **Audit log** / activity history.
- **Backup** API for database backup.
- Installer (`setup.php`) that creates the database, tables, default departments, positions, permissions, and admin account.

### 3.11 API Layer

REST-style endpoints under `/api/...`:

| Endpoint | Purpose |
|---|---|
| `attachments`, `upload` | File handling |
| `audit` | Audit trail queries |
| `backup` | Database backup |
| `calendar` | Calendar feed |
| `cleanup` | Maintenance/cleanup |
| `dependencies`, `dependency_graph` | Task dependencies |
| `export` | CSV/data export |
| `notifications` | Notification delivery/read state |
| `sprints` | Sprint data and board |

### 3.12 Module Architecture

- Custom core (`app/Core`): `App` (service container), `Router`, `Database` (PDO), `Module` / `ModuleManager`, `Session`.
- Feature modules under `modules/`: `projects`, `tasks`, `departments`, `finance`, `reports` — each with a `Module` class and MVC-style controllers.
- Modules can be **enabled/disabled** via `config/modules.php`.
- Legacy procedural pages (top-level `.php`) coexist with the module system for backward compatibility (routed through the front controller).

---

## 4. Ethiopia Market Readiness — Required for v2.0

These are the **differentiators** that make the product proposal-ready for Ethiopian companies. All are currently gaps (🔶 planned).

### 4.1 Localization

| ID | Requirement | Priority |
|---|---|---|
| LOC-01 | **Amharic user interface** (full UI string translations; RTL-safe, Ge'ez script support) | High |
| LOC-02 | Localization framework (translation files, per-user language preference, fallback to English) | High |
| LOC-03 | **Ethiopian calendar** (E.C.) display + input, with Gregorian conversion, including leap-year rules | High |
| LOC-04 | Date formatting per locale (e.g., `ጳጉሜ`, month names in Ge'ez) | Medium |
| LOC-05 | Secondary languages roadmap: Oromo (Afaan Oromoo), Tigrinya, Somali | Medium |

### 4.2 Currency & Finance

| ID | Requirement | Priority |
|---|---|---|
| CUR-01 | **ETB (Birr) as default currency** with correct symbol/format (`Br`), thousands separators | High |
| CUR-02 | Multi-currency support (ETB + USD/EUR/GBP) with per-invoice/transaction currency selection | Medium |
| CUR-03 | VAT (15%) and withholding tax (2%–30% band per Ethiopian tax law) presets on invoices | High |
| CUR-04 | Tax invoice number sequences per Ministry of Revenue (MOR) rules | Medium |
| CUR-05 | Banking/payment method options relevant locally (CBE, Dashen, Awash, Telebirr, CBE Birr, Amole) | High |

### 4.3 Compliance & Data Protection

| ID | Requirement | Priority |
|---|---|---|
| DPA-01 | Alignment with **Ethiopian Personal Data Protection Proclamation No. 1321/2024** | High |
| DPA-02 | Data inventory / records of processing activities | High |
| DPA-03 | Consent management and purpose limitation | High |
| DPA-04 | Right of access, rectification, and erasure (data subject requests) | High |
| DPA-05 | Breach notification workflow and logging | Medium |
| DPA-06 | Data retention policies and secure deletion | Medium |
| DPA-07 | Role of Data Controller/Processor documented for customers | Medium |

### 4.4 Deployment & Operations (On-Premise)

| ID | Requirement | Priority |
|---|---|---|
| DEP-01 | **On-premise installer** for Linux (Ubuntu/Debian, Rocky/Alma) and Windows Server | High |
| DEP-02 | **Docker / Docker Compose** deployment for easy hosting (on-prem or VPS) | High |
| DEP-03 | **One-click backup & restore** (scheduled, encrypted), documented DR procedure | High |
| DEP-04 | Automated **upgrade/update** path with migrations (schema versioning) | High |
| DEP-05 | **Low-bandwidth / offline-tolerant** operation (works on local LAN; graceful offline handling) | High |
| DEP-06 | Deployment sizing guide (server specs for 50/200/1000+ users) | Medium |
| DEP-07 | Optional hosted deployment in Addis Ababa (reseller/hosting option) | Medium |
| DEP-08 | **White-labeling** (company logo, name, colors, domain) for resellers/institutions | Medium |

### 4.5 Integration & Communication

| ID | Requirement | Priority |
|---|---|---|
| INT-01 | **SMS notifications** via local gateways (Ethio Telecom, Safaricom/M-Core) | Medium |
| INT-02 | Telegram / WhatsApp-style notification bridge | Medium |
| INT-03 | **Excel/CSV import** (projects, tasks, members) in addition to export | High |
| INT-04 | **REST API hardening** with API keys/tokens for third-party integration | Medium |
| INT-05 | Webhooks for task/project events | Low |

---

## 5. Maturation Roadmap (v1.0 → v2.0)

### Phase 1 — Localization & Financial Compliance (highest priority for sales)

- LOC-01..05 localization framework, Amharic translation, Ethiopian calendar.
- CUR-01..05 ETB, multi-currency, VAT/withholding presets, local payment methods.
- DPA-01..07 data-protection readiness and privacy tooling.

### Phase 2 — Enterprise Administration

- DEP-01..04 installers, Docker, backup/restore, upgrade path.
- SSO / LDAP / Active Directory login.
- Multi-company (multi-tenant) or single-tenant-per-customer installation profiles.
- Enhanced audit trails (who changed what, when, before/after values) and read-only archive mode.

### Phase 3 — Productivity & Planning Depth

- **Gantt chart** for project scheduling.
- **Timesheets / time tracking** with task and project billing rates.
- **Resource loading** (who is over/under-allocated) and workload view.
- **Approvals workflow** (task status changes, invoices, budget changes require approval).
- Recurring tasks, task templates, and checklists.
- Knowledge base / team wiki and document repository.

### Phase 4 — Delivery & Commercialization

- Professional **documentation**: admin guide (English + Amharic), user guide, troubleshooting, FAQ.
- **Training** materials: instructor-led curriculum, video tutorials, self-paced workbook.
- **Support**: ticketing, SLA tiers, maintenance contract model.
- **Packaging & pricing** (see §9): Community / Professional / Enterprise editions, ETB pricing.
- Marketing assets: one-pager, demo environment, slide deck, case study template.

---

## 6. Non-Functional Requirements

| Area | Requirement |
|---|---|
| Performance | < 2s page load on LAN for standard pages with 500 concurrent users on recommended hardware |
| Scalability | Support 50 → 2000+ users; index strategy already in place for key queries |
| Availability | 99.5% uptime target for on-premise deployment; documented backup/restore RTO/RPO |
| Security | bcrypt passwords, CSRF tokens, PDO prepared statements, session hardening, role-based authorization on every action |
| Reliability | Schema migrations run idempotently; safe to re-run on upgrade |
| Usability | Dark-themed modern UI (Tailwind CSS); responsive for desktop and tablet; keyboard navigation |
| Accessibility | WCAG 2.1 AA target for public-facing screens (login, register, password reset) |
| Localization | Full string translation support; locale-aware date/number/currency formatting |
| Extensibility | Module system for adding features without touching core; documented module API |
| Observability | Activity/audit log; error logging; health-check endpoint (planned) |
| Backup | Automated scheduled backups + manual one-click backup (API exists) |

---

## 7. Technical Architecture

### 7.1 Current architecture

```
Browser (Tailwind UI, Chart.js, WebSocket client)
        │
        ▼
public/index.php (front controller)
   │  App\Core\App (service container)
   │  App\Core\Router (routing)
   ▼
Legacy procedural pages          Module system (app/Core + modules/*)
(dashboard.php, tasks.php, ...)  (ModuleManager, Module.php, Controllers)
        │                                   │
        └──────────────┬────────────────────┘
                       ▼
               includes/ helpers, auth, mail, settings
                       │
                       ▼
              config/database.php → PDO → MySQL/MariaDB
                       ▲
        ws_server.php (WebSocket daemon, port 8080)
```

### 7.2 Data model (core tables)

`users`, `members`, `projects`, `tasks`, `sprints`, `sprint_tasks`, `task_labels`, `labels`, `task_dependencies`, `task_attachments`, `departments`, `positions`, `financial_transactions`, `invoices`, `invoice_items`, `permissions`, `role_permissions`, `notifications`, `notification_preferences`, `user_presence`, `activity_log`, `app_settings`.

All core tables already have foreign keys and performance indexes on high-traffic queries (notifications, activity log, tasks).

### 7.3 Target architecture additions (v2.0)

- Schema **migration runner** with versioned migrations (currently migrations run idempotently from `config/database.php`).
- **Localization layer**: `translations` table or PHP locale files; `locale` user setting.
- **API authentication**: API key/token table; rate limiting.
- **Scheduled jobs** (cron): notifications digest, invoice overdue detection, backups, retention cleanup.
- **Docker** packaging with `nginx + php-fpm + mysql` reference stack.
- Optional **Redis/Memcached** for sessions and cache at large deployments.

---

## 8. Security & Compliance Statement

Already implemented:

- bcrypt password hashing; token-based password reset with expiry.
- CSRF tokens on all state-changing forms.
- PDO prepared statements (SQL-injection safe).
- Role-based access control on every module/action.
- Secure session handling; `logout` endpoint; user status management.
- Input validation for uploads (size, mime) — see `includes/attachments.php`.

Planned for v2.0 (see §4.3 and §5):

- Data-protection alignment with **Proclamation No. 1321/2024**.
- Enhanced audit trail with before/after change values.
- Rate limiting and brute-force protection on login.
- Security headers (CSP, X-Frame-Options, HSTS) and TLS-first guidance.
- Third-party security review before commercial launch.

---

## 9. Commercial Packaging (Proposal-Ready, v2.0)

### 9.1 Editions

| Edition | Target | Included |
|---|---|---|
| **Community** | SMEs, startups | Core modules, all current features, self-hosted, community support |
| **Professional** | Growing companies, NGOs | + Localization (Amharic/E.C./ETB), advanced reports, timesheets, Gantt, approvals, email/SMS notifications, priority support |
| **Enterprise** | Banks, gov, large orgs | + SSO/LDAP, multi-company, dedicated instance, audit/archive, white-label, SLA + on-site training, dedicated support |

### 9.2 Licensing models

- **Perpetual license** (one-time + annual maintenance) — common for government/banks.
- **Annual subscription** per seat or per organization.
- **Hosted SaaS** by us or an Ethiopian reseller (on-prem-in-cloud option).
- **Multi-seat** (institution-wide) packages.

### 9.3 Professional services (revenue)

- Deployment & installation (on-prem, Linux/Windows, Docker).
- Data migration from Excel/spreadsheets/legacy tools.
- Customization & integration (payment gateways, HR/ERP, SMS).
- Training (on-site or virtual, English or Amharic).
- Annual support & maintenance contract with SLA.
- White-labeling for resellers/institutions.

### 9.4 Pricing note

Indicative ETB pricing to be finalized. Recommend **price anchoring** against international SaaS tools (e.g., Asana, Trello Premium, Monday.com) at a fraction of cost, plus the data-sovereignty/on-prem advantage local competitors rarely offer.

---

## 10. Competitive Landscape (Ethiopia)

| Competitor | Type | Our advantage |
|---|---|---|
| International SaaS (Asana, Trello, Jira, Monday) | Cloud SaaS | On-premise data residency, ETB pricing, Amharic/E.C., local support, no forex subscription cost |
| Local Excel-based workflows | Spreadsheets | Real-time collaboration, permissions, audit, reports, dashboards |
| Local freelancer-built tools | One-off custom apps | Productized, documented, updatable, backed by support |
| Open-source (Redmine, Odoo, Trello clones) | Self-host | Simpler deployment, tailored local features, professional support |

**Positioning:** *The only Ethiopia-focused, on-premise, all-in-one project & finance management platform with Amharic + Ethiopian calendar + ETB support.*

---

## 11. Risks & Mitigations

| Risk | Mitigation |
|---|---|
| PHP security/community perception vs modern frameworks | Adhere to OWASP checklist; security review; optional hardened deployment (Laravel rewrite considered as future option) |
| Data-protection enforcement unknown in practice | Proactive compliance posture is a selling point, not a risk |
| Low internet bandwidth at client sites | Optimize assets (local CSS/JS, no CDN dependency), LAN-first design, offline-tolerant |
| Long sales cycles (gov/banks) | Pilot deployments, free trial on-prem, referenceable case studies |
| Single-maintainer capacity | Documentation-first, modular codebase, phased releases |
| Currency/forex volatility in Ethiopia | ETB-based pricing, on-prem avoids SaaS forex exposure for clients |

---

## 12. Milestones & Delivery Plan (for v2.0)

| Milestone | Scope | Suggested duration |
|---|---|---|
| M1 — Localization MVP | ETB, Amharic, Ethiopian calendar, locale settings | 4–6 weeks |
| M2 — Compliance | Data-protection toolkit, retention, consent, audit v2 | 3–4 weeks |
| M3 — Deployment | Docker, installers, backup/restore, upgrade path, sizing guide | 3–4 weeks |
| M4 — Enterprise admin | SSO/LDAP, multi-company, rate limiting, security headers | 4–6 weeks |
| M5 — Productivity | Timesheets, Gantt, approvals, templates | 6–8 weeks |
| M6 — Commercial | Docs (EN+AM), training materials, support ticketing, packaging | 4–6 weeks |
| M7 — Go-to-market | Demo environment, proposal deck, one-pager, 1–2 pilot deployments | 2–4 weeks |

---

## 13. Success Metrics (KPIs)

- **Adoption:** active users / total licenses ≥ 60% within 90 days.
- **Throughput:** % of tasks completed on time; sprints closed on schedule.
- **Visibility:** % of projects with updated status in the last 7 days.
- **Finance control:** invoices overdue ratio; budget vs actual deviation.
- **Commercial:** pilot-to-paid conversion; MRR or license revenue; support ticket closure SLA.

---

## 14. Appendix

### A.1 Current feature/status matrix

| Module | Status | Notes |
|---|---|---|
| Authentication & roles | ✅ | admin/member + custom roles, 32+ permissions |
| Projects | ✅ | status, priority, dates, budget, progress |
| Tasks | ✅ | deps, labels, attachments, story points, comments |
| Team & members | ✅ | reporting structure, presence, profiles |
| Departments | ✅ | hierarchy, org chart, budgets, positions |
| Finance | ✅ | transactions, budgets, invoices + line items |
| Sprints | ✅ | board, backlog, burndown, drag-drop positions |
| Reports | ✅ | project/task/team/department + CSV export |
| Notifications | ✅ | WebSocket real-time, email, preferences |
| Settings & admin | ✅ | users, permissions, modules, SMTP, appearance |
| API | ✅ | 11 endpoint groups under `/api` |
| Module system | ✅ | enable/disable, module marketplace hook |
| Amharic / E.C. calendar / ETB | 🔶 | Phase 1 |
| Data protection (Proclamation 1321/2024) | 🔶 | Phase 2 |
| On-prem installers / Docker | 🔶 | Phase 2 |
| SSO / LDAP | 🔶 | Phase 2 |
| Timesheets / Gantt / approvals | 🔶 | Phase 3 |
| Docs, training, support, packaging | 🔶 | Phase 4 |

### A.2 Suggested next actions

1. Approve this spec and the Phase 1 scope (localization + finance compliance).
2. Stand up a **live demo instance** with sample Ethiopian company data (projects, org chart, invoices in ETB).
3. Draft the **proposal/pitch deck** and one-pager from §2–§9 of this document.
4. Recruit 1–2 **pilot customers** (e.g., an NGO and a tech company) to validate Phase 1 features.
5. Begin M1 implementation: localization framework → ETB → Amharic → Ethiopian calendar.

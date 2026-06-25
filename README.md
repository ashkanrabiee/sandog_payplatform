# 🏗️ ROSCA Financial Platform (صندوق قرض‌الحسنه / گردشی)

A production-grade REST API for managing **Rotating Savings & Credit Associations (ROSCA)** — known in Persian as _sandog_. Members contribute a fixed monthly amount; each cycle one member receives the pooled loan, selected by lottery or manually, until every member has won exactly once.

Built with **Laravel 12 · MySQL 8 · Sanctum · Pest**.

---

## ✨ Features

- **Group lifecycle**: forming → active → completed, with immutable capacity once started.
- **Cycle engine**: automatic per-cycle payment generation, eligibility rules, auto-advancing cycles.
- **Lottery**: cryptographically secure (`random_int`) winner selection with pessimistic row locking to prevent race conditions.
- **Payments**: idempotent recording (no duplicate charges), overdue tracking, admin confirmation.
- **Wallet**: append-only, immutable ledger — balance is always derived, never stored.
- **Audit trail**: every critical action logged immutably with before/after snapshots.
- **Notifications**: database + mail channels, fully in Persian.
- **Authorization**: role-based policies (super_admin, group_admin, member).
- **Consistent JSON API** envelope with Persian messages.

---

## 📦 Requirements

- PHP 8.2+
- Composer
- MySQL 8+ (SQLite is used for the test suite)
- Node.js (only for the optional Vite frontend assets)

---

## 🚀 Setup

```bash
# 1. Install dependencies
composer install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Configure your database in .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)

# 4. Migrate
php artisan migrate

# 5. Serve
php artisan serve
```

The API is now available at `http://localhost:8000/api/v1`.

---

## 🧪 Testing

The project uses **Pest** with an in-memory SQLite database.

```bash
./vendor/bin/pest
# or
composer test
```

Tests are organised by phase under `tests/Feature/PhaseN/`, including a full end-to-end
lifecycle scenario (`Phase8/FullLifecycleTest.php`).

---

## 🔑 Authentication

All protected endpoints require a Sanctum bearer token.

```bash
# Register
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Accept: application/json" \
  -d 'name=علی&national_id=1234567890&phone=09121234567&email=ali@example.com&password=password123&password_confirmation=password123'

# Login → returns { data: { user, token } }
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -d 'email=ali@example.com&password=password123'

# Use the token
curl http://localhost:8000/api/v1/auth/me \
  -H "Authorization: Bearer <TOKEN>" -H "Accept: application/json"
```

---

## 📚 API Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/v1/auth/register` | Register a new member |
| POST | `/api/v1/auth/login` | Login, returns token |
| POST | `/api/v1/auth/logout` | Revoke current token |
| GET | `/api/v1/auth/me` | Current user |
| GET | `/api/v1/groups` | List groups |
| POST | `/api/v1/groups` | Create group (super_admin) |
| GET | `/api/v1/groups/{group}` | Group detail |
| PUT | `/api/v1/groups/{group}` | Update group |
| POST | `/api/v1/groups/{group}/members` | Request to join |
| PUT | `/api/v1/groups/{group}/members/{user}` | Approve / reject member |
| GET | `/api/v1/groups/{group}/cycles` | List group cycles |
| POST | `/api/v1/groups/{group}/cycles/start` | Start first cycle |
| POST | `/api/v1/cycles/{cycle}/winner/lottery` | Run lottery |
| POST | `/api/v1/cycles/{cycle}/winner/manual` | Manually select winner |
| GET | `/api/v1/cycles/{cycle}/eligible-winners` | Eligible winners |
| GET | `/api/v1/cycles/{cycle}/payments` | Cycle payments |
| POST | `/api/v1/payments/{payment}/pay` | Pay a contribution |
| POST | `/api/v1/payments/{payment}/confirm` | Confirm a payment (admin) |
| GET | `/api/v1/wallet/balance` | Wallet balance |
| GET | `/api/v1/wallet/ledger` | Wallet ledger |
| GET | `/api/v1/admin/users` | All users (super_admin) |
| GET | `/api/v1/admin/groups` | All groups (super_admin) |
| GET | `/api/v1/admin/audit-logs` | Audit trail (super_admin) |
| GET | `/api/v1/admin/analytics/overview` | Platform analytics (super_admin) |

A ready-to-import **Postman collection** is available at [`docs/postman_collection.json`](docs/postman_collection.json).

---

## 📐 Response Format

**Success:**
```json
{ "success": true, "data": {}, "message": "عملیات با موفقیت انجام شد", "meta": {} }
```

**Error:**
```json
{ "success": false, "message": "خطایی رخ داده است", "errors": {}, "code": "PAYMENT_ALREADY_EXISTS" }
```

---

## ⏰ Scheduled Tasks

```php
Schedule::command('payments:mark-overdue')->dailyAt('00:05');
Schedule::command('payments:send-reminders')->dailyAt('09:00');
```

Run the scheduler in production via a single cron entry:
```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🏛️ Architecture

See [`ARCHITECTURE.md`](ARCHITECTURE.md) for the cycle-engine design, concurrency model,
and the immutable-ledger rationale.

---

## 🗂️ Project Structure

```
app/
├── Console/Commands/   Scheduled commands (overdue, reminders)
├── Enums/              PHP 8.1 backed enums for every status/type field
├── Events/             Domain events (CycleStarted, WinnerSelected, ...)
├── Exceptions/         RoscaException + domain exceptions
├── Http/
│   ├── Controllers/Api/V1/   Thin controllers
│   ├── Requests/             FormRequests (Persian messages)
│   └── Resources/            API Resources
├── Listeners/          Event handlers (notification fan-out)
├── Models/             Eloquent models
├── Notifications/      Laravel notifications (db + mail)
├── Policies/           Authorization policies
└── Services/           All business logic
```

---

## 📄 License

MIT.

# 🏛️ Architecture — ROSCA Platform

This document explains the design decisions behind the cycle engine, the concurrency
model, and the immutable ledger.

---

## 1. Layering

The codebase follows a strict, one-directional dependency flow:

```
Controller → Service → Repository/Model
            ↘ AuditService (cross-cutting)
```

- **Controllers** are thin. They only: authorize → validate (via FormRequest) → call a
  service → return an API Resource. They contain **no business logic**.
- **Services** own all business logic and are the only place where `DB::transaction()`
  is opened. They are constructor-injected and unit-testable in isolation.
- **Models** are persistence + relationships + casts only.
- **Enums** back every status/type field — no raw strings ever cross a boundary.

---

## 2. The Cycle Engine

A group runs a sequence of **cycles**. Each cycle:

1. Generates one `Payment` per approved member (status `pending`, due in N days).
2. Collects contributions.
3. Selects exactly one winner (lottery or manual) who receives the pooled loan.
4. Completes, then **auto-advances** to the next cycle — unless every member has won,
   in which case the group is marked `completed`.

### Eligibility rules

`CycleService::getEligibleWinners()` returns approved members who:
- have **not** won any previous cycle in this group, **and**
- have **no overdue payment** in the current cycle.

This guarantees the core ROSCA invariant: **each member wins exactly once**, enforced at
two levels:
- **Service level** — eligibility filtering excludes prior winners.
- **Data level** — winners are recorded per cycle; the distinct-winner count drives group
  completion, so a double-win is structurally impossible.

### Why cycles auto-advance inside `completeCycle()`

Completing a cycle and starting the next are a single business transaction: if the next
cycle's payments fail to generate, the completion must roll back. Wrapping both in one
`DB::transaction()` keeps the group's state machine consistent.

---

## 3. Concurrency & Race Conditions

The lottery is the most contention-prone operation: two admins (or a double-submitted
request) could try to draw a winner simultaneously.

**Mitigations:**

1. **Pessimistic locking** — `runLottery()` / `manualSelectWinner()` open a transaction and
   `lockForUpdate()` the cycle row before reading `winner_user_id`. A concurrent request
   blocks until the first commits.
2. **Idempotency guard** — once `winner_user_id` is set, any further attempt throws
   `WinnerAlreadySelectedException` (HTTP 409). The draw is therefore safe to retry.
3. **Cryptographic randomness** — selection uses `random_int()` (CSPRNG), never
   `array_rand()`, so the winner cannot be predicted or biased.

The same `lockForUpdate()` discipline applies to payment recording and wallet writes.

---

## 4. The Immutable Ledger

Money is never stored as a mutable balance column. Instead:

- Every movement is an **append-only** `wallet_transactions` row with a `balance_after`
  snapshot computed under a row lock from the previous entry.
- The model defines `const UPDATED_AT = null` and blocks `updating`/`deleting` events —
  ledger rows are **write-once**.
- `WalletService::getBalance()` always **derives** the balance as
  `Σ credits − Σ debits`. There is no single field that can drift out of sync.

**Why?** Financial correctness and auditability. A derived balance can always be
recomputed and reconciled; a stored balance is a single point of corruption. The snapshot
column exists only as a fast read optimization and a tamper-evident trail, not as the
source of truth.

---

## 5. Idempotent Payments

Each `Payment` carries a unique `idempotency_key`. `PaymentService::recordPayment()`:

1. If the supplied key already maps to a **paid** payment, it returns that record without
   side effects — a retried/duplicated request never double-charges.
2. Otherwise it transitions the payment to `paid`, writes the wallet debit, audits, and
   fires `PaymentCompleted`.

The DB-level `UNIQUE` constraint on `idempotency_key` is the final backstop.

---

## 6. Audit Trail

`AuditService::log()` writes immutable `audit_logs` entries (same write-once enforcement as
the ledger). It is called **only from services**, never controllers, so every state change
is captured at the point of truth with optional before/after JSON snapshots. IP and
user-agent are captured from the request, with a guard for CLI/scheduler context where no
request exists.

Audited actions include: `group.created`, `member.approved/rejected`, `cycle.started/completed`,
`winner.selected/manual_set`, `payment.created/confirmed/overdue`, `user.registered`,
`group.completed`.

---

## 7. Events & Notifications

Domain events (`CycleStarted`, `WinnerSelected`, `PaymentCompleted`, `UserOverdue`) decouple
side effects from core logic. Auto-discovered listeners fan out Persian notifications over
the `database` and `mail` channels. Scheduled commands (`payments:mark-overdue`,
`payments:send-reminders`) drive time-based notifications.

---

## 8. Error Contract

A global handler in `bootstrap/app.php` renders every API exception as the standard
envelope with a stable machine-readable `code` (e.g. `WINNER_ALREADY_SELECTED`,
`PAYMENT_NOT_PAYABLE`) and a Persian `message`, so clients can branch on `code` while
showing `message` to users.

# Offline-First Data Synchronization

This project implements a robust backend service designed to handle offline-first data synchronization for a mobile application managing Communities and Farmers.

## Table of Contents
- [Objective Overview](#objective-overview)
- [Setup & Installation](#setup--installation)
- [System Architecture & Sync Strategy](#system-architecture--sync-strategy)
- [API Documentation (v1)](#api-documentation-v1)
- [Design Note (Sync Strategy & Trade-offs)](#-design-note-sync-strategy--trade-offs)
- [Automated Testing](#automated-testing)

## Objective Overview

Mobile applications operating in remote areas often lose internet connectivity. This system allows field agents to create and edit records of Communities and Farmers offline, and synchronize them reliable when a connection is restored. 

It tackles common difficulties with offline sync:
- **Duplicate Prevention:** Using client-generated UUIDs ensures natural idempotency.
- **Referential Integrity:** Enforced at the database level so Farmers always belong to a valid Community.
- **Idempotency:** Safe to retry the exact same payload multiple times without creating duplicates or throwing errors.
- **Bulk Processing:** Accepts large arrays of data to minimize HTTP round trips.
- **Conflict Resolution:** Implements "Last-Write-Wins" based on timestamps.

## Setup & Installation

### 1. Prerequisites
- PHP 8.2+
- Composer
- SQLite (or your preferred database)

### 2. Installation Steps
1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd <project-directory>
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Environment Setup:**
   ```bash
   cp .env.example .env
   ```
   *Note: Ensure `DB_CONNECTION=sqlite` is set in your `.env` if using the default setup.*

4. **Initialize Database:**
   ```bash
   touch database/database.sqlite
   php artisan migrate
   ```

5. **Generate Application Key:**
   ```bash
   php artisan key:generate
   ```

6. **Serve the Application:**
   ```bash
   php artisan serve
   ```
   The API will be available at `http://localhost:8000/api/v1`.

---

## System Architecture & Sync Strategy

### 1. Data Modeling & Identification
- Both `Community` and `Farmer` models utilize a standardized `external_id` (UUID) column as their primary unique identifiers for synchronization.
- While the database maintains internal sequence `id` primary keys for optimal relational mapping, the `external_id` is the **canonical Single Source of Truth** from the client's perspective.
- `metadata` JSON columns are included on both models for flexible data extensions.

### 2. Synchronization Strategy (Partial Success & Multi-Status)
The `POST /api/v1/sync` endpoint handles the core sync logic using an **eventually consistent** partial success model.
1. **Multi-Status Response:** Returns HTTP **207 Multi-Status** to acknowledge that some records may have succeeded while others failed.
2. **Sequential Sync:** Communities are processed first, followed by Farmers.
3. **Partial Resilience:** If a specific record fails (e.g., missing community reference or database error), it is captured in a `failures` list and the rest of the batch continues.
4. **Bulk Upsert:** Utilizes Laravel's `upsert()` for the valid portions of the payload.
5. **Last-Write-Wins:** Incoming `updated_at` timestamps are compared against database records to ensure older edits don't overwrite newer data.
6. **Detailed Auditing:** Failures are specifically logged into the audit trail metadata for easy debugging.

### 3. Consistent API Responses
The system uses a unified response format across all endpoints:
- **Success:** `{ "success": true, "message": "...", "data": [...] }`
- **Error:** `{ "success": false, "message": "...", "errors": [...] }`
- **Pagination:** Automatically includes `meta` and `links` for paginated collections.

### 4. Audit Logging & Request Tracking
The system tracks all operations in an `audit_logs` table:
- **Request Tracking:** Every incoming request is assigned a unique UUID available via `request_id`.
- **Response Header:** The ID is returned to the client in the `X-Request-ID` header for easy cross-referencing.
- **Request Monitoring:** All incoming requests are logged via global middleware (`log_type: request`).
- **Action Tracking:** Specific business outcomes (success/error) are logged within controllers (`log_type: action`).
- **Data Captured:** Captures client IP address, full requested URL, payload, and custom metadata.

---

## API Documentation (v1)

### `POST /api/v1/sync`
Synchronizes Communities and Farmers using `external_id`. Returns a summary of synced records and a list of any per-record failures. 
- **Status:** `207 Multi-Status`
- **Identifier:** Uses `external_id`

### `GET /api/v1/communities`
Returns a paginated list of communities with their associated farmers.

### `GET /api/v1/farmers`
Returns a paginated list of farmers with their parent community.

### `GET /api/v1/audit-logs`
Returns a paginated list of all system audit logs.

---

## 📝 Design Note (Sync Strategy & Trade-offs)

### Sync Strategy
The system uses a **Partial Success Upsert** strategy. Rather than failing an entire batch because of one bad record, it processes every valid entity and reports specific failures using their `external_id`. This minimizes "sync loops" where a single bad record prevents other valid updates from ever reaching the server.

### Deduplication & Idempotency
- **Client-Generated UUIDs:** We assume the mobile app generates a UUID (`external_id`) at the moment of record creation.
- **Upsert Logic:** The backend uses these IDs to decide whether to `INSERT` or `UPDATE`, ensuring that re-submitting the same data never results in duplicates.
- **Last-Write-Wins:** To handle race conditions or repeated syncs, we compare the incoming `updated_at` with the database. We only update if the incoming data is newer.

### Trade-offs Considered
1. **Partial Success vs. Atomic Transactions:** 
   - *Choice:* Partial Success. 
   - *Reason:* Atomic transactions are safer for integrity but frustrating for users. If 99 records are valid and 1 is broken, blocking the 99 records wastes bandwidth and delays data visibility.
2. **UUIDs vs. Server IDs:** 
   - *Choice:* UUIDs (`external_id`).
   - *Reason:* Allows the mobile app to establish relationships between new entities (e.g., a new Farmer to a new Community) before even talking to the server.

### Scaling Considerations
- **Batch Size:** The current implementation processes arrays. For high-scale, we would implement rate-limiting and enforce maximum batch sizes (e.g., 500 records) to prevent memory exhaustion.
- **Asynchronous Sync:** For extremely large datasets or complex processing, the sync endpoint could push payloads to a **Redis Queue** and return a `202 Accepted` status, with the client polling for results.
- **Index Optimization:** Both `external_id` and `updated_at` are indexed to ensure that upsert comparisons remain fast as the database grows.

---

## Automated Testing

The implementation is validated via a suite of Pest Feature tests located in `tests/Feature/SyncTest.php`.

Run the tests using:
```bash
php artisan test
```

The automated test suite verifies:
1. Standard entity synchronizations and relationships using `external_id`.
2. Safe processing of identical repeated payloads (Idempotency).
3. Relational binding to pre-existing Communities.
4. **Partial Success:** Asserts that valid records save even when others in the payload have missing parent references.
5. Accurate timestamp comparison (Last-Write-Wins conflict resolution).
6. Audit logging functionality including per-record failure capture in metadata.

# 🔄 GatewaySync: Financial Conciliation Service (POC)

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-DC382D?style=for-the-badge&logo=redis&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4E56A6?style=for-the-badge&logo=livewire&logoColor=white)


> **Proof of Concept (POC):** A modern web monolith built to validate asynchronous processing of large financial datasets using Redis-backed background queues and the Strategy design pattern.

---

## 🎯 The Business Problem

E-commerce merchants frequently struggle with server timeouts and degraded application performance when attempting to reconcile massive financial reports (CSVs with 50k+ rows) from various payment gateways (e.g., Stripe, PayPal). The lack of standardized data entry and the heavy synchronous load often render traditional admin panels unusable during the import process.

## 💡 The Technical Hypothesis

This POC was developed to prove that offloading file processing to **Redis-backed asynchronous queues**, combined with the **Strategy design pattern** for dynamic file parsing, can eliminate API downtime during large imports. It also aims to demonstrate that a reactive frontend (Livewire + Alpine.js) can provide near real-time feedback without hammering the primary relational database on every UI refresh.

---

## 🏗️ Architecture Choices & Design Patterns

During the development of this POC, specific architectural decisions were made to ensure scalability and maintainability:

* **Strategy Pattern:** Parsing and normalization logic is isolated per gateway. Instead of complex `if/else` blocks in controllers, the application resolves the correct strategy (`StripeStrategy`, `PayPalStrategy`) via `GatewayFactory`, based on the selected gateway type.
* **Service Layer (Single Responsibility):** Controllers and Livewire components stay thin. File validation, row counting, batch creation, and job dispatch are handled by `ImportDispatcher`, while CSV reading is delegated to `CsvParser`.
* **Chunked Job Batching:** `PrepareImportBatchJob` splits the uploaded CSV into JSON chunk files on disk and dispatches a Laravel `Bus::batch()` of `ProcessImportChunkJob` instances. Each chunk job resolves its strategy, preloads customers, upserts transactions, and records failed rows individually — keeping memory usage predictable on large files.
* **Customer Preloading:** `AbstractGatewayStrategy::preload()` bulk-resolves or creates customer records per chunk before transaction mapping, avoiding N+1 queries during upsert.
* **Failed Row Persistence:** Rows that fail validation or mapping are stored in `failed_import_rows` with the raw payload and error message, allowing partial imports to complete successfully.

### Import Flow

```
Upload (Livewire) → ImportDispatcher → PrepareImportBatchJob
                                              ↓
                                    Split CSV into chunks (local disk)
                                              ↓
                                    Bus::batch(ProcessImportChunkJob × N)
                                              ↓
                              Strategy.processChunk() → transactions / failed_import_rows
```

### Currently Supported Gateways

| Gateway | Status | Notes |
|---------|--------|-------|
| **Stripe** | ✅ Implemented | Full CSV parsing, validation, upsert, and status/type mapping |
| **PayPal** | 🚧 Partial | Enum mappings exist; chunk processing and header validation are not implemented yet |

---

## 📊 Relational Database Schema

The database is normalized to ensure data integrity and avoid duplication of customer records:

* **`import_batches`:** Tracks batch lifecycle (`pending`, `preparing`, `processing`, `completed`, `completed_error`, `failed`, `cancelled`), row counts, timing, and the associated Laravel job batch ID.
* **`customers`:** Extracted from CSVs and normalized by email.
* **`transactions`:** Core financial data (`amount`, `fee`, `net_amount`), linked to `customers` and `import_batches`. Unique per `gateway` + `gateway_transaction_id`.
* **`failed_import_rows`:** Stores raw row data and error messages for rows that could not be imported.

---

## 💻 UI / UX Approach

The frontend uses the **Livewire 4** stack with **Alpine.js** for lightweight interactivity:

* **`GatewayImporter`:** Upload form with gateway selection. Alpine.js drives the file upload progress bar via Livewire upload events.
* **`ImportProgress`:** Two-phase progress UI — file preparation and database processing — with cancel support.

### Real-Time Progress (Current Mechanism)

Progress updates currently rely on **polling**, not push notifications:

1. **File preparation:** `PrepareImportBatchJob` writes progress percentages to Redis (`import:{id}:prep_progress`). The `ImportProgress` Livewire component reads this cache on each poll cycle.
2. **Chunk processing:** Progress is derived from Laravel's native **Job Batch** API (`Bus::findBatch()->progress()`).
3. **Polling interval:** `wire:poll.1s` on the progress component triggers `updateProgress()` every second while the import is active.

> **Planned improvement:** This polling-based approach will be replaced by **Redis Pub/Sub** (or Laravel broadcasting backed by Redis). Workers will publish progress events directly, and the frontend will react to messages pushed from Redis — eliminating periodic cache reads and reducing unnecessary database queries.

---

## 🚀 How to Run (Docker / Sail)

This project relies on **Laravel Sail** for a standardized Docker development environment. No local PHP or Composer installation is required.

### 1. Clone the repository

```bash
git clone https://github.com/karensuckow/gatewaysync-poc.git
cd gatewaysync-poc
```

### 2. Install dependencies

Install Composer dependencies via a temporary Docker container:

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v $(pwd):/var/www/html \
    -w /var/www/html \
    laravelsail/php85-composer:latest \
    composer install --ignore-platform-reqs
```

### 3. Environment & containers

Copy the environment file and start the containers:

```bash
cp .env.example .env
./vendor/bin/sail up -d
```

> **Note:** `compose.yaml` configures **MySQL** and **Redis**, and includes a dedicated **`queue` service** that runs `php artisan queue:work redis` automatically. Update your `.env` to use MySQL when running via Sail:

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_HOST=redis
```

### 4. Application setup

Generate the application key and run migrations:

```bash
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

The application will be available at **http://localhost**.

### 5. Generate a test CSV (optional)

Use the built-in Artisan command to generate a large Stripe mock file for load testing:

```bash
./vendor/bin/sail artisan stripe:mock-csv --lines=50000 --error-rate=5
```

The file is saved under `storage/app/`. Upload it through the web UI with **Stripe** selected as the gateway.

---

## ✅ Testing

Automated tests are **not yet implemented** beyond the default Laravel skeleton. A full test suite covering queue dispatching, strategy mapping, chunk processing, and Livewire component behavior is planned.

When available, tests will be runnable via:

```bash
./vendor/bin/sail test
```

---

## 🔮 Next Steps & Future Improvements

While the POC validated the core hypothesis, a production-ready iteration would include:

- **PayPal Strategy:** Complete the `PayPalStrategy` implementation (`getRequiredHeaders`, `getRequiredColumns`, `processChunk`, and header validation). Status and type mappings are already defined.
- **Observer Pattern & Redis caching:** Cache financial metrics in Redis and invalidate automatically when an import batch completes — avoiding heavy SQL aggregations on every dashboard load.
- **Redis Pub/Sub for progress:** Replace the current `wire:poll` + cache-read mechanism with push-based updates. Workers will publish progress events to Redis, and the frontend will subscribe to them for instant, low-overhead feedback.
- **Automated test suite:** Cover API/Livewire flows, queue dispatching (`Queue::fake()` / `Bus::fake()`), strategy mapping edge cases, and failed-row handling.
- **CI pipeline:** GitHub Actions workflow to run the test suite on every push.
- **AWS S3 storage:** Migrate local CSV and chunk storage to an S3 bucket.
- **Dead Letter Queue (DLQ):** Strategy for persistently failing rows beyond the current `failed_import_rows` table.
- **XML file parsing:** New strategy implementation for XML-based gateway exports.

---

## 📁 Project Structure (Key Paths)

```
app/
├── Console/Commands/GenerateStripeMockCsv.php   # Load-test CSV generator
├── Jobs/
│   ├── PrepareImportBatchJob.php                # Splits CSV → chunk jobs
│   └── ProcessImportChunkJob.php                # Processes one chunk
├── Livewire/
│   ├── GatewayImporter.php                      # Upload form
│   └── ImportProgress.php                       # Progress tracking
├── Services/
│   ├── Gateways/                                # Strategy pattern
│   │   ├── GatewayFactory.php
│   │   ├── StripeStrategy.php
│   │   └── PayPalStrategy.php
│   ├── Imports/ImportDispatcher.php             # Orchestrates import start
│   └── Parsers/CsvParser.php                    # Streaming CSV reader
database/migrations/                             # import_batches, customers, transactions, failed_import_rows
resources/views/livewire/                        # Blade templates
```

---

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

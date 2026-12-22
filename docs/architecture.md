# Architecture

Schedule D is a standalone Laravel module following a controller, model, Blade view and spreadsheet import architecture. Its customer-associated user model defines account-level boundaries. Other Arada Tax modules are outside the repository scope.

## System context

```mermaid
flowchart LR
    U[Authorized staff] -->|Session / HTTPS in production| W[Laravel Blade UI]
    W --> R[Web routes]
    R --> A[Auth + account + permission middleware]
    A --> C[ScheduleDController]
    C --> V[Shared ScheduleDFields validation]
    C --> I[ScheduleDImport]
    I --> V
    I --> P[Private temporary upload disk]
    I --> D[(Database)]
    C --> D
    O[Authorized operator] -->|Artisan only| M[Mail connectivity command]
    M --> S[Log/array or explicit SMTP]
```

## Entity relationship diagram

```mermaid
erDiagram
    CUSTOMERS ||--o{ USERS : contains
    CUSTOMERS ||--o{ SCHEDULE_DS : owns
    USERS o|--o{ SCHEDULE_DS : creates
    USERS }o--o{ ROLES : assigned
    ROLES }o--o{ PERMISSIONS : grants
    CUSTOMERS {
        bigint id PK
        string company_name
        string status
    }
    USERS {
        bigint id PK
        bigint customer_id FK
        string email UK
        string status
        timestamp email_verified_at
    }
    SCHEDULE_DS {
        bigint id PK
        bigint customer_id FK
        string reference
        string recipient_tin
        string recipient_name
        date payment_date
        bigint gross_minor
        bigint withheld_minor
        char currency
        bigint created_by FK
        timestamp deleted_at
    }
```

Unique composite key: (customer_id, reference). Index: (customer_id, payment_date). Eloquent soft deletion excludes archived rows by default. Creator may become null if an account is removed. No direct customer deletion is allowed while user/record foreign keys reference it.

## Import sequence

```mermaid
sequenceDiagram
    actor Staff
    participant C as Controller
    participant P as Private disk
    participant I as Import service
    participant DB as Database
    Staff->>C: POST spreadsheet with CSRF token
    C->>C: Auth, account, permission, rate and upload validation
    C->>P: Store random filename
    C->>I: Parse file using customer's context
    I->>I: Validate headers, rows, duplicate references
    I->>DB: Check existing scoped references
    alt Any error
        I-->>C: Validation exception with row information
    else Valid batch
        I->>DB: Transactional INSERT in batches of 50
        DB-->>I: Commit or rollback on constraint failure
        I-->>C: Number of inserted rows
    end
    C->>P: Delete file in finally
    C-->>Staff: Result/validation messages
```

## Design decisions

- Keep Laravel/Blade and Eloquent. No separate API or SPA is required for a small admin workflow.
- Use the PhpSpreadsheet reader included with Laravel Excel to inspect raw cells, exact headers, worksheet count and formulas. CSV uses PHP's native parser to avoid losing text identifiers. Do not evaluate formulas.
- Chunk read workbook data into bounded memory windows; validate a maximum of 5,000 rows before writing. Insert in smaller SQL batches, inside one transaction.
- Validate at the service boundary, use a database uniqueness constraint as a race-condition backstop, and explicitly derive customer ownership. No unauthenticated or public spreadsheet path.
- Preserve archive history with a soft-delete flag. No restore/permanent deletion feature is included.
- Keep the module independently deployable for local evaluation. Follow the integration guide to reconcile existing migrations and permissions before incorporating it into the broader application.

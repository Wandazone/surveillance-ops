# 09 — Coding Standards

## Architecture
Recommended:

```text
app/
├── Actions/
├── DTOs/
├── Enums/
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Policies/
├── Services/
└── Support/
```

## Controller
Controller bertanggung jawab:
- menerima request,
- memanggil service/action,
- mengembalikan response.

Controller tidak boleh berisi transaction posting logic besar.

## Service / Action
Contoh:
- `PostStockInAction`
- `PostStockOutAction`
- `CreateStockAdjustmentAction`
- `AllocateItemAction`
- `ReportDamageAction`
- `ReplaceItemAction`
- `CalculateReorderPointService`

## Validation
Gunakan Laravel Form Request.

## Authorization
Gunakan:
- Policy
- Gate
- Permission

## Enum
Semua status menggunakan PHP Enum.

Contoh:
```php
enum TransactionStatus: string
{
    case DRAFT = 'draft';
    case POSTED = 'posted';
    case CANCELLED = 'cancelled';
    case REVERSED = 'reversed';
}
```

## Database Transaction
Posting inventory wajib atomic.

Contoh:
```php
DB::transaction(function () {
    // validate stock
    // transaction posting
    // balance update
    // ledger creation
    // audit
});
```

## Naming
### Class
PascalCase

### Method
camelCase

### Database
snake_case

### Routes
kebab-case

## Money
Gunakan `decimal`.
Jangan gunakan `float`.

## Quantity
Gunakan decimal bila unit dapat fractional.

## Comments
Jangan menjelaskan kode yang sudah jelas.
Komentar digunakan untuk:
- business reason,
- workaround,
- non-obvious behavior.

## Tests
Setiap business rule penting harus memiliki Feature Test atau Unit Test.

## Git Commit
Recommended:
- `feat: add stock opname workflow`
- `fix: prevent negative stock on stock out`
- `refactor: extract stock posting service`
- `docs: update damage workflow`
- `test: add replacement lifecycle coverage`

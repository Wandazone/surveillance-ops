# 08 — API Contract

V1 dapat menggunakan server-rendered Blade. Dokumen ini menetapkan standar apabila API digunakan sekarang atau nanti.

## Base
`/api/v1`

## Response Success
```json
{
  "success": true,
  "message": "Stock out posted successfully",
  "data": {}
}
```

## Response Error
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "quantity": ["Quantity exceeds available stock."]
  }
}
```

## Suggested Endpoints

### Items
- `GET /api/v1/items`
- `POST /api/v1/items`
- `GET /api/v1/items/{id}`
- `PATCH /api/v1/items/{id}`

### Stock In
- `GET /api/v1/stock-ins`
- `POST /api/v1/stock-ins`
- `GET /api/v1/stock-ins/{id}`
- `POST /api/v1/stock-ins/{id}/post`

### Stock Out
- `GET /api/v1/stock-outs`
- `POST /api/v1/stock-outs`
- `POST /api/v1/stock-outs/{id}/post`

### Requests
- `POST /api/v1/requests`
- `POST /api/v1/requests/{id}/submit`
- `POST /api/v1/requests/{id}/approve`
- `POST /api/v1/requests/{id}/reject`

### Damage
- `POST /api/v1/damages`
- `POST /api/v1/damages/{id}/inspect`
- `POST /api/v1/damages/{id}/repair`
- `POST /api/v1/damages/{id}/replace`
- `POST /api/v1/damages/{id}/scrap`

## Rules
- API version wajib.
- Gunakan Form Request validation.
- API action endpoints mengikuti business action, bukan memaksakan CRUD murni.
- POSTED transaction tidak boleh diupdate dengan generic PATCH.

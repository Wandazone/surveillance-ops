# 07 — Roles & Permissions

Permission sebaiknya granular dan role hanya merupakan kumpulan permission.

## Roles
- Administrator
- Warehouse
- Engineer
- Technician
- Supervisor
- Viewer/Management

## Permission Matrix

| Capability | Admin | Warehouse | Engineer | Technician | Supervisor | Viewer |
|---|---:|---:|---:|---:|---:|---:|
| View Dashboard | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Manage Item Master | ✓ | Limited | ✓ | - | - | - |
| Stock In | ✓ | ✓ | - | - | - | - |
| Stock Out | ✓ | ✓ | - | - | - | - |
| Create Request | ✓ | ✓ | ✓ | ✓ | ✓ | - |
| Review Request | ✓ | - | ✓ | - | ✓ | - |
| Approve Request | ✓ | - | Conditional | - | ✓ | - |
| Create Allocation | ✓ | ✓ | ✓ | - | ✓ | - |
| Create Damage Report | ✓ | ✓ | ✓ | ✓ | ✓ | - |
| Inspect Damage | ✓ | - | ✓ | - | ✓ | - |
| Create Adjustment | ✓ | ✓ | - | - | - | - |
| Approve Adjustment | ✓ | - | - | - | ✓ | - |
| Stock Opname | ✓ | ✓ | ✓ | - | ✓ | - |
| Approve Scrap | ✓ | - | - | - | ✓ | - |
| View Reports | ✓ | ✓ | ✓ | Limited | ✓ | ✓ |
| Manage Users | ✓ | - | - | - | - | - |
| View Audit Logs | ✓ | - | Limited | - | ✓ | Limited |

## Recommended Permission Names
Contoh:
- `items.view`
- `items.create`
- `items.update`
- `stock-in.view`
- `stock-in.create`
- `stock-in.post`
- `stock-out.create`
- `stock-out.post`
- `requests.create`
- `requests.review`
- `requests.approve`
- `adjustments.create`
- `adjustments.approve`
- `damages.create`
- `damages.inspect`
- `damages.scrap`
- `reports.view`
- `audit.view`

## Rule
Jangan melakukan authorization hanya berdasarkan role string.
Gunakan permission/policy agar sistem lebih fleksibel.

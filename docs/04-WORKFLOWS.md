# 04 — Workflows

## 1. Stock In

```mermaid
flowchart TD
A[Receive Goods] --> B[Create Stock In]
B --> C[Validate Item and Qty]
C --> D{Serialized?}
D -- Yes --> E[Input Serial Numbers]
D -- No --> F[Continue]
E --> G[Save Draft]
F --> G
G --> H[Post]
H --> I[Update Stock Balance]
I --> J[Create Stock Ledger]
```

Status:
`DRAFT -> POSTED -> REVERSED/CANCELLED`

## 2. Item Request

```mermaid
flowchart TD
A[Technician/Engineer Creates Request] --> B[SUBMITTED]
B --> C[Review]
C --> D{Approve?}
D -- No --> E[REJECTED]
D -- Yes --> F[APPROVED]
F --> G[Warehouse Issue]
G --> H[ISSUED]
H --> I[COMPLETED]
```

## 3. Stock Out

```mermaid
flowchart TD
A[Approved Request or Direct Issue] --> B[Create Stock Out]
B --> C[Validate Available Stock]
C --> D{Enough Stock?}
D -- No --> E[Reject]
D -- Yes --> F[Post]
F --> G[Decrease Balance]
G --> H[Create Ledger]
H --> I{Requires Allocation?}
I -- Yes --> J[Create Allocation]
I -- No --> K[Complete]
J --> K
```

## 4. Serialized Item Allocation

```mermaid
flowchart TD
A[IN_STOCK] --> B[RESERVED]
B --> C[ALLOCATED]
C --> D[INSTALLED]
D --> E[ACTIVE]
E --> F{Problem?}
F -- No --> E
F -- Yes --> G[FAULTY]
G --> H[UNDER_REPAIR]
H --> I{Repair Success?}
I -- Yes --> E
I -- No --> J{Action}
J --> K[REPLACED]
J --> L[SCRAPPED]
J --> M[RETURNED]
```

## 5. Damage

```mermaid
flowchart TD
A[Report Damage] --> B[REPORTED]
B --> C[INSPECTED]
C --> D{Action}
D --> E[UNDER_REPAIR]
D --> F[REPLACEMENT]
D --> G[RETURN_VENDOR]
D --> H[SCRAP]
E --> I{Repair OK?}
I -- Yes --> J[REPAIRED]
I -- No --> F
F --> K[REPLACED]
G --> L[RETURNED]
H --> M[SCRAPPED]
J --> N[CLOSED]
K --> N
L --> N
M --> N
```

## 6. Stock Opname

```mermaid
flowchart TD
A[Create Opname] --> B[Freeze Count Snapshot]
B --> C[Physical Count]
C --> D[Compare System vs Physical]
D --> E{Difference?}
E -- No --> F[Close]
E -- Yes --> G[Create Adjustment Proposal]
G --> H[Approve Adjustment]
H --> I[Post Adjustment]
I --> J[Create Ledger]
J --> F
```

## 7. Reorder

```mermaid
flowchart TD
A[Usage History] --> B[Average Usage]
B --> C[Lead Time]
C --> D[Safety Stock]
D --> E[Calculate Reorder Point]
E --> F{Current Stock <= ROP?}
F -- Yes --> G[REORDER REQUIRED]
F -- No --> H[Normal]
```

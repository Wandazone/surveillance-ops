# 10 — Test Cases

## Critical Regression Suite

### Authentication
- `TC-AUTH-001` User valid dapat login.
- `TC-AUTH-002` Inactive user tidak dapat login.
- `TC-AUTH-003` Unauthorized role tidak dapat mengakses restricted action.

### Item
- `TC-ITEM-001` Item code duplicate ditolak.
- `TC-ITEM-002` Variant SKU duplicate ditolak.
- `TC-ITEM-003` Serialized item menerima serial tracking.

### Stock In
- `TC-STI-001` Draft tidak mengubah stock.
- `TC-STI-002` Post menambah stock.
- `TC-STI-003` Post menghasilkan ledger.
- `TC-STI-004` Serialized quantity harus sesuai jumlah serial.
- `TC-STI-005` Duplicate serial ditolak.

### Stock Out
- `TC-STO-001` Draft tidak mengurangi stock.
- `TC-STO-002` Post mengurangi stock.
- `TC-STO-003` Post menghasilkan ledger.
- `TC-STO-004` Stock negatif ditolak.
- `TC-STO-005` Serialized item hanya dapat memakai eligible serial.

### Request
- `TC-REQ-001` Submitted request tidak dapat diedit bebas.
- `TC-REQ-002` Issue tidak boleh lebih dari approved qty.
- `TC-REQ-003` Reject menyimpan reviewer dan reason.

### Allocation
- `TC-ALC-001` Serial tidak dapat memiliki dua active allocation.
- `TC-ALC-002` Ending allocation membuka serial untuk allocation berikutnya.

### Damage
- `TC-DMG-001` Damage report mengubah lifecycle sesuai rule.
- `TC-DMG-002` FAULTY serial tidak dapat dialokasikan sebagai active.
- `TC-DMG-003` Replacement menyimpan old/new item relation.
- `TC-DMG-004` SCRAPPED item tidak dapat dialokasikan.

### Opname
- `TC-OPN-001` Opname menyimpan system snapshot.
- `TC-OPN-002` Difference tidak langsung mengubah stock.
- `TC-OPN-003` Approved adjustment memperbarui stock dan ledger.

### Audit
- `TC-AUD-001` Posting tercatat.
- `TC-AUD-002` Adjustment tercatat.
- `TC-AUD-003` Scrap tercatat.

## Definition
Setiap bug yang pernah ditemukan sebaiknya ditambahkan sebagai regression test agar tidak muncul kembali.

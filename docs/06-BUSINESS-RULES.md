# 06 — Business Rules

Business Rules memiliki prioritas tinggi. Perubahan terhadap dokumen ini dianggap perubahan sistem dan harus melalui Change Request.

## Stock
- `BR-001` Stock tidak boleh negatif.
- `BR-002` Current stock tidak boleh diedit langsung.
- `BR-003` Semua perubahan stock harus melalui transaksi.
- `BR-004` Semua posted stock transaction harus menghasilkan ledger.
- `BR-005` Posted transaction tidak boleh dihapus.
- `BR-006` Koreksi posted transaction dilakukan dengan reversal/adjustment sesuai konteks.
- `BR-007` Quantity harus mengikuti precision unit.
- `BR-008` Stock transfer tidak mengubah total stok perusahaan.
- `BR-009` Adjustment wajib memiliki reason.
- `BR-010` Adjustment material dapat memerlukan approval sesuai threshold.

## Item
- `BR-011` Item code harus unique.
- `BR-012` Variant SKU harus unique.
- `BR-013` Item yang pernah digunakan tidak boleh hard delete; gunakan inactive.
- `BR-014` Item type menentukan strategi tracking.
- `BR-015` Consumable tracked by quantity.
- `BR-016` Serialized item tracked per serial number.

## Serialized
- `BR-017` Serial number harus unique.
- `BR-018` Satu serial hanya boleh memiliki satu active allocation.
- `BR-019` SCRAPPED item tidak boleh diaktifkan kembali tanpa authorized recovery process.
- `BR-020` LOST item tidak boleh dialokasikan.
- `BR-021` Replacement harus menghubungkan old item dengan new item jika serialized.

## Stock In
- `BR-022` Serialized item wajib memiliki serial number sejumlah quantity yang diterima.
- `BR-023` Transaction POSTED tidak dapat diedit langsung.

## Stock Out
- `BR-024` Stock Out hanya boleh POST jika available stock cukup.
- `BR-025` Stock Out yang terkait request tidak boleh melebihi approved quantity.
- `BR-026` Serialized item yang keluar harus memilih serial yang statusnya eligible.

## Allocation
- `BR-027` Allocation harus memiliki minimal satu target: location/user/department/project.
- `BR-028` Active allocation harus ditutup sebelum serial dialokasikan ke lokasi lain.
- `BR-029` Allocation history tidak boleh dihapus.

## Damage
- `BR-030` Item rusak harus memiliki damage report.
- `BR-031` Serialized item FAULTY tidak boleh dialokasikan sebagai ACTIVE.
- `BR-032` Repair result harus tercatat.
- `BR-033` Scrap harus memiliki reason dan approval jika diwajibkan.
- `BR-034` Replacement harus terkait dengan damage report.

## Stock Opname
- `BR-035` Opname menyimpan snapshot system quantity.
- `BR-036` Difference tidak boleh mengubah stock tanpa adjustment.
- `BR-037` Adjustment hasil opname harus traceable ke opname source.

## Reorder
- `BR-038` Reorder warning berdasarkan reorder point.
- `BR-039` Reorder point dapat menggunakan min stock atau formula usage/lead-time.
- `BR-040` Purchase recommendation adalah rekomendasi, bukan auto purchase.

## Audit
- `BR-041` Approval, posting, reversal, cancellation, adjustment dan scrap harus diaudit.
- `BR-042` Audit log tidak boleh dapat diedit user biasa.

## Security
- `BR-043` User hanya dapat melakukan action sesuai role/permission.
- `BR-044` Server-side validation wajib; UI validation tidak cukup.

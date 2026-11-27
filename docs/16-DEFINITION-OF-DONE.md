# 16 — Definition of Done

Sebuah task/feature dianggap selesai jika semua yang relevan telah dipenuhi.

## Functional
- [ ] Acceptance Criteria terpenuhi.
- [ ] Business Rules tidak dilanggar.
- [ ] Permission sesuai matrix.
- [ ] Error handling tersedia.

## Database
- [ ] Migration tersedia bila ada perubahan schema.
- [ ] Migration rollback diperiksa.
- [ ] Index/foreign key dipertimbangkan.
- [ ] Existing data compatibility diperiksa.

## UI
- [ ] Mengikuti Design System.
- [ ] UI Reference/Screen ID terdokumentasi bila digunakan.
- [ ] Tidak menyalin business logic dari referensi visual.
- [ ] Screen ID terdampak didokumentasikan.
- [ ] Empty/error/loading state tersedia bila perlu.
- [ ] Desktop/tablet usability diperiksa.

## Testing
- [ ] Unit/Feature Test ditambah atau diperbarui.
- [ ] Regression suite terkait lulus.
- [ ] Stock balance dan ledger divalidasi untuk transaksi inventory.

## Audit & Security
- [ ] Authorization diuji.
- [ ] Audit event dicatat jika required.
- [ ] Input server-side validated.

## Documentation
- [ ] Changelog diperbarui.
- [ ] Database docs diperbarui bila schema berubah.
- [ ] Workflow diperbarui bila lifecycle berubah.
- [ ] Business Rules diperbarui bila aturan berubah.
- [ ] ADR ditambahkan untuk keputusan arsitektur signifikan.

## Release
- [ ] Tidak ada debug code.
- [ ] Tidak ada hard-coded credential.
- [ ] Environment configuration didokumentasikan.

# 11 — Changelog

Mengikuti prinsip Keep a Changelog dan Semantic Versioning secara sederhana.

## [Unreleased]

### Changed
- Reconciled the active master specification and blueprint around IT/Security ownership, four Operator and four Executive teams, scoped RBAC, and independent non-blocking incident workflows.
- Added ADR-008 and clarified which role/workflow guidance is historical, which sources are canonical, and which capabilities still require implementation evidence.
- Expanded open business decisions and acceptance criteria for incident taxonomy, separate verification, stakeholder coordination, audit, SLA/escalation, dashboards, KPIs, and phased acceptance.

### Added
- Initial project documentation.
- UI Reference Guide.
- UI Generator Guide.
- UI Brief Template.
- UI reference folder structure and register.
- UI rules for AI coding agents.
- Laravel 13 application foundation with Blade and Tailwind CSS.
- Session login/logout, authenticated routes, and active-user enforcement.
- Permission-based RBAC with the six documented roles and initial permissions.
- Department, location, and user-organization database foundation.
- Centralized enums for item, transaction, request, serialized-item, and damage statuses.
- Reusable application shell components and foundation tests.

### Changed
- Design System now includes baseline screens and reference hierarchy.
- Screen Map now includes design mapping.
- Change Request template includes UI reference impact.
- Definition of Done includes UI reference validation.
- Database schema documentation now identifies the RBAC package tables.
- Phase 0 application shell and login presentation now follow the approved Stitch UI references (`UI-REF-001` to `UI-REF-003`).

### Fixed

### Removed

---

## [1.0.0] - TBD

### Added
- Authentication
- Role & Permission
- Item Master
- Warehouse
- Stock In
- Stock Out
- Stock Ledger
- Allocation
- Damage Management
- Stock Adjustment
- Stock Opname
- Reports
- Audit Log

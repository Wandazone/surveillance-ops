# Security Audit and Hosting Readiness Checklist

Use this as a release gate. Mark each item Pass/Fail/Not Applicable with evidence, owner, and date. Do not claim production-ready until critical failures are closed.

## Identity and access
- [ ] Authentication provider and session strategy documented.
- [ ] Server-side RBAC on every endpoint and action.
- [ ] Object-level/site/warehouse scope checks.
- [ ] Kanban denies all roles except Supervisor and SRV Engineer (strict default).
- [ ] Approval segregation and self-approval policy tested.
- [ ] MFA enabled for privileged users where supported.
- [ ] Login, password reset, and sensitive actions rate-limited.
- [ ] Session cookies secure, HttpOnly, SameSite; session rotation/logout behavior tested.

## Application security
- [ ] Input validation on server; parameterized DB access.
- [ ] Output encoding and XSS protections.
- [ ] CSRF protection where cookie-based authentication is used.
- [ ] CORS restricted to known origins.
- [ ] SSRF/file upload protections where applicable.
- [ ] File type/size validation, malware scanning, private storage, signed access URLs.
- [ ] Secrets stored in environment/secret manager, not repository or client bundle.
- [ ] Dependencies pinned/updated and vulnerability scan reviewed.
- [ ] Security headers configured (CSP, HSTS on HTTPS, frame restrictions, content type options, referrer policy).
- [ ] Errors do not expose stack traces, SQL, secrets, or internal identifiers unnecessarily.

## Data and audit
- [ ] TLS for all external traffic; encrypted database/storage backups where supported.
- [ ] Least-privilege DB and service accounts.
- [ ] Inventory ledger is append-only; corrections use reversal/adjustment.
- [ ] Audit log captures actor, action, entity, time, request/correlation ID.
- [ ] Sensitive data minimization and retention policy defined.
- [ ] Backup restore tested, not just backup job success.
- [ ] Production data excluded from seed/demo fixtures.
- [ ] Migration and rollback plan reviewed.

## Reliability and operations
- [ ] Separate development, staging, production environments.
- [ ] Health/readiness endpoints do not disclose sensitive data.
- [ ] Structured logs, error monitoring, and alerting configured.
- [ ] Database connection limits and timeouts configured.
- [ ] Scheduled jobs and notification retries are observable if used.
- [ ] Rate limits and upload quotas set.
- [ ] Deployment uses repeatable build and pinned runtime.
- [ ] HTTPS, domain, DNS, and certificate renewal tested.
- [ ] Restore/RTO/RPO targets decided and tested.
- [ ] Incident response and access revocation procedure documented.

## Go-live blockers
Any of these is a blocker: unauthenticated private data, client-only authorization, Kanban role leak, stock can become negative due to race/duplicate requests, approval bypass, mutable/deletable ledger history, exposed secrets, untested backups, or unreviewed critical/high vulnerabilities.

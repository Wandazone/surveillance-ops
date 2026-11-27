# KPI and Reporting Specification

Every KPI must document its definition, numerator/denominator, source entities, filters, timezone, exclusion rules, and refresh behavior. Avoid ambiguous labels such as “efficiency” without a formula.

## Dashboard and ownership requirements

- Provide distinct operational and technical dashboard views, with a shared cross-domain summary where authorized.
- Security measures operational response and incident coordination; IT measures technical response, repair, and restoration. Shared metrics must identify both source tracks and must not imply that one department's completion proves the other's completion.
- Apply the same department, team, and record scopes as the underlying records. A dashboard must not reveal out-of-scope record details through aggregate or drill-down views.
- Show actual values and timestamp coverage while SLA targets and thresholds are unapproved. Do not label a metric “SLA compliant” until its target, clock, pause rules, and eligible population are approved.

## Proposed KPI catalogue (owner confirmation required)
- Open Work Orders: count of non-terminal WOs at period end.
- WO Backlog Aging: age distribution for open WOs, from created/submitted time to current time.
- Mean Time to Repair (MTTR): average elapsed time from work start/fault acknowledgement to verified restoration; exact start/end events require owner decision.
- First-Time Fix Rate: WOs resolved without reopening or repeat corrective work within a defined window; window requires owner decision.
- SLA Compliance: percentage meeting configured response/resolution target; targets and pause rules require owner decision.
- Replacement Volume: count of completed replacement requests by period, equipment type, site, and reason.
- Damaged Equipment Rate: damaged receipts relative to installed base or equipment movements; denominator must be agreed.
- Repair Recovery Rate: damaged units returned to usable status divided by units sent for repair within the selected cohort.
- Disposal Rate: count/percentage of units disposed, grouped by type/reason.
- Stockout Events: count of requests unable to be fulfilled from usable available stock.
- Inventory Adjustment Value/Quantity: adjustments grouped by item, warehouse, reason, and actor.
- Approval Lead Time: elapsed time from submitted approval to decision.
- Replacement Cycle Time: elapsed time from replacement request submission to verified installation/closeout.

## Incident KPI catalogue
- Incident volume by primary category/subcategory, severity, site/location, camera/equipment, actual team/shift, and period.
- Stakeholder escalation rate: incidents with at least one stakeholder escalation divided by eligible incidents in the same selected cohort; eligibility and exclusions must be shown.
- Mean Time to Escalate (MTTE): elapsed time from first detected/reported timestamp to first recorded escalation event; report missing timestamps separately.
- CM escalation rate and operationally resolved rate, with source status and cohort definitions visible.
- Incident KPI targets and escalation thresholds remain TBD until approved; report actual values only.

## Reporting requirements
- Filter by date range, site, equipment type, priority, assignee, and status where applicable.
- Show metric definitions and time range.
- Export must respect the same row-level permissions as the UI. PDF reports include filters, period, generation timestamp, requesting user, and metric definitions; raw footage is excluded by default and requires separate authorization.
- Distinguish zero from unavailable/insufficient data.
- Do not infer historical inventory balances from current balances alone; use ledger events.
- Keep dashboard calculations consistent with report calculations.

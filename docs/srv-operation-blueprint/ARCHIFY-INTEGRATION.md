# Archify — Antigravity Extension/Plugin Strategy

## Confirmed project context
The project owner says Archify has been added as an extension/plugin inside Antigravity. The SRV Operation repository already contains working code and a running stack.

**Architecture decision:** treat Archify as a development-time tool inside Antigravity, not as a service that runs inside the SRV Operation application. Do not add application dependencies, backend endpoints, runtime configuration, or credentials for Archify unless the installed extension's official documentation explicitly requires them for a specific approved workflow.

## Setup and verification
1. In Antigravity, inspect the installed extension's exact name, publisher, version, permissions, and description.
2. Open its extension details/help or official documentation and identify the capabilities it actually provides.
3. Confirm whether it works with repository context, diagrams, architecture docs, or other workflows. These are possible uses to verify, not assumed features.
4. Test it on a small, non-sensitive task such as summarizing the existing module map or drafting a diagram from already-reviewed information.
5. Compare the output with the repository and source-of-truth docs. Review all generated changes before accepting them.
6. Keep requirements, decisions, diagrams-as-code where feasible, migrations, and tests version-controlled.
7. Do not provide production secrets, access tokens, customer data, or sensitive logs unless explicitly approved.

## Recommended workflow with Archify
- First perform repository reconnaissance without changing code.
- If Archify supports architecture documentation, use it to help describe the existing architecture—not to replace the existing stack.
- If it supports diagrams, produce/review context, component, entity relationship, and workflow diagrams based on verified repository facts and the workflow specs in this kit.
- If it supports other capabilities, use only documented capabilities and review results manually.
- If it does not help with a particular task, proceed with Antigravity's normal coding workflow; the project must not depend on Archify to build, test, or run.

## Expected documentation outputs (if supported)
- Current-state architecture and trust boundaries.
- Component/module diagram based on actual repository.
- Core entities and relationships.
- Work Order and replacement state diagrams.
- Inventory ledger movement diagram.
- Deployment topology and data flows.

## Status
Extension presence is user-confirmed; exact feature set is not verified here. Do not claim a working Archify integration until a specific capability has been tested and the output reviewed.

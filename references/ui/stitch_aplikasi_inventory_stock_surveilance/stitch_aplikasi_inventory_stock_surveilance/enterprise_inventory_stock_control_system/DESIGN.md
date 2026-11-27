---
name: Enterprise Inventory & Stock Control System
colors:
  surface: '#f8f9fb'
  surface-dim: '#d8dadc'
  surface-bright: '#f8f9fb'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f2f4f6'
  surface-container: '#eceef0'
  surface-container-high: '#e6e8ea'
  surface-container-highest: '#e0e3e5'
  on-surface: '#191c1e'
  on-surface-variant: '#584237'
  inverse-surface: '#2d3133'
  inverse-on-surface: '#eff1f3'
  outline: '#8c7164'
  outline-variant: '#e0c0b1'
  surface-tint: '#9d4300'
  primary: '#9d4300'
  on-primary: '#ffffff'
  primary-container: '#f97316'
  on-primary-container: '#582200'
  inverse-primary: '#ffb690'
  secondary: '#5d5d6e'
  on-secondary: '#ffffff'
  secondary-container: '#e0ddf2'
  on-secondary-container: '#626173'
  tertiary: '#006398'
  on-tertiary: '#ffffff'
  tertiary-container: '#00a2f4'
  on-tertiary-container: '#003554'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#ffdbca'
  primary-fixed-dim: '#ffb690'
  on-primary-fixed: '#341100'
  on-primary-fixed-variant: '#783200'
  secondary-fixed: '#e3e0f5'
  secondary-fixed-dim: '#c7c4d9'
  on-secondary-fixed: '#1a1a29'
  on-secondary-fixed-variant: '#464556'
  tertiary-fixed: '#cde5ff'
  tertiary-fixed-dim: '#93ccff'
  on-tertiary-fixed: '#001d32'
  on-tertiary-fixed-variant: '#004b74'
  background: '#f8f9fb'
  on-background: '#191c1e'
  surface-variant: '#e0e3e5'
  sidebar-dark: '#1e1e2d'
  canvas-light: '#f4f6f8'
  primary-orange: '#f97316'
  text-slate: '#334155'
  table-border: '#e2e8f0'
typography:
  headline-xl:
    fontFamily: Inter
    fontSize: 28px
    fontWeight: '600'
    lineHeight: 36px
    letterSpacing: -0.01em
  headline-lg:
    fontFamily: Inter
    fontSize: 22px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 24px
  headline-sm:
    fontFamily: Inter
    fontSize: 15px
    fontWeight: '600'
    lineHeight: 20px
  body-lg:
    fontFamily: Inter
    fontSize: 15px
    fontWeight: '400'
    lineHeight: 22px
  body-md:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 18px
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
  label-md:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '500'
    lineHeight: 16px
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '500'
    lineHeight: 14px
    letterSpacing: 0.02em
  data-tabular:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 18px
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  gutter: 1.5rem
  margin: 1.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
---

## Brand & Style

This design system establishes a professional, data-focused, and operational aesthetic tailored for enterprise-grade inventory and stock control systems. The overarching style is **Corporate / Modern**, prioritizing information density, rapid scanning, and precision over decorative flourishes. 

The target audience consists of warehouse managers, logistics coordinators, and inventory analysts who require zero friction when executing high-stakes operational tasks. The UI evokes a sense of absolute reliability, calm authority, and clarity under pressure. Every component is engineered to minimize cognitive load, presenting complex datasets and high-frequency metrics with uncompromising legibility.

## Colors

The color palette is purposefully restricted to maximize functional contrast and direct user attention to critical operational triggers. 

- **Primary Accent (`#f97316`):** A vibrant orange-coral deployed exclusively for high-value actions, primary call-to-actions, stock alerts, and active status indicators.
- **Secondary / Sidebar (`#1e1e2d`):** A sleek, deep dark slate utilized for the persistent primary navigation sidebar, grounding the application interface.
- **Neutral Background (`#f4f6f8`):** A crisp, light gray canvas that reduces eye strain during extended desktop monitoring sessions while making data cards and tables pop.
- **Text & Structure (`#334155`):** Deep slate for all primary typography, ensuring optimal contrast against light surfaces without the harshness of pure black.

## Typography

Typography is systematic, utilitarian, and optimized for dense data tables and rapid scanning. **Inter** is chosen for its exceptional neutrality and flawless tabular number rendering (`tnum`), ensuring that stock quantities, SKU codes, and financial metrics align vertically without jitter.

- Maintain strict adherence to type hierarchy; do not introduce unauthorized font weights.
- Use tabular figures for all data grids, financial totals, and inventory counts.
- Keep body copy compact (13px) to maximize information density on desktop viewports.

## Layout & Spacing

The layout utilizes a fixed-to-fluid administrative dashboard grid optimized strictly for desktop-first operational environments (minimum recommended width: 1280px). 

- **Structure:** A fixed-width dark sidebar (`#1e1e2d`) fixed to the left, paired with a fluid main canvas area that automatically stretches to fill remaining screen width.
- **Spacing Rhythm:** Built on an 8px base unit (derived tokens: `space-xs` to `space-xl`). Padding within compact cards and table cells is tightly controlled (`8px` to `12px`) to maximize data density.
- **Breakpoints:** Desktop-first design. Ensure content reflows gracefully on smaller displays by collapsing secondary sidebar metadata into expandable drawers rather than breaking table columns.

## Elevation & Depth

Depth is conveyed through **low-contrast outlines** and subtle tonal layering rather than heavy drop shadows, preserving the clean, flat, analytical aesthetic.

- **Surfaces:** Use crisp, high-contrast borders (`#e2e8f0`) to separate cards, table rows, and panel containers.
- **Shadows:** Restrict ambient shadows strictly to floating elements such as modal dialogs, dropdown menus, and active tooltips. Keep shadows extremely diffuse, low-opacity, and tinted with slate tones.
- **States:** Interactive items rely on precise background color shifts (e.g., shifting from white to a 5% neutral tint) rather than elevation changes to indicate hover or focus.

## Shapes

The design system employs a **Soft** shape language (`roundedness`: 1) with restrained corner radii (`0.25rem` to `0.5rem`) to maintain a serious, professional enterprise tone while avoiding harsh, unyielding 0px square corners.

- **Buttons, Inputs, & Chips:** Apply a subtle `0.25rem` (4px) or `0.375rem` (6px) border radius.
- **Cards & Containers:** Utilize `0.5rem` (8px) radii to cleanly bound data modules without appearing consumer-grade or overly rounded.
- **Badges & Status Dots:** Fully rounded (pill-shaped) exclusively for inline status tags and stock level indicators.

## Components

UI components are engineered for maximum operational efficiency, speed of data entry, and scannability.

- **Buttons:** Primary actions utilize the vibrant orange (`#f97316`) with white text and sharp, subtle rounding. Secondary actions use ghost borders with deep slate text. Destructive actions (e.g., write-off stock) must incorporate clear warning states.
- **Data Tables (Core Component):** High-contrast, dense rows with alternating background subtle tints for readability. Columns must support fixed sizing, sorting indicators, and strict right-alignment for numerical quantities and currency.
- **Compact Cards:** Used for KPI summaries (e.g., "Low Stock Items", "Pending Shipments"). Feature a prominent metric number, a small contextual label, and a subtle trend indicator.
- **Input Fields:** High-efficiency form controls with clear focus rings in primary orange. Optimized for keyboard navigation and barcode scanner inputs.
- **Checkboxes & Radios:** Compact, high-contrast square and circular controls designed for bulk item selection in inventory management tables.
- **Chips / Tags:** Used for inventory categories and fulfillment statuses (In Stock, Backordered, Discontinued) leveraging distinct background tints and pill shapes.
- **Additional Operational Components:** Implement sticky table headers for long inventory lists, inline quick-edit quantity steppers, and toast notifications for real-time stock scanning confirmations.
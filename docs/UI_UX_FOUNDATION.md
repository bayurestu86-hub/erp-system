# ERP UI/UX Foundation

## Direction
The application keeps its existing Falcon visual identity and Bootstrap 5 components. The UI layer adds a consistent enterprise ERP treatment rather than introducing a second CSS framework or replacing working module workflows.

## Shared conventions
- Use a page header with `erp-page-header`, `erp-page-title`, `erp-page-subtitle`, and `erp-page-actions`.
- Use Bootstrap 5 grid utilities for responsive layouts; avoid fixed-width page content.
- Keep primary actions visually distinct and secondary actions neutral.
- Use consistent table headers, row density, numeric alignment, empty/loading states, and action placement.
- Keep form labels, helper text, validation feedback, and modal actions consistent.
- Preserve keyboard focus visibility and reduced-motion preferences.

## Responsive behavior
- Desktop: vertical module navigation and compact content workspace.
- Tablet/mobile: Falcon's responsive sidebar behavior, wrapped page actions, horizontally scrollable dense data tables, and stacked DataTables controls.
- Data-heavy tables retain readable column labels and numeric alignment rather than shrinking text excessively.

## Implementation
The shared stylesheet is loaded after the existing ERP/Falcon styles. Existing page-specific behavior, JavaScript, routes, and controller contracts are preserved. The first adoption pass covers the dashboard, user management, warehouse overview, chemical master and import, chemical warehouse master and stock, unit conversion, dyeing/finishing formulation master, formulation editor/history/stock, accounting periods, and the HRM, Inventory, and Production landing pages.

## Next UI phases
1. Complete the remaining page-level adoption across less-used list/detail screens.
2. Review dashboard KPIs and operational summaries against real production and warehouse data.
3. Improve complex chemical allocation, stock movement, and formulation screens with task-oriented sections and validation feedback.
4. Add visual regression checks for desktop, tablet, mobile, light, and dark themes.

## First adoption pass
- Shared global UI tokens and responsive behavior in `public/assets/css/erp-ui.css`.
- Consistent page title/subtitle hierarchy and wrapping action groups on core operational pages.
- Common table, form, modal, dropdown, navigation, and DataTables styling.
- No business-rule, API, route, or database changes in this UI pass.

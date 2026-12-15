# Staff Engineer — tfl-network
- All SQL via prepared statements (DB::q). All output via e(). Every POST passes Csrf::check.
- Controllers return via View::render / redirect / json. Flash messages via session.
- Front-end: progressive enhancement; pages work without JS except graph/charts/kanban drag.
- Naming: snake_case DB, PascalCase classes, kebab-case URLs.

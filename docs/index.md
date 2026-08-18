# Gym Tracker Documentation

Gym Tracker is a small PHP and PostgreSQL web app for tracking workouts, exercise logs, strength or performance goals, and weekly muscle-group set volume. The app is written without a framework: requests enter through `public/index.php`, are matched by a custom router, and are handled by controllers, services, repositories, and PHP view templates.

This documentation is written for a developer who has not seen the project before. It documents the current codebase only.

## Documentation map

- [Architecture](architecture.md) explains the app structure, request lifecycle, layering, rendering, and shared helpers.
- [Routing](routing.md) lists the current HTTP routes and the controller methods that handle them.
- [Authentication and security](authentication.md) explains registration, login, sessions, CSRF protection, and per-user data scoping.
- [Database](database.md) summarizes the migration system and the current schema created by the migrations.
- [Frontend](frontend.md) describes templates, CSS organization, and JavaScript behavior.
- [Development workflow](development.md) explains the included scripts, Make targets, and required environment variables.
- Feature docs:
  - [Dashboard and pins](features/dashboard.md)
  - [Exercises and exercise logs](features/exercises.md)
  - [Workout plans](features/workout-plans.md)
  - [Goals](features/goals.md)
  - [Muscle groups and weekly progress](features/muscle-groups.md)

## Top-level directory overview

| Path | Purpose |
| --- | --- |
| `bootstrap/` | Session setup and custom class autoloading. |
| `config/` | Runtime configuration loaded from environment variables. |
| `database/migrations/` | Ordered SQL migrations for the PostgreSQL schema. |
| `public/` | Web root containing the front controller, CSS, and JavaScript assets. |
| `scripts/` | Development server, setup, and migration scripts. |
| `src/` | Application PHP classes grouped by feature and shared infrastructure. |
| `views/` | PHP templates rendered by `App\Shared\View\Renderer`. |
| `docs/` | High-level project documentation. |

## Main concepts

The app is organized around authenticated users. Most application tables include `user_id`, and repositories require an authenticated user id before reading or writing user-owned data.

The main user-facing features are:

- A dashboard, where users pin goals, muscle groups, and muscle group categories for quick progress checks.
- An exercise library, where each exercise is linked to one or more muscle groups with a configurable set-credit value.
- An exercise log, where users record exercise, time, sets, reps, weight, RPE, notes, and whether the entry counts toward weekly muscle-group goals.
- Workout plans, where ordered exercise and volume templates can be previewed and added to the exercise log in one transaction.
- Goals, where users track progress toward a target value using an append-only progress log.
- Weekly muscle-group progress, where the app sums exercise log sets multiplied by muscle-group set credit for the current week.
- Muscle-group categories, where users organize muscle groups without changing progress calculations, including grouped and compact display modes on the progress page.

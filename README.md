# Gym Tracker

A multi-user workout journal built with PHP, PostgreSQL, and vanilla JavaScript. Track training, turn past sessions into reusable workout plans, and see how each workout contributes to weekly muscle-group targets.

The project implements its own HTTP routing, authentication, application layers, and SQL persistence without a full-stack framework. Its most substantial engineering work is in relational data modeling, transactional workflows, and training analytics.

## Engineering highlights

### Training analytics with weighted contributions

Exercises have many-to-many relationships with muscle groups, with fractional set credit for each relationship. For example, three sets of bench press can contribute **3 chest sets** and **1.5 triceps sets** when their credits are `1.00` and `0.50`.

Weekly progress is calculated in PostgreSQL using CTEs and aggregate queries. Category metadata is aggregated separately with a lateral join, so belonging to multiple categories does not multiply a muscle group's logged volume.

Workout plans also preview their contribution to pinned muscle-group categories. Each muscle group's contribution is capped at its own weekly target before category totals are summed, preventing excess work in one muscle group from masking a shortfall in another.

Explore: [weekly progress SQL](src/MuscleGroup/MuscleGroupRepository.php) · [workout projections](src/WorkoutPlan/WorkoutPlanRepository.php)

### Transactional workout workflows

Plans contain ordered exercise templates and can be created from an existing day's logs while preserving repeated exercises and display order. Applying a plan presents a review step, then inserts the entire workout in one database transaction.

The repository locks the plan and its items, checks submitted item identities against stored items, and appends the new entries after existing entries for the selected day. Failures roll back the complete operation. Plan edits also replace their item collection atomically.

Explore: [workout-plan repository](src/WorkoutPlan/WorkoutPlanRepository.php) · [validation and business rules](src/WorkoutPlan/WorkoutPlanService.php)

### Persistent ordering across desktop, mobile, and keyboard input

Exercise logs support desktop drag handles, mobile Up/Down buttons, and keyboard arrow controls. Changes save asynchronously; failed saves restore the previous browser order.

On the server, reordering verifies that submitted rows belong to the authenticated user, fall on the same `America/Denver` calendar day, and include the day's complete set of entries. Rows are locked and assigned sequential positions in one transaction. Log browsing fetches a two-week window rather than loading the entire history.

Explore: [browser interactions](public/js/app.js) · [log persistence](src/Exercise/ExerciseRepository.php)

### Access controls in application code and schema

Protected routes use authentication middleware, and repositories require a user ID to access user-owned records. Composite foreign keys on workout-plan items and muscle-group category memberships enforce matching ownership in the database as well.

Authentication uses PHP password hashing and verification, session ID regeneration on login, and HttpOnly/SameSite cookies. Production mode enables secure session cookies. Forms use session-backed CSRF tokens, SQL uses prepared statements, and templates share an HTML-escaping helper. Registration is restricted to approved email addresses.

Explore: [authentication](src/Auth/AuthService.php) · [CSRF protection](src/Shared/Http/Csrf.php) · [ownership constraints](database/migrations/018-create-workout-plans.sql) · [security documentation](docs/authentication.md)

### Historical goals and strength estimates

Goal updates append progress records; current progress is derived from the latest record through a lateral join. Goal lifecycle rules distinguish active, archived, and retired goals, with retirement restricted to completed goals and a database constraint preventing simultaneous archived and retired states.

Exercise-linked goals can suggest estimated one-rep max values from recent weight, rep, and RPE logs. A dedicated estimator validates supported inputs and uses an RPE percentage table, keeping the calculation separate from HTTP and persistence code.

Explore: [goal service](src/Goal/GoalService.php) · [goal queries](src/Goal/GoalRepository.php) · [one-rep-max estimator](src/Shared/Fitness/RpeOneRepMaxEstimator.php)

## Architecture and stack

| Area | Implementation |
| --- | --- |
| Backend | PHP with strict types, a custom namespace autoloader, and PDO |
| HTTP | Front controller, parameterized router, authentication middleware, request/response helpers |
| Application | Feature-based controller → service → repository layers |
| Database | PostgreSQL, prepared SQL, transactions, row locks, relational constraints, and 19 ordered SQL migrations |
| Frontend | Server-rendered PHP templates, responsive CSS, and vanilla JavaScript; no frontend build step |
| Personalization | Pinned dashboard goals and muscle groups; account-persisted Classic and Neovim themes |

```text
Request → public/index.php → Router → Auth middleware → Controller
                                                        ↓
                                                     Service
                                                        ↓
                                                    Repository → PostgreSQL
                                                        ↓
                                              PHP view → HTML response
```

Controllers handle HTTP input and responses, services validate inputs and enforce business rules, and repositories own SQL. Dependencies are constructed explicitly in controllers. Shared infrastructure lives under `src/Shared/`, while each feature keeps its application code together.

Searchable selects enhance native form controls while retaining their no-JavaScript fallback. Recent workout values can be fetched and reused without a full page reload. Grouping and filtering use bookmarkable query parameters.

## Run locally

Requires PHP with the PDO PostgreSQL extension, a running PostgreSQL server, and Bash. The code uses PHP 8.1+ language features. No Composer or npm install is needed for the application.

1. Create a PostgreSQL database and a login role with permission to create tables in it.
2. Create or update `.env.development` in the repository root with your local connection details:

   ```dotenv
   APP_ENV=development
   DB_DSN='pgsql:host=localhost;port=5432;dbname=gym_tracker'
   DB_USER=gym_tracker
   DB_PASSWORD=replace-with-your-local-password
   ```

3. Apply the schema:

   ```bash
   make migrate
   ```

   The migration runner records completed files and wraps each migration in a transaction. It currently exits with the **number of migrations applied**, so a successful first run produces a nonzero exit status. A subsequent run with nothing pending exits `0`.

4. Allow your email to register by running this SQL against the application database:

   ```sql
   INSERT INTO approved_emails (email) VALUES ('you@example.com');
   ```

5. Start the development server:

   ```bash
   make dev
   ```

   Open [localhost:8080](http://localhost:8080), register with the approved email, and create your muscle groups and exercises.

## Try the core workflow

1. Create chest and triceps muscle groups with weekly set targets, then add them to a category.
2. Create a bench press exercise with chest credit `1.00` and triceps credit `0.50`.
3. Log three sets and inspect the resulting weekly progress.
4. Save that day's log as a workout plan and pin the category to the dashboard.
5. Open the plan to compare current and projected category progress, then review and apply it.
6. Link a strength goal to the exercise and use a supported weight/reps/RPE entry to suggest a progress value.

## Project documentation

Start with the [documentation index](docs/index.md), or jump to [architecture](docs/architecture.md), [database design](docs/database.md), [HTTP routes](docs/routing.md), [frontend behavior](docs/frontend.md), and [development workflow](docs/development.md).

The Makefile includes test and deployment targets, but PHPUnit and an automated test suite are not included in this repository. Those targets require additional setup before use.

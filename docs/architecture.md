# Architecture

Gym Tracker is a plain PHP web app with a small custom HTTP layer. It does not use a full-stack framework or Composer autoloading in the current codebase.

## Request lifecycle

1. Requests enter through `public/index.php`.
2. When running under PHP's built-in server, `public/index.php` lets existing static files be served directly.
3. Shared functions, session configuration, and class autoloading are loaded from:
   - `src/Shared/Support/functions.php`
   - `bootstrap/session.php`
   - `bootstrap/autoload.php`
4. `App\Shared\Http\Request::capture()` creates a request object from PHP superglobals.
5. `App\Shared\Http\Router` registers all routes and dispatches the request.
6. Route middleware runs first. Protected routes use `App\Auth\AuthMiddleware::requireAuth`.
7. The matched controller is instantiated and called.
8. Controllers call services and repositories, then either render a view or redirect.
9. Views are rendered through `App\Shared\View\Renderer`, usually inside `views/templates/basic.html.php`.

## Layering

The code is grouped into feature directories under `src/`:

- `src/Auth/`
- `src/Dashboard/`
- `src/Exercise/`
- `src/Goal/`
- `src/Home/`
- `src/MuscleGroup/`
- `src/Shared/`
- `src/WorkoutPlan/`

Most feature areas follow this pattern:

| Layer | Role |
| --- | --- |
| Controller | Handles HTTP-specific concerns: request input, CSRF checks, rendering, redirects, and flash messages. |
| Service | Handles validation and business rules. |
| Repository | Handles SQL and persistence. Repositories are scoped by `user_id` for user-owned data. |
| View | Displays HTML using extracted template variables. |

Controllers construct their dependencies manually in their constructors. For example, authenticated feature controllers usually create a PDO connection via `Database::pdo()`, read the current user id from `AuthSession`, then pass both into repositories.

## Shared HTTP layer

`src/Shared/Http/` contains the small HTTP support layer:

- `Request` captures method, path, query params, post params, and server values.
- `Router` stores `GET` and `POST` route definitions and supports simple path parameters like `/goals/{id}/edit`.
- `Response` provides redirects and simple abort responses.
- `Csrf` stores a CSRF token in the session and validates submitted POST tokens.
- `Flash` stores one-time success and error messages in the session.
- `Session/Session` wraps `$_SESSION` access.
- `Session/SessionKey` centralizes session key names.

## Rendering

`App\Shared\View\Renderer` renders PHP templates from `views/`.

- A view name like `goals/view-goals` maps to `views/goals/view-goals.html.php`.
- `render()` first renders the view into a buffer, then includes a layout template from `views/templates/`.
- `renderComponent()` can render a view without wrapping it in the main layout.
- If the model is an array, it is extracted into local variables for the view.
- `Renderer::e()` wraps `htmlspecialchars()` for escaping strings in templates.

The main layout is `views/templates/basic.html.php`. It includes the page shell, navigation, flash messages, CSS links, and the shared JavaScript file.

## Configuration and database access

Runtime configuration is read through the global `config()` helper in `src/Shared/Support/functions.php`. Database config comes from `config/database.php`, which expects these environment variables:

- `DB_DSN`
- `DB_USER`
- `DB_PASSWORD`

`App\Shared\Database\Database::pdo()` creates and caches a PDO connection with exception error mode and associative fetch mode.

## Error handling style

Validation failures are represented by `App\Shared\Support\ValidationException`, which carries a list of user-facing error strings. Controllers catch this exception and re-render the relevant form with the previous input.

Missing routes and missing records usually call `Response::abort()`, which sends a status code and simple text body.

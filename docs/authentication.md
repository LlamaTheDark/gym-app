# Authentication and Security

Authentication is implemented in `src/Auth/`. Login state is stored in the PHP session, and user-owned data is scoped by `user_id` in repositories.

## Registration

Registration is handled by `AuthController::register` and `AuthService::register`.

Current registration rules:

- Email is normalized to lowercase and trimmed.
- Email must pass `FILTER_VALIDATE_EMAIL`.
- Password must be at least 8 characters.
- Password confirmation must match.
- Email must exist in the `approved_emails` whitelist table.
- Email must not already belong to an existing user.

When registration succeeds:

1. The password is hashed with `password_hash(..., PASSWORD_DEFAULT)`.
2. A row is inserted into `users`.
3. `last_login_at` is updated.
4. The user is immediately logged in through `AuthSession::login()`.

## Login

Login is handled by `AuthController::login` and `AuthService::login`.

Current login behavior:

- Email is normalized to lowercase and trimmed.
- The user is looked up by case-insensitive email.
- The submitted password is checked with `password_verify()`.
- On success, `last_login_at` is updated and the session is regenerated.
- The account theme is loaded into the regenerated session.
- The optional `next` redirect target is sanitized by `AuthService::cleanNext()` so only local paths beginning with a single `/` are accepted.

## Logout

Logout is a CSRF-protected `POST /logout` request. `AuthService::logout()` calls `AuthSession::logout()`, which destroys the current session and clears the session cookie.

## Session storage

Session setup happens in `bootstrap/session.php`.

Current session behavior:

- Session name is `journalid`.
- Session cookies are `httponly`.
- Session cookies use `SameSite=Lax`.
- Session cookies are marked `secure` only when `APP_ENV=production`.
- On login, the session id is regenerated.

The active user's id, email, and theme are stored under keys defined in `App\Shared\Http\Session\SessionKey`:

- `auth.user_id`
- `auth.email`
- `auth.theme`

## Theme preference

Authenticated users choose `classic` or `neovim` through the CSRF-protected `POST /theme` route. The choice is saved to `users.theme` and copied into the active session. The shared layout mirrors the account value to browser storage so the chosen palette remains available on signed-out pages and can be applied before styles load.

While signed out, theme changes remain local to that browser. On login, the account preference becomes authoritative and replaces the local cached value. New and existing accounts default to `classic` until changed.

The route validates the theme allowlist and only redirects to local paths beginning with a single `/`.

## Route protection

Protected routes use `AuthMiddleware::requireAuth`. If no authenticated user is present, the middleware redirects to `/login?next=...`, preserving the requested local path and query string.

Login and registration routes are public. All main app routes are protected.

## CSRF protection

`App\Shared\Http\Csrf` stores a random token in the session and renders it with `Csrf::field()` as a hidden form field named `_csrf`.

Most mutating POST handlers call `requireValid()` before doing work. Invalid or missing tokens return HTTP status `419` and stop execution.

## User data scoping

Feature repositories receive the authenticated user id in their constructors. They call a private `requireUserId()` method before running user-owned queries.

The main user-owned tables include `user_id` columns, and repository queries generally include predicates like:

```sql
WHERE user_id = :user_id
```

This applies to exercises, muscle groups, goals, exercise logs, goal logs, and exercise-to-muscle-group relationships.

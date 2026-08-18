# Exercises and Exercise Logs

The exercise feature is implemented in `src/Exercise/` and rendered with templates under `views/exercises/`.

## Main classes

| Class | Role |
| --- | --- |
| `ExerciseController` | Handles exercise and exercise-log HTTP actions. |
| `ExerciseService` | Validates exercise data, validates log data, groups logs, and formats log edit values. |
| `ExerciseRepository` | Reads and writes exercises, exercise logs, and exercise-to-muscle-group links. |

`ExerciseController` also uses `MuscleGroupRepository` so exercise forms can display available muscle groups.

## Exercise library

The exercise library is shown at `GET /exercises`.

The page supports server-rendered grouping and filtering through query parameters:

- `group=none|muscle_group|category`
- `muscle_group={id}`
- `category={id}`

Grouping and filtering are independent. For example, the page can show only exercises linked to a selected category while grouping the matching exercises by muscle group. When both `muscle_group` and `category` filters are present, both filters must match. Because exercises can be linked to multiple muscle groups, and muscle groups can belong to multiple categories, grouped views may show the same exercise under more than one section.

The exercise index query aggregates both muscle-group labels and category labels for display. Category filtering matches exercises through the categories assigned to their linked muscle groups.

An exercise has:

- `id`
- `name`
- `user_id`

Exercises are connected to muscle groups through `groups_worked`. Each connection has a `set_credit` between `0.01` and `1.00`. This lets one logged set of an exercise count as a full or partial set for each muscle group.

Example: an exercise can count as `1.00` set for one muscle group and `0.50` sets for another.

## Creating and editing exercises

Exercise creation and editing use `views/exercises/create-exercise.html.php`.

Current validation rules in `ExerciseService`:

- Exercise name is required.
- At least one muscle group must be selected.
- Selected muscle group ids must belong to the current user.
- Set credit must be numeric, greater than `0`, and no more than `1`.
- Empty set credit values default to `1`.

When an exercise is saved, `ExerciseRepository::syncMuscleGroups()` deletes existing muscle-group links for the exercise and inserts the submitted links inside a transaction.

## Exercise logs

Exercise logs are created at `GET /exercises/log` and listed at `GET /exercise-log`. The exercise picker on the log form is enhanced into a searchable dropdown when JavaScript is available, while the original select remains the submitted field and fallback control.

A log entry stores:

- exercise id
- exercise time
- sets
- reps
- optional weight
- optional RPE
- optional note
- whether the entry counts toward weekly muscle-group goals

Current validation rules in `ExerciseService`:

- Exercise id must refer to an exercise owned by the current user.
- Sets must be at least `1`.
- Reps must be at least `1`.
- Weight may be blank or any non-negative fractional value.
- RPE may be blank, but if present must be between `1` and `10` in `0.5` increments.
- Note must be `255` characters or fewer.

If no exercise time is submitted, the service uses the current time in `America/Denver`. Submitted exercise times are parsed in `America/Denver` and stored with an offset.

## Recent log helper

The log form can load the last three entries for the currently selected exercise without re-rendering the full page. The browser calls `GET /exercises/{id}/recent-logs`, which is protected by the same authentication middleware as the rest of the exercise routes.

The endpoint returns JSON containing display text plus raw `sets`, `reps`, `weight`, `rpe`, and `counts_toward_goals` values. Selecting a recent entry fills those fields on the log form, but the recent-entry button uses `type="button"` and does not submit the form. Exercise time and note are intentionally not copied.

When editing an existing log, the form passes `exclude_log_id` so the current entry is not offered as one of its own recent entries.

## Log grouping and display modes

`GET /exercise-log` supports three query parameters:

- `group`: `day`, `week`, `month`, or `all`; defaults to `day` in the controller and to `week` inside service normalization if an invalid value is submitted.
- `view`: `compact` or `full`; defaults to `compact`.
- `page`: a zero-based two-week window; defaults to the current and previous calendar weeks.

The repository fetches only the selected two-week window. Older and newer links retain
the grouping and display-mode options. The service groups the fetched logs in PHP,
and week grouping uses `monday this week`.

## Manual same-day ordering

Exercise-log rows from the same `America/Denver` calendar day can be manually
reordered in every grouping mode and in both compact and full views. Desktop uses
drag handles; mobile uses Up and Down buttons that move one row per tap. The browser
posts the complete ordered set of same-day log ids to `POST /exercise-log/reorder`
after each completed move. The repository verifies ownership and day membership,
locks the complete day's rows, and writes sequential `manual_order` values in one
transaction.

Entries without a manual position sort oldest-first within their Denver-local day,
so the most recent entry appears at the bottom. Days themselves remain newest-first,
which preserves day, week, and month group ordering. Positioned entries keep their
manual order; newly added unpositioned entries follow them. Editing within the same
day preserves position, while changing an entry's date resets its position.

## Counting toward muscle-group goals

Each log entry has `counts_toward_goals`. The log form submits a hidden `0` value and a checkbox `1` value. The service accepts common truthy values and stores either `'true'` or `'false'` for the repository insert/update.

Only logs with `counts_toward_goals = TRUE` are included in weekly muscle-group progress calculations.

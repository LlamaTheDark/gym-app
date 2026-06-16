# Goals

The goals feature is implemented in `src/Goal/` and rendered with templates under `views/goals/`.

## Main classes

| Class | Role |
| --- | --- |
| `GoalController` | Handles goal HTTP actions, status changes, progress updates, rendering, redirects, and flash messages. |
| `GoalService` | Validates goals, computes progress fields, enforces status rules, groups logs, and prepares estimated one-rep-max options. |
| `GoalRepository` | Reads and writes goals and goal progress logs. |

`GoalService` also uses `ExerciseRepository` so goals can optionally link to exercises and use recent logs for one-rep-max estimates.

## Goal model

A goal has:

- `id`
- `name`
- `goal_value`
- optional `exercise_id`
- `user_id`
- optional `archived_at`
- optional `retired_at`

The current value is derived from the latest `goals_log` row, not from a column on `goals`.

## Progress history

Goal progress is append-style. Creating a goal inserts the goal row and then inserts an initial `goals_log` row using the submitted current value.

A progress log stores:

- `goal_id`
- `user_id`
- `date_logged`
- `new_value`

`GoalRepository` uses a lateral join to fetch the latest progress log for each goal.

## Computed fields

`GoalService::withComputedFields()` adds fields used by the views:

- `percent`
- `status`
- `is_active`
- `is_archived`
- `is_retired`

Progress percent is calculated as current value divided by target value, rounded and capped at `100`.

## Statuses

A goal can be active, archived, retired, or included in an all-status view.

Current rules:

- Active goals have neither `archived_at` nor `retired_at`.
- Archived goals have `archived_at` set.
- Retired goals have `retired_at` set.
- A database check constraint prevents both `archived_at` and `retired_at` from being set at the same time.
- Archived or retired goals cannot be edited.
- Archived or retired goals cannot receive new progress logs.
- Only active goals can be archived.
- Only active goals can be retired.
- Only goals at `100%` progress can be retired.
- Archived and retired goals can be restored by clearing the relevant timestamp.

## Listing and sorting

`GET /goals` supports:

- `status`: `active`, `archived`, `retired`, or `all`; defaults to `active`.
- `sort`: `updated`, `name`, or `progress`; defaults to `updated`.

Sorting is performed in PHP after goals are loaded and computed fields are added.

## Linked exercises and one-rep-max estimates

Goals can optionally link to an exercise. The linked-exercise field on the create/edit forms is enhanced into a searchable dropdown when JavaScript is available, while the original select remains the submitted field and fallback control. When updating progress for a linked goal, `GoalService::recentEstimateOptionsForGoal()` fetches up to five recent estimatable logs for the linked exercise.

A log can be used for an estimate when:

- Weight is present and greater than `0`.
- Reps are between `1` and `10`.
- RPE is present and supported by the RPE table.

`App\Shared\Fitness\RpeOneRepMaxEstimator` estimates one-rep max from weight, reps, and RPE, then rounds the display option to the nearest five.

Supported RPE keys are:

- `10`
- `9.5`
- `9`
- `8.5`
- `8`
- `7.5`
- `7`
- `6.5`

## Goal log grouping

`GET /goals/log` supports `group` values:

- `goal`
- `day`
- `week`
- `month`
- `all`

The default grouping is by goal name. Week grouping currently uses `monday this week`.


## Dashboard pins

Goals can be pinned from the goal list with the icon action in each goal card header. Pinned goals appear on the dashboard as cards with circular progress indicators. Dashboard goal cards link to `/goals/{id}/update`, which is the goal progress update page.

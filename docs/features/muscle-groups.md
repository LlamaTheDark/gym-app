# Muscle Groups and Weekly Progress

The muscle group feature is implemented in `src/MuscleGroup/` and rendered with templates under `views/musclegroups/`.

## Main classes

| Class | Role |
| --- | --- |
| `MuscleGroupController` | Handles weekly progress, create, and update routes. |
| `MuscleGroupService` | Validates muscle group input and computes progress display fields. |
| `MuscleGroupRepository` | Reads and writes muscle groups and calculates weekly set progress. |

## Muscle group model

A muscle group has:

- `id`
- `name`
- `weekly_goal`
- `user_id`

Current validation rules:

- Name is required.
- Weekly goal cannot be negative.

## Creating and updating muscle groups

Muscle groups are created at `GET /muscle-groups/create` and updated at `GET /muscle-groups/{id}/update`.

The progress page at `/muscle-groups` also includes links to create and edit muscle groups.

## Weekly progress calculation

Weekly progress is shown by `MuscleGroupController::progress` and calculated in `MuscleGroupRepository::weeklyProgress()`.

The SQL calculation:

1. Determines the current week start using:

   ```sql
   date_trunc('week', now() + interval '1 day') - interval '1 day'
   ```

   This produces a Sunday-based week boundary.

2. Starts from the current user's muscle groups.
3. Left joins `groups_worked` to find exercises that contribute to each muscle group.
4. Left joins `exercise_log` for logs within the current week.
5. Includes only logs where `counts_toward_goals = TRUE`.
6. Sums `exercise_log.sets * groups_worked.set_credit`.

The repository returns `sets_completed` as a numeric value. `MuscleGroupService::weeklyProgress()` then adds:

- numeric `sets_completed`
- display-formatted `sets_completed_display`
- numeric `sets_remaining`
- display-formatted `sets_remaining_display`
- `percent`
- `is_complete`

The percent is rounded, capped at `100`, and based on `sets_completed / weekly_goal`.

## Relationship to exercises

Muscle groups are linked to exercises through `groups_worked`. That relationship is managed from the exercise create/edit form rather than from the muscle group page.

Each link includes `set_credit`, which controls how much a logged set of that exercise contributes to the muscle group's weekly progress.

## Muscle group categories

The current migrations create two category-related tables:

- `muscle_group_categories`
- `muscle_group_category_memberships`

In the current PHP codebase, there are no routes, repositories, services, controllers, or views that expose muscle group categories. They are database-only at the moment.

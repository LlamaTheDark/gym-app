# Muscle Groups and Weekly Progress

The muscle group feature is implemented in `src/MuscleGroup/` and rendered with templates under `views/musclegroups/`.

## Main classes

| Class | Role |
| --- | --- |
| `MuscleGroupController` | Handles weekly progress, create, and update routes. |
| `MuscleGroupService` | Validates muscle group input and computes progress display fields. |
| `MuscleGroupRepository` | Reads and writes muscle groups and calculates weekly set progress. |
| `MuscleGroupCategoryController` | Handles category list, create, edit, update, and delete routes. |
| `MuscleGroupCategoryService` | Validates category input and prepares category form data. |
| `MuscleGroupCategoryRepository` | Reads and writes category rows and syncs category memberships. |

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

The progress page at `/muscle-groups` also includes links to create and edit muscle groups, plus a link to manage categories. The page supports display query params: `group=category` groups muscle groups under category headings, `category={id}` filters grouped mode to one category, and `view=cards|compact` switches between progress cards and compact rows. Compact rows are the default.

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

Muscle group categories organize muscle groups without changing weekly progress math. The current implementation uses these tables:

- `muscle_group_categories`
- `muscle_group_category_memberships`

Categories are managed at `/muscle-groups/categories`. A category has a user-owned name and zero or more muscle group memberships. A muscle group can belong to multiple categories because membership is many-to-many.

Current validation rules:

- Category name is required.
- Category name must be 255 characters or fewer.
- Category name must be unique per user, case-insensitively.
- Selected muscle groups must belong to the current user.

Deleting a category removes the category row and its membership rows. It does not delete muscle groups.

The weekly progress page displays category tags on muscle group cards and compact rows. `MuscleGroupRepository::weeklyProgress()` calculates progress first, then uses a separate lateral category aggregation so category joins do not multiply logged set totals. The repository returns category names as a display string and category id/name pairs as a JSON-backed list; `MuscleGroupService::weeklyProgress()` decodes the list into `category_entries` and `category_names` for rendering, grouping, filtering, and dashboard links.

## Progress page display modes

`MuscleGroupController::progress()` reads two optional query params:

- `group`: `none` or `category`. Invalid values fall back to `none`.
- `view`: `cards` or `compact`. Invalid values fall back to `compact`.

Ungrouped compact view is the default. Grouped mode uses `MuscleGroupService::groupProgressByCategory()` to build category sections after the normal progress calculation has already completed. Muscle groups with no category appear in an `Uncategorized` section, shown last. Because category membership is many-to-many, a muscle group that belongs to multiple categories appears under each of those categories when grouped.

Compact view uses the same progress values and the same `.progress-bar` markup as card view, but renders each muscle group as a row instead of a card grid.


## Dashboard pins

Muscle groups can be pinned from the muscle group progress page. Muscle group categories can be pinned from the category list. Pinned muscle groups and categories appear on the dashboard below goal cards as compact rows with horizontal progress bars.

A pinned muscle group links to `/muscle-groups?view=compact#muscle-group-{id}`. A pinned category links to `/muscle-groups?group=category&category={id}&view=compact`. Category dashboard progress is the sum of completed sets for member muscle groups divided by the sum of their weekly goals, displayed as a percentage only.

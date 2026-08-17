# Dashboard and Pins

The dashboard feature is implemented in `src/Dashboard/` and rendered through the authenticated home page template at `views/home/homepage.html.php`.

## Main classes

| Class | Role |
| --- | --- |
| `HomeController` | Renders the dashboard at `/`. |
| `DashboardPinController` | Handles pin and unpin form submissions. |
| `DashboardService` | Validates pin actions and computes dashboard display fields. |
| `DashboardPinRepository` | Reads and writes pins and fetches pinned dashboard data. |

## Pin model

Pins are stored in `dashboard_pins`. A pin belongs to a user and points to one item by type and id.

Supported pin types are:

- `goal`
- `muscle_group`
- `muscle_group_category`

The table has a unique index on `user_id`, `pinnable_type`, and `pinnable_id`, so the same item cannot be pinned twice by the same user.

## Pinning behavior

Pin and unpin actions use generic routes:

- `POST /pins`
- `POST /pins/delete`

The forms include:

- `type`
- `id`
- `redirect_to`
- CSRF token

`DashboardService` validates the type, validates the id, and checks that the target item belongs to the current user before creating a pin. Unpinning removes the matching pin row for the current user.

## Dashboard layout

The authenticated home page is now the dashboard.

Pinned goals render first as cards with circular progress indicators. On mobile, the dashboard goal grid is intentionally two columns so two goal cards can fit per row.

Pinned muscle group categories and pinned muscle groups render below the goal cards as compact rows with horizontal progress bars.

## Dashboard progress calculations

Goal progress uses the latest `goals_log` row, matching the normal goal list.

Muscle group progress uses the same Sunday-based weekly calculation as the muscle group progress page.

Muscle group category progress is calculated as:

```text
sum of completed sets for member muscle groups, capped at each muscle group's weekly goal
/
sum of weekly goals for member muscle groups
```

This prevents hard sets above one muscle group's goal from compensating for an
under-target muscle group in the same category.

The dashboard category row displays only the percentage and a horizontal progress bar.

## Dashboard links

Dashboard items link back to their relevant pages:

- Goals link to `/goals/{id}/update`.
- Muscle groups link to `/muscle-groups?view=compact#muscle-group-{id}`.
- Muscle group categories link to `/muscle-groups?group=category&category={id}&view=compact`.

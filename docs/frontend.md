# Frontend

The frontend is server-rendered PHP with a small JavaScript enhancement file. There is no frontend build step in the current codebase.

## Templates

Views live under `views/` and use the `.html.php` suffix. They are rendered by `App\Shared\View\Renderer`.

The main layout is `views/templates/basic.html.php`. It provides:

- HTML document boilerplate.
- The `Gym Tracker` page title.
- Mobile viewport configuration.
- Global CSS links.
- The main navigation.
- Login/register links for guests.
- Authenticated navigation and logout form for logged-in users.
- Flash success and error messages.
- A responsive theme menu available on authenticated and public pages.
- The shared page shell around view content.

## View directories

| Path | Purpose |
| --- | --- |
| `views/auth/` | Login and registration forms. |
| `views/home/` | Authenticated dashboard landing page. |
| `views/exercises/` | Exercise library, exercise form, exercise log form, and exercise log list. |
| `views/goals/` | Goal list, goal creation/edit forms, progress update form, and goal log list. |
| `views/workoutplans/` | Workout-plan list, editor, detail projection, and enact review pages. |
| `views/musclegroups/` | Muscle group forms, weekly progress page, category list, and category form. |
| `views/templates/` | Shared layout templates. |

## CSS organization

The app uses multiple linked CSS files from `public/css/`.

| Path | Purpose |
| --- | --- |
| `base.css` | Global reset, variables, typography, and base element styles. |
| `layout.css` | Header, navigation, page shell, and responsive layout rules. |
| `utilities.css` | Utility classes. |
| `components/buttons.css` | Button, link button, icon action, and action row styles. |
| `components/forms.css` | Form cards, fields, input styles, searchable selects, validation lists, and related controls. |
| `components/cards.css` | Card and grid patterns. |
| `components/tables.css` | Table styles and responsive table behavior. |
| `components/filters.css` | Filter bar styles. |
| `components/notices.css` | Flash and notice styles. |
| `components/theme-menu.css` | Theme menu, swatches, popover, touch sizing, and responsive header placement. |
| `pages/auth.css` | Auth page-specific styles. |
| `pages/dashboard.css` | Dashboard-specific styles, including pinned goal cards, circular progress indicators, and dashboard progress rows. |
| `pages/exercises.css` | Exercise page-specific styles, including set-credit controls and compact logs. |
| `pages/goals.css` | Goal page-specific styles, including progress cards and estimate options. |
| `pages/workout-plans.css` | Workout-plan editor, projection, and enactment layouts. |
| `pages/muscle-groups.css` | Muscle group page-specific styles, including category tags, grouped sections, and compact progress rows. |
| `themes/neovim.css` | Tokyo Night–inspired Neovim theme overrides and local JetBrains Mono font faces. |
| `app.css` | Present but currently only contains a comment. |

The layout template links these files individually rather than bundling them.

## JavaScript behavior

The only JavaScript file is `public/js/app.js`, loaded with `defer`.

Current behaviors:

- Manages the theme menu on signed-out pages:
  - Applies `classic` or `neovim` through the root `data-theme` attribute.
  - Persists the choice in browser storage and updates the browser theme color.
  - Keeps selection state synchronized and supports outside-click and Escape dismissal.
- Fills empty `datetime-local` inputs marked with `data-default-now` using the user's current browser time.
- Auto-submits filter forms when selects marked with `data-auto-submit` change.
- Powers exercise muscle-group set-credit controls:
  - Preset buttons set hidden `set_credits[...]` values.
  - A custom button reveals a custom numeric input.
  - Selected muscle-group rows get an `is-selected` class.
- Powers goal estimate buttons on the update-goal page:
  - Clicking an estimate fills the `new_value` input.
  - The selected estimate button gets an `is-active` class.
- Enhances selects marked with `data-search-select` into searchable dropdowns while keeping the original `<select>` as the submitted form field and no-JavaScript fallback. Selecting an option dispatches the normal select `change` event.
- The exercise library uses server-rendered query-param controls for grouping and filtering by muscle group or muscle group category. The controls submit with `GET`, so grouped/filtered exercise-list URLs can be bookmarked or shared.
- Powers recent-log loading on the exercise log form:
  - Changing the exercise select fetches `GET /exercises/{id}/recent-logs`.
  - The exercise select is searchable, and selecting an exercise from the enhanced control still triggers the recent-log request.
  - Recent-entry buttons fill sets, reps, weight, RPE, and goal-counting fields without submitting the form.
  - Editing an existing log excludes that log from the recent-entry list.
- Enables persistent same-day exercise-log ordering:
  - Desktop layouts use dedicated drag handles with Pointer Events.
  - Mobile layouts replace dragging with Up and Down buttons that move an exercise one row per tap.
  - Arrow Up and Arrow Down provide keyboard ordering.
  - Completed moves are saved immediately, and failed saves restore the prior order.
  - Reordering is constrained to entries from the same Denver-local calendar day.
- Manages workout-plan rows:
  - Exercises can be added, removed, and moved with accessible buttons.
  - Newly added exercise selects receive the shared searchable-select enhancement.
- Adds confirmation prompts to forms with `data-confirm`.

The dashboard uses server-rendered pinned item cards and rows. Goal dashboard cards use CSS circular progress indicators, while muscle group and category rows reuse the shared horizontal `.progress-bar` component.

The muscle-group progress page uses server-rendered query-param controls for display mode. Selects marked with `data-auto-submit` let the user switch between ungrouped/grouped and card/compact layouts without a separate JavaScript state system.

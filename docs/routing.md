# Routing

All routes are registered in `public/index.php` using `App\Shared\Http\Router`. The router supports `GET` and `POST` routes and simple positional path parameters wrapped in braces.

Most routes are protected by `AuthMiddleware::requireAuth`. Public routes are limited to login and registration.

## Public routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `GET` | `/login` | `AuthController::loginForm` | Show the login form. |
| `POST` | `/login` | `AuthController::login` | Validate credentials and start a session. |
| `GET` | `/register` | `AuthController::registerForm` | Show the registration form. |
| `POST` | `/register` | `AuthController::register` | Create an approved user account and start a session. |

## Authenticated routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `POST` | `/logout` | `AuthController::logout` | End the current session. |
| `POST` | `/theme` | `ThemeController::update` | Save the authenticated user's Classic or Neovim theme. |
| `GET` | `/` | `HomeController::getHome` | Show the pinned dashboard home page. |
| `POST` | `/pins` | `DashboardPinController::store` | Pin a goal, muscle group, or muscle group category. |
| `POST` | `/pins/delete` | `DashboardPinController::delete` | Remove a dashboard pin. |

## Exercise routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `GET` | `/exercises` | `ExerciseController::index` | Show the exercise library. Supports `group=none|muscle_group|category`, `muscle_group={id}`, and `category={id}` query params. |
| `GET` | `/exercises/create` | `ExerciseController::create` | Show the exercise creation form. |
| `POST` | `/exercises` | `ExerciseController::store` | Create an exercise. |
| `GET` | `/exercises/{id}/recent-logs` | `ExerciseController::recentLogs` | Return recent log entries for the selected exercise as JSON. |
| `GET` | `/exercises/{id}/edit` | `ExerciseController::edit` | Show the exercise edit form. |
| `POST` | `/exercises/{id}/update` | `ExerciseController::update` | Update an exercise. |
| `GET` | `/exercises/log` | `ExerciseController::createLog` | Show the exercise log form. |
| `POST` | `/exercises/log` | `ExerciseController::storeLog` | Create an exercise log entry. |
| `GET` | `/exercise-log` | `ExerciseController::logs` | Show exercise log entries. |
| `POST` | `/exercise-log/reorder` | `ExerciseController::reorderLogs` | Persist one day's exercise-log order as JSON. |
| `GET` | `/exercise-log/{id}/edit` | `ExerciseController::editLog` | Show the log edit form. |
| `POST` | `/exercise-log/{id}/update` | `ExerciseController::updateLog` | Update a log entry. |
| `POST` | `/exercise-log/{id}/delete` | `ExerciseController::deleteLog` | Delete a log entry. |

## Workout plan routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `GET` | `/workout-plans` | `WorkoutPlanController::index` | List plans and show the create-from-log-day form. |
| `GET` | `/workout-plans/create` | `WorkoutPlanController::create` | Show the scratch plan form. |
| `POST` | `/workout-plans` | `WorkoutPlanController::store` | Create a scratch plan. |
| `POST` | `/workout-plans/from-log` | `WorkoutPlanController::storeFromLog` | Create a plan from one Denver-local log day. |
| `GET` | `/workout-plans/{id}` | `WorkoutPlanController::show` | Show plan items and pinned category projections. |
| `GET` | `/workout-plans/{id}/edit` | `WorkoutPlanController::edit` | Show the plan edit form. |
| `POST` | `/workout-plans/{id}/update` | `WorkoutPlanController::update` | Update plan name and items. |
| `GET` | `/workout-plans/{id}/enact` | `WorkoutPlanController::enactForm` | Review workout time and volume. |
| `POST` | `/workout-plans/{id}/enact` | `WorkoutPlanController::enact` | Atomically add the plan to the exercise log. |
| `POST` | `/workout-plans/{id}/delete` | `WorkoutPlanController::delete` | Delete a plan and its items. |

## Goal routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `GET` | `/goals` | `GoalController::index` | Show goals, filtered by status and sorted by query params. |
| `GET` | `/goals/create` | `GoalController::create` | Show the goal creation form. |
| `POST` | `/goals` | `GoalController::store` | Create a goal and initial progress log. |
| `GET` | `/goals/log` | `GoalController::logs` | Show goal progress history. |
| `GET` | `/goals/{id}/edit` | `GoalController::editDetails` | Show the goal details edit form. |
| `POST` | `/goals/{id}/edit` | `GoalController::updateDetails` | Update goal name, target, or linked exercise. |
| `GET` | `/goals/{id}/update` | `GoalController::editProgress` | Show the goal progress update form. |
| `POST` | `/goals/{id}/update` | `GoalController::updateProgress` | Add a new progress log. |
| `POST` | `/goals/{id}/archive` | `GoalController::archive` | Archive an active goal. |
| `POST` | `/goals/{id}/unarchive` | `GoalController::unarchive` | Restore an archived goal. |
| `POST` | `/goals/{id}/retire` | `GoalController::retire` | Retire an active goal at 100% progress. |
| `POST` | `/goals/{id}/unretire` | `GoalController::unretire` | Restore a retired goal. |
| `POST` | `/goals/{id}/delete` | `GoalController::delete` | Delete a goal and its progress logs. |

## Muscle group routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `GET` | `/muscle-groups` | `MuscleGroupController::progress` | Show weekly muscle-group progress. Supports `group=category`, `category={id}`, and `view=cards|compact` query params. Compact is the default view. |
| `GET` | `/muscle-groups/progress` | `MuscleGroupController::progress` | Alias for weekly muscle-group progress. Supports the same display query params. |
| `GET` | `/muscle-groups/create` | `MuscleGroupController::create` | Show the muscle group creation form. |
| `POST` | `/muscle-groups` | `MuscleGroupController::store` | Create a muscle group. |
| `GET` | `/muscle-groups/{id}/update` | `MuscleGroupController::edit` | Show the muscle group update form. |
| `POST` | `/muscle-groups/{id}/update` | `MuscleGroupController::update` | Update a muscle group. |


## Muscle group category routes

| Method | Path | Handler | Purpose |
| --- | --- | --- | --- |
| `GET` | `/muscle-groups/categories` | `MuscleGroupCategoryController::index` | Show all muscle group categories. |
| `GET` | `/muscle-groups/categories/create` | `MuscleGroupCategoryController::create` | Show the category creation form. |
| `POST` | `/muscle-groups/categories` | `MuscleGroupCategoryController::store` | Create a category and sync selected muscle groups. |
| `GET` | `/muscle-groups/categories/{id}/edit` | `MuscleGroupCategoryController::edit` | Show the category edit form. |
| `POST` | `/muscle-groups/categories/{id}/update` | `MuscleGroupCategoryController::update` | Update a category and sync selected muscle groups. |
| `POST` | `/muscle-groups/categories/{id}/delete` | `MuscleGroupCategoryController::delete` | Delete a category without deleting muscle groups. |

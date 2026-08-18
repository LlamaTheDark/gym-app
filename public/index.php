<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') { // NOTE: only runs when running PHP's built-in server.
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;

    if ($path !== '/' && is_file($file)) {
        return false; // NOTE: if we return false here, php will serve the file normally instead of using this router script
    }
}

require_once __DIR__ . '/../src/Shared/Support/functions.php';

require_once __DIR__ . '/../bootstrap/session.php';
require_once __DIR__ . '/../bootstrap/autoload.php';

use App\Auth\AuthController;
use App\Auth\AuthMiddleware;
use App\Auth\ThemeController;
use App\Dashboard\DashboardPinController;
use App\Exercise\ExerciseController;
use App\Goal\GoalController;
use App\Home\HomeController;
use App\MuscleGroup\MuscleGroupCategoryController;
use App\MuscleGroup\MuscleGroupController;
use App\Shared\Http\Request;
use App\Shared\Http\Router;
use App\WorkoutPlan\WorkoutPlanController;

$request = Request::capture();
$router = new Router();
$auth = [[AuthMiddleware::class, 'requireAuth']];

$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout'], $auth);
$router->post('/theme', [ThemeController::class, 'update'], $auth);

$router->get('/', [HomeController::class, 'getHome'], $auth);
$router->post('/pins', [DashboardPinController::class, 'store'], $auth);
$router->post('/pins/delete', [DashboardPinController::class, 'delete'], $auth);

$router->get('/exercises', [ExerciseController::class, 'index'], $auth);
$router->get('/exercises/create', [ExerciseController::class, 'create'], $auth);
$router->post('/exercises', [ExerciseController::class, 'store'], $auth);
$router->get('/exercises/{id}/recent-logs', [ExerciseController::class, 'recentLogs'], $auth);
$router->get('/exercises/{id}/edit', [ExerciseController::class, 'edit'], $auth);
$router->post('/exercises/{id}/update', [ExerciseController::class, 'update'], $auth);
$router->get('/exercises/log', [ExerciseController::class, 'createLog'], $auth);
$router->post('/exercises/log', [ExerciseController::class, 'storeLog'], $auth);
$router->get('/exercise-log', [ExerciseController::class, 'logs'], $auth);
$router->post('/exercise-log/reorder', [ExerciseController::class, 'reorderLogs'], $auth);
$router->get('/exercise-log/{id}/edit', [ExerciseController::class, 'editLog'], $auth);
$router->post('/exercise-log/{id}/update', [ExerciseController::class, 'updateLog'], $auth);
$router->post('/exercise-log/{id}/delete', [ExerciseController::class, 'deleteLog'], $auth);

$router->get('/workout-plans', [WorkoutPlanController::class, 'index'], $auth);
$router->get('/workout-plans/create', [WorkoutPlanController::class, 'create'], $auth);
$router->post('/workout-plans', [WorkoutPlanController::class, 'store'], $auth);
$router->post('/workout-plans/from-log', [WorkoutPlanController::class, 'storeFromLog'], $auth);
$router->get('/workout-plans/{id}', [WorkoutPlanController::class, 'show'], $auth);
$router->get('/workout-plans/{id}/edit', [WorkoutPlanController::class, 'edit'], $auth);
$router->post('/workout-plans/{id}/update', [WorkoutPlanController::class, 'update'], $auth);
$router->get('/workout-plans/{id}/enact', [WorkoutPlanController::class, 'enactForm'], $auth);
$router->post('/workout-plans/{id}/enact', [WorkoutPlanController::class, 'enact'], $auth);
$router->post('/workout-plans/{id}/delete', [WorkoutPlanController::class, 'delete'], $auth);

$router->get('/goals', [GoalController::class, 'index'], $auth);
$router->get('/goals/create', [GoalController::class, 'create'], $auth);
$router->post('/goals', [GoalController::class, 'store'], $auth);
$router->get('/goals/log', [GoalController::class, 'logs'], $auth);
$router->get('/goals/{id}/edit', [GoalController::class, 'editDetails'], $auth);
$router->post('/goals/{id}/edit', [GoalController::class, 'updateDetails'], $auth);
$router->get('/goals/{id}/update', [GoalController::class, 'editProgress'], $auth);
$router->post('/goals/{id}/update', [GoalController::class, 'updateProgress'], $auth);
$router->post('/goals/{id}/archive', [GoalController::class, 'archive'], $auth);
$router->post('/goals/{id}/unarchive', [GoalController::class, 'unarchive'], $auth);
$router->post('/goals/{id}/retire', [GoalController::class, 'retire'], $auth);
$router->post('/goals/{id}/unretire', [GoalController::class, 'unretire'], $auth);
$router->post('/goals/{id}/delete', [GoalController::class, 'delete'], $auth);

$router->get(['/muscle-groups', '/muscle-groups/progress'], [MuscleGroupController::class, 'progress'], $auth);
$router->get('/muscle-groups/create', [MuscleGroupController::class, 'create'], $auth);
$router->post('/muscle-groups', [MuscleGroupController::class, 'store'], $auth);
$router->get('/muscle-groups/categories', [MuscleGroupCategoryController::class, 'index'], $auth);
$router->get('/muscle-groups/categories/create', [MuscleGroupCategoryController::class, 'create'], $auth);
$router->post('/muscle-groups/categories', [MuscleGroupCategoryController::class, 'store'], $auth);
$router->get('/muscle-groups/categories/{id}/edit', [MuscleGroupCategoryController::class, 'edit'], $auth);
$router->post('/muscle-groups/categories/{id}/update', [MuscleGroupCategoryController::class, 'update'], $auth);
$router->post('/muscle-groups/categories/{id}/delete', [MuscleGroupCategoryController::class, 'delete'], $auth);
$router->get('/muscle-groups/{id}/update', [MuscleGroupController::class, 'edit'], $auth);
$router->post('/muscle-groups/{id}/update', [MuscleGroupController::class, 'update'], $auth);

$router->dispatch($request);

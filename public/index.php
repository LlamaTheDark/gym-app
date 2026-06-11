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

use App\Exercise\ExerciseController;
use App\Goal\GoalController;
use App\Home\HomeController;
use App\MuscleGroup\MuscleGroupController;
use App\Shared\Http\Request;
use App\Shared\Http\Router;

$request = Request::capture();
$router = new Router();

$router->get('/', [HomeController::class, 'getHome']);

$router->get('/exercises', [ExerciseController::class, 'index']);
$router->get('/exercises/create', [ExerciseController::class, 'create']);
$router->post('/exercises', [ExerciseController::class, 'store']);
$router->get('/exercises/{id}/edit', [ExerciseController::class, 'edit']);
$router->post('/exercises/{id}/update', [ExerciseController::class, 'update']);
$router->get('/exercises/log', [ExerciseController::class, 'createLog']);
$router->post('/exercises/log', [ExerciseController::class, 'storeLog']);
$router->get('/exercise-log', [ExerciseController::class, 'logs']);
$router->get('/exercise-log/{id}/edit', [ExerciseController::class, 'editLog']);
$router->post('/exercise-log/{id}/update', [ExerciseController::class, 'updateLog']);
$router->post('/exercise-log/{id}/delete', [ExerciseController::class, 'deleteLog']);

$router->get('/goals', [GoalController::class, 'index']);
$router->get('/goals/create', [GoalController::class, 'create']);
$router->post('/goals', [GoalController::class, 'store']);
$router->get('/goals/log', [GoalController::class, 'logs']);
$router->get('/goals/{id}/edit', [GoalController::class, 'editDetails']);
$router->post('/goals/{id}/edit', [GoalController::class, 'updateDetails']);
$router->get('/goals/{id}/update', [GoalController::class, 'editProgress']);
$router->post('/goals/{id}/update', [GoalController::class, 'updateProgress']);
$router->post('/goals/{id}/archive', [GoalController::class, 'archive']);
$router->post('/goals/{id}/unarchive', [GoalController::class, 'unarchive']);
$router->post('/goals/{id}/retire', [GoalController::class, 'retire']);
$router->post('/goals/{id}/unretire', [GoalController::class, 'unretire']);
$router->post('/goals/{id}/delete', [GoalController::class, 'delete']);

$router->get(['/muscle-groups', '/muscle-groups/progress'], [MuscleGroupController::class, 'progress']);
$router->get('/muscle-groups/create', [MuscleGroupController::class, 'create']);
$router->post('/muscle-groups', [MuscleGroupController::class, 'store']);
$router->get('/muscle-groups/{id}/update', [MuscleGroupController::class, 'edit']);
$router->post('/muscle-groups/{id}/update', [MuscleGroupController::class, 'update']);

$router->dispatch($request);

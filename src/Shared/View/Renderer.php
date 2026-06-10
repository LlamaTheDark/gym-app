<?php

namespace App\Shared\View;

use RuntimeException;
use Exception;

final class Renderer {
    public function __construct() {}

    /**
     * Renders a view with a template. A template generally contains the basic boilerplate html plus
     * whatever titles, sidebars, etc. you may have. It's not super extensible because this is a very
     * basic app.
     *
     * @param string $view The name of the view you want to render in the template.
     * @param mixed $model The model that the view requires. If this is an array it must be associative and 
     *                     will be extracted into variables.
     * @param string $template The name of the template file to use. Default is 'basic'.
     */
    public function render(string $view, mixed $model, string $template = 'basic') {
        $path = $this->getPath('templates/' . $template);

        ob_start();
        $this->renderComponent($view, $model);
        try {
            $htmlcontent = ob_get_clean();
        } catch (Exception $e) {
            throw new RuntimeException('Failed to render view with layout. ' . $e->getMessage());
        }

        include $path;
    }

    public function renderComponent(string $view, mixed $model) {
        $r = $this;
        $path = $this->getPath($view);

        if (is_array($model))
            extract($model, EXTR_SKIP);

        include $path;
    }

    private function getPath(string $view): string {
        $path = __DIR__ . "/../../../views/{$view}.html.php";
        if (!is_file($path))
            throw new RuntimeException("View not found: {$view}");

        return $path;
    }

    public function e(string $s) {
        return htmlspecialchars($s);
    }
}

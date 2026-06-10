<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$dsn = getenv('DB_DSN') ?: throw new RuntimeException('DB_DSN not set');
$user = getenv('DB_USER') ?: throw new RuntimeException('DB_USER not set');
$password = getenv('DB_PASSWORD') ?: throw new RuntimeException('DB_PASSWORD not set');

$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// create migrations table if it doesn't exist
$pdo->exec("
    CREATE TABLE IF NOT EXISTS public.schema_migrations (
        id SERIAL PRIMARY KEY,
        migration TEXT NOT NULL UNIQUE,
        applied_at TIMESTAMPTZ NOT NULL DEFAULT now()
    );
");

// get the migrations that have already been applied
$applied = $pdo
    ->query("SELECT migration FROM public.schema_migrations")
    ->fetchAll(PDO::FETCH_COLUMN);

$applied = array_flip($applied);

// get all migrations
$migrationDir = $root . '/database/migrations';

$files = glob($migrationDir . '/*.sql');
sort($files);

$nmigrations = 0;

foreach ($files as $file) {
    $migration = basename($file);

    // only apply previously unapplied migrations
    if (isset($applied[$migration])) {
        echo "Skipping {$migration}\n";
        continue;
    }

    echo "Applying {$migration}\n";

    $sql = file_get_contents($file);
    if ($sql === false)
        throw new RuntimeException("Could not read {$file}");

    $pdo->beginTransaction();
    try {
        $pdo->exec($sql);

        $stmt = $pdo->prepare("
            INSERT INTO public.schema_migrations (migration)
            VALUES (:migration)
        ");

        $stmt->execute([
            'migration' => $migration,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $nmigrations++;
}

echo "Migrations complete.\n";

exit($nmigrations); // returns non-zero if migrations occured

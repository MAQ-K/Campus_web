<?php
// migrate.php builds the database. Run it from a terminal, inside the "site" folder:
//     C:\xampp\php\php.exe database\migrate.php
// It runs every .sql file in database/migrations/ that has not run yet, in number order.
// Running it again is safe: files that already ran are skipped.

require dirname(__DIR__) . '/app/bootstrap.php';

// The database name cannot be sent as a ? in SQL, so we check that it holds only safe characters.
$name = env_value('DB_NAME', 'campus_web');
if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    exit("DB_NAME in .env may only contain letters, numbers and _\n");
}

try {
    // 1. Create the database itself. We connect WITHOUT a database name, because it may not exist yet.
    $server = new PDO(
        'mysql:host=' . env_value('DB_HOST', '127.0.0.1') . ';charset=utf8mb4',
        env_value('DB_USER', 'root'),
        env_value('DB_PASS', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 2. A table that remembers which files already ran.
    db()->exec('CREATE TABLE IF NOT EXISTS migrations (
        filename   VARCHAR(190) PRIMARY KEY,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $done = db()->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);

    // 3. Run the new files. Each file holds ONE SQL statement, so an error cannot hide.
    $files = glob(__DIR__ . '/migrations/*.sql');
    sort($files);
    $count = 0;

    foreach ($files as $file) {
        $filename = basename($file);
        if (in_array($filename, $done, true)) {
            continue;                                   // already applied
        }
        db()->exec(file_get_contents($file));
        db()->prepare('INSERT INTO migrations (filename) VALUES (?)')->execute([$filename]);
        echo "applied  $filename\n";
        $count++;
    }

    echo $count ? "Done: $count new file(s).\n" : "Nothing to do: the database is up to date.\n";
} catch (PDOException $error) {
    echo 'Database error: ' . $error->getMessage() . "\n";
    echo "Check that MySQL is running in XAMPP and that .env is correct.\n";
    exit(1);
}

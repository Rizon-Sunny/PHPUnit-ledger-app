<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\LedgerService;
use App\OracleAccountRepository;
use App\TransferService;
use App\Web\Router;

session_start();

try {
    $pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $repo = new OracleAccountRepository($pdo);
    $transfers = new TransferService();
    $ledger = new LedgerService($repo);
    $router = new Router();

    require __DIR__ . '/../routes.php';

    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    $router->dispatch($_SERVER['REQUEST_METHOD'], $path);
} catch (Throwable $e) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    render('500', ['title' => 'Error', 'message' => $e->getMessage()]);   // fine while learning
}

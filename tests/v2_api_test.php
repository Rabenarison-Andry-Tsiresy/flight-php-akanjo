<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/Helpers/DatabaseMigrations.php';
require dirname(__DIR__) . '/app/Helpers/Flash.php';
require dirname(__DIR__) . '/app/Helpers/Auth.php';
require dirname(__DIR__) . '/app/models/Customer.php';
require dirname(__DIR__) . '/app/models/User.php';
require dirname(__DIR__) . '/app/models/OrderLine.php';
require dirname(__DIR__) . '/app/models/Order.php';
require dirname(__DIR__) . '/app/models/CommandeModel.php';
require dirname(__DIR__) . '/app/api/Reponse.php';
require dirname(__DIR__) . '/app/api/DeprecationMiddleware.php';
require dirname(__DIR__) . '/app/api/v1/CommandePresenterV1.php';
require dirname(__DIR__) . '/app/api/v2/CommandePresenterV2.php';
require dirname(__DIR__) . '/app/api/v2/ReponseV2.php';
require dirname(__DIR__) . '/app/controllers/CommandeControllerV1.php';
require dirname(__DIR__) . '/app/controllers/CommandeControllerV2.php';

use App\Helpers\DatabaseMigrations;
use app\api\v1\CommandePresenterV1;
use app\api\v2\CommandePresenterV2;
use app\api\DeprecationMiddleware;
use app\controllers\CommandeControllerV1;
use app\controllers\CommandeControllerV2;
use flight\util\Collection;

$assertions = 0;

function expectV2(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function responseV2(): array
{
    $response = Flight::response();
    $decoded = json_decode($response->getBody(), true);
    if (!is_array($decoded)) {
        throw new RuntimeException('API v2 returned invalid JSON.');
    }

    return [$response->status(), $decoded];
}

function requestV2(CommandeControllerV2 $controller, array $query = [], ?string $id = null): array
{
    $app = Flight::app();
    $app->request()->query = new Collection($query);
    $app->response()->clearBody()->status(200);
    if ($id === null) {
        $controller->index();
    } else {
        $controller->show($id);
    }

    return responseV2();
}

Flight::register('db', PDO::class, ['sqlite::memory:'], static function (PDO $pdo): void {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});

$db = Flight::db();
$db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
DatabaseMigrations::apply($db);

$role = $argv[1] ?? 'vendeur';
$role = in_array($role, ['vendeur', 'utilisateur'], true) ? $role : 'vendeur';
$db->prepare(
    "INSERT INTO users (name, email, password_hash, role, email_verified_at)
     VALUES ('API test', 'api-v2@test.local', 'hash', ?, datetime('now'))"
)->execute([$role]);
$userId = (int) $db->lastInsertId();
$db->prepare('INSERT INTO customers (user_id, name) VALUES (?, ?)')
    ->execute([$userId, 'Client API']);
$customerId = (int) $db->lastInsertId();

$insertOrder = $db->prepare(
    'INSERT INTO orders (customer_id, user_id, status, total, created_at)
     VALUES (?, ?, ?, ?, ?)'
);
$insertOrder->execute([$customerId, $userId, 'en_attente', 25000, '2026-12-10 10:00:00']);
$pendingId = (int) $db->lastInsertId();
$insertOrder->execute([$customerId, $userId, 'payee', 65000, '2026-12-09 10:00:00']);
$paidId = (int) $db->lastInsertId();

$fixture = ['id' => 1, 'created_at' => '2026-12-10 10:00:00', 'total' => 25000];
expectV2(CommandePresenterV1::present($fixture) === $fixture, 'The v1 presenter must preserve every original field and value.');
$presented = CommandePresenterV2::present($fixture);
expectV2($presented['date_commande'] === $fixture['created_at'], 'V2 should rename created_at to date_commande.');
expectV2($presented['montant'] === ['valeur' => 25000, 'devise' => 'MGA'], 'V2 should present the amount as value and currency.');
expectV2(!isset($presented['created_at'], $presented['date_cmd'], $presented['total']), 'V2 should not retain replaced v1 fields.');

$app = Flight::app();
$legacyData = \app\models\CommandeModel::lister();
$app->response()->clearBody()->status(200);
(new CommandeControllerV1($app))->index();
$legacyResponse = json_decode($app->response()->getBody(), true);
expectV2($legacyResponse === $legacyData, 'The v1 endpoint response must retain its original JSON structure.');

$controller = new CommandeControllerV2($app);
$mode = $argv[1] ?? 'vendeur';
if ($mode === 'anonyme') {
    $_SESSION = [];
    [$status, $body] = requestV2($controller);
    expectV2($status === 401 && ($body['error']['code'] ?? null) === 'unauthenticated', 'Unauthenticated requests should receive a JSON 401.');
    echo "V2 unauthenticated access test passed ($assertions assertions).\n";
    exit(0);
}

$_SESSION = ['user' => ['id' => $userId]];
if ($mode === 'utilisateur') {
    [$status, $body] = requestV2($controller);
    expectV2($status === 403 && ($body['error']['code'] ?? null) === 'forbidden', 'Non-staff users should receive a JSON 403.');
    echo "V2 role access test passed ($assertions assertions).\n";
    exit(0);
}

[$status, $body] = requestV2($controller, ['page' => '1', 'limite' => '1']);
expectV2($status === 200 && count($body['data']) === 1, 'The paginated collection should return one item.');
expectV2($body['data'][0]['id'] === $pendingId, 'The first page should contain the newest order.');
expectV2(($body['meta']['pagination']['page'] ?? null) === 1, 'Pagination metadata should include the page.');
expectV2(($body['meta']['pagination']['limite'] ?? null) === 1, 'Pagination metadata should include the limit.');
expectV2(($body['meta']['pagination']['total'] ?? null) === 2, 'Pagination metadata should include the total count.');
expectV2(($body['meta']['pagination']['pages'] ?? null) === 2, 'Pagination metadata should include page count.');
expectV2(($body['meta']['pagination']['has_next_page'] ?? null) === true, 'Pagination metadata should indicate a next page.');
expectV2(isset($body['data'][0]['date_commande']) && !isset($body['data'][0]['created_at']), 'Collection results should use the v2 date field.');
expectV2(($body['data'][0]['montant'] ?? null) === ['valeur' => 25000, 'devise' => 'MGA'], 'Collection results should use the v2 amount object.');

[$status, $body] = requestV2($controller, ['statut' => 'payee']);
expectV2($status === 200 && count($body['data']) === 1 && $body['data'][0]['id'] === $paidId, 'The status filter should return only matching orders.');
expectV2(($body['meta']['pagination']['total'] ?? null) === 1, 'Filtered metadata should report the filtered count.');

[$status, $body] = requestV2($controller, ['statut' => 'inconnu']);
expectV2($status === 400 && ($body['error']['details']['statut'] ?? null) !== null, 'Invalid status should return field-level error details.');
expectV2(array_key_exists('data', $body) && array_key_exists('meta', $body), 'Errors should keep the v2 data/meta envelope.');

[$status, $body] = requestV2($controller, ['page' => '0', 'limite' => '101']);
expectV2($status === 400 && isset($body['error']['details']['page'], $body['error']['details']['limite']), 'Invalid page and limit should return field-level errors.');

[$status, $body] = requestV2($controller, [], '999999');
expectV2($status === 404 && ($body['error']['code'] ?? null) === 'not_found', 'Unknown orders should return a JSON 404.');

[$status, $body] = requestV2($controller, [], (string) $pendingId);
expectV2($status === 200 && ($body['data']['id'] ?? null) === $pendingId, 'The detail route should return the requested order.');

$middleware = new DeprecationMiddleware($app);
$middleware->before([]);
expectV2($app->response()->getHeader('Deprecation') === 'true', 'The v1 middleware should add the Deprecation header.');
expectV2($app->response()->getHeader('Sunset') === DeprecationMiddleware::SUNSET, 'The v1 middleware should add the planned Sunset date.');
expectV2($app->response()->getHeader('Link') === DeprecationMiddleware::SUCCESSOR_LINK, 'The v1 middleware should link to the replacement API.');

echo "V2 API tests passed ($assertions assertions).\n";

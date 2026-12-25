<?php

/**
 * Front door of the dashboard: finds the page for an address and draws it. Pages only read; api/v1/ui/ changes things.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Database;
use Mod\Lib\ApiError;
use Mod\Lib\Logger;
use Mod\Ui\Pages;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;
use Slim\Views\Twig;

require __DIR__ . '/../../vendor/autoload.php';

// The server may sit below any address, such as /ExampleModServer/server/ui/public.
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$root = rtrim(str_replace('\\', '/', dirname($base, 2)), '/');
$twig = Twig::create(__DIR__ . '/../templates', ['strict_variables' => true]);
$twig->getEnvironment()->addGlobal('nav', require __DIR__ . '/../nav.php');
$twig->getEnvironment()->addGlobal('base', $base);
$twig->getEnvironment()->addGlobal('assets', $root . '/ui/assets');
$twig->getEnvironment()->addGlobal('api', $root . '/api/v1/ui');

$app = AppFactory::create();
$app->setBasePath($base);
foreach (Pages::ROUTES as $address => $page) {
    $app->get($address, function (Request $request, Response $response, array $path) use ($twig, $page): Response {
        Database::boot();
        $data = (new Pages($request->getQueryParams(), $path))->{$page}();

        return $twig->render($response, "pages/{$page}.twig", $data);
    });
}
$errors = $app->addErrorMiddleware(false, false, false);
$errors->setDefaultErrorHandler(function (Request $request, Throwable $error) use ($app, $twig): Response {
    [$status, $title, $message] = match (true) {
        $error instanceof HttpException, $error instanceof ApiError && $error->status === 404
            => [404, 'Page Not Found', 'This page does not exist, or what it showed was deleted.'],
        default => [503, 'Not Ready', 'The server can not read its settings or its database. The server log has the details.'],
    };
    if ($status !== 404) {
        Logger::exception('Dashboard', 'Page failed', $error);
    }

    return $twig->render($app->getResponseFactory()->createResponse($status), 'pages/error.twig', ['title' => $title, 'message' => $message]);
});
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
$app->run();

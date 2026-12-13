<?php
declare(strict_types=1);

/** Escape a value for safe output inside HTML. */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/** Render templates/<name>.php inside templates/layout.php. Never pass user input as $template. */
function render(string $template, array $data = []): void
{
    extract($data);                 // ['accounts' => [...]] becomes $accounts
    ob_start();
    require __DIR__ . '/../../templates/' . $template . '.php';
    $content = ob_get_clean();      // the page body, as a string
    require __DIR__ . '/../../templates/layout.php';
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/** Read a POST value, but only if it is a string (stops crashes on amount[]=1). */
function input(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

/** Queue a one-time message ("success" or "error") for the next page. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return the queued flash messages and clear them. */
function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

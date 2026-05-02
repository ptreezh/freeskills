<?php
/**
 * ErrorHandler Initialization
 * Sets up global error handling for the application
 *
 * Usage: require_once __DIR__ . '/includes/error_handler_init.php';
 * Place this early in your application bootstrap
 */

// Load config first
$configFile = __DIR__ . '/../config.php';
if (file_exists($configFile)) {
    require_once $configFile;
} else {
    die("Configuration file not found: $configFile");
}

// Now load i18n (depends on config constants)
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/models/error_severity.php';
require_once __DIR__ . '/models/error_type.php';
require_once __DIR__ . '/models/error_context.php';
require_once __DIR__ . '/models/error.php';
require_once __DIR__ . '/models/error_logger.php';
require_once __DIR__ . '/error_formatter.php';
require_once __DIR__ . '/error_handler.php';

// Create global instances
global $errorHandler;

$logPath = __DIR__ . '/../logs/php_errors.json';
$logger = new ErrorLogger($logPath);
$i18n = new I18n();
$formatter = new ErrorFormatter($i18n);
$errorHandler = new ErrorHandler($logger, $formatter);

// Register global error handlers
$errorHandler->register();

/**
 * Helper function to handle errors manually
 * @param Throwable|AppError $error The error to handle
 * @return void
 */
function handleError($error): void
{
    global $errorHandler;
    $errorHandler->handle($error);
}

/**
 * Helper function to get last formatted error
 * @return array|null Last formatted error
 */
function getLastError(): ?array
{
    global $errorHandler;
    return $errorHandler->getLastFormattedError();
}

/**
 * Helper function to display error page
 * @param array $error Formatted error array
 * @param bool $isAdmin Whether to show admin details
 * @return void
 */
function displayErrorPage(array $error, bool $isAdmin = false): void
{
    global $app, $nav_active;

    // Ensure app context exists
    if (!isset($app)) {
        $app = [
            'language' => $_SESSION['language'] ?? DEFAULT_LANGUAGE,
            'languages' => SUPPORTED_LANGUAGES ?? ['en']
        ];
    }

    $title = $error['title'] ?? 'Error';
    $nav_active = '';

    // Include layout and error template
    require_once __DIR__ . '/../templates/layout.html.php';
    exit;
}

/**
 * Custom exception handler that displays error page
 * @param Throwable $exception The exception
 * @return void
 */
function handleExceptionWithPage(Throwable $exception): void
{
    global $errorHandler;

    // Handle the error
    $errorHandler->handle($exception);

    // Get formatted error
    $formattedError = $errorHandler->getLastFormattedError();

    // Check if user is admin
    $isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

    // Display error page
    displayErrorPage($formattedError, $isAdmin);
}

/**
 * Custom error handler that converts to exception
 * @param int $errno Error level
 * @param string $errstr Error message
 * @param string $errfile Error file
 * @param int $errline Error line
 * @return bool
 * @throws ErrorException
 */
function handleErrorToException(int $errno, string $errstr, string $errfile, int $errline): bool
{
    // Check if error reporting is enabled for this level
    if (!(error_reporting() & $errno)) {
        return false;
    }

    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
}

/**
 * Shutdown handler for fatal errors
 * @return void
 */
function handleShutdownError(): void
{
    global $errorHandler;

    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        try {
            $exception = new ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line']
            );

            handleExceptionWithPage($exception);
        } catch (Throwable $e) {
            // Last resort: display simple error
            http_response_code(500);
            echo "<h1>Critical Error</h1>";
            echo "<p>A fatal error occurred. Please contact support.</p>";
        }
    }
}

// Override the default ErrorHandler::register() with page display
set_exception_handler('handleExceptionWithPage');
set_error_handler('handleErrorToException');
register_shutdown_function('handleShutdownError');

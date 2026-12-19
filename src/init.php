<?php 
	declare(strict_types=1);

	// define paths
	define('ROOT_PATH', dirname(__DIR__));
	define('VIEWS_PATH', ROOT_PATH . '/views');

	if (session_status() === PHP_SESSION_NONE)
	{
		session_start();
	} 

	require_once ROOT_PATH . '/vendor/autoload.php';

	// Autoload project classes from src/
	spl_autoload_register( function (string $class ): void 
	{
		$file = ROOT_PATH . '/src/' . $class . '.php';
		if (file_exists($file))
		{
			require_once $file;
		}
	});

	$config = require ROOT_PATH . '/config/config.php'; 
	require_once ROOT_PATH . '/src/functions.php';
	require_once ROOT_PATH . '/config/db.php';

	// Generate random csfr token
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_BYTES));
	}


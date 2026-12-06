<?php 
	declare(strict_types=1);

	if (session_status() === PHP_SESSION_NONE)
	{
		session_start();
	} 

	$config = require_once __DIR__ . "/config.php";
	require_once __DIR__ . '/../vendor/autoload.php';
	require_once __DIR__ . "/db.php";
	require_once __DIR__ . '/functions.php';

	// autoload classes
	spl_autoload_register( function(string $class  ): void 
	{
		$file = __DIR__ . '/../classes/' . $class . '.php';
		if (file_exists($file))
		{
			require_once $file;
		}
	});

	// generate random csfr token
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_BYTES));
	}
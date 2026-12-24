<?php
// Router for `php -S 127.0.0.1:8081 -t web web/router.php`
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__.$path;
if ($path !== '/' && is_file($file)) {
	return false;
}
if ($path !== '/' && is_dir($file)) {
	if (substr($path, -1) !== '/') {
		header('Location: '.$path.'/', true, 301);
		return true;
	}
	foreach (['index.html', 'index.php'] as $index) {
		$indexFile = rtrim($file, '/\\').DIRECTORY_SEPARATOR.$index;
		if (is_file($indexFile)) {
			if (substr($index, -4) === '.php') {
				require $indexFile;
				return true;
			}
			header('Content-Type: text/html; charset=utf-8');
			readfile($indexFile);
			return true;
		}
	}
}
require __DIR__.'/index.php';

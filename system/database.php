<?php
// base system main path do not modify
if (!defined('BOOM_PATH')) {
	define('BOOM_PATH', dirname(__DIR__));
}

// load .env configuration
$__boomEnv = array();
$__envFile = BOOM_PATH . '/.env';
if (is_file($__envFile) && is_readable($__envFile)) {
	$__lines = file($__envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (is_array($__lines)) {
		foreach ($__lines as $__line) {
			$__line = trim($__line);
			if ($__line === '' || $__line[0] === '#') {
				continue;
			}
			$__pos = strpos($__line, '=');
			if ($__pos === false) {
				continue;
			}
			$__key = trim(substr($__line, 0, $__pos));
			$__val = trim(substr($__line, $__pos + 1));
			if (strlen($__val) >= 2) {
				$__first = $__val[0];
				$__last = $__val[strlen($__val) - 1];
				if (($__first === '"' && $__last === '"') || ($__first === "'" && $__last === "'")) {
					$__val = substr($__val, 1, -1);
				}
			}
			if ($__key !== '') {
				$__boomEnv[$__key] = $__val;
			}
		}
	}
}

$__envGet = static function ($key, $default = '') use ($__boomEnv) {
	if (array_key_exists($key, $__boomEnv)) {
		return $__boomEnv[$key];
	}
	$val = getenv($key);
	if ($val !== false) {
		return $val;
	}
	return $default;
};

$__domain = trim((string) $__envGet('BOOM_DOMAIN', ''));
if ($__domain !== '') {
	$__domain = rtrim($__domain, '/') . '/';
}

// application environment
define('APP_ENV', (string) $__envGet('APP_ENV', 'production'));

// base system prefix
define('BOOM_PREFIX', (string) $__envGet('BOOM_PREFIX', ''));

// optional base domain
define('BOOM_DOMAIN', $__domain);

// default redis configuration
define('REDIS_IP', (string) $__envGet('REDIS_IP', '127.0.0.1'));
define('REDIS_PORT', (int) $__envGet('REDIS_PORT', 6379));
define('REDIS_TIMEOUT', (float) $__envGet('REDIS_TIMEOUT', 0.2));
define('REDIS_PASS', (string) $__envGet('REDIS_PASS', ''));

// database configuration
define('BOOM_DHOST', (string) $__envGet('BOOM_DHOST', 'localhost'));
define('BOOM_DUSER', (string) $__envGet('BOOM_DUSER', ''));
define('BOOM_DPASS', (string) $__envGet('BOOM_DPASS', ''));
define('BOOM_DNAME', (string) $__envGet('BOOM_DNAME', ''));

// do not modify those variables
define('BOOM_CRYPT', (string) $__envGet('BOOM_CRYPT', ''));
define('BOOM_INSTALL', (int) $__envGet('BOOM_INSTALL', 0));
define('BOOM', 1);

unset($__boomEnv, $__envFile, $__lines, $__line, $__pos, $__key, $__val, $__first, $__last, $__envGet, $__domain);
?>

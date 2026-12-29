<?php
// Load .env if present (local overrides live defaults cleanly)
$__boomEnv = [];
$__boomEnvFile = dirname(__DIR__) . '/.env';
if (is_file($__boomEnvFile) && is_readable($__boomEnvFile)) {
	$__lines = file($__boomEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (is_array($__lines)) {
		foreach ($__lines as $__line) {
			$__line = trim($__line);
			if ($__line === '' || $__line[0] === '#' || strpos($__line, '=') === false) {
				continue;
			}
			list($__k, $__v) = explode('=', $__line, 2);
			$__k = trim($__k);
			$__v = trim($__v);
			if (strlen($__v) >= 2 && (($__v[0] === '"' && substr($__v, -1) === '"') || ($__v[0] === "'" && substr($__v, -1) === "'"))) {
				$__v = substr($__v, 1, -1);
			}
			$__boomEnv[$__k] = $__v;
		}
	}
}

$__envVal = function ($key, $default) use ($__boomEnv) {
	if (array_key_exists($key, $__boomEnv)) {
		return $__boomEnv[$key];
	}
	$val = getenv($key);
	return ($val !== false) ? $val : $default;
};

// base system prefix
define('BOOM_PREFIX', $__envVal('BOOM_PREFIX', 'codychat_appsite_cc_'));

// optional base domain
define('BOOM_DOMAIN', $__envVal('BOOM_DOMAIN', 'https://codychat.appsite.cc/'));

// default redis configuration
define('REDIS_IP', $__envVal('REDIS_IP', '127.0.0.1'));
define('REDIS_PORT', (int) $__envVal('REDIS_PORT', 6379));
define('REDIS_TIMEOUT', (float) $__envVal('REDIS_TIMEOUT', 0.2));
define('REDIS_PASS', $__envVal('REDIS_PASS', ''));

// database configuration (live defaults, overridden by .env when present)
define('BOOM_DHOST', $__envVal('BOOM_DHOST', 'localhost'));
define('BOOM_DUSER', $__envVal('BOOM_DUSER', 'codychat'));
define('BOOM_DPASS', $__envVal('BOOM_DPASS', 'ecNH4Dni4nk5xi42'));
define('BOOM_DNAME', $__envVal('BOOM_DNAME', 'codychat'));

// base system main path do not modify
define('BOOM_PATH', dirname(__DIR__));

// do not modify those variables
define('BOOM_CRYPT', $__envVal('BOOM_CRYPT', 'f52bd6NU6505fETbcd1612e-R6-6f772-8cf9cH84'));
define('BOOM_INSTALL', (int) $__envVal('BOOM_INSTALL', 1));
define('BOOM', 1);

unset($__boomEnv, $__boomEnvFile, $__lines, $__line, $__k, $__v, $__envVal);
?>

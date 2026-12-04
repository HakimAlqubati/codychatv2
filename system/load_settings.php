<?php
$__settingsFile = BOOM_PATH . '/system/settings.php';
$setting = array();

if (is_file($__settingsFile) && filesize($__settingsFile) > 0) {
	require $__settingsFile;
}

if (empty($setting) && defined('BOOM_INSTALL') && BOOM_INSTALL == 1 && defined('BOOM_DNAME') && BOOM_DNAME !== '') {
	mysqli_report(MYSQLI_REPORT_OFF);
	$__sMysqli = @new mysqli(BOOM_DHOST, BOOM_DUSER, BOOM_DPASS, BOOM_DNAME);
	if ($__sMysqli && !$__sMysqli->connect_errno) {
		$__sMysqli->set_charset('utf8mb4');
		$__sq = $__sMysqli->query("SELECT * FROM boom_setting WHERE id = 1 LIMIT 1");
		if ($__sq && $__sq->num_rows > 0) {
			$__row = $__sq->fetch_assoc();
			if (is_array($__row)) {
				$setting = $__row;
				if (defined('BOOM_DOMAIN') && BOOM_DOMAIN !== '') {
					$setting['domain'] = rtrim(BOOM_DOMAIN, '/');
				}
				$__canWrite = is_file($__settingsFile)
					? is_writable($__settingsFile)
					: is_writable(dirname($__settingsFile));
				if ($__canWrite) {
					$__out = "<?php\n";
					foreach ($setting as $__k => $__v) {
						$__out .= '$setting[' . var_export((string) $__k, true) . '] = ' . var_export((string) $__v, true) . ";\n";
					}
					$__out .= "?>";
					@file_put_contents($__settingsFile, $__out, LOCK_EX);
					if (function_exists('opcache_invalidate')) {
						@opcache_invalidate($__settingsFile, true);
					}
				}
			}
		}
		$__sMysqli->close();
	}
	unset($__sMysqli, $__sq, $__row, $__canWrite, $__out, $__k, $__v);
}

// Keep runtime domain aligned with .env BOOM_DOMAIN when defined
if (!empty($setting) && defined('BOOM_DOMAIN') && BOOM_DOMAIN !== '') {
	$setting['domain'] = rtrim(BOOM_DOMAIN, '/');
}

unset($__settingsFile);
?>

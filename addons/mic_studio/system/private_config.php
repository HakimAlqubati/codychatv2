<?php
/* Server-only credentials. Prefer /etc/mic-studio/livekit.php, then a protected custom path, then environment variables. */
$micStudioConfigPath = getenv('MIC_STUDIO_LIVEKIT_CONFIG') ?: '/etc/mic-studio/livekit.php';
$micStudioLocal = array();
if (is_file($micStudioConfigPath) && is_readable($micStudioConfigPath)) {
    $loaded = include $micStudioConfigPath;
    if (is_array($loaded)) $micStudioLocal = $loaded;
}
return array(
    'url' => $micStudioLocal['url'] ?? (getenv('MIC_STUDIO_LIVEKIT_URL') ?: ''),
    'api_key' => $micStudioLocal['api_key'] ?? (getenv('MIC_STUDIO_LIVEKIT_API_KEY') ?: ''),
    'api_secret' => $micStudioLocal['api_secret'] ?? (getenv('MIC_STUDIO_LIVEKIT_API_SECRET') ?: ''),
);
?>

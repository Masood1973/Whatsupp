<?php
$keywords = ['turn:', 'cloudflare', 'iceServers', 'metered', 'twilio'];
$dir = new RecursiveDirectoryIterator(__DIR__);
$iterator = new RecursiveIteratorIterator($dir);

foreach ($iterator as $file) {
    if ($file->isFile() && pathinfo($file->getFilename(), PATHINFO_EXTENSION) === 'php') {
        if ($file->getFilename() === 'find_turn.php') continue;
        $lines = file($file->getPathname());
        foreach ($lines as $num => $line) {
            foreach ($keywords as $kw) {
                if (stripos($line, $kw) !== false) {
                    echo "<b>" . $file->getFilename() . "</b> (Line " . ($num + 1) . "): " . htmlspecialchars(trim($line)) . "<br>";
                    break;
                }
            }
        }
    }
}
?>

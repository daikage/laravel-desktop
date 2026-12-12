<?php
$path = 'C:\Users\David-PC\Downloads\qa-studio\laravel-desktop\resources\views\dashboard.blade.php';
$content = file_get_contents($path);

// Remove the JS loadAdmin function block (from "// Admin tab: load via API when opened" to the closing "});" before the PHP admin tab)
$pattern = '~// Admin tab: load via API when opened\n        async function loadAdmin\(\) \{\n.*?\n        \};\n~s';
$content = preg_replace($pattern, '', $content);

file_put_contents($path, $content);
echo "Cleaned up dashboard.blade.php\n";
echo "Remaining loadAdmin references: " . substr_count($content, 'loadAdmin') . "\n";
echo "Remaining fetch('/api/admin' references: " . substr_count($content, "fetch('/api/admin") . "\n";
<?php
// Path to the directory to search in
$directory = __DIR__;

// Pattern to find files that might contain Font Awesome CDN links
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($directory),
    RecursiveIteratorIterator::LEAVES_ONLY
);

// Pattern to match Font Awesome CDN links
$pattern = '/<link[^>]*href=["\']https?:\/\/(?:use\.fontawesome\.com|cdnjs\.cloudflare\.com\/ajax\/libs\/font-awesome)[^"\']*["\'][^>]*>/i';

// Replacement for local Font Awesome
$replacement = '<link rel="stylesheet" href="assets/css/font-awesome-custom.css">';

foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $filepath = $file->getRealPath();
        $content = file_get_contents($filepath);
        
        // Check if the file contains Font Awesome CDN link
        if (preg_match($pattern, $content)) {
            // Replace the CDN link with local version
            $newContent = preg_replace($pattern, $replacement, $content);
            
            // Write the updated content back to the file
            file_put_contents($filepath, $newContent);
            echo "Updated: " . $filepath . "\n";
        }
    }
}

echo "Font Awesome update complete!\n";
?>

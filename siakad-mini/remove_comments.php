<?php
$directory = new RecursiveDirectoryIterator(__DIR__);
$iterator = new RecursiveIteratorIterator($directory);
$regex = new RegexIterator($iterator, '/^.+\.php$/i', RecursiveRegexIterator::GET_MATCH);

$count = 0;
foreach ($regex as $file) {
    $filePath = $file[0];
    
    // Skip this script itself
    if (basename($filePath) === 'remove_comments.php') {
        continue;
    }

    $source = file_get_contents($filePath);
    $tokens = token_get_all($source);
    $output = '';

    foreach ($tokens as $token) {
        if (is_array($token)) {
            if ($token[0] === T_COMMENT) {
                // Check if it's a // comment
                if (str_starts_with(ltrim($token[1]), '//')) {
                    // Keep the newline if the comment has one at the end to avoid breaking line numbers
                    // actually, single line comments // include the newline if it's part of the token, or they just end.
                    // Wait, T_COMMENT for // includes the newline? 
                    // Let's just output a newline if the original comment had a newline.
                    if (str_ends_with($token[1], "\n")) {
                        $output .= "\n";
                    } elseif (str_ends_with($token[1], "\r\n")) {
                        $output .= "\r\n";
                    }
                    continue; // Skip the comment
                }
            }
            $output .= $token[1];
        } else {
            $output .= $token;
        }
    }

    // Write back to the file
    if ($source !== $output) {
        file_put_contents($filePath, $output);
        echo "Cleaned: $filePath\n";
        $count++;
    }
}

echo "Total files cleaned: $count\n";

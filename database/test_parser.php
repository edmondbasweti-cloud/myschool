<?php

$sql = file_get_contents(__DIR__ . '/migrations/006_create_grading_schema.sql');

$statements = [];
$current = '';
$in_string = false;
$string_char = '';

for ($i = 0; $i < strlen($sql); $i++) {
    $char = $sql[$i];
    $prev_char = $i > 0 ? $sql[$i - 1] : '';
    
    // Handle string escaping
    if (($char === '"' || $char === "'") && $prev_char !== '\\') {
        if (!$in_string) {
            $in_string = true;
            $string_char = $char;
        } else if ($char === $string_char) {
            $in_string = false;
        }
    }
    
    $current .= $char;
    
    // Check for statement end
    if (!$in_string && $char === ';') {
        $stmt = trim($current);
        // Remove the trailing semicolon
        $stmt = trim(substr($stmt, 0, -1));
        
        // Filter out comments and empty statements
        if (!empty($stmt) && !str_starts_with($stmt, '--')) {
            $statements[] = $stmt;
            
            $type = str_starts_with(strtolower($stmt), 'create') ? 'CREATE' : (str_starts_with(strtolower($stmt), 'insert') ? 'INSERT' : 'OTHER');
            echo "Found [$type]: " . substr($stmt, 0, 60) . "...\n";
        }
        $current = '';
    }
}

echo "\n\nTotal statements: " . count($statements) . "\n";

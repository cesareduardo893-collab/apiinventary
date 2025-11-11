<?php
// index.php - Test básico
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

try {
    // Test básico
    $data = [
        'status' => 'success',
        'message' => 'API funcionando correctamente',
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => phpversion(),
        'memory_usage' => memory_get_usage(true)
    ];
    
    echo json_encode($data, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>

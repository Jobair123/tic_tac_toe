<?php

use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Mercure\Jwt\StaticJwtProvider;

require_once dirname(__DIR__).'/vendor/autoload.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Simple Mercure-like endpoint
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle publishing updates
    $input = json_decode(file_get_contents('php://input'), true);
    $topic = $input['topic'] ?? $_POST['topic'] ?? '';
    $data = $input['data'] ?? $_POST['data'] ?? '';
    
    if ($topic && $data) {
        // Store in file for SSE (simplified)
        file_put_contents(
            __DIR__ . '/../var/mercure/' . md5($topic) . '.json',
            json_encode(['data' => $data, 'time' => time()])
        );
        
        echo json_encode(['success' => true]);
        exit;
    }
} else {
    // Handle SSE subscription
    $topic = $_GET['topic'] ?? '';
    
    if (!$topic) {
        http_response_code(400);
        exit;
    }
    
    $lastId = 0;
    
    while (true) {
        $file = __DIR__ . '/../var/mercure/' . md5($topic) . '.json';
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            
            if ($data['time'] > $lastId) {
                echo "id: {$data['time']}\n";
                echo "event: message\n";
                echo "data: " . json_encode($data['data']) . "\n\n";
                ob_flush();
                flush();
                $lastId = $data['time'];
            }
        }
        
        sleep(1); // Check every second
    }
}
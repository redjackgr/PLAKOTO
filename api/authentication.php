<?php

require_once __DIR__ . '/config.php';
require_once CLASSES_PATH . '/DatabasePlayer.php';


$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];

if ($method === 'POST' && strpos($requestUri, '/api/auth/login') !== false) {
    $input = getJSONInput();
    
    if (!isset($input['username']) || empty(trim($input['username']))) {
        sendError('Username is required');
    }
    
    $username = trim($input['username']);
    
    try {
        
        $result = DatabasePlayer::login($username);
        
        sendJSON([
            'success' => true,
            'playerId' => $result['playerId'],
            'username' => $result['username'],
            'message' => 'Welcome!'
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
    
} elseif ($method === 'GET' && preg_match('/\/api\/auth\/player\/([a-f0-9-]+)/', $requestUri, $matches)) {
    $playerId = $matches[1];
    
    try {
        $player = DatabasePlayer::getById($playerId);
        
        if (!$player) {
            sendError('Player not found', 404);
        }
        
        sendJSON([
            'success' => true,
            'player' => $player
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
    
} else {
    sendError('Invalid endpoint', 404);
}

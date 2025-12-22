<?php

require_once __DIR__ . '/config.php';
require_once CLASSES_PATH . '/DatabaseGame.php';
require_once CLASSES_PATH . '/DatabasePlayer.php';
require_once CLASSES_PATH . '/PlakotoLogic.php';

$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];

function validatePlayer($playerId) {
    $player = DatabasePlayer::getById($playerId);
    if (!$player) {
        sendError('Invalid session - player not found');
    }
    return $player;
}

if ($method === 'POST' && strpos($requestUri, '/api/game/start') !== false) {
    $input = getJSONInput();
    
    if (!isset($input['playerId'])) {
        sendError('playerId is required');
    }
    
    $player = validatePlayer($input['playerId']);
    
    try {
        $game = DatabaseGame::createGame($input['playerId']);
        
        sendJSON([
            'success' => true,
            'gameId' => $game->getState()['gameId'],
            'message' => 'Game created! Waiting for opponent...',
            'gameState' => $game->getState()
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

elseif ($method === 'POST' && strpos($requestUri, '/api/game/join') !== false) {
    $input = getJSONInput();
    
    if (!isset($input['playerId']) || !isset($input['gameId'])) {
        sendError('playerId and gameId are required');
    }
    
    $player = validatePlayer($input['playerId']);
    
    try {
        $game = DatabaseGame::joinGame($input['gameId'], $input['playerId']);
        
        sendJSON([
            'success' => true,
            'gameId' => $game->getState()['gameId'],
            'message' => 'Successfully joined game!',
            'gameState' => $game->getState()
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

elseif ($method === 'GET' && preg_match('/\/api\/game\/state\/([a-f0-9-]+)/', $requestUri, $matches)) {
    $gameId = $matches[1];
    
    try {
        $game = DatabaseGame::loadGame($gameId);
        
        if (!$game) {
            sendError('Game not found', 404);
        }
        
        sendJSON([
            'success' => true,
            'gameState' => $game->getState()
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

elseif ($method === 'POST' && strpos($requestUri, '/api/game/rollDice') !== false) {
    $input = getJSONInput();
    
    if (!isset($input['playerId']) || !isset($input['gameId'])) {
        sendError('playerId and gameId are required');
    }
    
    validatePlayer($input['playerId']);
    
    try {
        $game = DatabaseGame::loadGame($input['gameId']);
        
        if (!$game) {
            sendError('Game not found', 404);
        }
        
        $dice = $game->rollDice($input['playerId']);
        $state = $game->getState();
        
        $playerNum = ($input['playerId'] === $state['players']['player1']['playerId']) ? 1 : 2;
        $availableMoves = PlakotoLogic::getAvailableMoves($state['board'], $playerNum, $dice);
        
        if (empty($availableMoves)) {
            $game->passTurn();
            sendJSON([
                'success' => true,
                'dice' => $dice,
                'message' => 'No valid moves available - turn passed automatically',
                'availableMoves' => [],
                'gameState' => $game->getState()
            ]);
        }
        
        sendJSON([
            'success' => true,
            'dice' => $dice,
            'availableMoves' => $availableMoves,
            'message' => 'Rolled ' . implode(', ', $dice),
            'gameState' => $game->getState()
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

elseif ($method === 'POST' && strpos($requestUri, '/api/game/move') !== false) {
    $input = getJSONInput();
    
    if (!isset($input['playerId']) || !isset($input['gameId']) || 
        !isset($input['from']) || !isset($input['diceUsed'])) {
        sendError('playerId, gameId, from, and diceUsed are required');
    }
    
    validatePlayer($input['playerId']);
    
    try {
        $game = DatabaseGame::loadGame($input['gameId']);
        
        if (!$game) {
            sendError('Game not found', 404);
        }
        
        $result = $game->makeMove($input['playerId'], $input['from'], $input['diceUsed']);
        $state = $game->getState();
        
        $message = 'Moved from point ' . $input['from'];
        if (isset($result['bearingOff']) && $result['bearingOff']) {
            $message .= ' (bearing off)';
        } elseif (isset($result['pinned']) && $result['pinned']) {
            $message .= ' and pinned opponent\'s checker';
        }
        
        if ($state['gameOver']) {
            sendJSON([
                'success' => true,
                'message' => $message . ' - GAME OVER! You win!',
                'gameState' => $state
            ]);
        }
        
        $playerNum = ($input['playerId'] === $state['players']['player1']['playerId']) ? 1 : 2;
        $availableMoves = empty($state['dice']) ? [] : PlakotoLogic::getAvailableMoves($state['board'], $playerNum, $state['dice']);
        
        sendJSON([
            'success' => true,
            'message' => $message,
            'availableMoves' => $availableMoves,
            'gameState' => $state
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

elseif ($method === 'GET' && strpos($requestUri, '/api/game/waiting') !== false) {
    try {
        $games = DatabaseGame::getWaitingGames();
        $result = [];
        
        foreach ($games as $game) {
            $result[] = [
                'gameId' => $game['id'],
                'player1' => $game['player1_username'],
                'createdAt' => $game['created_at']
            ];
        }
        
        sendJSON([
            'success' => true,
            'games' => $result,
            'count' => count($result)
        ]);
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

elseif ($method === 'GET' && preg_match('/\/api\/game\/player\/([a-f0-9-]+)/', $requestUri, $matches)) {
    $playerId = $matches[1];
    
    try {
        $game = DatabaseGame::getPlayerGame($playerId);
        
        if (!$game) {
            sendJSON([
                'success' => true,
                'message' => 'No active game',
                'game' => null
            ]);
        } else {
            sendJSON([
                'success' => true,
                'game' => $game->getState()
            ]);
        }
    } catch (Exception $e) {
        sendError($e->getMessage());
    }
}

else {
    sendError('Invalid endpoint', 404);
}

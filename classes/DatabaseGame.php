<?php

require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/PlakotoLogic.php';

class DatabaseGame {
    private $gameId;
    private $player1Id;
    private $player2Id;
    private $currentTurn;
    private $board;
    private $dice;
    private $status;
    private $winner;
    private $deadlockReason;
    
    public static function createGame($player1Id) {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("
            SELECT id FROM games 
            WHERE (player1_id = ? OR player2_id = ?) 
            AND status IN ('waiting', 'active')
        ");
        $stmt->execute([$player1Id, $player1Id]);
        
        if ($stmt->fetch()) {
            throw new Exception("Player already has an active game");
        }
        
        $board = self::createInitialBoard();
        $gameId = self::generateUUID();
        
        $stmt = $pdo->prepare("
            INSERT INTO games (id, player1_id, board_state, status) 
            VALUES (?, ?, ?, 'waiting')
        ");
        $stmt->execute([$gameId, $player1Id, json_encode($board)]);
        
        return self::loadGame($gameId);
    }
    
    public static function joinGame($gameId, $player2Id) {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("SELECT id, player1_id, player2_id, status FROM games WHERE id = ?");
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) {
            throw new Exception("Game not found");
        }
        if ($game['status'] !== 'waiting') {
            throw new Exception("Game is not waiting for players");
        }
        if ($game['player1_id'] === $player2Id) {
            throw new Exception("Cannot join your own game");
        }
        if ($game['player2_id'] !== null) {
            throw new Exception("Game already has two players");
        }
        
        $stmt = $pdo->prepare("UPDATE games SET player2_id = ?, status = 'active' WHERE id = ?");
        $stmt->execute([$player2Id, $gameId]);
        
        return self::loadGame($gameId);
    }
    
    public static function loadGame($gameId) {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("
            SELECT g.*, p1.username as p1_username, p2.username as p2_username
            FROM games g
            JOIN players p1 ON g.player1_id = p1.id
            LEFT JOIN players p2 ON g.player2_id = p2.id
            WHERE g.id = ?
        ");
        $stmt->execute([$gameId]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $game = new self();
        $game->gameId = $data['id'];
        $game->player1Id = $data['player1_id'];
        $game->player2Id = $data['player2_id'];
        $game->currentTurn = $data['current_turn'];
        $game->board = json_decode($data['board_state'], true);
        $game->dice = $data['dice'] ? json_decode($data['dice'], true) : [];
        $game->status = $data['status'];
        $game->winner = $data['winner'];
        $game->deadlockReason = $data['deadlock_reason'];
        
        return $game;
    }
    
    public static function getPlayerGame($playerId) {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("
            SELECT id FROM games 
            WHERE (player1_id = ? OR player2_id = ?) 
            AND status IN ('waiting', 'active')
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$playerId, $playerId]);
        $game = $stmt->fetch();
        
        return $game ? self::loadGame($game['id']) : null;
    }
    
    public static function getWaitingGames() {
        $pdo = getDB();
        
        $stmt = $pdo->query("
            SELECT g.id, g.created_at, p.username as player1_username
            FROM games g
            JOIN players p ON g.player1_id = p.id
            WHERE g.status = 'waiting'
            ORDER BY g.created_at DESC
            LIMIT 20
        ");
        
        return $stmt->fetchAll();
    }
    
    public function rollDice($playerId) {
        if ($this->status !== 'active') {
            throw new Exception("Game is not active");
        }
        if (!$this->isPlayerTurn($playerId)) {
            throw new Exception("Not your turn");
        }
        if (!empty($this->dice)) {
            throw new Exception("Dice already rolled");
        }
        
        $die1 = rand(1, 6);
        $die2 = rand(1, 6);
        $this->dice = ($die1 === $die2) ? [$die1, $die1, $die1, $die1] : [$die1, $die2];
        
        $this->save();
        return $this->dice;
    }
    
    public function makeMove($playerId, $from, $diceValue) {
        if ($this->status !== 'active') {
            throw new Exception("Game is not active");
        }
        if (!$this->isPlayerTurn($playerId)) {
            throw new Exception("Not your turn");
        }
        if (empty($this->dice)) {
            throw new Exception("Must roll dice first");
        }
        
        $diceIndex = array_search($diceValue, $this->dice);
        if ($diceIndex === false) {
            throw new Exception("Invalid dice value");
        }
        
        $playerNum = $this->getPlayerNumber($playerId);
        $result = PlakotoLogic::makeMove($this->board, $playerNum, $from, $diceValue);
        
        if (!$result['success']) {
            throw new Exception($result['error']);
        }
        
        $this->board = $result['board'];
        array_splice($this->dice, $diceIndex, 1);
        
        if (PlakotoLogic::hasWon($this->board, $playerNum)) {
            $this->status = 'finished';
            $this->winner = $playerId;
        }
        else if (PlakotoLogic::checkDeadlock($this->board)) {
            $this->status = 'deadlock';
            $this->deadlockReason = "Both players' mothers are pinned";
        }
        else if (empty($this->dice)) {
            $this->switchTurn();
        }
        
        $this->save();
        return $result;
    }
    
    private function save() {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            UPDATE games 
            SET board_state = ?, dice = ?, current_turn = ?, 
                status = ?, winner = ?, deadlock_reason = ?
            WHERE id = ?
        ");
        $stmt->execute([
            json_encode($this->board),
            empty($this->dice) ? null : json_encode($this->dice),
            $this->currentTurn,
            $this->status,
            $this->winner,
            $this->deadlockReason,
            $this->gameId
        ]);
    }
    
    public function getState() {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("SELECT username FROM players WHERE id = ?");
        $stmt->execute([$this->player1Id]);
        $p1 = $stmt->fetch();
        
        $p2 = null;
        if ($this->player2Id) {
            $stmt->execute([$this->player2Id]);
            $p2 = $stmt->fetch();
        }
        
        return [
            'gameId' => $this->gameId,
            'players' => [
                'player1' => ['playerId' => $this->player1Id, 'username' => $p1['username']],
                'player2' => $p2 ? ['playerId' => $this->player2Id, 'username' => $p2['username']] : null
            ],
            'currentTurn' => $this->currentTurn,
            'board' => $this->board,
            'dice' => $this->dice,
            'waitingForOpponent' => $this->status === 'waiting',
            'gameOver' => $this->status === 'finished',
            'deadlock' => $this->status === 'deadlock',
            'winner' => $this->winner,
            'deadlockReason' => $this->deadlockReason
        ];
    }
    
    private function isPlayerTurn($playerId) {
        return ($this->currentTurn === 'player1') ? 
            $playerId === $this->player1Id : 
            $playerId === $this->player2Id;
    }
    
    private function getPlayerNumber($playerId) {
        return ($playerId === $this->player1Id) ? 1 : 2;
    }
    
    private function switchTurn() {
        $this->currentTurn = ($this->currentTurn === 'player1') ? 'player2' : 'player1';
    }
    
    public function passTurn() {
        $this->dice = [];
        $this->switchTurn();
        $this->save();
    }
    
    private static function createInitialBoard() {
        $board = [];
        for ($i = 0; $i <= 24; $i++) {
            $board[$i] = [
                'checkers' => [],
                'pinnedBy' => null,
                'owner' => null
            ];
        }
        
        for ($i = 0; $i < 15; $i++) {
            $board[1]['checkers'][] = ['player' => 'player1', 'pinned' => false];
        }
        
        for ($i = 0; $i < 15; $i++) {
            $board[24]['checkers'][] = ['player' => 'player2', 'pinned' => false];
        }
        
        return $board;
    }
    
    private static function generateUUID() {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

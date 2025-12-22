<?php

require_once __DIR__ . '/../database/config.php';

class DatabasePlayer {
    
    public static function login($username) {
        $pdo = getDB();
        
        $stmt = $pdo->prepare("SELECT id, username FROM players WHERE username = ?");
        $stmt->execute([$username]);
        $player = $stmt->fetch();
        
        if ($player) {
            return [
                'playerId' => $player['id'],
                'username' => $player['username']
            ];
        }
        
        $playerId = self::generateUUID();
        $stmt = $pdo->prepare("INSERT INTO players (id, username) VALUES (?, ?)");
        $stmt->execute([$playerId, $username]);
        
        return [
            'playerId' => $playerId,
            'username' => $username
        ];
    }
    
    public static function getById($playerId) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id, username FROM players WHERE id = ?");
        $stmt->execute([$playerId]);
        $player = $stmt->fetch();
        
        if (!$player) {
            return null;
        }
        
        return [
            'playerId' => $player['id'],
            'username' => $player['username']
        ];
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

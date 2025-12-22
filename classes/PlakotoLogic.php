<?php

class PlakotoLogic {
    
    public static function rollDice() {
        $die1 = rand(1, 6);
        $die2 = rand(1, 6);
        
        if ($die1 === $die2) {
            return [$die1, $die1, $die1, $die1];
        }
        
        return [$die1, $die2];
    }

    public static function getDirection($player) {
        return $player === 'player1' ? 1 : -1;
    }

    public static function getHomeBoard($player) {
        return $player === 'player1' ? [19, 20, 21, 22, 23, 24] : [1, 2, 3, 4, 5, 6];
    }

    public static function hasPinnedCheckers(&$board, $player) {
        for ($point = 1; $point <= 24; $point++) {
            foreach ($board[$point]['checkers'] as $checker) {
                if ($checker['player'] === $player && $checker['pinned']) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function allCheckersInHome(&$board, $player) {
        $homeBoard = self::getHomeBoard($player);
        
        for ($point = 1; $point <= 24; $point++) {
            if (!in_array($point, $homeBoard)) {
                $count = 0;
                foreach ($board[$point]['checkers'] as $checker) {
                    if ($checker['player'] === $player) {
                        $count++;
                    }
                }
                if ($count > 0) {
                    return false;
                }
            }
        }
        
        return true;
    }

    public static function isValidMove(&$game, $fromPoint, $diceValue, $player) {
        $board = &$game->board;
        $direction = self::getDirection($player);
        $toPoint = $fromPoint + ($diceValue * $direction);

        $hasMovableChecker = false;
        
        foreach ($board[$fromPoint]['checkers'] as $checker) {
            if ($checker['player'] === $player && !$checker['pinned']) {
                $hasMovableChecker = true;
                break;
            }
        }
        
        if (!$hasMovableChecker) {
            return ['valid' => false, 'reason' => 'No movable checker at source point'];
        }

        if ($toPoint < 1 || $toPoint > 24) {
            if (!self::allCheckersInHome($board, $player)) {
                return ['valid' => false, 'reason' => 'Cannot bear off - not all checkers in home board'];
            }
            
            if (self::hasPinnedCheckers($board, $player)) {
                return ['valid' => false, 'reason' => 'Cannot bear off while opponent has pinned your checkers'];
            }
            
            if (($player === 'player1' && $toPoint > 24) || ($player === 'player2' && $toPoint < 1)) {
                return ['valid' => true, 'bearingOff' => true];
            }
            
            $homeBoard = self::getHomeBoard($player);
            $direction = self::getDirection($player);
            
            foreach ($homeBoard as $point) {
                $isFurther = ($player === 'player1' && $point < $fromPoint) || 
                             ($player === 'player2' && $point > $fromPoint);
                
                if ($isFurther) {
                    $count = 0;
                    foreach ($board[$point]['checkers'] as $checker) {
                        if ($checker['player'] === $player) {
                            $count++;
                        }
                    }
                    if ($count > 0) {
                        return ['valid' => false, 'reason' => 'Must use exact number or move from furthest point'];
                    }
                }
            }
            
            return ['valid' => true, 'bearingOff' => true];
        }

        $opponentCount = 0;
        $unpinnedOpponentCount = 0;
        $hasUnpinnedOpponent = false;
        $myCheckersAtDest = 0;
        $opponentPinnedAtDest = false;
        
        foreach ($board[$toPoint]['checkers'] as $checker) {
            if ($checker['player'] === $player) {
                $myCheckersAtDest++;
            } elseif ($checker['player'] !== $player) {
                $opponentCount++;
                if (!$checker['pinned']) {
                    $unpinnedOpponentCount++;
                    $hasUnpinnedOpponent = true;
                } else {
                    $opponentPinnedAtDest = true;
                }
            }
        }
        
        if ($board[$toPoint]['pinnedBy'] !== null && $board[$toPoint]['pinnedBy'] !== $player) {
            return ['valid' => false, 'reason' => 'Point is blocked - opponent has pinned your checker there'];
        }
        
        if ($opponentPinnedAtDest && $myCheckersAtDest > 0) {
        }
        
        if ($unpinnedOpponentCount > 1) {
            return ['valid' => false, 'reason' => 'Cannot move to point with multiple opponent checkers'];
        }

        if ($unpinnedOpponentCount === 1) {
            $myPinnedHere = false;
            foreach ($board[$toPoint]['checkers'] as $checker) {
                if ($checker['player'] === $player && $checker['pinned']) {
                    $myPinnedHere = true;
                    break;
                }
            }
            if ($myPinnedHere) {
                return ['valid' => false, 'reason' => 'Cannot pin opponent where they have pinned you'];
            }
            return ['valid' => true, 'pinning' => true];
        }

        return ['valid' => true];
    }

    public static function getAvailableMoves(&$board, $playerNum, $dice) {
        $player = 'player' . $playerNum;
        $tempGame = new stdClass();
        $tempGame->board = $board;
        $tempGame->dice = $dice;
        return self::getAllPossibleMoves($tempGame, $player);
    }

    public static function getAllPossibleMoves(&$game, $player) {
        $board = &$game->board;
        $dice = $game->dice;
        $moves = [];

        for ($point = 1; $point <= 24; $point++) {
            $hasMovableChecker = false;
            foreach ($board[$point]['checkers'] as $checker) {
                if ($checker['player'] === $player && !$checker['pinned']) {
                    $hasMovableChecker = true;
                    break;
                }
            }
            
            if ($hasMovableChecker) {
                foreach ($dice as $dieValue) {
                    $validation = self::isValidMove($game, $point, $dieValue, $player);
                    if ($validation['valid']) {
                        $moves[] = array_merge(['from' => $point, 'diceValue' => $dieValue], $validation);
                    }
                }
            }
        }

        return $moves;
    }

    public static function executeMove(&$game, $fromPoint, $diceValue, $player) {
        $board = &$game->board;
        $direction = self::getDirection($player);
        $toPoint = $fromPoint + ($diceValue * $direction);

        $validation = self::isValidMove($game, $fromPoint, $diceValue, $player);
        if (!$validation['valid']) {
            throw new Exception($validation['reason']);
        }

        $checkerIndex = -1;
        foreach ($board[$fromPoint]['checkers'] as $index => $checker) {
            if ($checker['player'] === $player && !$checker['pinned']) {
                $checkerIndex = $index;
                break;
            }
        }
        
        if ($checkerIndex === -1) {
            throw new Exception('No movable checker found');
        }
        
        $checker = $board[$fromPoint]['checkers'][$checkerIndex];
        array_splice($board[$fromPoint]['checkers'], $checkerIndex, 1);
        
        $remainingMyCheckers = 0;
        foreach ($board[$fromPoint]['checkers'] as $remainingChecker) {
            if ($remainingChecker['player'] === $player) {
                $remainingMyCheckers++;
            }
        }
        
        if ($remainingMyCheckers === 0) {
            foreach ($board[$fromPoint]['checkers'] as &$unpinChecker) {
                if ($unpinChecker['pinned']) {
                    $unpinChecker['pinned'] = false;
                }
            }
            unset($unpinChecker);
            $board[$fromPoint]['pinnedBy'] = null;
            $board[$fromPoint]['owner'] = null;
        }

        if (isset($validation['bearingOff']) && $validation['bearingOff']) {
            return ['bearingOff' => true, 'pinned' => null];
        }

        $board[$toPoint]['checkers'][] = $checker;

        if (isset($validation['pinning']) && $validation['pinning']) {
            foreach ($board[$toPoint]['checkers'] as &$destChecker) {
                if ($destChecker['player'] !== $player && !$destChecker['pinned']) {
                    $destChecker['pinned'] = true;
                    $board[$toPoint]['pinnedBy'] = $player;
                    $board[$toPoint]['owner'] = $player;
                    return ['pinned' => $destChecker['player']];
                }
            }
        }

        return ['pinned' => null];
    }

    public static function removeDie(&$dice, $value) {
        $index = array_search($value, $dice);
        if ($index !== false) {
            array_splice($dice, $index, 1);
        }
    }

    public static function checkWin(&$board, $player) {
        $checkersOnBoard = 0;
        
        for ($point = 1; $point <= 24; $point++) {
            foreach ($board[$point]['checkers'] as $checker) {
                if ($checker['player'] === $player) {
                    $checkersOnBoard++;
                }
            }
        }

        return $checkersOnBoard === 0;
    }
    
    public static function hasWon(&$board, $playerNum) {
        $player = ($playerNum === 1) ? 'player1' : 'player2';
        return self::checkWin($board, $player);
    }
    
    public static function makeMove(&$board, $playerNum, $from, $diceValue) {
        $player = ($playerNum === 1) ? 'player1' : 'player2';
        
        $tempGame = new stdClass();
        $tempGame->board = $board;
        
        try {
            $result = self::executeMove($tempGame, $from, $diceValue, $player);
            $board = $tempGame->board;
            return ['success' => true, 'board' => $board];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public static function checkDeadlock($boardOrGame, $player = null) {
        if (is_array($boardOrGame)) {
            $board = $boardOrGame;
            
            $player1MotherPinned = self::isMotherPinned($board, 'player1');
            $player2MotherPinned = self::isMotherPinned($board, 'player2');
            
            return ($player1MotherPinned && $player2MotherPinned);
        }
        
        $game = $boardOrGame;
        
        if (!empty($game->dice)) {
            $possibleMoves = self::getAllPossibleMoves($game, $player);
            if (empty($possibleMoves)) {
                return true;
            }
        }
        
        $player1MotherPinned = self::isMotherPinned($game->board, 'player1');
        $player2MotherPinned = self::isMotherPinned($game->board, 'player2');
        
        return ($player1MotherPinned && $player2MotherPinned);
    }
    
    public static function isMotherPinned(&$board, $player) {
        $motherPoint = $player === 'player1' ? 1 : 24;
        
        foreach ($board[$motherPoint]['checkers'] as $checker) {
            if ($checker['player'] === $player && $checker['pinned']) {
                return true;
            }
        }
        
        return false;
    }

    public static function forcedPass(&$game) {
        $game->dice = [];
        $game->availableMoves = [];
        $game->switchTurn();
    }

    public static function countBorneOff(&$board, $player) {
        $onBoard = 0;
        for ($point = 1; $point <= 24; $point++) {
            foreach ($board[$point]['checkers'] as $checker) {
                if ($checker['player'] === $player) {
                    $onBoard++;
                }
            }
        }
        return 15 - $onBoard;
    }
}

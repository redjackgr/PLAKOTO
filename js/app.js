// Global state
let currentPlayerId = null;
let currentGameId = null;
let currentUsername = null;
let currentGameState = null;
let validMoves = [];
let selectedChecker = null;

// Αυτόματη ανίχνευση του URL του server
// Αφαιρεί το τελευταίο αρχείο (π.χ. index.html) από το path
const API_URL = window.location.origin + window.location.pathname.replace(/\/[^\/]*\.[^\/]*$/, '').replace(/\/$/, '');

// Utility functions
function showMessage(message, type) {
    type = type || 'info';
    const messageArea = $('#messageArea');
    const timestamp = new Date().toLocaleTimeString();
    
    let cssClass = 'status-message';
    if (type === 'error') cssClass = 'error-message';
    if (type === 'success') cssClass = 'success-message';
    
    const msgHtml = '<div class="' + cssClass + '">' +
                   '<strong>[' + timestamp + ']</strong> ' + message +
                   '</div>';
    
    messageArea.prepend(msgHtml);
    
    // Keep only last 10 messages
    messageArea.children().slice(10).remove();
}

// Authentication
function login() {
    const username = $('#username').val().trim();
    if (!username) {
        showMessage('Please enter a username', 'error');
        return;
    }

    $.ajax({
        url: API_URL + '/api/auth/login',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ username: username }),
        success: function(data) {
            if (data.success) {
                currentPlayerId = data.playerId;
                currentUsername = data.username;
                
                $('#currentUsername').text(currentUsername);
                $('#currentPlayerId').text(currentPlayerId);
                $('#authInfo').removeClass('hidden');
                
                // Hide login panel and show game controls panel
                $('#loginPanel').addClass('hidden');
                $('#gameControlsPanel').removeClass('hidden');
                $('#gameSetupSection').removeClass('hidden');
                
                showMessage('Welcome, ' + currentUsername + '!', 'success');
                loadCurrentGame();
            } else {
                showMessage(data.error, 'error');
            }
        },
        error: function(xhr) {
            const error = xhr.responseJSON || { error: 'Network error' };
            showMessage(error.error, 'error');
        }
    });
}

// Start new game
function startNewGame() {
    if (!currentPlayerId) {
        showMessage('Please login first', 'error');
        return;
    }

    $.ajax({
        url: API_URL + '/api/game/start',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ playerId: currentPlayerId }),
        success: function(data) {
            if (data.success) {
                currentGameId = data.gameId;
                showMessage(data.message, 'success');
                displayGameState(data.gameState);
            } else {
                showMessage(data.error, 'error');
            }
        },
        error: function(xhr) {
            const error = xhr.responseJSON || { error: 'Network error' };
            showMessage(error.error, 'error');
        }
    });
}

// Load waiting games
function loadWaitingGames() {
    $.ajax({
        url: API_URL + '/api/game/waiting',
        method: 'GET',
        success: function(data) {
            if (data.success) {
                const section = $('#waitingGamesSection');
                const list = $('#waitingGamesList');
                
                if (data.games.length === 0) {
                    list.html('<div class="info-box">No games waiting for opponent</div>');
                } else {
                    let html = '';
                    data.games.forEach(function(game) {
                        html += '<div class="game-item" onclick="joinGame(\'' + game.gameId + '\')">' +
                               '<strong>' + game.player1 + '</strong><br>' +
                               '<small>' + new Date(game.createdAt).toLocaleString() + '</small>' +
                               '</div>';
                    });
                    list.html(html);
                }
                
                section.removeClass('hidden');
            } else {
                showMessage(data.error, 'error');
            }
        },
        error: function(xhr) {
            const error = xhr.responseJSON || { error: 'Network error' };
            showMessage(error.error, 'error');
        }
    });
}

// Join game
function joinGame(gameId) {
    if (!currentPlayerId) {
        showMessage('Please login first', 'error');
        return;
    }

    $.ajax({
        url: API_URL + '/api/game/join',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ playerId: currentPlayerId, gameId: gameId }),
        success: function(data) {
            if (data.success) {
                currentGameId = data.gameId;
                showMessage(data.message, 'success');
                displayGameState(data.gameState);
                $('#waitingGamesSection').addClass('hidden');
            } else {
                showMessage(data.error, 'error');
            }
        },
        error: function(xhr) {
            const error = xhr.responseJSON || { error: 'Network error' };
            showMessage(error.error, 'error');
        }
    });
}

// Load current game
function loadCurrentGame() {
    if (!currentPlayerId) return;

    $.ajax({
        url: API_URL + '/api/game/player/' + currentPlayerId,
        method: 'GET',
        success: function(data) {
            if (data.success && data.game) {
                currentGameId = data.game.gameId;
                displayGameState(data.game);
                showMessage('Loaded your current game', 'success');
            }
        },
        error: function() {
            // Silent fail
        }
    });
}

// Refresh game state
function refreshGameState(silent) {
    silent = silent || false;
    if (!currentGameId) {
        if (!silent) {
            showMessage('No active game', 'error');
        }
        return;
    }

    $.ajax({
        url: API_URL + '/api/game/state/' + currentGameId,
        method: 'GET',
        success: function(data) {
            if (data.success) {
                displayGameState(data.gameState);
                if (!silent) {
                    showMessage('Game state refreshed', 'success');
                }
            } else {
                if (!silent) {
                    showMessage(data.error, 'error');
                }
            }
        },
        error: function(xhr) {
            if (!silent) {
                const error = xhr.responseJSON || { error: 'Network error' };
                showMessage(error.error, 'error');
            }
        }
    });
}

// Leave game
function leaveGame() {
    if (!currentGameId) {
        showMessage('No active game to leave', 'error');
        return;
    }
    
    if (confirm('Are you sure you want to leave this game? The game will end.')) {
        currentGameId = null;
        currentGameState = null;
        validMoves = [];
        selectedChecker = null;
        
        // Reset dice display and button
        $('#diceDisplay').html('<div class="info-value">Roll dice to start</div>');
        $('#rollDiceBtn').prop('disabled', false);
        
        // Hide game sections
        $('#gameBoard').addClass('hidden');
        $('#gameInfoSection').addClass('hidden');
        $('#gameControlsSection').addClass('hidden');
        $('#leaveGameSection').addClass('hidden');
        $('#movesSection').addClass('hidden');
        
        // Show Game Setup
        $('#gameSetupSection').removeClass('hidden');
        
        showMessage('You have left the game', 'success');
    }
}

// Roll dice
function rollDice() {
    if (!currentGameId || !currentPlayerId) {
        showMessage('No active game', 'error');
        return;
    }

    $.ajax({
        url: API_URL + '/api/game/rollDice',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ playerId: currentPlayerId, gameId: currentGameId }),
        success: function(data) {
            if (data.success) {
                showMessage(data.message, 'success');
                displayGameState(data.gameState);
                
                if (data.availableMoves && data.availableMoves.length > 0) {
                    displayAvailableMoves(data.availableMoves);
                }
            } else {
                showMessage(data.error, 'error');
            }
        },
        error: function(xhr) {
            const error = xhr.responseJSON || { error: 'Network error' };
            showMessage(error.error, 'error');
        }
    });
}

// Make move
function makeMove(from, diceUsed) {
    if (!currentGameId || !currentPlayerId) {
        showMessage('No active game', 'error');
        return;
    }

    $.ajax({
        url: API_URL + '/api/game/move',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            playerId: currentPlayerId,
            gameId: currentGameId,
            from: from,
            diceUsed: diceUsed
        }),
        success: function(data) {
            if (data.success) {
                showMessage(data.message, 'success');
                displayGameState(data.gameState);
                
                if (data.availableMoves && data.availableMoves.length > 0) {
                    displayAvailableMoves(data.availableMoves);
                } else {
                    $('#movesSection').addClass('hidden');
                    validMoves = [];
                }
            } else {
                showMessage(data.error, 'error');
            }
        },
        error: function(xhr) {
            const error = xhr.responseJSON || { error: 'Network error' };
            showMessage(error.error, 'error');
        }
    });
}

// Display game state
function displayGameState(gameState) {
    currentGameState = gameState;
    
    // Show board and info sections
    $('#gameBoard').removeClass('hidden');
    $('#gameInfoSection').removeClass('hidden');
    $('#gameControlsSection').removeClass('hidden');
    
    // Hide Game Setup and show Leave Game when in active game
    $('#gameSetupSection').addClass('hidden');
    $('#leaveGameSection').removeClass('hidden');
    
    // Update game info
    $('#player1Display').text(gameState.players.player1.username);
    $('#player2Display').text(gameState.players.player2 ? gameState.players.player2.username : 'Waiting...');
    
    // Update status
    let status = 'In Progress';
    if (gameState.waitingForOpponent) status = 'Waiting for opponent';
    if (gameState.gameOver) status = 'Game Over - Winner: ' + gameState.winner;
    if (gameState.deadlock) status = 'Deadlock: ' + gameState.deadlockReason;
    $('#statusDisplay').text(status);
    
    // Update turn indicator
    const isMyTurn = (gameState.currentTurn === 'player1' && 
                     gameState.players.player1.playerId === currentPlayerId) ||
                    (gameState.currentTurn === 'player2' && 
                     gameState.players.player2 && gameState.players.player2.playerId === currentPlayerId);
    
    let turnText = '';
    if (gameState.waitingForOpponent) {
        turnText = 'Waiting for opponent to join...';
    } else if (isMyTurn) {
        turnText = '🎲 YOUR TURN!';
        $('#turnIndicator').addClass('your-turn');
    } else {
        const opponentName = gameState.currentTurn === 'player1' ? 
            gameState.players.player1.username : 
            gameState.players.player2.username;
        turnText = opponentName + "'s turn";
        $('#turnIndicator').removeClass('your-turn');
    }
    $('#turnIndicator').text(turnText);
    
    // Update dice display
    if (gameState.dice && gameState.dice.length > 0) {
        renderDice(gameState.dice);
    } else {
        $('#diceDisplay').html('<div class="info-value">Not rolled yet</div>');
    }
    
    // Enable/disable roll button
    $('#rollDiceBtn').prop('disabled', !isMyTurn || gameState.dice.length > 0 || 
                           gameState.gameOver || gameState.waitingForOpponent);
    
    // Render the board
    renderBoard(gameState.board);
}

// Render dice
function renderDice(dice) {
    let html = '';
    dice.forEach(function(value) {
        let dots = '';
        for (let i = 0; i < value; i++) {
            dots += '<span class="dot"></span>';
        }
        html += '<div class="die die-' + value + '">' + dots + '</div>';
    });
    $('#diceDisplay').html(html);
}

// Render backgammon board
function renderBoard(board) {
    // Clear existing board
    $('#topRight, #bottomRight, #topLeft, #bottomLeft, #bar, #boreOff1, #boreOff2').empty();
    
    // Add labels back to bore-off areas
    $('#boreOff1').append('<span class="bore-off-label">HOME P1</span>');
    $('#boreOff2').append('<span class="bore-off-label">HOME P2</span>');
    $('#bar').append('<span style="color: #d4af37; font-size: 0.8em; writing-mode: vertical-rl;">BAR</span>');
    
    // Render points 24-19 (top right)
    for (let i = 24; i >= 19; i--) {
        renderPoint(i, 'topRight', 'top', (i % 2 === 0) ? 'tan' : 'dark');
    }
    
    // Render points 18-13 (top left)
    for (let i = 18; i >= 13; i--) {
        renderPoint(i, 'topLeft', 'top', (i % 2 === 0) ? 'tan' : 'dark');
    }
    
    // Render points 1-6 (bottom right)
    for (let i = 1; i <= 6; i++) {
        renderPoint(i, 'bottomRight', 'bottom', (i % 2 === 0) ? 'tan' : 'dark');
    }
    
    // Render points 7-12 (bottom left)
    for (let i = 7; i <= 12; i++) {
        renderPoint(i, 'bottomLeft', 'bottom', (i % 2 === 0) ? 'tan' : 'dark');
    }
    
    // Render checkers on each point
    for (let pointNum = 1; pointNum <= 24; pointNum++) {
        renderCheckers(pointNum, board[pointNum]);
    }
}

// Render a single point (triangle)
function renderPoint(pointNum, container, position, color) {
    const point = $('<div>')
        .addClass('point')
        .addClass(position)
        .addClass(color)
        .attr('data-point', pointNum)
        .attr('id', 'point-' + pointNum);
    
    // Add triangle
    point.append($('<div>').addClass('point-triangle'));
    
    // Add point number
    point.append($('<div>').addClass('point-number').text(pointNum));
    
    $('#' + container).append(point);
}

// Render checkers on a point
function renderCheckers(pointNum, pointData) {
    const point = $('#point-' + pointNum);
    const checkers = pointData.checkers;
    
    if (checkers.length === 0) return;
    
    // Show max 5 checkers visually, with a count if more
    const maxVisible = 5;
    for (let i = 0; i < Math.min(checkers.length, maxVisible); i++) {
        const checker = checkers[i];
        const checkerEl = $('<div>')
            .addClass('checker')
            .addClass(checker.player)
            .attr('data-point', pointNum)
            .attr('data-index', i)
            .attr('data-player', checker.player);
        
        if (checker.pinned) {
            checkerEl.addClass('pinned');
        }
        
        // Make draggable if it's the current player's turn
        if (currentGameState) {
            const isMyTurn = (currentGameState.currentTurn === 'player1' && 
                             currentGameState.players.player1.playerId === currentPlayerId) ||
                            (currentGameState.currentTurn === 'player2' && 
                             currentGameState.players.player2 && currentGameState.players.player2.playerId === currentPlayerId);
            
            const isMyChecker = (checker.player === 'player1' && 
                                currentGameState.players.player1.playerId === currentPlayerId) ||
                               (checker.player === 'player2' && 
                                currentGameState.players.player2 && currentGameState.players.player2.playerId === currentPlayerId);
            
            if (isMyTurn && isMyChecker && i === 0 && !checker.pinned) {
                checkerEl.draggable({
                    revert: 'invalid',
                    start: function() {
                        $(this).addClass('dragging');
                        highlightValidMoves(pointNum);
                    },
                    stop: function() {
                        $(this).removeClass('dragging');
                        clearHighlights();
                    }
                });
                
                // Also allow click to select
                checkerEl.css('cursor', 'pointer');
                checkerEl.on('click', function() {
                    selectCheckerForMove(pointNum);
                });
            }
        }
        
        point.append(checkerEl);
    }
    
    // Show count if more than maxVisible
    if (checkers.length > maxVisible) {
        const lastChecker = point.find('.checker').last();
        lastChecker.append($('<div>')
            .addClass('checker-count')
            .text(checkers.length));
    }
}

// Highlight valid moves when checker is selected
function highlightValidMoves(fromPoint) {
    if (!currentGameState || !currentGameState.dice || currentGameState.dice.length === 0) {
        return;
    }
    
    clearHighlights();
    
    // For each die value, calculate valid destination
    currentGameState.dice.forEach(function(diceValue) {
        const player = currentGameState.currentTurn;
        let toPoint;
        
        if (player === 'player1') {
            toPoint = fromPoint - diceValue;
        } else {
            toPoint = fromPoint + diceValue;
        }
        
        // Highlight valid destination points
        if (toPoint >= 1 && toPoint <= 24) {
            $('#point-' + toPoint).addClass('valid-move');
            
            // Make droppable
            $('#point-' + toPoint).droppable({
                accept: '.checker',
                drop: function(event, ui) {
                    const from = parseInt(ui.draggable.attr('data-point'));
                    makeMove(from, diceValue);
                }
            });
        }
    });
}

// Clear highlight from points
function clearHighlights() {
    $('.point').removeClass('valid-move');
    $('.point').droppable('destroy');
}

// Select checker for move (click-based alternative to drag)
function selectCheckerForMove(pointNum) {
    if (selectedChecker === pointNum) {
        selectedChecker = null;
        clearHighlights();
        showMessage('Move cancelled', 'info');
    } else {
        selectedChecker = pointNum;
        highlightValidMoves(pointNum);
        showMessage('Click on a highlighted point to move, or click this checker again to cancel', 'info');
        
        // Make highlighted points clickable
        $('.point.valid-move').on('click', function() {
            const toPoint = parseInt($(this).attr('data-point'));
            const player = currentGameState.currentTurn;
            let diceValue;
            
            if (player === 'player1') {
                diceValue = selectedChecker - toPoint;
            } else {
                diceValue = toPoint - selectedChecker;
            }
            
            if (currentGameState.dice.includes(diceValue)) {
                makeMove(selectedChecker, diceValue);
                selectedChecker = null;
                clearHighlights();
            }
        });
    }
}

// Display available moves
function displayAvailableMoves(moves) {
    validMoves = moves;
    const section = $('#movesSection');
    const list = $('#availableMovesList');
    
    let html = '';
    moves.forEach(function(move, idx) {
        html += '<div class="move-option" onclick="executeMove(' + move.from + ',' + move.diceValue + ')">' +
               '<strong>Move ' + (idx + 1) + ':</strong> Point ' + move.from + ' → die ' + move.diceValue;
        
        if (move.bearingOff) html += ' <em>(Bear off)</em>';
        if (move.pinning) html += ' <em>(Pin opponent!)</em>';
        
        html += '</div>';
    });
    list.html(html);
    
    section.removeClass('hidden');
}

// Execute a move from the available moves list
function executeMove(from, diceValue) {
    makeMove(from, diceValue);
}

// Auto-refresh game state
let autoRefreshInterval = null;

function startAutoRefresh() {
    // Clear any existing interval
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
    
    // Auto-refresh every 1 second
    autoRefreshInterval = setInterval(function() {
        if (currentGameId && currentPlayerId) {
            refreshGameState(true); // Silent refresh
        }
    }, 1000);
    
    // Show indicator
    $('#autoRefreshIndicator').fadeIn();
}

function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
        autoRefreshInterval = null;
    }
    
    // Hide indicator
    $('#autoRefreshIndicator').fadeOut();
}

// Initialize on page load
$(document).ready(function() {
    showMessage('Welcome to Plakoto! Please login to start playing.', 'info');
    
    // Allow Enter key to login
    $('#username').keypress(function(e) {
        if (e.which === 13) {
            login();
        }
    });
    
    // Start auto-refresh
    startAutoRefresh();
});

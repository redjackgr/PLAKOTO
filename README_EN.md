# 🎲 Plakoto (Web)

A small web implementation of **Plakoto** (a backgammon variant) using **PHP + MySQL** on the backend and **HTML/CSS + jQuery/jQuery UI** on the frontend.

Game rules and state live server-side (PHP). The browser auto-refreshes the game state via polling (~every 1s) so both players stay in sync.

---

## Tech stack

- Frontend: HTML, CSS, JavaScript (jQuery, jQuery UI)
- Backend: PHP (JSON API)
- Database: MySQL (schema + JSON `board_state`)
- Routing: Apache `mod_rewrite` via `.htaccess`

---

## Quick play (how to use it)

1. Open the page and **Login / Register** with a username.
2. Click **Create New Game** (you’ll be in *Waiting for opponent*).
3. From a second browser window/tab (e.g. Incognito), login with a different username.
4. Click **Join Existing Game** to join.
5. On your turn, click **Roll Dice**.
6. Make moves either:
   - with **drag & drop** (drag the top checker from a point), or
   - by clicking a checker and then clicking a highlighted destination.

Gameplay notes (as implemented here):
- Valid moves are computed server-side and returned as “Available Moves”.
- Pinning is supported (locking an opponent checker).
- If you roll and have no valid moves, the turn may be passed automatically.
- Win condition: **bearing off** all your checkers.

---

## Setup (Windows / XAMPP)

### 1) Prerequisites

- XAMPP (Apache + MySQL) or WAMP/Laragon
- PHP 7.4+ (8.x recommended)
- MySQL 5.7+ / MariaDB 10+

### 2) Put the project under Apache

- With XAMPP, place the project folder under `htdocs`.
  - Example: `C:\xampp\htdocs\plakoto\`

Then open it via:
- `http://localhost/plakoto/`

### 3) Database

The schema is in `database/schema.sql` and creates DB `plakoto` plus the tables:
- `players`
- `games`
- `game_moves`

**Option A (easy):** phpMyAdmin → Import → select `database/schema.sql`.

**Option B (CLI):**
```bash
mysql -u root -p < database/schema.sql
```

### 4) Configure DB connection

DB configuration lives in `database/config.php`.

IMPORTANT: the current config is written for a **unix socket** (Linux path). On Windows/XAMPP you usually want a host/port DSN.

A practical Windows example (indicative):
- `DB_HOST = localhost`
- `DB_PORT = 3306`
- `DB_USER = root`
- `DB_PASS = ''` (or whatever you use)

and a DSN like:

```php
$dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
```

(The project already includes a `getDB()` helper that creates the PDO connection.)

### 5) Apache rewrite (important)

The API endpoints are `/api/...` and are routed via `.htaccess`.

Make sure:
- `mod_rewrite` is enabled
- Apache allows `.htaccess` overrides (`AllowOverride All`) for the project directory

**RewriteBase:** The `.htaccess` currently contains `RewriteBase /~iee2021156/plakoto/` (typical for university hosting).
For local usage you usually need to change it, e.g.:
- If you open it as `http://localhost/plakoto/` → set `RewriteBase /plakoto/`

---

## Run

1. Start Apache + MySQL (XAMPP Control Panel)
2. Open: `http://localhost/<folder-name>/`
3. Login with a username
4. Create / Join a game

---

## API (note)

The frontend (in `js/app.js`) calls JSON endpoints such as:
- `POST /api/auth/login`
- `GET /api/game/waiting`
- `POST /api/game/start`
- `POST /api/game/join`
- `GET /api/game/state/{gameId}`
- `POST /api/game/rollDice`
- `POST /api/game/move`
- `GET /api/game/player/{playerId}`

Routes map to:
- `api/authentication.php`
- `api/thegame.php`

---

## Project structure

- `index.html` → UI
- `js/app.js` → client logic (login, create/join, roll, move, auto-refresh)
- `api/` → PHP JSON API
- `classes/` → DB layer + game logic
- `database/` → DB config + schema
- `css/style.css` → styling

---

## Troubleshooting

- **404 on `/api/...`**: usually `mod_rewrite` / `AllowOverride` / wrong `RewriteBase`.
- **Database connection failed**: check `database/config.php` (credentials + DSN). On Windows, don’t use unix socket.
- **Two players**: open a second browser / Incognito and login with a different username.

---

## Notes

- `board_state` is stored as JSON in the `games` table.
- Auto-refresh uses polling (~1s) to keep both clients synchronized.

---

*This project was created as part of an educational assignment.*

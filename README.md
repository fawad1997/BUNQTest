# Chat Application

RESTful JSON API backend + single-page frontend for a chat application built with **PHP 8.1+**, **Slim 4**, **SQLite**, and **vanilla JavaScript** with **Tailwind CSS**.

Users can create accounts, create/join public chat groups, send messages, and poll for new messages with cursor-based pagination.

---

## Prerequisites

- **PHP 8.1+** with extensions: `pdo_sqlite`, `mbstring`, `json`
- **Composer** ([getcomposer.org](https://getcomposer.org))

## Installation

```bash
# Install dependencies
php composer.phar install

# Create the SQLite database
php composer.phar migrate
```

## Running the Server

```bash
php composer.phar start
# → Server running at http://localhost:8080
```

Or manually:

```bash
php -S localhost:8080 -t public
```

## Running Tests

```bash
php composer.phar test
```

Tests use an **in-memory SQLite** database — no setup required.

---

## Docker Deployment

The application includes Docker configuration for easy deployment. The container bundles **Nginx**, **PHP-FPM**, **Supervisor**, and the full application (backend + frontend + database).

### Prerequisites

- **Docker** and **docker-compose** installed ([Get Docker](https://docs.docker.com/get-docker/))

### Build the Docker Image

```bash
docker-compose build
```

This creates a production-ready image with:
- PHP 8.2 FPM on Alpine Linux
- Nginx web server
- Supervisor process manager
- SQLite database (pre-migrated)
- Composer dependencies (optimized autoloader)

### Run the Container

```bash
# Start in detached mode
docker-compose up -d

# Check container status
docker-compose ps

# View logs
docker-compose logs -f
```

The application will be available at **http://localhost:8000**:
- **Frontend:** `http://localhost:8000/`
- **API:** `http://localhost:8000/users`, `http://localhost:8000/groups`, etc.

### Stop the Container

```bash
docker-compose down
```

To remove the database volume as well:

```bash
docker-compose down -v
```

### Deploying to a Server

1. **Build and push the image to a registry:**

```bash
# Tag the image
docker tag bunqtest-chat-app:latest your-registry.com/chat-app:latest

# Push to registry (Docker Hub, GitHub Container Registry, etc.)
docker push your-registry.com/chat-app:latest
```

2. **On the target server, pull and run:**

```bash
# Pull the image
docker pull your-registry.com/chat-app:latest

# Run the container
docker run -d \
  --name bunq-chat-app \
  -p 8000:80 \
  -v chat-db:/var/www/html/database \
  your-registry.com/chat-app:latest
```

### Docker Configuration Files

- **`Dockerfile`** — Multi-stage build (composer + production)
- **`docker-compose.yml`** — Orchestration with volume for database persistence
- **`docker/nginx.conf`** — Nginx main configuration
- **`docker/default.conf`** — Virtual host (frontend at `/`, API proxied to PHP-FPM)
- **`docker/supervisord.conf`** — Process manager for Nginx + PHP-FPM

### Volume Persistence

The Docker volume `chat-db` persists the SQLite database across container restarts. To back up the database:

```bash
# Copy database from container to host
docker cp bunq-chat-app:/var/www/html/database/database.sqlite ./backup.sqlite
```

---

## Frontend

The frontend is a standalone single-page app in the `frontend/` directory — vanilla JS with Tailwind CSS (CDN), no build step required.

### Serving the frontend

Use any static file server:

```bash
# Using npx (Node.js)
npx serve frontend -l 3000

# Using Python
python -m http.server 3000 --directory frontend

# Or simply open frontend/index.html in a browser
```

Then open **http://localhost:3000** in your browser.

### Configuration

By default the frontend connects to the API at `http://localhost:8080`. To change this, set `window.CHAT_API_URL` before the app loads, or edit the constant in `frontend/js/app.js`.

### Features

- **Account creation** with token reveal + copy
- **Token-based sign-in** for returning users (persisted in localStorage)
- **Group list** with real-time join/leave status and unread badges
- **Chat interface** with message bubbles, auto-scroll, and character counter
- **3-second polling** for new messages with cursor-based `since_id`
- **Sound notifications** via Web Audio API when new messages arrive
- **Unread count** in browser tab title
- **Responsive layout** — sidebar + chat on desktop, slide navigation on mobile

---

## API Reference

All endpoints return JSON. Authenticated endpoints require a `Authorization: Bearer <token>` header.

### Users

| Method | Endpoint     | Auth | Description          |
|--------|-------------|------|----------------------|
| POST   | `/users`    | No   | Create a new user    |
| GET    | `/users/me` | Yes  | Get current user info|

### Groups

| Method | Endpoint              | Auth | Description      |
|--------|----------------------|------|------------------|
| POST   | `/groups`            | Yes  | Create a group   |
| GET    | `/groups`            | Yes  | List all groups  |
| GET    | `/groups/{id}`       | Yes  | Get group detail |
| POST   | `/groups/{id}/join`  | Yes  | Join a group     |
| DELETE | `/groups/{id}/leave` | Yes  | Leave a group    |

### Messages

| Method | Endpoint                  | Auth | Description                      |
|--------|--------------------------|------|----------------------------------|
| POST   | `/groups/{id}/messages`  | Yes  | Send a message (must be member)  |
| GET    | `/groups/{id}/messages`  | Yes  | List messages (must be member)   |

**Query parameters for listing messages:**

| Parameter  | Type    | Description                                    |
|-----------|---------|------------------------------------------------|
| `since_id`| integer | Return only messages with `id > since_id`      |
| `limit`   | integer | Max messages to return (default: 50, max: 200) |

---

## Usage Examples

> **Note for Windows PowerShell users:** Use `Invoke-RestMethod` or call `curl.exe` explicitly. See examples below.

### Create a user

**Bash/Linux:**
```bash
curl -X POST http://localhost:8080/users \
  -H "Content-Type: application/json" \
  -d '{"username": "fawad"}'
```

**PowerShell:**
```powershell
Invoke-RestMethod -Uri http://localhost:8080/users -Method POST -ContentType "application/json" -Body '{"username": "fawad"}'
```

Response (`201 Created`):

```json
{
  "data": {
    "id": 1,
    "username": "fawad",
    "token": "a1b2c3d4-e5f6-7890-abcd-ef1234567890",
    "created_at": "2026-02-16T12:00:00.000Z"
  }
}
```

### Create a group

**Bash/Linux:**
```bash
curl -X POST http://localhost:8080/groups \
  -H "Authorization: Bearer a1b2c3d4-e5f6-7890-abcd-ef1234567890" \
  -H "Content-Type: application/json" \
  -d '{"name": "Developers"}'
```

**PowerShell:**
```powershell
$token = "a1b2c3d4-e5f6-7890-abcd-ef1234567890"
Invoke-RestMethod -Uri http://localhost:8080/groups -Method POST -Headers @{Authorization="Bearer $token"} -ContentType "application/json" -Body '{"name": "Developers"}'
```

### Join a group

**Bash/Linux:**
```bash
curl -X POST http://localhost:8080/groups/1/join \
  -H "Authorization: Bearer <bob-token>"
```

**PowerShell:**
```powershell
Invoke-RestMethod -Uri http://localhost:8080/groups/1/join -Method POST -Headers @{Authorization="Bearer <bob-token>"}
```

### Send a message

**Bash/Linux:**
```bash
curl -X POST http://localhost:8080/groups/1/messages \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"content": "Hello, everyone!"}'
```

**PowerShell:**
```powershell
Invoke-RestMethod -Uri http://localhost:8080/groups/1/messages -Method POST -Headers @{Authorization="Bearer <token>"} -ContentType "application/json" -Body '{"content": "Hello, everyone!"}'
```

### Poll for new messages

**Bash/Linux:**
```bash
# First poll — get all messages
curl http://localhost:8080/groups/1/messages \
  -H "Authorization: Bearer <token>"

# Subsequent polls — only new messages since last seen ID
curl "http://localhost:8080/groups/1/messages?since_id=42" \
  -H "Authorization: Bearer <token>"
```

**PowerShell:**
```powershell
# First poll — get all messages
Invoke-RestMethod -Uri http://localhost:8080/groups/1/messages -Headers @{Authorization="Bearer <token>"}

# Subsequent polls — only new messages since last seen ID
Invoke-RestMethod -Uri "http://localhost:8080/groups/1/messages?since_id=42" -Headers @{Authorization="Bearer <token>"}
```

---

## Project Structure

```
├── public/
│   └── index.php               # API entry point
├── src/
│   ├── Application/            # App bootstrap, DI, routes, middleware, errors
│   ├── Controllers/            # HTTP request handlers (thin)
│   ├── Exceptions/             # Custom exception classes
│   ├── Middleware/              # Auth, CORS & JSON response middleware
│   ├── Repositories/           # Data access layer (PDO/SQLite)
│   └── Services/               # Business logic layer
├── database/
│   ├── schema.sql              # Database schema
│   └── migrate.php             # Migration script
├── frontend/
│   ├── index.html              # SPA shell (Tailwind CSS CDN)
│   ├── css/app.css             # Custom styles
│   └── js/
│       ├── app.js              # Entry point — wires everything
│       ├── api.js              # API client (fetch wrapper)
│       ├── state.js            # Reactive state store
│       ├── views/              # Login, groups sidebar, chat views
│       └── utils/              # Polling manager, notifications
├── tests/
│   ├── TestCase.php            # Base test case with helpers
│   └── Controllers/            # Integration tests
├── composer.json
├── phpunit.xml
└── README.md
```

## Design Decisions

- **Bearer token auth** — Each user gets a UUID v4 token on creation. Simple, secure against enumeration, no login flow needed.
- **Cursor-based pagination** — `since_id` parameter enables efficient polling; new messages are fetched by ID rather than offset, which scales well.
- **Membership enforcement** — Users must join a group before sending or reading messages (403 Forbidden otherwise).
- **Creator auto-join** — Group creators are automatically added as members.
- **WAL mode** — SQLite journal mode set to WAL for concurrent read performance.
- **Prepared statements only** — All queries use parameterised prepared statements to prevent SQL injection.
- **Layered architecture** — Controllers → Services → Repositories with clear separation of concerns.
- **CORS middleware** — Enables cross-origin requests from the separate frontend origin.
- **Vanilla JS frontend** — No build step, ES modules, Tailwind CSS via CDN. Easy to review and serve.

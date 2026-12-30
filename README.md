# PHP 8.2 + Apache + Docker

## Requirements
- Docker Desktop installed and running
- A Google Gemini API key

## Setup
1. Open `.env` and replace `PASTE_YOUR_GEMINI_API_KEY_HERE` with your real Gemini API key.
2. Open a terminal in this project folder.
3. Build and start the container:

   ```bash
   docker compose up -d --build
   ```

4. Open http://localhost:8080

## Useful commands

Stop:
```bash
docker compose down
```

View logs:
```bash
docker compose logs -f
```

Rebuild after changing Dockerfile:
```bash
docker compose up -d --build
```

## Included PHP extensions
- curl
- mbstring
- zip
- gd
- intl
- opcache

The API key is read from the `GEMINI_API_KEY` environment variable. The `.env` file is excluded from the Docker build context and should not be committed to version control.

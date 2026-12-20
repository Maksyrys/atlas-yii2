@echo off
cd /d "%~dp0"
docker compose up --build -d --wait
if errorlevel 1 (
  echo Please start Docker Desktop and check the messages above.
  pause
  exit /b 1
)
start "" http://127.0.0.1:8080/

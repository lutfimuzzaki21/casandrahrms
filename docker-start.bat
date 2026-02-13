@echo off
REM Casandra HRMS - Docker Quick Start Script for Windows

echo ======================================
echo   Casandra HRMS - Docker Setup
echo ======================================
echo.

REM Check if Docker is installed
docker --version >nul 2>&1
if errorlevel 1 (
    echo [X] Docker is not installed. Please install Docker Desktop first.
    echo     Visit: https://docs.docker.com/desktop/install/windows-install/
    exit /b 1
)

REM Check if Docker Compose is installed
docker-compose --version >nul 2>&1
if errorlevel 1 (
    echo [X] Docker Compose is not installed. Please install Docker Compose first.
    exit /b 1
)

echo [OK] Docker and Docker Compose are installed
echo.

REM Setup environment files
if not exist ".env" (
    echo [*] Creating .env file from template...
    copy .env.docker .env >nul
    echo     Please edit .env file with your configuration
    echo.
)

if not exist "backend\.env" (
    echo [*] Backend .env not found. Please create it from backend\env
    echo     copy backend\env backend\.env
    echo     Then edit database configuration to use 'database' as hostname
    echo.
)

REM Build containers
echo [*] Building Docker images...
docker-compose build

REM Start services
echo [*] Starting services...
docker-compose up -d

REM Wait for services
echo.
echo [*] Waiting for services to start...
timeout /t 10 /nobreak >nul

REM Check status
echo.
echo [*] Container Status:
docker-compose ps

echo.
echo ======================================
echo [OK] Docker Setup Complete!
echo ======================================
echo.
echo Access your application:
echo   Frontend: http://localhost:3000
echo   Backend:  http://localhost:8080/api
echo   Database: localhost:3307
echo.
echo Useful commands:
echo   View logs:        docker-compose logs -f
echo   Stop services:    docker-compose down
echo   Restart services: docker-compose restart
echo.
echo For more info, read DOCKER_GUIDE.md
echo.
pause

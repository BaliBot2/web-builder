@echo off
title Web Builder - Stop
cd /d "%~dp0"

echo Stopping Web Builder...
docker compose down

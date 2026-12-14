#!/bin/sh
# Запуск на Linux/macOS
docker compose up -d --build && echo "Админка: http://localhost:8000/admin  API: http://localhost:8000/recipe-api/"

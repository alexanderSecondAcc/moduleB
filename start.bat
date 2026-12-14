@echo off
chcp 65001 >nul
echo Запуск проекта "Кухни мира" (нужен запущенный Docker Desktop)...
docker compose up -d --build
if errorlevel 1 (
  echo Ошибка запуска. Проверьте, что Docker Desktop запущен.
  pause
  exit /b 1
)
echo Ждём, пока поднимется сайт (первый запуск 1-3 минуты)...
:wait
timeout /t 3 >nul
curl -s -o nul http://localhost:8000/up || goto wait
start http://localhost:8000/admin
echo Готово! Админка: http://localhost:8000/admin   API: http://localhost:8000/recipe-api/
pause

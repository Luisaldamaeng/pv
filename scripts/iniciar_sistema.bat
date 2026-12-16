@echo off
title Iniciador del Sistema PV

:: Modo bucle del tunel: se relanza a si misma con --tunel para reconectar sola
if "%~1"=="--tunel" goto bucle_tunel

echo ==============================================
echo   Iniciando Sistema de Punto de Venta (PV)
echo ==============================================

echo [1/3] Iniciando Servidor Apache y MySQL (XAMPP)...
:: Navegamos a la carpeta de XAMPP para usar su ejecutable de inicio
cd /D C:\xampp
start "" /MIN xampp_start.exe

:: Esperamos 2 segundos para dar tiempo a que los servicios arranquen
timeout /t 2 /nobreak > nul

echo [2/3] Iniciando el tunel de tunnl.gg...
echo La URL del tunel se vera en la ventana "Tunel tunnl.gg".
echo Si se pierde la conexion, el tunel se reconecta solo.

:: Clave SSH dedicada para intentar mantener la misma URL si esta registrada en tunnl.gg
if not exist "%USERPROFILE%\.ssh" mkdir "%USERPROFILE%\.ssh"
if not exist "%USERPROFILE%\.ssh\pv_tunnl_ed25519" (
    ssh-keygen -t ed25519 -f "%USERPROFILE%\.ssh\pv_tunnl_ed25519" -N "" -C "pv-tunnl" > nul
)

:: Abrimos el bucle del tunel en una ventana aparte
start "Tunel tunnl.gg" "%~f0" --tunel

:: Esperamos a que el tunel quede conectado
timeout /t 7 /nobreak > nul

echo [3/3] Abriendo el menu en el navegador...
set "TUNNL_CODE="
for /f %%i in ('curl.exe -s -o nul -w "%%{http_code}" https://pure-wave-de8fafa3.tunnl.gg/PV/frontend/menu.html 2^>nul') do set "TUNNL_CODE=%%i"
if "%TUNNL_CODE%"=="200" (
    echo Tunel fijo activo: https://pure-wave-de8fafa3.tunnl.gg/PV/frontend/menu.html
    start https://pure-wave-de8fafa3.tunnl.gg/PV/frontend/menu.html
) else (
    echo Usando URL temporal del tunel ^(revisa la ventana "Tunel tunnl.gg" para copiar el link HTTPS^).
    start http://localhost/PV/frontend/menu.html
)
goto :eof

:bucle_tunel
title Tunel tunnl.gg (reconexion automatica)
echo ==============================================
echo   Tunel tunnl.gg - reconexion automatica
echo   Cierra esta ventana para detener el tunel.
echo ==============================================

:intento_tunel
echo [%date% %time%] Conectando tunel (intentando URL fija)...
ssh -t -i "%USERPROFILE%\.ssh\pv_tunnl_ed25519" -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new -o ConnectTimeout=10 -o ServerAliveInterval=30 -o ServerAliveCountMax=3 -o ExitOnForwardFailure=yes -R 80:localhost:80 stable@proxy.tunnl.gg

if errorlevel 1 (
    echo [%date% %time%] URL fija no disponible ^(requiere registrar la clave SSH en tunnl.gg^).
    echo [%date% %time%] Conectando con URL temporal sin cuenta...
    ssh -t -i "%USERPROFILE%\.ssh\pv_tunnl_ed25519" -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new -o ConnectTimeout=10 -o ServerAliveInterval=30 -o ServerAliveCountMax=3 -o ExitOnForwardFailure=yes -R 80:localhost:80 proxy.tunnl.gg
)

echo [%date% %time%] Tunel caido o cerrado. Reconexion en 5 segundos...
timeout /t 5 /nobreak > nul
goto intento_tunel

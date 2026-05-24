@echo off
title Iniciador del Sistema PV
echo ==============================================
echo   Iniciando Sistema de Punto de Venta (PV)
echo ==============================================

echo [1/3] Iniciando Servidor Apache y MySQL (XAMPP)...
:: Navegamos a la carpeta de XAMPP para usar su ejecutable de inicio
cd /D C:\xampp
start "" /MIN xampp_start.exe

:: Esperamos 2 segundos para dar tiempo a que los servicios arranquen
timeout /t 2 /nobreak > nul

echo [2/3] Abriendo el menu en el navegador...
:: Abrimos la direccion localhost en el navegador por defecto


echo [3/3] Iniciando el tunel de ngrok...
echo Link permanente: https://siphonless-ila-postprandially.ngrok-free.dev/PV/menu.html
:: Ejecutamos ngrok para obtener el link permanente
ngrok http --domain=siphonless-ila-postprandially.ngrok-free.dev 80
start https://siphonless-ila-postprandially.ngrok-free.dev/PV/menu.html

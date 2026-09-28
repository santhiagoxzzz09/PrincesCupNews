@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"
set "PCN_PHP=%~dp0..\..\php\php.exe"
if not exist "%PCN_PHP%" set "PCN_PHP=C:\xampp\php\php.exe"
if not exist "%PCN_PHP%" (
    echo PHP do XAMPP nao encontrado.
    echo Execute tools\administrador.php pelo PHP instalado no seu computador.
    pause
    exit /b 1
)
echo Configuracao LOCAL de administrador
echo Para trocar a senha, informe o mesmo e-mail da conta existente.
echo.
"%PCN_PHP%" tools\administrador.php
pause
endlocal

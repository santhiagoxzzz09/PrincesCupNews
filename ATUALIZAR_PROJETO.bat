@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"
set "PCN_PHP=%~dp0..\..\php\php.exe"
if not exist "%PCN_PHP%" set "PCN_PHP=C:\xampp\php\php.exe"
if not exist "%PCN_PHP%" (
    echo PHP do XAMPP nao encontrado.
    echo Execute tools\atualizar.php pelo PHP instalado no seu computador.
    pause
    exit /b 1
)
echo Atualizacao completa do portal e recuperacao de senha
echo Mantenha o MySQL do XAMPP iniciado. Seus cadastros serao preservados.
echo.
"%PCN_PHP%" tools\atualizar.php
if errorlevel 1 (
    echo A atualizacao falhou. Confira a mensagem acima e a conexao com o banco.
) else (
    echo Atualizacao concluida. Voce pode abrir o portal.
)
pause
endlocal

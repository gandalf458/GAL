@echo off
rem
rem Change the path to php.exe to match your installation
rem GAL requires php 8.0+ with the mbstring extension
rem Relative paths are resolved from the GAL folder; use a full path for programs elsewhere
rem
pushd "%~dp0"
"C:\laragon\bin\php\php-8.5.12-Win32-vs17-x64\php.exe" assembler.php %*
popd

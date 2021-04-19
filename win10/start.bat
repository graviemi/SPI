@echo off
powershell -command "& {Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy Unrestricted -Force}"
powershell -command "& {unblock-file -path '%~dp0\install.ps1'}"
powershell -file "%~dp0\install.ps1"
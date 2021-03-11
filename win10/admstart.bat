@echo off
powershell -command "& {Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy Unrestricted -Force}"
powershell -file "%1"

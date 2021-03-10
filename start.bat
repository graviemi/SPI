@echo off
powershell -command "& {Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy Unrestricted -Force}"
powershell -command "& {unblock-file -path 'bckinst.ps1'}"
powershell -command "& {unblock-file -path 'admtasks.ps1'}"
powershell -file "bckinst.ps1"
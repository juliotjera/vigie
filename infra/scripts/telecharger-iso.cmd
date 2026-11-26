@echo off
rem Telecharge les images de la maquette Vigie, avec reprise automatique apres une coupure.
rem Relancer ce fichier reprend la ou le telechargement s'est arrete.
title Telechargement des ISO Vigie - ne pas fermer
cd /d D:\ISO

:pfsense
echo.
echo === pfSense CE 2.7.2 (548 Mo) ===
"C:\Program Files\Git\ucrt64\bin\curl.exe" --ssl-no-revoke -L -C - --retry 50 --retry-delay 10 --retry-all-errors -o pfSense-CE-2.7.2-RELEASE-amd64.iso.gz https://atxfiles.netgate.com/mirror/downloads/pfSense-CE-2.7.2-RELEASE-amd64.iso.gz
if errorlevel 1 (
    echo Coupure, nouvel essai dans 15 secondes...
    timeout /t 15 /nobreak >nul
    goto pfsense
)

:debian
echo.
echo === Debian 13.8 netinst (758 Mo) ===
"C:\Program Files\Git\ucrt64\bin\curl.exe" --ssl-no-revoke -L -C - --retry 50 --retry-delay 10 --retry-all-errors -o debian-13.8.0-amd64-netinst.iso https://cdimage.debian.org/debian-cd/current/amd64/iso-cd/debian-13.8.0-amd64-netinst.iso
if errorlevel 1 (
    echo Coupure, nouvel essai dans 15 secondes...
    timeout /t 15 /nobreak >nul
    goto debian
)

echo.
echo Les deux fichiers sont telecharges. Cette fenetre peut etre fermee.
pause

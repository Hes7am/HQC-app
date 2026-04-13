@echo off
REM ============================================================
REM HQC Planner — Automatische Herinnering Starter
REM ============================================================
REM Dit bestand instellen in Windows Task Scheduler:
REM   1. Open "Taakplanner" (Task Scheduler) in Windows
REM   2. Klik op "Basistaak maken..."
REM   3. Naam: HQC Planner Herinneringen
REM   4. Trigger: Dagelijks, herhalen elke 1 minuut
REM   5. Actie: Dit .bat bestand uitvoeren
REM ============================================================

REM Pas het pad aan naar jouw PHP installatie
SET PHP_PATH=C:\xampp\php\php.exe

REM Pas het pad aan naar jouw planner_app map
SET APP_PATH=C:\xampp\htdocs\planner_app\run_reminders.php

REM Voer het script uit
"%PHP_PATH%" "%APP_PATH%"

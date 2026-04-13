# 📅 HQC Planner - Bedrijfsplanner

Een moderne bedrijfsplanner voor HQC met admin/medewerker accounts, taakbeheer, email herinneringen en team chat.

---

## 🚀 Installatie

### Vereisten
- PHP 8.0 of hoger
- MySQL 5.7 of hoger
- Webserver (Apache/Nginx) of PHP built-in server

### Stap 1: Database instellen

1. Kopieer de bestanden naar je webserver map (bijv. `htdocs/planner_app/`)
2. Open een terminal en navigeer naar de map
3. Voer het setup script uit:
   ```
   php setup_db.php
   ```
   Dit maakt de database aan en alle gebruikersaccounts.

### Stap 2: Configuratie aanpassen

Open `config.php` en pas de instellingen aan:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Jouw MySQL wachtwoord
define('DB_NAME', 'bedrijfs_planner');

// SMTP (voor email herinneringen)
define('SMTP_HOST', 'smtp.mail.yahoo.com');
define('SMTP_USER', 'jouw@email.com');
define('SMTP_PASS', 'jouw_app_wachtwoord');
```

### Stap 3: Starten

**Met PHP built-in server (voor testen):**
```
php -S localhost:8080
```
Ga dan naar: http://localhost:8080/login.php

**Met Apache/Nginx:**
Zorg dat de map bereikbaar is via je webserver.

---

## 👥 Gebruikersaccounts

### Admin Account
| Gebruikersnaam | Email | Wachtwoord | Rol |
|---|---|---|---|
| akkari | i.akkari@halaloffice.com | akkari20120 | Admin |

### Medewerker Accounts
| Gebruikersnaam | Email | Wachtwoord | Rol |
|---|---|---|---|
| safwan | safwan@halalqualitycontrol.com | safwan20130 | Medewerker |
| ghassan | ghassan@halaloffice.com | ghassan20140 | Medewerker |
| nurita | nurita@halaloffice.com | nurita20150 | Medewerker |
| a.alchaman | a.alchaman@halaloffice.com | a.alchaman20160 | Medewerker |
| laila | laila@halaloffice.com | laila20170 | Medewerker |

---

## ✨ Functies

### Admin (akkari)
- ✅ Taken aanmaken en toewijzen aan medewerkers
- ✅ Herinneringen instellen per taak (email wordt automatisch verstuurd)
- ✅ Alle taken van alle medewerkers bekijken
- ✅ Gebruikers beheren (aanmaken, verwijderen, wachtwoord resetten)
- ✅ Kalenderoverzicht van alle taken
- ✅ Team chat

### Medewerkers
- ✅ Eigen toegewezen taken bekijken
- ✅ Taken markeren als voltooid
- ✅ Email herinneringen ontvangen
- ✅ Team chat
- ✅ Eigen instellingen (email, wachtwoord)

---

## 🔔 Herinneringen

Herinneringen werken **automatisch** - geen handmatige actie nodig!

Hoe het werkt:
1. Admin maakt een taak aan met een herinneringstijdstip
2. De medewerker krijgt direct een email: "Nieuwe taak toegewezen"
3. Op het ingestelde herinneringstijdstip krijgt de medewerker automatisch een email herinnering
4. Dit werkt via achtergrond polling - elke 60 seconden wordt gecontroleerd of er herinneringen verstuurd moeten worden

### Optioneel: Cron Job instellen
Voor betrouwbaardere herinneringen kun je een cron job instellen:
```
* * * * * php /pad/naar/planner_app/send_reminders.php
```

---

## 📁 Bestandsstructuur

```
planner_app/
├── config.php          - Database & SMTP configuratie
├── login.php           - Inlogpagina
├── logout.php          - Uitloggen
├── index.php           - Kalenderoverzicht
├── tasks.php           - Takenbeheer
├── chat.php            - Team chat
├── settings.php        - Accountinstellingen
├── admin_users.php     - Gebruikersbeheer (admin only)
├── send_reminders.php  - Herinneringen versturen
├── check_reminders.php - Automatische herinnering checker
├── unread_count.php    - Chat badge teller
├── style.css           - Moderne CSS styling
├── setup_db.php        - Database setup script
├── database.sql        - SQL schema
├── includes/
│   └── sidebar.php     - Gedeelde navigatie
└── vendor/             - PHPMailer library
```

---

## 🔧 Problemen oplossen

**Database verbinding mislukt:**
- Controleer DB_HOST, DB_USER, DB_PASS in config.php
- Zorg dat MySQL draait

**Herinneringen worden niet verstuurd:**
- Controleer SMTP instellingen in config.php
- Zorg dat het SMTP wachtwoord een "App Password" is (niet je normale wachtwoord)
- Bekijk de logs in de `logs/` map

**Login werkt niet:**
- Voer `php setup_db.php` opnieuw uit om wachtwoorden te resetten

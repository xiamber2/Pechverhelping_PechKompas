# PechKompas 🧭

Pechverhelping-applicatie in PHP + MySQL (OOP). Klanten doen een oproep als ze in panne staan, medewerkers sturen een pechverhelper, en pechverhelpers sluiten het dossier af.

# Online website
https://pechkompas.site.je/login.php

## Lokaal opstarten (XAMPP)

1. Clone deze repo in `C:\xampp\htdocs\`.
2. Start **Apache** en **MySQL** in het XAMPP Control Panel.
3. Voer `database/schema.sql` uit in DBeaver (Alt+X) of importeer het in phpMyAdmin.
4. Kopieer `config.example.php` naar `config.php` en vul je databankgegevens in (lokaal: gebruiker `root`, leeg wachtwoord). `config.php` staat in `.gitignore` en komt nooit in de repo.
5. Open `http://localhost/<mapnaam>/login.php`.

## Testaccounts

| Rol | E-mail | Wachtwoord |
|---|---|---|
| Medewerker (admin) | admin@admin.com | Admin |
| Klant | user@user.com | User |
| Pechverhelper | helper@helper.com | Helper |

## Structuur

```
bootstrap.php            autoloader + sessie
classes/PechKompas/      klassen (namespace = map)
  Interfaces/            interfaces, bv. iSaveable
  Traits/                traits, bv. ValidatesText
ajax/                    AJAX-endpoints, geven JSON terug
js/  css/  Images/       frontend
database/schema.sql      tabellen + testaccounts
```

## Werkwijze

Elk stukje werk start als issue (template), krijgt een eigen branch `naam/issueN`, en komt via een pull request in `main`. Commits volgen conventional commits met `Refs #N` / `Fixes #N` + reflectie. Zie `AGENTS.md`.

## Een AJAX-feature toevoegen

Zo is de live lijst met oproepen gebouwd (zie `admin.php`, `js/admin.js` en `ajax/`). Volg hetzelfde patroon:

1. **Klasse:** zet de databanklogica in een klasse in `classes/PechKompas/`, bv. `Breakdown::getRunning()`. Nooit queries in de pagina of in JavaScript.
2. **Endpoint:** maak een bestand in `ajax/`, bv. `ajax/closeBreakdown.php`. Het laadt `bootstrap.php`, controleert de rol met `User::hasRole()`, roept de klasse aan en geeft altijd JSON terug met `status` en `message`.
3. **JavaScript:** roep het endpoint aan met `fetch()`. Gegevens versturen doe je met `FormData` en `method: 'POST'`. Toon tekst op de pagina met `textContent`, niet met `innerHTML`, zodat XSS niet kan.
4. **Live houden:** moet de pagina vanzelf updaten, gebruik dan `setInterval()` (zie `js/admin.js`).

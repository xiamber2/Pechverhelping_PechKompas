# PechKompas 🧭

Pechverhelping-applicatie in PHP + MySQL (OOP). Klanten doen een oproep als ze in panne staan, medewerkers sturen een pechverhelper, en pechverhelpers sluiten het dossier af.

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

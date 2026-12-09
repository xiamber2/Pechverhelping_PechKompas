# PechKompas 🧭

Pechverhelping-applicatie in PHP + MySQL (OOP). Klanten doen een oproep als ze in panne staan, medewerkers sturen een pechverhelper, en pechverhelpers sluiten het dossier af.

# Online website
https://pechkompas.site.je/login.php

# Team
| First name | Username |
|------------|----------|
|Zeno        | zenovh3|
|Ilyas | denilly2|
|Wolf | WolfVa|
|Xian | xiamber2|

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

## Samenwerken met git

Werk **nooit rechtstreeks op `main`**. `main` is beschermd: alles komt erin via een pull request dat een teamgenoot goedkeurt.

### 1. Starten aan een issue

Zet het issue op het bord op **In progress** en wijs het aan jezelf toe. Maak dan een eigen branch vanaf de nieuwste `main`:

```bash
git switch main
git pull
git switch -c naam/issueN      # bv. zeno/issue9
```

Controleer linksonder in VS Code of je echt op je eigen branch staat voor je begint te typen.

### 2. Tijdens het werken

Commit in kleine stappen. Elke commit verwijst naar het issue:

```bash
git add .
git commit -m "feat: add customer list" -m "Refs #9"
git push                       # de eerste keer: git push -u origin naam/issueN
```

Haal **elke dag** het werk van de anderen binnen, zodat conflicten klein blijven:

```bash
git switch main
git pull
git switch naam/issueN
git merge main
```

### 3. Klaar met een issue

1. Laatste commit met `Fixes #N` en je eigen reflectie (Geleerd, AI hielp, Bijgestuurd, Volgende keer). Zie `AGENTS.md`.
2. `git push` en maak op GitHub een **pull request** naar `main`, met `Fixes #N` in de beschrijving.
3. Kies een teamgenoot als **reviewer**. Die test het en klikt op **Approve**.
4. **Merge** het pull request. Het issue sluit vanzelf.
5. Ruim op:

```bash
git switch main
git pull
git branch -d naam/issueN
```

### Afspraken om conflicten te vermijden

- **CSS:** zet je stijlen onderaan `css/style.css` in een eigen blok, met een commentaar zoals `/* Klantenbeheer (Zeno) */`. Pas geen regels van een ander aan zonder het te vragen.
- **Klassen:** voeg nieuwe methodes onderaan de klasse toe. Herschrijf geen bestaande methodes zonder overleg.
- **Menu:** de links in `header.inc.php` worden door één persoon gemaakt. Vraag het als je een link nodig hebt.
- **Databank:** verander `database/schema.sql` niet zomaar. Zet een wijziging in een eigen bestand in `database/migrations/`, bv. `002_add_accepted_status.sql`, en zeg het in de groep. Na een `git pull` voer je nieuwe migraties uit in DBeaver.
- **Conflict?** VS Code toont `<<<<<<<`, `=======` en `>>>>>>>`. Bij twee nieuwe stukken code is het meestal **Accept Both**. Twijfel je, vraag het aan wie de andere code schreef. Test daarna of inloggen en de oproepen nog werken.

## Een AJAX-feature toevoegen

Zo is de live lijst met oproepen gebouwd (zie `admin.php`, `js/admin.js` en `ajax/`). Volg hetzelfde patroon:

1. **Klasse:** zet de databanklogica in een klasse in `classes/PechKompas/`, bv. `Breakdown::getRunning()`. Nooit queries in de pagina of in JavaScript.
2. **Endpoint:** maak een bestand in `ajax/`, bv. `ajax/closeBreakdown.php`. Het laadt `bootstrap.php`, controleert de rol met `User::hasRole()`, roept de klasse aan en geeft altijd JSON terug met `status` en `message`.
3. **JavaScript:** roep het endpoint aan met `fetch()`. Gegevens versturen doe je met `FormData` en `method: 'POST'`. Toon tekst op de pagina met `textContent`, niet met `innerHTML`, zodat XSS niet kan.
4. **Live houden:** moet de pagina vanzelf updaten, gebruik dan `setInterval()` (zie `js/admin.js`).

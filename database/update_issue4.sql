-- Update voor issue #4: pechverhelper kan een oproep accepteren.
-- Voer dit EENMAAL uit op een databank die al bestaat (lokaal en online).
-- Nieuwe installaties hebben dit niet nodig: schema.sql bevat het al.

USE pechkompas;

-- 1. De status-ENUM krijgt een extra waarde 'accepted'.
--    MODIFY herschrijft de kolom, maar elke bestaande waarde (open, assigned, resolved, cancelled)
--    staat nog steeds in de nieuwe lijst. Daardoor blijft elke bestaande rij gewoon geldig.
--    Laat je een oude waarde weg, dan zou MySQL die rijen leeg maken. Daarom: alleen toevoegen.
ALTER TABLE breakdowns
    MODIFY status ENUM('open','assigned','accepted','resolved','cancelled') NOT NULL DEFAULT 'open';

-- 2. Wanneer heeft de pechverhelper de oproep geaccepteerd? NULL = (nog) niet.
ALTER TABLE breakdowns
    ADD COLUMN accepted_at DATETIME NULL AFTER created_at;

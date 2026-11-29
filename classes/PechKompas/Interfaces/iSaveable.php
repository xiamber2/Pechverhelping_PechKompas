<?php
    namespace PechKompas\Interfaces;

    // Elke klasse die iets nieuws in de databank bewaart, belooft een save()-methode.
    interface iSaveable {
        public function save(): bool;
    }

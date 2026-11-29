<?php
    namespace PechKompas\Traits;

    // Gedeelde validatie voor tekstvelden, zodat User en Breakdown dezelfde regels gebruiken.
    trait ValidatesText {
        protected function cleanText(string $value, string $field, int $max, bool $required = true): string {
            $value = trim($value);
            if ($required && $value === '') {
                throw new \Exception("Vul " . $field . " in.");
            }
            if (strlen($value) > $max) {
                throw new \Exception(ucfirst($field) . " mag maximaal " . $max . " tekens lang zijn.");
            }
            return $value;
        }
    }

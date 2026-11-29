<?php
    spl_autoload_register(function ($class) {
        include_once(__DIR__ . "/classes/" . str_replace('\\', '/', $class) . ".php");
    });

    session_start();

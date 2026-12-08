<?php

function deploymentSettings(): ?array
{
    static $loaded = false;
    static $settings = null;

    if (!$loaded) {
        $file = __DIR__ . '/deployment.php';
        if (is_file($file)) {
            $settings = require $file;
            if (!is_array($settings)) {
                throw new RuntimeException('config/deployment.php must return a settings array.');
            }
        }
        $loaded = true;
    }

    return $settings;
}

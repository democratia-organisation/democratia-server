<?php

namespace Koyok\democratia\Lib;

final class ServiceConfigurationLibrary
{
    public static function Https_Configuration(): void {}

    public static function Dashboard(bool $isInProd): void
    {
        ServiceConfigurationLibrary::AuthentificationPageGeneration();
        if ($isInProd) {
            ServiceConfigurationLibrary::TWOFAAuthentification();
        }
        $page = file_get_contents('/var/www/html/dashboard.html');
        echo $page;
        exit;

    }

    /**
     * Summary of EnvDetermination
     *
     * @return bool[]
     */
    public static function EnvDetermination(): array
    {
        $environement = ServiceConfigurationLibrary::EnvScanning('ENVIRONNEMENT');

        return [$environement == 'developpment', $environement == 'production'];
    }

    public static function EnvScanning(string $nomEnv): string
    {
        return getenv($nomEnv);
    }

    private static function AuthentificationPageGeneration(): void {}

    private static function TWOFAAuthentification(): void {}
}

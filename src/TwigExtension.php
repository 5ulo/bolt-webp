<?php

namespace EnjoyDev\BoltWebp;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Trieda zodpovedná len za registráciu Twig filtrov.
 */
class TwigExtension extends AbstractExtension
{
    private $extension;

    /**
     * Tu Symfony automaticky vloží instanciu hlavnej Extension triedy
     * vďaka konfigurácii, ktorú sme spravili v Extension.php -> registerServices.
     */
    public function __construct(Extension $extension)
    {
        $this->extension = $extension;
    }

    public function getFilters(): array
    {
        return [
            // Keď v šablóne zavoláš |webp_thumbnail, zavolá sa to nad $this->extension
            new TwigFilter('webp_thumbnail', [$this->extension, 'createWebpThumbnail']),
        ];
    }
}
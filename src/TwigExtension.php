<?php

namespace EnjoyDev\BoltWebp;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Twig Extension class responsible for registering the webp_thumbnail filter.
 *
 * This class acts as a bridge between Twig templates and the main
 * Extension logic. It uses Dependency Injection to receive the
 * main Extension instance.
 */
class TwigExtension extends AbstractExtension
{
    private Extension $extension;

    /**
     * Constructor.
     *
     * Symfony automatically injects the main Extension instance here
     * thanks to the configuration in Extension.php -> registerServices.
     *
     * @param Extension $extension The main extension instance containing logic
     */
    public function __construct(Extension $extension)
    {
        $this->extension = $extension;
    }

    /**
     * {@inheritdoc}
     *
     * Returns the list of filters to add to the existing list.
     */
    public function getFilters(): array
    {
        return [
            // Register 'webp_thumbnail' filter pointing to the main Extension method
            new TwigFilter('webp_thumbnail', [$this->extension, 'createWebpThumbnail']),
        ];
    }
}
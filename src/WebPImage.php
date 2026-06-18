<?php

namespace EnjoyDev\BoltWebp;

/**
 * Class representing a generated WebP image.
 *
 * It holds the path, dimensions, and metadata, but can be used as a string
 * for backward compatibility in Twig templates (e.g., src="{{ image }}").
 */
class WebPImage
{
    private string $path;
    private int $width;
    private int $height;
    private ?string $alt;

    public function __construct(string $path, int $width, int $height, ?string $alt = null)
    {
        $this->path = $path;
        $this->width = $width;
        $this->height = $height;
        $this->alt = $alt;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    /**
     * Magic method to allow using the object directly as a string in Twig.
     * Example: src="{{ img }}"
     */
    public function __toString(): string
    {
        return $this->path;
    }
}
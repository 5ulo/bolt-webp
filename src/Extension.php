<?php

namespace EnjoyDev\BoltWebp;

use Bolt\Extension\BaseExtension;
use Bolt\Entity\Field\ImageField;
use Bolt\Entity\FieldTranslation;
use Bolt\Filesystem\Handler\Image;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Bolt WebP Converter Extension
 *
 * Handles the conversion of images to WebP format.
 *
 * @author EnjoyDev
 */
class Extension extends BaseExtension
{
    public function getName(): string
    {
        return 'Bolt WebP Converter';
    }

    public function registerServices(ContainerBuilder $container): void
    {
        $container->register(\EnjoyDev\BoltWebp\TwigExtension::class)
            ->addArgument(new Reference(\EnjoyDev\BoltWebp\Extension::class))
            ->addTag('twig.extension');
    }

    private function getPublicDir(): string
    {
        $cwd = getcwd();
        if (is_dir($cwd . '/files')) {
            return $cwd;
        }

        try {
            $projectDir = $this->getContainer()->getParameter('kernel.project_dir');
            if ($projectDir && is_dir($projectDir . '/public/files')) {
                return $projectDir . '/public';
            }
        } catch (\Exception $e) {
            // Ignore
        }

        if (isset($_SERVER['DOCUMENT_ROOT']) && is_dir($_SERVER['DOCUMENT_ROOT'] . '/files')) {
            return $_SERVER['DOCUMENT_ROOT'];
        }

        $possiblePaths = [
            __DIR__ . '/../../public',
            __DIR__ . '/../../../public',
            realpath(__DIR__ . '/../') . '/public',
        ];

        foreach ($possiblePaths as $path) {
            if (is_dir($path . '/files')) {
                return $path;
            }
        }

        return $cwd;
    }

    private function getImageFromField($field)
    {
        // Handle plain array (e.g. from collection/set fields in slideshow)
        if (is_array($field)) {
            if (isset($field['path'])) {
                return $field['path'];
            }
            if (isset($field['filename'])) {
                return '/files/' . $field['filename'];
            }
            // Return the array itself if it's a valid image array
            if (isset($field['filename']) || isset($field['path'])) {
                return $field;
            }
            return null;
        }

        if ($field instanceof Image) {
            return $field;
        }

        if ($field instanceof ImageField) {
            $value = $field->getValue();

            if (is_array($value)) {
                if (isset($value['path'])) {
                    return $value['path'];
                }
                if (isset($value['filename'])) {
                    return '/files/' . $value['filename'];
                }
            }

            if ($value instanceof Image) {
                return $value;
            }
        }

        if ($field instanceof FieldTranslation) {
            if (method_exists($field, 'getValue')) {
                $value = $field->getValue();
                if (is_array($value)) {
                    if (isset($value['path'])) {
                        return $value['path'];
                    }
                    if (isset($value['filename'])) {
                        return '/files/' . $value['filename'];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Helper to extract Alt/Description text from various Bolt field types.
     */
    private function getImageMeta($field): ?string
    {
        $alt = null;

        // Handle plain array (e.g. from collection/set fields in slideshow)
        if (is_array($field)) {
            return $field['alt'] ?? $field['description'] ?? null;
        }

        if ($field instanceof Image) {
            // Bolt Image object might have methods to get description
            if (method_exists($field, 'getDescription')) {
                return $field->getDescription();
            }
        }

        if ($field instanceof ImageField) {
            $value = $field->getValue();
            if (is_array($value)) {
                // Priority to 'alt', fallback to 'description'
                return $value['alt'] ?? $value['description'] ?? null;
            }
        }

        if ($field instanceof FieldTranslation) {
            if (method_exists($field, 'getValue')) {
                $value = $field->getValue();
                if (is_array($value)) {
                    return $value['alt'] ?? $value['description'] ?? null;
                }
            }
        }

        // Fallback if it's an array directly
        if (is_array($field)) {
            return $field['alt'] ?? $field['description'] ?? null;
        }

        return $alt;
    }

    /**
     * Main method callable from Twig: webp_thumbnail
     *
     * @param mixed       $imageField  Image field to convert
     * @param int         $width       Target width
     * @param int         $height      Target height
     * @param string      $fit         Fit mode
     * @param int         $webpQuality WebP quality
     * @param string|null $customDir   Custom output directory
     *
     * @return WebPImage|string Returns WebPImage object or original field on error
     */
    public function createWebpThumbnail($imageField, int $width = 0, int $height = 0, string $fit = 'm', int $webpQuality = 85, ?string $customDir = null)
    {
        $imagePath = $this->getImageFromField($imageField);

        // If we got an array back, it means it was a valid image array
        if (is_array($imageField) && !is_string($imagePath)) {
            // Return the array as-is for compatibility
            return $imageField;
        }

        if (!$imagePath) {
            return $imageField;
        }

        // Extract Alt text
        $alt = $this->getImageMeta($imageField);

        if ($imagePath instanceof Image) {
            try {
                $originalPath = $imagePath->getFullPath();
                return $this->processDirectWebp($originalPath, $width, $height, $fit, $webpQuality, $customDir, $alt);
            } catch (\Exception $e) {
                return $imageField;
            }
        }

        if (is_string($imagePath)) {
            try {
                return $this->processDirectWebp($imagePath, $width, $height, $fit, $webpQuality, $customDir, $alt);
            } catch (\Exception $e) {
                return $imagePath;
            }
        }

        return $imageField;
    }

    /**
     * Processes direct WebP conversion from original image.
     * Returns WebPImage object containing path and dimensions.
     *
     * @param string      $imagePath   Relative path to the original image
     * @param int         $width       Target width
     * @param int         $height      Target height
     * @param string      $fit         Fit mode
     * @param int         $webpQuality WebP quality
     * @param string|null $customDir   Custom output directory
     * @param string|null $alt         Alt text
     *
     * @return WebPImage
     *
     * @throws \Exception If source image not found or conversion fails
     */
    private function processDirectWebp(string $imagePath, int $width, int $height, string $fit, int $webpQuality, ?string $customDir, ?string $alt): WebPImage
    {
        $publicDir = $this->getPublicDir();
        $fullSourcePath = $publicDir . $imagePath;

        if (!file_exists($fullSourcePath)) {
            throw new \Exception("Source image not found: {$fullSourcePath}");
        }

        $imageInfo = getimagesize($fullSourcePath);
        if ($imageInfo === false) {
            throw new \Exception("Failed to get image info: {$fullSourcePath}");
        }

        $sourceWidth = $imageInfo[0];
        $sourceHeight = $imageInfo[1];

        // Calculate dimensions
        if ($width === 0 && $height === 0) {
            $width = 100;
            $height = 100;
            $fit = 'c';
        } elseif ($width === 0) {
            $width = (int) round($sourceWidth * ($height / $sourceHeight));
        } elseif ($height === 0) {
            $height = (int) round($sourceHeight * ($width / $sourceWidth));
        }

        // Generate unique filename
        $pathInfo = pathinfo($imagePath);
        $originalFilename = $pathInfo['filename'];
        $hash = substr(md5($width . 'x' . $height . '_' . $fit . '_' . $webpQuality . '_' . $originalFilename), 0, 8);
        $filename = $originalFilename . '-' . $hash . '.webp';

        // Build output path
        if ($customDir) {
            $customDir = trim($customDir, '/');
            if (strpos($customDir, '/') !== false) {
                $webpPath = '/' . $customDir . '/' . $filename;
            } else {
                $webpPath = '/thumbs/' . $customDir . '/' . $filename;
            }
        } else {
            $webpPath = '/thumbs/' . $width . 'x' . $height . '_' . $fit . '_webp/' . $filename;
        }

        $webpPath = preg_replace('#/+#', '/', $webpPath);
        $fullWebpPath = $publicDir . $webpPath;

        // Check cache or process
        $targetWidth = $width;
        $targetHeight = $height;

        if (file_exists($fullWebpPath)) {
            // File exists, get dimensions to return full object
            $cachedInfo = getimagesize($fullWebpPath);
            if ($cachedInfo) {
                $targetWidth = $cachedInfo[0];
                $targetHeight = $cachedInfo[1];
            }
        } else {
            // Create output directory
            $webpDirPath = dirname($fullWebpPath);
            if (!is_dir($webpDirPath)) {
                mkdir($webpDirPath, 0755, true);
            }

            // Convert to WebP
            $this->convertOriginalToWebp($fullSourcePath, $fullWebpPath, $width, $height, $fit, $webpQuality);
        }

        // Return WebPImage object
        return new WebPImage($webpPath, $targetWidth, $targetHeight, $alt);
    }

    /**
     * Converts original image to WebP with resizing and cropping.
     *
     * @param string $sourcePath Source image path
     * @param string $destPath   Destination WebP path
     * @param int    $width      Target width
     * @param int    $height     Target height
     * @param string $fit        Fit mode
     * @param int    $quality    WebP quality
     *
     * @throws \Exception If conversion fails
     */
    private function convertOriginalToWebp(string $sourcePath, string $destPath, int $width, int $height, string $fit, int $quality): void
    {
        $imageInfo = getimagesize($sourcePath);
        if ($imageInfo === false) {
            throw new \Exception("Failed to get image info: {$sourcePath}");
        }

        $mimeType = $imageInfo['mime'] ?? '';
        $sourceWidth = $imageInfo[0];
        $sourceHeight = $imageInfo[1];

        // Load source image based on MIME type
        $sourceImage = null;
        switch ($mimeType) {
            case 'image/png':
                $sourceImage = imagecreatefrompng($sourcePath);
                if ($sourceImage !== false) {
                    imagepalettetotruecolor($sourceImage);
                    imagealphablending($sourceImage, true);
                    imagesavealpha($sourceImage, true);
                }
                break;
            case 'image/gif':
                $sourceImage = imagecreatefromgif($sourcePath);
                break;
            case 'image/webp':
                $sourceImage = imagecreatefromwebp($sourcePath);
                if ($sourceImage !== false) {
                    imagepalettetotruecolor($sourceImage);
                    imagealphablending($sourceImage, true);
                    imagesavealpha($sourceImage, true);
                }
                break;
            case 'image/jpeg':
            default:
                $sourceImage = imagecreatefromjpeg($sourcePath);
                break;
        }

        if ($sourceImage === false) {
            throw new \Exception("Failed to load image: {$sourcePath}");
        }

        // Calculate fit parameters
        $params = $this->calculateFitParams($sourceWidth, $sourceHeight, $width, $height, $fit);

        // Create destination image
        $destImage = imagecreatetruecolor($params['targetWidth'], $params['targetHeight']);
        if ($destImage === false) {
            throw new \Exception("Failed to create destination image");
        }

        // Enable transparency
        imagealphablending($destImage, false);
        imagesavealpha($destImage, true);

        // Set background
        if ($fit === 'f' || $fit === 'fill') {
            $bgColor = imagecolorallocate($destImage, 255, 255, 255);
            imagefill($destImage, 0, 0, $bgColor);
        } else {
            $transparent = imagecolorallocatealpha($destImage, 0, 0, 0, 127);
            imagefill($destImage, 0, 0, $transparent);
        }

        // Resample image
        $result = imagecopyresampled(
            $destImage, $sourceImage,
            0, 0,
            $params['cropX'], $params['cropY'],
            $params['targetWidth'], $params['targetHeight'],
            $params['cropWidth'], $params['cropHeight']
        );

        if ($result === false) {
            imagedestroy($destImage);
            imagedestroy($sourceImage);
            throw new \Exception("Failed to resample image");
        }

        // Save as WebP
        $success = imagewebp($destImage, $destPath, $quality);

        imagedestroy($destImage);
        imagedestroy($sourceImage);

        if (!$success) {
            throw new \Exception("Failed to convert to WebP: {$destPath}");
        }
    }

    /**
     * Calculates fit parameters for image resizing and cropping.
     *
     * Supported fit modes:
     * - 'c' / 'crop': Crop to exact dimensions
     * - 'n' / 'contain': Fit within bounds, maintain aspect ratio
     * - 'm' / 'max': Fit within bounds, never upscale
     * - 'f' / 'fill': Fill bounds with white background
     * - 's' / 'stretch': Stretch to exact dimensions
     *
     * @param int    $sourceWidth  Source image width
     * @param int    $sourceHeight Source image height
     * @param int    $targetWidth  Target width
     * @param int    $targetHeight Target height
     * @param string $fit          Fit mode
     *
     * @return array{cropX: int, cropY: int, cropWidth: int, cropHeight: int, targetWidth: int, targetHeight: int}
     */
    private function calculateFitParams(int $sourceWidth, int $sourceHeight, int $targetWidth, int $targetHeight, string $fit): array
    {
        $params = [
            'cropX' => 0,
            'cropY' => 0,
            'cropWidth' => $sourceWidth,
            'cropHeight' => $sourceHeight,
            'targetWidth' => $targetWidth,
            'targetHeight' => $targetHeight,
        ];

        switch ($fit) {
            case 'n':
            case 'contain':
            case 'default':
                $ratio = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
                if ($ratio < 1) {
                    $params['targetWidth'] = (int) round($sourceWidth * $ratio);
                    $params['targetHeight'] = (int) round($sourceHeight * $ratio);
                } else {
                    $params['targetWidth'] = $sourceWidth;
                    $params['targetHeight'] = $sourceHeight;
                }
                break;

            case 'm':
            case 'max':
                $ratio = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
                if ($ratio < 1) {
                    $params['targetWidth'] = (int) round($sourceWidth * $ratio);
                    $params['targetHeight'] = (int) round($sourceHeight * $ratio);
                } else {
                    $params['targetWidth'] = $sourceWidth;
                    $params['targetHeight'] = $sourceHeight;
                }
                break;

            case 'f':
            case 'fill':
                $ratio = max($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
                $params['targetWidth'] = (int) round($sourceWidth * $ratio);
                $params['targetHeight'] = (int) round($sourceHeight * $ratio);
                break;

            case 's':
            case 'stretch':
                // No changes - use exact dimensions
                break;

            case 'c':
            case 'crop':
            default:
                $sourceRatio = $sourceWidth / $sourceHeight;
                $targetRatio = $targetWidth / $targetHeight;

                if ($sourceRatio > $targetRatio) {
                    $params['cropWidth'] = (int) round($sourceHeight * $targetRatio);
                    $params['cropHeight'] = $sourceHeight;
                } else {
                    $params['cropWidth'] = $sourceWidth;
                    $params['cropHeight'] = (int) round($sourceWidth / $targetRatio);
                }
                $params['cropX'] = (int) round(($sourceWidth - $params['cropWidth']) / 2);
                $params['cropY'] = (int) round(($sourceHeight - $params['cropHeight']) / 2);
                break;
        }

        return $params;
    }
}
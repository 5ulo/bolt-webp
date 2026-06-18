
# Bolt WebP Converter

[![Bolt CMS](https://img.shields.io/badge/Bolt%20CMS-6.0-green)](https://boltcms.io)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)](https://php.net)
[![MIT License](https://img.shields.io/badge/License-MIT-yellow)](https://opensource.org/licenses/MIT)

A Bolt CMS extension that automatically converts images to WebP format with customizable thumbnails, fit modes, and quality settings.

## Features

- 🚀 **Direct conversion** – Converts original images directly to WebP (no intermediate compression)
- 📐 **All fit modes** – Supports `crop`, `contain`, `max`, `fill`, and `stretch` modes
- 🔍 **Smart sizing** – Handles width/height parameters intelligently (single dimension, both, or none)
- 🎨 **Transparency support** – Preserves alpha channels for PNG and GIF images
- 📁 **Custom paths** – Define your own output directories
- ⚡ **Caching** – Generates WebP files only once, reuses them on subsequent requests
- 🛡️ **Graceful fallback** – Returns original image if conversion fails

## Requirements

- PHP 7.4 or higher
- Bolt CMS 5.2 or 6.0
- GD extension with WebP support (`php-gd` with `--with-webp`)

## Installation

### 1. Install via Composer

```bash
composer require enjoydev/bolt-webp
```

### 2. Clear the cache

```bash
bin/console cache:clear
```

### 3. Verify installation

```bash
bin/console extensions:list
```

You should see `EnjoyDev\BoltWebp\Extension` in the list.

## Usage

### Basic Usage

```twig
{# Convert with default settings (crop fit, 85% quality) #}
{% set img = record.product_image|webp_thumbnail(1920, 1080) %}

{# Specify fit mode and quality #}
{% set img = record.product_image|webp_thumbnail(1920, 1080, 'c', 85) %}
```

### Fit Modes

| Mode | Parameter | Description |
|------|-----------|-------------|
| Crop (default) | `'c'` | Resizes to fill dimensions and crops excess data |
| Contain | `'n'` or `'contain'` | Fits image within bounds, maintains aspect ratio |
| Max | `'m'` or `'max'` | Fits within bounds without upscaling smaller images |
| Fill | `'f'` or `'fill'` | Fits within bounds, fills empty space with white background |
| Stretch | `'s'` or `'stretch'` | Stretches exactly to dimensions (distorts image) |

```twig
{# Different fit modes examples #}
{% set crop_img = record.image|webp_thumbnail(800, 600, 'c', 85) %}
{% set contain_img = record.image|webp_thumbnail(800, 600, 'n', 85) %}
{% set max_img = record.image|webp_thumbnail(800, 600, 'm', 85) %}
{% set fill_img = record.image|webp_thumbnail(800, 600, 'f', 85) %}
{% set stretch_img = record.image|webp_thumbnail(800, 600, 's', 85) %}
```

### Single Dimension

If you specify only one dimension, the other will be calculated automatically to maintain aspect ratio:

```twig
{# Width only (height calculated automatically) #}
{% set img = record.image|webp_thumbnail(800, 0, 'c', 85) %}

{# Height only (width calculated automatically) #}
{% set img = record.image|webp_thumbnail(0, 600, 'c', 85) %}

{# No dimensions (defaults to 100x100 crop) #}
{% set img = record.image|webp_thumbnail(0, 0, 'c', 85) %}
```

### Custom Output Directory

You can specify a custom directory for the WebP files:

```twig
{# In /thumbs/ directory #}
{% set img = record.product_image|webp_thumbnail(1920, 1080, 'c', 85, 'food') %}
{# Result: /thumbs/food/soup-a1b2c3d4.webp #}

{# Custom path with subdirectories #}
{% set img = record.product_image|webp_thumbnail(1920, 1080, 'c', 85, 'uploads/products/featured') %}
{# Result: /uploads/products/featured/soup-a1b2c3d4.webp #}

{# With trailing slash (works the same) #}
{% set img = record.product_image|webp_thumbnail(1920, 1080, 'c', 85, 'food/') %}
{# Result: /thumbs/food/soup-a1b2c3d4.webp #}
```

### With Picture Element (Responsive)

```twig
<picture>
    <source type="image/webp" srcset="{{ record.image|webp_thumbnail(1920, 1080, 'c', 85) }}">
    <source type="image/jpeg" srcset="{{ record.image|thumbnail(1920, 1080, fit='c', quality=85) }}">
    <img src="{{ record.image|thumbnail(1920, 1080, fit='c', quality=85) }}" alt="Responsive image">
</picture>
```

### Advanced Examples

```twig
{# Responsive image with multiple sizes #}
{% set img_mobile = record.image|webp_thumbnail(400, 600, 'c', 85, 'images/mobile') %}
{% set img_tablet = record.image|webp_thumbnail(768, 1024, 'c', 85, 'images/tablet') %}
{% set img_desktop = record.image|webp_thumbnail(1920, 1080, 'c', 85, 'images/desktop') %}

<picture>
    <source media="(max-width: 480px)" type="image/webp" srcset="{{ img_mobile }}">
    <source media="(max-width: 1024px)" type="image/webp" srcset="{{ img_tablet }}">
    <source type="image/webp" srcset="{{ img_desktop }}">
    <img src="{{ record.image|thumbnail(1920, 1080) }}" alt="Product image">
</picture>
```

## How It Works

1. **Extract image** – Gets the image path from various field types (`ImageField`, `Image`, `FieldTranslation`)
2. **Calculate dimensions** – Processes width/height parameters and fit mode
3. **Generate filename** – Creates unique filename with hash based on parameters
4. **Check cache** – Returns existing WebP file if it exists
5. **Convert** – Converts original image directly to WebP using GD library
6. **Save** – Stores WebP file in specified directory
7. **Return** – Returns URL path to the WebP image

## File Naming Convention

The extension generates filenames in this format:

```
original_filename-[hash].webp
```

Where `hash` is an 8-character MD5 hash based on dimensions, fit mode, quality, and original filename.

Example:
- Original: `soup.png`
- Output: `soup-a1b2c3d4.webp`

## Output Paths

| Input | Output |
|-------|--------|
| No custom path | `/thumbs/1920x1080_c_webp/soup-a1b2c3d4.webp` |
| `'food'` | `/thumbs/food/soup-a1b2c3d4.webp` |
| `'uploads/products/featured'` | `/uploads/products/featured/soup-a1b2c3d4.webp` |

## Performance Tips

1. **Use caching** – The extension automatically caches WebP files. They're generated only once per parameter combination.

2. **Choose appropriate quality** – Quality settings from 80-90 provide good balance between file size and quality.

3. **Use fit modes wisely**:
   - `crop` is best for consistent display dimensions
   - `contain` preserves the entire image
   - `max` prevents upscaling smaller images

4. **Clean up unused files** – Consider removing old WebP files when images are deleted.

## Troubleshooting

### WebP files not being generated

Check that GD is installed with WebP support:

```bash
php -i | grep -i webp
```

You should see `WebP Support => enabled`.

### Permission issues

Ensure the web server has write permissions to the output directories:

```bash
chmod -R 775 public/thumbs
```

### Image not converting

Check the Bolt logs for errors:

```bash
tail -f var/log/prod.log
```

## License

This extension is released under the MIT License.

## Support

- [Bolt CMS Documentation](https://docs.boltcms.io)
- [Bolt Forum](https://forum.boltcms.io)
- [Bolt Slack](https://slack.boltcms.io)

## Credits

Developed by [EnjoyDev](https://github.com/enjoydev) for the Bolt CMS community.

---

**Bolt WebP Converter** – Making your Bolt CMS images faster and more efficient 🚀
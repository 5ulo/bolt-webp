# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-06-18

### Added
- **Object-oriented return value**: The `webp_thumbnail` filter now returns a `WebPImage` object instead of a plain string.
- **Metadata access**: You can now easily access image dimensions (`width`, `height`) and Alt text via the returned object.
- **Alt text extraction**: The extension attempts to automatically extract Alt/Description text from Bolt Image fields.

### Changed
- **Backward Compatibility**: The `WebPImage` object implements `__toString()`, meaning existing templates using `{{ img }}` for `src` attributes will continue to work without changes.
- **Internal logic**: Refactored `processDirectWebp` to return array containing dimensions for better object hydration.

### Breaking Changes (Migration required)
- The default behavior of `webp_thumbnail(width, height)` has changed from cropping to fitting (contain/max). If you relied on the previous crop behavior, you must explicitly pass `'c'` as the third parameter: `webp_thumbnail(width, height, 'c')`.

## [1.0.0] - 2026-06-18

### Added
- Initial release of Bolt WebP Converter.
- Support for `crop`, `contain`, `max`, `fill`, and `stretch` fit modes.
- Smart dimension calculation (auto-calculate missing dimension).
- GD-based WebP conversion with caching.
- Custom output directory support.
# Image

JDZ Image utilities for thumbnail generation, watermark protection, and HTML rendering.

**Maintenance**: 1.2 runs on PHP 8.2 to 8.6 and receives fixes on the `1.2` branch. No 2.0.0
for PHP 8.5 is planned.

## Installation

```bash
composer require jdz/image
```

## Requirements

- PHP 8.2 or higher (tested on PHP 8.2 to 8.6)
- Symfony Filesystem ^7.4.23
- Symfony Finder ^7.4
- Imagine ^1.3
- `ext-gd` (thumbnails, and Imagine's GD driver for watermarks)
- `ext-fileinfo` (the MIME type of a source)

Every image path is relative to a base folder. A path that holds a NUL byte, or whose `..`
leads outside the base folder, is refused: `Img` is not valid (so `Image` and `Thumb` refuse
it), `Copyright` throws.

## Usage

### Loading and Displaying Images

```php
use JDZ\Image\Image;

$image = new Image('/path/to/files', 'https://mywebsite.com/');
$image->load('media/photo.jpg', 'media/default.jpg');

$pic = $image->getPic('Photo description');
echo (string)$pic;
// <img src="https://mywebsite.com/media/photo.jpg" alt="Photo description" data-orientation="landscape" />
```

### Lazy Loading with Thumbnails

```php
use JDZ\Image\Image;

$image = new Image('/path/to/files', 'https://mywebsite.com/', 'thumbs');
$image->lazy = true;
$image->targetWidth = 800;
$image->cacheLife = 3600;
$image->load('media/photo.jpg');

$pic = $image->getPic('Photo');
echo (string)$pic;
// src points to thumbnail, data-src points to original
```

### Creating Thumbnails

```php
use JDZ\Image\Thumb;

$thumb = new Thumb('/path/to/files', 800, 'thumbs', 3600);
$created = $thumb->thumbImage('media/photo.jpg');

echo $thumb->thumbFile; // 'thumbs/62933a29_photo-800.jpg'
```

A thumb is named `<first 8 hex of md5(folder)>_<name>-<width>.<ext>` (a file at the root of
the base folder: `<name>-<width>.<ext>`). It fits inside `targetWidth` × `targetWidth` and is
never upscaled: a source already small enough is its own thumb (`thumbFile` is the source,
`thumbed` false). JPEG thumbs are written at quality 100, PNG ones uncompressed with their
alpha. A thumb is kept until it is `cacheLife` seconds old; `0` keeps it forever.

### Watermark Protection

```php
use JDZ\Image\Copyright;

$copyright = new Copyright('/path/to/files', 'protect', 'watermark.png', 'repeat');

// Apply watermark (original backed up to protect/ folder)
$copyright->protectImage('media/photo.jpg');

// Restore original
$copyright->unprotectImage('media/photo.jpg');
```

### Filesystem Setup

```php
use JDZ\Image\Fs;

$fs = new Fs('/path/to/files', 'media', 'thumbs', 'protect');
$created = $fs->check(); // creates the missing media/, thumbs/, protect/; returns their names
```

### Image Info

```php
use JDZ\Image\Img;

$img = new Img('/path/to/files', 'media/photo.jpg');

// an invalid Img reads '' and 0
if ($img->valid) {
    echo $img->width;       // 1600
    echo $img->height;      // 1200
    echo $img->orientation;  // 'landscape'
    echo $img->ext;          // 'jpg'
}
```

## Testing

```bash
composer test
# or
vendor/bin/phpunit
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

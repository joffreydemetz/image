# Changelog

All notable changes to `jdz/image`. Versions follow [semantic versioning](https://semver.org/).

## 1.2.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. The package is in maintenance: no 2.0.0 for PHP 8.5 is planned (see the README).

- **Security**: a source path that leads outside the base folder (`../photo.jpg`) is refused. `Img` is not valid, so `Image` and `Thumb` refuse it too; `Copyright` throws `Source file "…" is outside the base path !`. It used to be read, and `Copyright` overwrote and deleted it. A `..` that stays inside is accepted.
- **Fixed**: a path holding a NUL byte is refused on every PHP version: `Img` is not valid, `Copyright` throws `Source file path holds a NUL byte !`. PHP 8.6's `file_exists()` threw a `ValueError` on it.
- **Fixed**: an invalid `Img` can be read: `path`, `name`, `ext` are `''`, `width`, `height`, `type` are `0`. Reading them failed ("must not be accessed before initialization").
- **Fixed**: `Pic` trims a form feed around an attribute value on every PHP version (PHP 8.6's `trim()` strips it, 8.2–8.5 did not).
- `Fs::check()` returns the names of the folders it created and prints nothing; it echoed `create folder /…/`, which broke a JSON or HTTP response.
- `Copyright` calls Imagine's `applyMask()` with its one argument (a second one was ignored); the watermarked images are identical.
- Requires `ext-fileinfo` (used to read the MIME type), and `symfony/filesystem` `^7.4.23`, the release with the fix for CVE-2026-135803 (not reachable here: `Path` was not used before 1.2.0, and the new containment check passes it paths of the caller's base folder).
- Docblocks on every class and method. README: the thumb name, the thumbnail rules, the path rules, the maintenance status. `examples/fs.php` passes the folders in the right order.
- Development: tests fail on any PHP deprecation (the test images no longer call `imagedestroy()`, deprecated in 8.5); run on PHP 8.2 to 8.6. The thumb deletion test checks the start of the message only (8.6 words PHP's `unlink()` warning differently).

## 1.1.0 — 2026-10-11

- `Pic` attribute values are HTML-escaped (a quote was backslashed).
- A thumb fits inside `targetWidth` × `targetWidth`, never upscaled (a portrait jumped from 800×1600 to 400×800 around the target width).
- `Copyright` has a `single` mode pasting the watermark once, bottom-right (any type but `repeat` pasted nothing), and refuses an unknown type.
- Thumb names hash the folder part (`<md5(folder)[0:8]>_<name>-<width>.<ext>`, a root file is `<name>-<width>.<ext>`; `a/b_c.jpg` and `a_b/c.jpg` collided): existing thumb caches are regenerated.
- The lazy `Image::load()` honours `cacheLife`; a missing thumbs folder is created.

## 1.0.4 — 2026-10-10

- `getPic()` in lazy mode no longer crashes on a picture too small for a thumb.
- Removing the thumbs of `photo.jpg` no longer removes those of `photo-2.jpg`.
- A BMP / WebP source is a clear "Unsupported image type" error; `Copyright` accepts an upper-case extension.

## 1.0.3 — 2026-10-04

- PNG thumbnails keep their transparency (the image type was compared as a string, so the alpha channel was never saved); `ext-gd` declared.

## 1.0.2 — 2026-04-09

- PHP >= 8.2, Symfony ^7.4; unit test suite. No code change.

## 1.0.1 — 2025-03-06

- Symfony components ^7.2; the `Build` class is removed.

## 1.0.0 — 2025-01-12

- Initial release.

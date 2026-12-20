<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Image;

use Symfony\Component\Filesystem\Path;

/**
 * An image file under a base folder: its name parts and its geometry, read once.
 * `valid` is false for a missing file, a file that is not an image, or a path that
 * holds a NUL byte or leads outside the base folder; the other properties keep their
 * empty values then.
 */
class Img
{
  public string $basePath;
  public string $srcFile;

  // defaults: an invalid Img can be read (they had none, and failed when read)
  public string $path = '';
  public string $name = '';
  public string $ext = '';
  public string $orientation = '';
  public int $width = 0;
  public int $height = 0;
  /** an IMAGETYPE_* constant */
  public int $type = 0;

  public bool $valid = false;

  /**
   * @param string $basePath  The base folder
   * @param string $srcFile   The image path, relative to the base folder
   */
  public function __construct(string $basePath, string $srcFile)
  {
    $this->basePath = $basePath;
    $this->srcFile = $srcFile;

    if (true === $this->isValid()) {
      $this->valid = true;
      $this->loadFileInfos();
      $this->loadImageInfos();
    }
  }

  /**
   * The full path of the image (base folder / source file).
   */
  public function getFilePath(): string
  {
    return $this->basePath . '/' . $this->srcFile;
    // return $this->basePath . '/' . $this->path . '/' . $this->name . '.' . $this->ext;
  }

  /**
   * The folder part hashed (a/b_c.jpg and a_b/c.jpg used to share a thumb name), a root
   * file is its own name.
   */
  public function getThumbBaseName(): string
  {
    if ('' === $this->path || '.' === $this->path) {
      return $this->name;
    }
    return substr(md5(str_replace('\\', '/', $this->path)), 0, 8) . '_' . $this->name;
  }

  /**
   * The thumb file name for a width: `<base name>-<size>.<ext>`.
   */
  public function getThumbName(int $size): string
  {
    return $this->getThumbBaseName() . '-' . $size . '.' . $this->ext;
  }

  /**
   * Whether the source is an image file inside the base folder.
   */
  protected function isValid(): bool
  {
    if ('' === $this->srcFile) {
      return false;
    }

    // refused on every PHP version (8.6's file_exists() throws a ValueError, 8.5 said false)
    if (\str_contains($this->srcFile, "\0")) {
      return false;
    }

    // a `..` that leads out of the base folder (it was read, like any path)
    if (!self::isInside($this->basePath, $this->srcFile)) {
      return false;
    }

    if (!\file_exists($this->getFilePath())) {
      return false;
    }

    if (!\preg_match("/^image\/.+$/", \mime_content_type($this->getFilePath()))) {
      return false;
    }

    return true;
  }

  /**
   * Whether $file, relative to $basePath, stays inside it once its `.` and `..` are
   * resolved (symbolic links are not followed).
   *
   * @internal  shared with Copyright
   */
  public static function isInside(string $basePath, string $file): bool
  {
    return Path::isBasePath(Path::canonicalize($basePath), Path::canonicalize($basePath . '/' . $file));
  }

  /**
   * Sets path, name and ext from the source path.
   */
  protected function loadFileInfos()
  {
    if ('' === $this->srcFile) {
      return;
    }

    $fi = new \SplFileInfo($this->srcFile);
    $this->path = $fi->getPath();
    $this->ext = \strtolower($fi->getExtension());
    $this->name = $fi->getBasename('.' . $this->ext);
  }

  /**
   * Sets type, width, height and orientation (`portrait`, `landscape`, `''` for a square).
   */
  protected function loadImageInfos()
  {
    if ('' === $this->srcFile) {
      return;
    }

    list($width, $height, $type) = \getimagesize($this->basePath . '/' . $this->srcFile);

    $this->type = $type;
    $this->width = $width;
    $this->height = $height;

    if ($this->width < $this->height) {
      $this->orientation = 'portrait';
    } elseif ($this->height < $this->width) {
      $this->orientation = 'landscape';
    }
  }
}

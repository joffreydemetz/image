<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Image;

use JDZ\Image\Img;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Resized copies of images, in a thumbs folder: never upscaled, fitted inside
 * targetWidth × targetWidth, JPEG at quality 100, PNG uncompressed; kept until
 * cacheLife seconds old (0: forever).
 */
class Thumb
{
  public string $basePath;
  public string $thumbsFolder;
  public int $cacheLife;
  public int $targetWidth;
  public int $targetHeight = 0;
  public ?string $thumbFile = null;
  public bool $thumbed = false;

  /** The thumbs folder is relative to the base folder; cacheLife in seconds, 0 keeps a thumb forever. */
  public function __construct(
    string $basePath,
    int $targetWidth = 800,
    string $thumbsFolder = 'thumbs',
    int $cacheLife = 0
  ) {
    $this->basePath = $basePath;
    $this->targetWidth = $targetWidth;
    $this->thumbsFolder = $thumbsFolder;
    $this->cacheLife = $cacheLife;
  }

  /**
   * Makes the thumb of an image unless a fresh one exists ($force remakes it). Sets
   * `thumbFile` (the source itself when it is small enough) and `thumbed`.
   *
   * @return bool  whether a thumb file was written
   * @throws \Exception  when the source is not a valid image (see Img), or the thumb
   *                     cannot be deleted or written
   */
  public function thumbImage(string $srcFile, bool $force = false): bool
  {
    $img = new Img(
      $this->basePath,
      $srcFile
    );

    if (false === $img->valid) {
      throw new \Exception('Source file "' . $srcFile . '" is not a valid image !');
    }

    list($targetWidth, $targetHeight) = $this->getTargetSize($img->width, $img->height);

    // image is small enough
    if ($targetWidth >= $img->width && $targetHeight >= $img->height) {
      $this->thumbed = false;
      $this->thumbFile = $srcFile;
      return false;
    }

    $thumbName = $img->getThumbName($this->targetWidth);
    $thumbFullPath = $this->basePath . '/' . $this->thumbsFolder . '/' . $thumbName;

    // check existing thumb
    if (\file_exists($thumbFullPath)) {
      $this->thumbed = true;
      $this->thumbFile = $this->thumbsFolder . '/' . $thumbName;

      if (false === $force) {
        // always valid
        if (0 === $this->cacheLife) {
          // No clean cache
          return false;
        }

        // check thumb modified time
        if ((time() - \filemtime($thumbFullPath)) < $this->cacheLife) {
          // still valid
          return false;
        }
      }

      // remove file
      try {
        $fs = new Filesystem();
        $fs->remove($thumbFullPath);

        if (\file_exists($thumbFullPath)) {
          throw new \Exception('Failed to delete the thumb file');
        }

        $this->thumbed = false;
        $this->thumbFile = null;
      } catch (\Throwable $e) {
        throw new \Exception('Error deleting the thumb file ' . "\n" . $e->getMessage());
      }
    }

    try {
      // the thumbs folder is created when missing (imagejpeg() used to warn and make nothing)
      if (!\is_dir(\dirname($thumbFullPath))) {
        (new Filesystem())->mkdir(\dirname($thumbFullPath));
      }
      $this->doCreateThumb($img->getFilePath(), $thumbFullPath, $targetWidth, $targetHeight, $img->type);

      if (!file_exists($thumbFullPath)) {
        throw new \Exception('Thumb file not created');
      }
    } catch (\Throwable $e) {
      throw new \Exception('Error creating the thumb file ' . "\n" . $e->getMessage());
    }

    $this->thumbed = true;
    $this->thumbFile = $this->thumbsFolder . '/' . $thumbName;

    return true;
  }

  /**
   * Deletes every thumb of an image.
   *
   * @return bool  whether none is left (a failed delete is not reported otherwise)
   * @throws \Exception  when the source is not a valid image
   */
  public function unthumbImage(string $srcFile): bool
  {
    $img = new Img(
      $this->basePath,
      $srcFile
    );

    if (false === $img->valid) {
      throw new \Exception('Source file "' . $srcFile . '" is not a valid image !');
    }

    $thumbs = $this->listThumbs($img->getThumbBaseName());

    if ($thumbs) {
      $fs = new Filesystem();

      foreach ($thumbs as $thumb) {
        try {
          $fs->remove($thumb);
        } catch (\Throwable $e) {
        }
      }

      $thumbs = $this->listThumbs($img->getThumbBaseName());
    }

    return empty($thumbs);
  }

  /**
   * The full paths of the thumbs of a base name.
   *
   * @return array<string>
   */
  protected function listThumbs(string $baseThumbName): array
  {
    $finder = new Finder();
    $finder->files()
      ->name('/^' . preg_quote($baseThumbName, '/') . '-\d+\.[^.]*$/')
      ->in($this->basePath . '/' . $this->thumbsFolder);

    $thumbs = [];
    if ($finder->hasResults()) {
      foreach ($finder as $file) {
        $thumbs[] = $file->getRealPath();
      }
    }

    return $thumbs;
  }

  /**
   * Writes the resized copy with GD (JPEG, PNG with its alpha, GIF).
   *
   * @throws \Exception  for another image type
   */
  protected function doCreateThumb(
    string $srcFulPath,
    string $thumbFullPath,
    int $targetWidth,
    int $targetHeight,
    int $imageType
  ) {
    if ($imageType == \IMAGETYPE_JPEG) {
      $image = \imagecreatefromjpeg($srcFulPath);
    } elseif ($imageType == \IMAGETYPE_PNG) {
      $image = \imagecreatefrompng($srcFulPath);
    } elseif ($imageType == \IMAGETYPE_GIF) {
      $image = \imagecreatefromgif($srcFulPath);
    } else {
      throw new \Exception('Unsupported image type ' . \image_type_to_mime_type($imageType));
    }

    $x = \imagesx($image);
    $y = \imagesy($image);

    $thumbnail = \imagecreatetruecolor($targetWidth, $targetHeight);

    if (\in_array($imageType, [\IMAGETYPE_GIF, \IMAGETYPE_PNG])) {
      \imagecolortransparent($thumbnail, \imagecolorallocatealpha($thumbnail, 255, 255, 255, 127));

      if (\IMAGETYPE_PNG === $imageType) {
        \imagealphablending($thumbnail, false);
        \imagesavealpha($thumbnail, true);
      }
    }

    \imagecopyresampled(
      $thumbnail,
      $image,
      0,
      0,
      0,
      0,
      $targetWidth,
      $targetHeight,
      $x,
      $y
    );

    if ($imageType == \IMAGETYPE_JPEG) {
      \imagejpeg($thumbnail, $thumbFullPath, 100);
    } elseif ($imageType == \IMAGETYPE_PNG) {
      \imagepng($thumbnail, $thumbFullPath, 0);
    } elseif ($imageType == \IMAGETYPE_GIF) {
      \imagegif($thumbnail, $thumbFullPath);
    }
  }

  /**
   * @return array{int, int}  the thumb width and height
   */
  protected function getTargetSize(int $width, int $height): array
  {
    // one rule: the thumb fits inside targetWidth x targetWidth, never upscaled (a portrait
    // used to be bounded by the width when wider than the target, by the height otherwise:
    // 1000x2000 gave 800x1600 and 600x1200 gave 400x800)
    $scale = min($this->targetWidth / $width, $this->targetWidth / $height);

    if ($scale >= 1) {
      return [$width, $height];
    }

    return [max(1, (int) \floor($width * $scale)), max(1, (int) \floor($height * $scale))];
  }
}

<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Image;

/**
 * Watermarks images in place, keeping the original in a backup folder so that
 * unprotectImage() can put it back.
 */
class Copyright
{
  public string $basePath;
  public string $originalsFolder;
  public string $watermarkFile;
  public string $copyrightType;

  /**
   * @param string $basePath         The base folder; every path below is relative to it
   * @param string $originalsFolder  The backup folder of the originals
   * @param string $watermarkFile    The watermark, a PNG
   * @param string $copyrightType    `repeat` (tiled, 10 px apart) or `single` (once, bottom-right)
   * @throws \InvalidArgumentException  for another type
   */
  public function __construct(
    string $basePath,
    string $originalsFolder = 'protect',
    string $watermarkFile = 'nepascopier.png',
    string $copyrightType = 'repeat'
  ) {
    if (!in_array($copyrightType, ['repeat', 'single'], true)) {
      throw new \InvalidArgumentException('Copyright type must be "repeat" or "single", "' . $copyrightType . '" given.');
    }
    $this->basePath = $basePath;
    $this->originalsFolder = $originalsFolder;
    $this->watermarkFile = $watermarkFile;
    $this->copyrightType = $copyrightType;
  }

  /**
   * Copies the original to the backup folder (once: an existing backup is kept), then
   * writes the watermarked image over the source.
   *
   * @throws \Exception  when the source or the watermark is refused (see checkFile()),
   *                     or the watermarking fails
   */
  public function protectImage(string $srcFile)
  {
    $this->checkFile($srcFile, ['jpg', 'gif', 'png', 'jpeg']);
    $this->checkFile($this->watermarkFile, ['png']);

    // original files (no watermark) are copied to the protect folder
    // these files let you unwatermark them by copying back the 
    // raw source from the protect folder back to sourcePath

    if (!\file_exists($this->basePath . '/' . $this->originalsFolder . '/' . $srcFile)) {
      // duplicate the original file to keep it safe
      $fs = new \Symfony\Component\Filesystem\Filesystem();
      $fs->copy(
        $this->basePath . '/' . $srcFile,
        $this->basePath . '/' . $this->originalsFolder . '/' . $srcFile,
        true
      );
    }

    try {

      $imagine = new \Imagine\Gd\Imagine();
      $watermark = $imagine->open($this->basePath . '/' . $this->watermarkFile);
      // $watermark->rotate(-35);

      $image = $imagine->open($this->basePath . '/' . $this->originalsFolder . '/' . $srcFile);
      // applyMask() takes one argument (a second one, 100, was ignored); the call stays:
      // it changes the pixels (the alpha of a PNG, rounding of the colours)
      $image = $image->applyMask($image->mask());
      $size = $image->getSize();
      $wSize = $watermark->getSize();

      if ('single' === $this->copyrightType) {
        // once, bottom-right (any type but repeat used to paste nothing)
        $image->paste($watermark, new \Imagine\Image\Point(
          max(0, $size->getWidth() - $wSize->getWidth()),
          max(0, $size->getHeight() - $wSize->getHeight())
        ));
      } elseif ('repeat' === $this->copyrightType) {
        $x = 0;

        while ($x < $size->getWidth()) {
          $y = 0;

          while ($y < $size->getHeight()) {
            $image->paste($watermark, new \Imagine\Image\Point($x, $y));
            $y += $wSize->getHeight() + 10;
          }

          $x += $wSize->getWidth() + 10;
        }
      }

      $image->save($this->basePath . '/' . $srcFile);
    } catch (\Throwable $e) {
      throw new \Exception('Error watermarking the source' . "\n" . $e->getMessage(), 0, $e);
    }
  }

  /**
   * Puts the original back over the source and deletes the backup.
   *
   * @throws \Exception  when the source is refused (see checkFile()), has no backup, or
   *                     the copy fails
   */
  public function unprotectImage(string $srcFile)
  {
    $this->checkFile($srcFile, ['jpg', 'gif', 'png', 'jpeg']);

    if (!\file_exists($this->basePath . '/' . $this->originalsFolder . '/' . $srcFile)) {
      // no original source in the protect folder
      // means either it's been deleted
      // OR the original file has never been watermarked through protectImage()
      // OR the originalsFolder has been change but the files not transfered

      throw new \Exception('File cannot be unprotected .. Original file not found');
    }

    try {
      $fs = new \Symfony\Component\Filesystem\Filesystem();

      // copy back the original
      $fs->copy(
        $this->basePath . '/' . $this->originalsFolder . '/' . $srcFile,
        $this->basePath . '/' . $srcFile,
        true
      );

      // remove the backup
      $fs->remove($this->basePath . '/' . $this->originalsFolder . '/' . $srcFile);
    } catch (\Throwable $e) {
      throw new \Exception('Error reverting to the original version of the source' . "\n" . $e->getMessage(), 0, $e);
    }
  }

  /**
   * Refuses a path with a NUL byte or leading outside the base folder, a missing file, a
   * file that is not an image, an extension not in $authExts.
   *
   * @param array<string> $authExts  lower case
   * @throws \Exception
   */
  protected function checkFile(string $source, array $authExts = ['jpg', 'gif', 'png', 'jpeg'])
  {
    // refused on every PHP version (8.6's file_exists() throws a ValueError on it)
    if (\str_contains($source, "\0")) {
      throw new \Exception('Source file path holds a NUL byte !');
    }

    // a `..` leading out of the base folder (it was read, overwritten and deleted)
    if (!Img::isInside($this->basePath, $source)) {
      throw new \Exception('Source file "' . $source . '" is outside the base path !');
    }

    if (!\file_exists($this->basePath . '/' . $source)) {
      throw new \Exception('Source file "' . $source . '" not found !');
    }

    if (!\preg_match("/^image\/.+$/", \mime_content_type($this->basePath . '/' . $source))) {
      throw new \Exception('Source file "' . $source . '" has an invalid mime type !');
    }

    $fi = new \SplFileInfo($source);
    $ext = \strtolower($fi->getExtension());

    if (!in_array($ext, $authExts)) {
      throw new \Exception('Source file is not an image !');
    }
  }
}

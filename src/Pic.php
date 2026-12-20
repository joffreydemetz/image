<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Image;

/**
 * The `<img>` markup of an Img: src (the thumb when there is one, the original in
 * `data-src`), alt, optional width / height, `data-orientation`, classes.
 */
class Pic
{
  public string $src;
  public string $alt;
  public string $baseUrl;

  public string $orientation;
  public int $width;
  public int $height;

  public string $thumb = '';
  public string $style = '';

  public array $dataAttrs = [];
  public array $attrs = [];
  public bool $forceSize = false;

  /**
   * @param string $baseUrl  Prefixed to the image and thumb paths
   */
  public function __construct(Img $img, string $alt = '', string $baseUrl = '')
  {
    $this->src = $img->srcFile;
    $this->orientation = $img->orientation;
    $this->width = $img->width;
    $this->height = $img->height;
    $this->alt = $alt;
    $this->baseUrl = $baseUrl;
  }

  /** The `<img ... />` tag (toString()). */
  public function __toString(): string
  {
    return $this->toString();
  }

  /**
   * Fills the attributes from the properties.
   *
   * @return $this
   */
  public function load()
  {
    if ('' !== $this->thumb) {
      $this->attrs['src'] = $this->baseUrl . $this->thumb;
      $this->dataAttrs['src'] = $this->baseUrl . $this->src;
    } else {
      $this->attrs['src'] = $this->baseUrl . $this->src;
    }

    $this->attrs['alt'] = $this->alt;

    if (true === $this->forceSize) {
      $this->attrs['width'] = $this->width;
      $this->attrs['height'] = $this->height;
    }

    $this->attrs['class'] = [];

    if ('' !== $this->orientation) {
      $this->dataAttrs['orientation'] = $this->orientation;
    }

    return $this;
  }

  /**
   * The attributes, data ones as `data-*`: true / false as `'true'` / `'false'`, the
   * others trimmed and HTML-escaped once, the classes joined (omitted when empty).
   *
   * @return array<string, string>
   */
  public function toAttributes(): array
  {
    $attrs = $this->attrs;
    $attrs['class'] = $attrs['class'] ? implode(' ', $attrs['class']) : '';
    if (empty($attrs['class'])) {
      unset($attrs['class']);
    }
    foreach ($this->dataAttrs as $key => $value) {
      $attrs['data-' . $key] = $value;
    }

    $attrs = \array_map(function ($value) {
      if (true === $value) {
        $value = 'true';
      } elseif (false === $value) {
        $value = 'false';
      } elseif ('' !== $value) {
        // HTML-escaped, once (a quote was backslashed, which HTML does not read)
        // the form feed trimmed on every PHP version (8.6's trim() strips it, 8.2-8.5 did not)
        $value = htmlspecialchars(trim((string) $value, " \n\r\t\v\0\f"), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
      } else {
        $value = '';
      }
      return $value;
    }, $attrs);

    return $attrs;
  }

  /**
   * The `<img ... />` tag.
   */
  public function toString(): string
  {
    $attrs = $this->toAttributes();

    $str = '<img';
    foreach ($attrs as $key => $value) {
      $str .= ' ' . $key . '="' . $value . '"';
    }
    $str .= ' />';
    return $str;
  }
}

<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 * 
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Image;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Creates the media, thumbs and backup folders of a base folder.
 */
class Fs
{
    public string $basePath;
    public string $mediasFolder;
    public string $thumbsFolder;
    public string $copyrightsFolder;

    /** The three folders are relative to the base folder. */
    public function __construct(
        string $basePath,
        string $mediasFolder = 'media',
        string $thumbsFolder = 'thumbs',
        string $copyrightsFolder = 'protect'
    ) {
        $this->basePath = $basePath;
        $this->mediasFolder = $mediasFolder;
        $this->thumbsFolder = $thumbsFolder;
        $this->copyrightsFolder = $copyrightsFolder;
    }

    /**
     * Creates the missing folders and returns their names, in the order media, thumbs,
     * backups. Nothing is printed (a library echo broke a JSON or HTTP response).
     *
     * @return array<string>
     * @throws \LogicException  when the base folder is empty or does not exist
     */
    public function check()
    {
        if ('' === $this->basePath) {
            throw new \LogicException('basePath cannot be empty');
        }

        if (!is_dir($this->basePath)) {
            throw new \LogicException('basePath "' . $this->basePath . '" does not exist');
        }

        $fs = new Filesystem();
        $created = [];

        foreach ([$this->mediasFolder, $this->thumbsFolder, $this->copyrightsFolder] as $folder) {
            if (!$fs->exists($this->basePath . '/' . $folder . '/')) {
                $fs->mkdir($this->basePath . '/' . $folder . '/');
                $created[] = $folder;
            }
        }

        return $created;
    }
}

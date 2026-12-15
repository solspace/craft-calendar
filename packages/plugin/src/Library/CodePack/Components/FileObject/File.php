<?php

namespace Solspace\Calendar\Library\CodePack\Components\FileObject;

use Solspace\Calendar\Library\CodePack\Exceptions\FileObject\FileObjectException;

class File extends FileObject
{
    /**
     * File constructor.
     */
    protected function __construct(string $path)
    {
        $file = pathinfo($path, \PATHINFO_BASENAME);

        $this->folder = false;
        $this->path = $path;
        $this->name = $file;
    }

    /**
     * Copy the file or directory to $target location.
     */
    public function copy(string $target, ?string $prefix = null, ?callable $callable = null, ?string $filePrefix = null): void
    {
        $target = rtrim($target, '/');
        $newFilePath = $target.'/'.$filePrefix.$this->name;

        $source = @fopen($this->path, 'rb');
        if (false === $source) {
            throw new FileObjectException('Could not read a CodePack source file.');
        }

        $destination = @fopen($newFilePath, 'x+b');
        if (false === $destination) {
            fclose($source);

            if (file_exists($newFilePath) || is_link($newFilePath)) {
                throw new FileObjectException('CodePack target file already exists.');
            }

            throw new FileObjectException('Could not create a CodePack target file.');
        }

        if (false === stream_copy_to_stream($source, $destination)) {
            fclose($source);
            fclose($destination);
            @unlink($newFilePath);

            throw new FileObjectException('Could not copy a CodePack file.');
        }

        fclose($source);
        fclose($destination);
        $permissions = @fileperms($this->path);
        if (false !== $permissions) {
            @chmod($newFilePath, $permissions & 0777);
        }

        if (null !== $callable) {
            $callable($newFilePath, $prefix);
        }
    }
}

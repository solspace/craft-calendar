<?php

namespace Solspace\Calendar\Library\CodePack\Components;

use Solspace\Calendar\Library\CodePack\CodePack;
use Solspace\Calendar\Library\CodePack\Components\FileObject\FileObject;
use Solspace\Calendar\Library\CodePack\Components\FileObject\Folder;
use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;

abstract class AbstractFileComponent implements ComponentInterface
{
    protected ?string $installDirectory = null;

    protected ?string $targetFilesDirectory = null;

    protected FileObject|Folder|null $contents = null;

    private ?string $location = null;

    /**
     * @param string $location - the location of files
     *
     * @throws CodePackException
     */
    final public function __construct(string $location)
    {
        $this->location = $location;
        $this->contents = $this->locateFiles();
    }

    /**
     * Installs the component files into the $installDirectory.
     */
    public function install(?string $prefix = null): void
    {
        $directory = $this->stage(CodePack::getValidatedPrefix($prefix ?? ''));

        try {
            $directory->validate(false);
            $directory->publish(false);
        } finally {
            $directory->discard();
        }
    }

    public function hasDestination(string $prefix): bool
    {
        $path = $this->getInstallDirectoryPath().'/'.$this->getRelativeInstallPath($prefix);
        clearstatcache(true, $path);

        return file_exists($path) || is_link($path);
    }

    public function stage(string $prefix): InstallDirectory
    {
        $prefix = CodePack::getValidatedPrefix($prefix);
        $directory = new InstallDirectory($this->getInstallDirectory(), $this->getRelativeInstallPath($prefix));

        try {
            foreach ($this->contents as $file) {
                $file->copy($directory->getStagingPath(), $prefix, [$this, 'postFileCopyAction']);
            }
        } catch (\Throwable $exception) {
            $directory->discard();

            throw $exception;
        }

        return $directory;
    }

    /**
     * If anything has to be done with a file once it's copied over
     * This method does it.
     */
    public function postFileCopyAction(string $newFilePath, ?string $prefix = null): void {}

    public function getContents(): FileObject|Folder|null
    {
        return $this->contents;
    }

    public function getInstallDirectoryPath(): string
    {
        return rtrim($this->getInstallDirectory(), '/\\');
    }

    abstract protected function getInstallDirectory(): string;

    abstract protected function getTargetFilesDirectory(): string;

    /**
     * If anything must come after /{install_directory}/{prefix}demo/{???}
     * It is returned here.
     */
    protected function getSubInstallDirectory(string $prefix): string
    {
        return '';
    }

    private function getRelativeInstallPath(string $prefix): string
    {
        $subDirectory = trim($this->getSubInstallDirectory($prefix), '/\\');

        return $subDirectory ? $prefix.'/'.$subDirectory : $prefix;
    }

    /**
     * @throws CodePackException
     */
    private function locateFiles(): FileObject
    {
        $directory = FileObject::createFromPath($this->getFileLocation());

        if (!$directory instanceof Folder) {
            throw new CodePackException('Target directory is not a directory: '.$this->getFileLocation());
        }

        return $directory;
    }

    private function getFileLocation(): string
    {
        return $this->location.'/'.$this->getTargetFilesDirectory();
    }
}

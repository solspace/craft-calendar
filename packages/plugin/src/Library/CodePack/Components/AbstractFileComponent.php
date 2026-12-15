<?php

namespace Solspace\Calendar\Library\CodePack\Components;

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
        $installDirectory = $this->getInstallPath($prefix);
        if (!@mkdir($installDirectory, 0777, true)) {
            if (file_exists($installDirectory) || is_link($installDirectory)) {
                throw new CodePackException('CodePack installation directory already exists.');
            }

            throw new CodePackException('Could not create the CodePack installation directory.');
        }

        $this->assertCanonicalInstallPath($installDirectory, true);

        foreach ($this->contents as $file) {
            $file->copy($installDirectory, $prefix, [$this, 'postFileCopyAction']);
        }
    }

    /**
     * @throws CodePackException
     */
    public function assertCanInstall(string $prefix): void
    {
        $installDirectory = $this->getInstallPath($prefix);
        if (file_exists($installDirectory) || is_link($installDirectory)) {
            throw new CodePackException('CodePack installation directory already exists.');
        }

        $installRoot = rtrim($this->getInstallDirectory(), '/\\');
        if (is_link($installRoot) && !is_dir($installRoot)) {
            throw new CodePackException('CodePack installation root is not a directory.');
        }

        if (is_dir($installRoot)) {
            $this->assertCanonicalInstallPath($this->findExistingAncestor($installDirectory));
        }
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

    private function getInstallPath(string $prefix): string
    {
        $installDirectory = rtrim($this->getInstallDirectory(), '/\\').'/'.$prefix;
        $subDirectory = trim($this->getSubInstallDirectory($prefix), '/\\');

        return $subDirectory ? $installDirectory.'/'.$subDirectory : $installDirectory;
    }

    /**
     * @throws CodePackException
     */
    private function assertCanonicalInstallPath(string $path, bool $removeOnFailure = false): void
    {
        $installRoot = realpath($this->getInstallDirectory());
        $canonicalPath = realpath($path);

        if (
            false === $installRoot
            || false === $canonicalPath
            || ($canonicalPath !== $installRoot && !str_starts_with($canonicalPath, $installRoot.\DIRECTORY_SEPARATOR))
        ) {
            if ($removeOnFailure && is_dir($path) && $path !== $this->getInstallDirectory()) {
                @rmdir($path);
            }

            throw new CodePackException('CodePack installation path resolves outside its installation root.');
        }
    }

    /**
     * @throws CodePackException
     */
    private function findExistingAncestor(string $path): string
    {
        while (!file_exists($path) && !is_link($path)) {
            $parent = dirname($path);
            if ($parent === $path) {
                throw new CodePackException('Could not resolve the CodePack installation path.');
            }

            $path = $parent;
        }

        return $path;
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

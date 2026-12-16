<?php

namespace Solspace\Calendar\Library\CodePack\Components;

use Solspace\Calendar\Library\CodePack\Exceptions\CodePackException;
use Symfony\Component\Filesystem\Filesystem;

final class InstallDirectory
{
    private const MARKER = '.calendar-demo.sha256';

    private string $destination;
    private string $staging;
    private string $backup;
    private bool $hasBackup = false;
    private bool $published = false;
    private ?string $previousFingerprint = null;
    private Filesystem $filesystem;

    public function __construct(string $root, string $relativePath)
    {
        $this->filesystem = new Filesystem();
        $this->filesystem->mkdir($root);
        $parent = realpath($root);
        if (false === $parent || !is_dir($parent)) {
            throw new CodePackException('The CodePack install root is not a directory.');
        }

        $segments = explode('/', $relativePath);
        $name = array_pop($segments);
        foreach ($segments as $segment) {
            $parent .= '/'.$segment;
            if (is_link($parent)) {
                throw new CodePackException('The CodePack install path contains a symbolic link.');
            }
            $this->filesystem->mkdir($parent);
        }

        $this->destination = $parent.'/'.$name;
        $this->staging = $parent.'/.calendar-demo-'.bin2hex(random_bytes(12));
        $this->backup = $this->staging.'-backup';
        $this->filesystem->mkdir($this->staging);
    }

    public function getStagingPath(): string
    {
        return $this->staging;
    }

    /**
     * Returns whether this is a recognized previous installation.
     *
     * @param string[] $legacyFingerprints Known stock installs that predate the marker file
     */
    public function validate(bool $allowReinstall, array $legacyFingerprints = []): bool
    {
        clearstatcache(true, $this->destination);
        if (is_link($this->destination)) {
            throw new CodePackException('The CodePack install destination is a symbolic link.');
        }

        $fingerprint = $this->fingerprint($this->staging);
        if (false === file_put_contents($this->staging.'/'.self::MARKER, $fingerprint)) {
            throw new CodePackException('Could not record the Calendar demo installation.');
        }

        if (!file_exists($this->destination)) {
            return false;
        }

        if (!$allowReinstall || !is_dir($this->destination)) {
            throw new CodePackException('The CodePack install destination already exists.');
        }

        $installedFingerprint = $this->fingerprint($this->destination);
        $marker = $this->destination.'/'.self::MARKER;
        $acceptedFingerprints = is_file($marker)
            ? [file_get_contents($marker)]
            : [$fingerprint, ...$legacyFingerprints];
        if (!\in_array($installedFingerprint, $acceptedFingerprints, true)) {
            throw new CodePackException('The destination contains unrecognized or modified files. Choose a different install path.');
        }

        $this->previousFingerprint = $installedFingerprint;

        return true;
    }

    public function publish(bool $reinstall): void
    {
        if ($reinstall) {
            if (is_link($this->destination) || $this->previousFingerprint !== $this->fingerprint($this->destination)) {
                throw new CodePackException('The demo destination changed during installation.');
            }

            $this->rename($this->destination, $this->backup);
            $this->hasBackup = true;
        }

        $this->rename($this->staging, $this->destination);
        $this->published = true;
    }

    public function rollback(): void
    {
        if ($this->published) {
            $this->rename($this->destination, $this->staging);
            $this->published = false;
        }

        if ($this->hasBackup) {
            $this->rename($this->backup, $this->destination);
            $this->hasBackup = false;
        }
    }

    public function discard(bool $committed = false): void
    {
        $this->filesystem->remove($this->staging);
        if ($committed && $this->hasBackup) {
            $this->filesystem->remove($this->backup);
        }
    }

    private function rename(string $source, string $target): void
    {
        clearstatcache(true, $target);
        if (file_exists($target) || is_link($target) || !@rename($source, $target)) {
            throw new CodePackException('Could not move the Calendar demo directory into place.');
        }
    }

    private function fingerprint(string $path): string
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isLink()) {
                throw new CodePackException('The CodePack destination contains a symbolic link or special file.');
            }

            $relativePath = substr($file->getPathname(), \strlen($path) + 1);
            if ($file->isDir()) {
                $files[$relativePath] = null;

                continue;
            }
            if (!$file->isFile()) {
                throw new CodePackException('The CodePack destination contains a symbolic link or special file.');
            }
            if (self::MARKER === $relativePath) {
                continue;
            }

            $hash = hash_file('sha256', $file->getPathname());
            if (false === $hash) {
                throw new CodePackException('Could not verify the Calendar demo files.');
            }

            $files[$relativePath] = $hash;
        }

        ksort($files);

        return hash('sha256', json_encode($files, \JSON_THROW_ON_ERROR));
    }
}

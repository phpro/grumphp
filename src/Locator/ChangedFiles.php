<?php

declare(strict_types=1);

namespace GrumPHP\Locator;

use Gitonomy\Git\Diff\Diff;
use Gitonomy\Git\Diff\File;
use GrumPHP\Collection\FilesCollection;
use GrumPHP\Git\GitRepository;
use GrumPHP\Util\Filesystem;
use GrumPHP\Util\Paths;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Class Git.
 */
class ChangedFiles
{
    /**
     * @var GitRepository
     */
    private $repository;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @var Paths
     */
    private $paths;

    public function __construct(GitRepository $repository, Filesystem $filesystem, Paths $paths)
    {
        $this->repository = $repository;
        $this->filesystem = $filesystem;
        $this->paths = $paths;
    }

    public function locateFromGitRepository(): FilesCollection
    {
        $diff = $this->repository->getWorkingCopy()->getDiffStaged();

        return $this->parseFilesFromDiff($diff);
    }

    public function locateFromRawDiffInput(string $rawDiff): FilesCollection
    {
        $diff = $this->repository->createRawDiff($rawDiff);

        return $this->parseFilesFromDiff($diff);
    }

    private function parseFilesFromDiff(Diff $diff): FilesCollection
    {
        $files = [];
        /** @var File $file */
        foreach ($diff->getFiles() as $file) {
            $path = $this->unquotePath($file->isRename() ? $file->getNewName() : $file->getName());
            // File lists are separated by line breaks, so a path that contains one would be split into
            // other paths. A NUL byte can only come from a crafted diff: git paths cannot contain it.
            if (preg_match('/[\r\n\0]/', $path)) {
                continue;
            }

            $fileObject = $this->makeFileRelativeToProjectDir($path);
            if ($file->isDeletion() || !$this->filesystem->exists($fileObject->getPathname())) {
                continue;
            }

            $files[] = $fileObject;
        }

        return new FilesCollection($files);
    }

    private function makeFileRelativeToProjectDir(string $path): SplFileInfo
    {
        $filePath = $this->paths->makePathRelativeToProjectDir($path);

        return new SplFileInfo($filePath, dirname($filePath), $filePath);
    }

    /**
     * By default (core.quotePath), git quotes paths that contain special characters and escapes them
     * C-style, e.g. "Kirjap\303\266rssi.php" for "Kirjapörssi.php". Gitonomy removes the quotes but keeps
     * the escapes. Git always escapes a backslash in a path, so any backslash left here is an escape.
     */
    private function unquotePath(string $path): string
    {
        if (strlen($path) > 1 && str_starts_with($path, '"') && str_ends_with($path, '"')) {
            $path = substr($path, 1, -1);
        }

        return str_contains($path, '\\') ? stripcslashes($path) : $path;
    }
}

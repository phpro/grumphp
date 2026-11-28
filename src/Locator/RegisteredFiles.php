<?php

declare(strict_types=1);

namespace GrumPHP\Locator;

use GrumPHP\Collection\FilesCollection;
use GrumPHP\Git\GitRepository;
use GrumPHP\Util\Paths;

class RegisteredFiles
{
    /**
     * @var GitRepository
     */
    private $repository;

    /**
     * @var Paths
     */
    private $paths;

    /**
     * @var ListedFiles
     */
    private $listedFiles;

    public function __construct(GitRepository $repository, Paths $paths, ListedFiles $listedFiles)
    {
        $this->repository = $repository;
        $this->paths = $paths;
        $this->listedFiles = $listedFiles;
    }

    public function locate(): FilesCollection
    {
        // Make sure to only return the files that are registered to GIT inside current project directory.
        // With -z, git does not quote paths that contain special characters, such as "\303\244" for "ä",
        // which happens by default because of git's core.quotePath setting.
        $fileList = (string) $this->repository->run('ls-files', ['-z', $this->paths->getProjectDir()]);
        $allFiles = explode("\0", trim($fileList, "\0"));

        // File lists are separated by line breaks, so a path that contains one would be split into other paths.
        $allFiles = array_filter($allFiles, static fn (string $file): bool => !preg_match('/[\r\n]/', $file));

        return $this->listedFiles->locate(implode(PHP_EOL, $allFiles));
    }
}

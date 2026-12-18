<?php

namespace spec\GrumPHP\Locator;

use GrumPHP\Collection\FilesCollection;
use GrumPHP\Git\GitRepository;
use GrumPHP\Locator\ListedFiles;
use GrumPHP\Locator\RegisteredFiles;
use GrumPHP\Util\Paths;
use PhpSpec\ObjectBehavior;

class RegisteredFilesSpec extends ObjectBehavior
{
    function let(GitRepository $repository, Paths $paths, ListedFiles $listedFiles)
    {
        $this->beConstructedWith($repository, $paths, $listedFiles);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(RegisteredFiles::class);
    }

    function it_will_list_all_diffed_files(GitRepository $repository, Paths $paths, ListedFiles $listedFiles)
    {
        $paths->getProjectDir()->willReturn($projectDir = '/path/to/project');
        $files = ['file1.txt', 'file2.txt'];
        $repository->run('ls-files', ['-z', $projectDir])->willReturn(implode("\0", $files)."\0");
        $listedFiles->locate(implode(PHP_EOL, $files))->willReturn($expected = new FilesCollection());

        $result = $this->locate();
        $result->shouldBe($expected);
    }

    function it_will_list_files_with_special_characters_unquoted(GitRepository $repository, Paths $paths, ListedFiles $listedFiles)
    {
        $paths->getProjectDir()->willReturn($projectDir = '/path/to/project');
        $files = ['Kirjapörssi.php', 'with space.php', 'with"quote.php'];
        $repository->run('ls-files', ['-z', $projectDir])->willReturn(implode("\0", $files)."\0");
        $listedFiles->locate(implode(PHP_EOL, $files))->willReturn($expected = new FilesCollection());

        $result = $this->locate();
        $result->shouldBe($expected);
    }

    function it_will_not_split_files_with_line_breaks_into_other_paths(GitRepository $repository, Paths $paths, ListedFiles $listedFiles)
    {
        $paths->getProjectDir()->willReturn($projectDir = '/path/to/project');
        $repository->run('ls-files', ['-z', $projectDir])->willReturn("file1.txt\0evil\n../../outside.php\0evil\r.php\0file2.txt\0");
        $listedFiles->locate('file1.txt'.PHP_EOL.'file2.txt')->willReturn($expected = new FilesCollection());

        $result = $this->locate();
        $result->shouldBe($expected);
    }
}

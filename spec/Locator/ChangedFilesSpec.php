<?php

namespace spec\GrumPHP\Locator;

use Gitonomy\Git\Diff\Diff;
use Gitonomy\Git\Diff\File;
use Gitonomy\Git\WorkingCopy;
use GrumPHP\Collection\FilesCollection;
use GrumPHP\Git\GitRepository;
use GrumPHP\Locator\ChangedFiles;
use GrumPHP\Util\Filesystem;
use GrumPHP\Util\Paths;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Prophecy\Prophet;

class ChangedFilesSpec extends ObjectBehavior
{
    function let(GitRepository $repository, Filesystem $filesystem, Paths $paths)
    {
        $this->beConstructedWith($repository, $filesystem, $paths);
        $paths->makePathRelativeToProjectDir(Argument::type('string'))->will(
            function (array $arguments): string {
                return $arguments[0];
            }
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(ChangedFiles::class);
    }

    protected function mockFile($name, $isRename = false, $isDelete = false)
    {
        $prophet = new Prophet();
        $file = $prophet->prophesize(File::class);
        $file->getName()->willReturn($name);
        $file->getNewName()->willReturn($name);
        $file->isRename()->willReturn($isRename);
        $file->isDeletion()->willReturn($isDelete);
        return $file->reveal();
    }

    function it_will_list_all_diffed_files(GitRepository $repository, Filesystem $filesystem, Diff $diff, WorkingCopy $workingCopy)
    {
        $changedFile = $this->mockFile('file1.txt');
        $movedFile = $this->mockFile('file2.txt', true);
        $deletedFile = $this->mockFile('file3.txt', false, true);

        $filesystem->exists('file1.txt')->willReturn(true);
        $filesystem->exists('file2.txt')->willReturn(true);
        $filesystem->exists('file3.txt')->willReturn(false);

        $repository->getWorkingCopy()->willReturn($workingCopy);
        $workingCopy->getDiffStaged()->willReturn($diff);
        $diff->getFiles()->willReturn([$changedFile, $movedFile, $deletedFile]);

        $result = $this->locateFromGitRepository();
        $result->shouldBeAnInstanceOf(FilesCollection::class);
        $result[0]->getPathname()->shouldBe('file1.txt');
        $result[1]->getPathname()->shouldBe('file2.txt');
        $result->getIterator()->count()->shouldBe(2);
    }

    function it_will_not_list_non_existing_files(GitRepository $repository, Filesystem $filesystem, Diff $diff, WorkingCopy $workingCopy)
    {
        $changedFile = $this->mockFile('file1.txt');
        $filesystem->exists('file1.txt')->willReturn(false);

        $repository->getWorkingCopy()->willReturn($workingCopy);
        $workingCopy->getDiffStaged()->willReturn($diff);
        $diff->getFiles()->willReturn([$changedFile]);

        $result = $this->locateFromGitRepository();
        $result->shouldBeAnInstanceOf(FilesCollection::class);
        $result->getIterator()->count()->shouldBe(0);
    }

    function it_will_list_all_diffed_files_from_raw_diff_input(GitRepository $repository, Filesystem $filesystem)
    {
        $rawDiff = ':100644 100644 c09a0d49 77e5a35c M      file.txt

diff --git a/file.txt b/file.txt
new file mode 100644
index 0000000000000000000000000000000000000000..9766475a4185a151dc9d56d614ffb9aaea3bfd42
--- /dev/null
+++ b/file.txt
@@ -0,0 +1 @@
+content
';

        $repository->createRawDiff($rawDiff)->willReturn(Diff::parse($rawDiff));
        $filesystem->exists('file.txt')->willReturn(true);

        $result = $this->locateFromRawDiffInput($rawDiff);
        $result->shouldBeAnInstanceOf(FilesCollection::class);
        $result[0]->getPathname()->shouldBe('file.txt');
        $result->getIterator()->count()->shouldBe(1);
    }

    function it_will_unquote_paths_with_special_characters(GitRepository $repository, Filesystem $filesystem, Diff $diff, WorkingCopy $workingCopy)
    {
        // As git outputs them with core.quotePath enabled, which is the default
        $changedFile = $this->mockFile('Kirjap\303\266rssi.php');
        $quotedFile = $this->mockFile('"dir/with\"quote and \\\\backslash.php"');
        $movedFile = $this->mockFile('"moved/\303\244.php"', true);

        $filesystem->exists('Kirjapörssi.php')->willReturn(true);
        $filesystem->exists('dir/with"quote and \\backslash.php')->willReturn(true);
        $filesystem->exists('moved/ä.php')->willReturn(true);

        $repository->getWorkingCopy()->willReturn($workingCopy);
        $workingCopy->getDiffStaged()->willReturn($diff);
        $diff->getFiles()->willReturn([$changedFile, $quotedFile, $movedFile]);

        $result = $this->locateFromGitRepository();
        $result[0]->getPathname()->shouldBe('Kirjapörssi.php');
        $result[1]->getPathname()->shouldBe('dir/with"quote and \\backslash.php');
        $result[2]->getPathname()->shouldBe('moved/ä.php');
        $result->getIterator()->count()->shouldBe(3);
    }

    function it_will_not_list_paths_with_line_breaks_or_nul_bytes(GitRepository $repository, Filesystem $filesystem, Diff $diff, WorkingCopy $workingCopy)
    {
        $lineBreak = $this->mockFile('"evil\n../../outside.php"');
        $carriageReturn = $this->mockFile('"evil\r.php"');
        $nulByte = $this->mockFile('"evil\000.php"');
        $changedFile = $this->mockFile('file1.txt');

        $filesystem->exists(Argument::containingString('evil'))->shouldNotBeCalled();
        $filesystem->exists('file1.txt')->willReturn(true);

        $repository->getWorkingCopy()->willReturn($workingCopy);
        $workingCopy->getDiffStaged()->willReturn($diff);
        $diff->getFiles()->willReturn([$lineBreak, $carriageReturn, $nulByte, $changedFile]);

        $result = $this->locateFromGitRepository();
        $result[0]->getPathname()->shouldBe('file1.txt');
        $result->getIterator()->count()->shouldBe(1);
    }

    function it_will_unquote_paths_with_special_characters_from_raw_diff_input(GitRepository $repository, Filesystem $filesystem)
    {
        $rawDiff = ':000000 100644 00000000 9766475a A      "Kirjap\303\266rssi.php"

diff --git "a/Kirjap\303\266rssi.php" "b/Kirjap\303\266rssi.php"
new file mode 100644
index 0000000000000000000000000000000000000000..9766475a4185a151dc9d56d614ffb9aaea3bfd42
--- /dev/null
+++ "b/Kirjap\303\266rssi.php"
@@ -0,0 +1 @@
+content
';

        $repository->createRawDiff($rawDiff)->willReturn(Diff::parse($rawDiff));
        $filesystem->exists('Kirjapörssi.php')->willReturn(true);

        $result = $this->locateFromRawDiffInput($rawDiff);
        $result[0]->getPathname()->shouldBe('Kirjapörssi.php');
        $result->getIterator()->count()->shouldBe(1);
    }
}

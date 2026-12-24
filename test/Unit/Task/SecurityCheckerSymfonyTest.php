<?php

declare(strict_types=1);

namespace GrumPHPTest\Unit\Task;

use GrumPHP\Task\Context\GitPreCommitContext;
use GrumPHP\Task\Context\RunContext;
use GrumPHP\Task\SecurityCheckerSymfony;
use GrumPHP\Task\TaskInterface;
use GrumPHP\Test\Task\AbstractExternalTaskTestCase;

class SecurityCheckerSymfonyTest extends AbstractExternalTaskTestCase
{
    protected function provideTask(): TaskInterface
    {
        return new SecurityCheckerSymfony(
            $this->processBuilder->reveal(),
            $this->formatter->reveal()
        );
    }

    public static function provideConfigurableOptions(): iterable
    {
        yield 'defaults' => [
            [],
            [
                'lockfile' => './composer.lock',
                'format' => null,
                'run_always' => false,
            ]
        ];
    }

    public static function provideRunContexts(): iterable
    {
        yield 'run-context' => [
            true,
            self::mockContext(RunContext::class)
        ];

        yield 'pre-commit-context' => [
            true,
            self::mockContext(GitPreCommitContext::class)
        ];

        yield 'other' => [
            false,
            self::mockContext()
        ];
    }

    public static function provideFailsOnStuff(): iterable
    {
        yield 'exitCode1' => [
            [],
            self::mockContext(RunContext::class, ['composer.lock']),
            function () {
                $this->mockProcessBuilder('symfony', $process = self::mockProcess(1));
                $this->formatter->format($process)->willReturn('nope');
            },
            'nope'
        ];
    }

    public static function providePassesOnStuff(): iterable
    {
        yield 'exitCode0' => [
            [],
            self::mockContext(RunContext::class, ['composer.lock']),
            function () {
                $this->mockProcessBuilder('symfony', self::mockProcess(0));
            }
        ];
        yield 'exitCode0WhenRunAlways' => [
            [
                'run_always' => true
            ],
            self::mockContext(RunContext::class, ['notrelated.php']),
            function () {
                $this->mockProcessBuilder('symfony', self::mockProcess(0));
            }
        ];
    }

    public static function provideSkipsOnStuff(): iterable
    {
        yield 'no-files' => [
            [],
            self::mockContext(RunContext::class),
            function () {}
        ];
        yield 'no-composer-file' => [
            [],
            self::mockContext(RunContext::class, ['thisisnotacomposerfile.lock']),
            function () {}
        ];
    }

    public static function provideExternalTaskRuns(): iterable
    {
        yield 'dot-slash-path-in-subdirectory' => [
            ['lockfile' => './src/composer.lock'],
            self::mockContext(RunContext::class, ['src/composer.lock']),
            'symfony',
            [
                'security:check',
                '--dir=./src/composer.lock',
            ]
        ];
        yield 'defaults' => [
            [],
            self::mockContext(RunContext::class, ['composer.lock']),
            'symfony',
            [
                'security:check',
                '--dir=./composer.lock',
            ]
        ];

        yield 'format' => [
            [
                'format' => 'json',
            ],
            self::mockContext(RunContext::class, ['composer.lock']),
            'symfony',
            [
                'security:check',
                '--dir=./composer.lock',
                '--format=json'
            ]
        ];
    }
}

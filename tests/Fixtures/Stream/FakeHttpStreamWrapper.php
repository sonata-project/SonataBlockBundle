<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sonata\BlockBundle\Tests\Fixtures\Stream;

/**
 * Replaces the "http" stream wrapper in tests, so no real network request is made.
 */
final class FakeHttpStreamWrapper
{
    public static string $body = '';

    public static int $chunkSize = 8192;

    public static int $delayMicroseconds = 0;

    /**
     * @var resource|null
     */
    public $context;

    private int $position = 0;

    public static function register(string $body, int $chunkSize = 8192, int $delayMicroseconds = 0): void
    {
        self::$body = $body;
        self::$chunkSize = $chunkSize;
        self::$delayMicroseconds = $delayMicroseconds;

        stream_wrapper_unregister('http');
        stream_wrapper_register('http', self::class);
    }

    public static function restore(): void
    {
        stream_wrapper_restore('http');
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->position = 0;

        return true;
    }

    public function stream_read(int $count): string
    {
        if (self::$delayMicroseconds > 0) {
            usleep(self::$delayMicroseconds);
        }

        $chunk = substr(self::$body, $this->position, min($count, self::$chunkSize));
        $this->position += \strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->position >= \strlen(self::$body);
    }

    /**
     * @return array<int|string, int>
     */
    public function stream_stat(): array
    {
        return [];
    }
}

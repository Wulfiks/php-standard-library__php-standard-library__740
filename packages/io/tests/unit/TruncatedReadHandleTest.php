<?php

declare(strict_types=1);

namespace Psl\IO\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Psl\IO;
use Psl\Exception\InvalidArgumentException;
use RuntimeException;

final class TruncatedReadHandleTest extends TestCase
{
    public function testConstructorThrowsOnNegativeLimit(): void
    {
        $underlying = new IO\MemoryHandle('hello');
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Limit must be non-negative.');

        new IO\TruncatedReadHandle($underlying, -1);
    }

    public function testReadCappedBytes(): void
    {
        $underlying = new IO\MemoryHandle('hello world');
        $handle = new IO\TruncatedReadHandle($underlying, 5);

        static::assertSame('hello', $handle->read());
        static::assertSame('', $handle->read());
        static::assertTrue($handle->reachedEndOfDataSource());
    }

    public function testReadPartialCappedBytes(): void
    {
        $underlying = new IO\MemoryHandle('hello world');
        $handle = new IO\TruncatedReadHandle($underlying, 8);

        static::assertSame('hell', $handle->read(4));
        static::assertSame('o wo', $handle->read(4));
        static::assertSame('', $handle->read());
        static::assertTrue($handle->reachedEndOfDataSource());
    }

    public function testReachedEndOfDataSourceWhenUnderlyingEof(): void
    {
        $underlying = new IO\MemoryHandle('hi');
        $handle = new IO\TruncatedReadHandle($underlying, 5);

        static::assertFalse($handle->reachedEndOfDataSource());
        static::assertSame('hi', $handle->readAll());
        static::assertTrue($handle->reachedEndOfDataSource());
    }

    public function testTryReadCapped(): void
    {
        $underlying = new IO\MemoryHandle('hello world');
        $handle = new IO\TruncatedReadHandle($underlying, 5);

        static::assertSame('hello', $handle->tryRead());
        static::assertSame('', $handle->tryRead());
    }

    public function testClosePropagatesToUnderlying(): void
    {
        $underlying = new IO\MemoryHandle('hello');
        $handle = new IO\TruncatedReadHandle($underlying, 5);

        static::assertFalse($handle->isClosed());
        static::assertFalse($underlying->isClosed());

        $handle->close();

        static::assertTrue($handle->isClosed());
        static::assertTrue($underlying->isClosed());
    }

    public function testReadAfterCloseThrows(): void
    {
        $underlying = new IO\MemoryHandle('hello');
        $handle = new IO\TruncatedReadHandle($underlying, 5);

        $handle->close();

        $this->expectException(IO\Exception\AlreadyClosedException::class);
        $handle->read();
    }

    public function testTryReadAfterCloseThrows(): void
    {
        $underlying = new IO\MemoryHandle('hello');
        $handle = new IO\TruncatedReadHandle($underlying, 5);

        $handle->close();

        $this->expectException(IO\Exception\AlreadyClosedException::class);
        $handle->tryRead();
    }
}

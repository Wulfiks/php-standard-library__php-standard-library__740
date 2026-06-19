<?php

declare(strict_types=1);

namespace Psl\IO;

use Override;
use Psl\Async\CancellationTokenInterface;
use Psl\Async\NullCancellationToken;
use Psl\Exception\InvalidArgumentException;

use function min;
use function strlen;

/**
 * A read handle that wraps an underlying handle and limits the total number
 * of bytes that can be read from it.
 *
 * Once the limit is reached, it acts as if the end of stream has been reached,
 * returning empty strings from read/tryRead.
 *
 * @api
 */
final class TruncatedReadHandle implements ReadHandleInterface, CloseHandleInterface
{
    use ReadHandleConvenienceMethodsTrait;

    private bool $closed = false;
    private int $remaining;

    /**
     * @param null|positive-int $limit
     */
    public function __construct(
        private ReadHandleInterface $handle,
        int $limit,
    ) {
        if ($limit < 0) {
            throw new InvalidArgumentException('Limit must be non-negative.');
        }

        $this->remaining = $limit;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reachedEndOfDataSource(): bool
    {
        $this->assertHandleIsOpen();

        if ($this->remaining <= 0) {
            return true;
        }

        return $this->handle->reachedEndOfDataSource();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tryRead(null|int $maxBytes = null): string
    {
        $this->assertHandleIsOpen();

        if ($this->remaining <= 0) {
            return '';
        }

        $capBytes = $this->remaining;
        if ($maxBytes !== null) {
            $capBytes = min($maxBytes, $this->remaining);
        }

        $data = $this->handle->tryRead($capBytes);
        $this->remaining -= strlen($data);

        return $data;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(
        null|int $maxBytes = null,
        CancellationTokenInterface $cancellation = new NullCancellationToken(),
    ): string {
        $this->assertHandleIsOpen();

        if ($this->remaining <= 0) {
            return '';
        }

        $capBytes = $this->remaining;
        if ($maxBytes !== null) {
            $capBytes = min($maxBytes, $this->remaining);
        }

        $data = $this->handle->read($capBytes, $cancellation);
        $this->remaining -= strlen($data);

        return $data;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isClosed(): bool
    {
        return $this->closed;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function close(): void
    {
        if ($this->closed) {
            return;
        }

        $this->closed = true;
        $this->remaining = 0;

        if ($this->handle instanceof CloseHandleInterface) {
            $this->handle->close();
        }
    }

    /**
     * @throws Exception\AlreadyClosedException If the handle has been closed.
     */
    private function assertHandleIsOpen(): void
    {
        if ($this->closed) {
            throw new Exception\AlreadyClosedException('Handle has already been closed.');
        }
    }
}

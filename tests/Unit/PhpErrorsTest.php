<?php

namespace App\Tests\Unit;

use App\Service\PhpErrors;
use PHPUnit\Framework\TestCase;

class PhpErrorsTest extends TestCase
{
    public function testConvertsWarningsToExceptions(): void
    {
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('boom');

        PhpErrors::run(static fn () => trigger_error('boom', E_USER_WARNING));
    }

    public function testRestoresThePreviousErrorHandler(): void
    {
        $handler = static fn (): bool => false;
        set_error_handler($handler);

        try {
            PhpErrors::run(static fn () => null);

            $current = set_error_handler(static fn (): bool => false);
            restore_error_handler();

            self::assertSame($handler, $current);
        } finally {
            restore_error_handler();
        }
    }
}

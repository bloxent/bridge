<?php

declare(strict_types=1);

namespace Bridge;

use RuntimeException;

/** No, and why, in one word the shop knows. */
final class Refused extends RuntimeException
{
    public function __construct(public readonly string $word, public readonly string $text = '')
    {
        parent::__construct($word);
    }
}

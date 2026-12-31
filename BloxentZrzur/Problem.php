<?php

namespace Paymenter\Extensions\Others\BloxentZrzur;

use RuntimeException;

/** Zrzur said no, or did not answer (status 0). */
final class Problem extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $type, public readonly int $wait = 0)
    {
        parent::__construct("Zrzur: $status $type");
    }

    /** For the owner. */
    public function said(): string
    {
        return match (true) {
            $this->status === 0 => 'Zrzur did not answer.',
            $this->status === 401 => 'Zrzur does not know this token.',
            $this->status === 403 => 'The bot may not do this. Look at its rights in the server, and whether its role stands above the roles it gives.',
            $this->status === 404 => 'This is not there, or the bot does not see it.',
            $this->status === 429 => 'Zrzur asks for a pause.',
            $this->status >= 500 => 'Zrzur has a problem at the moment.',
            default => "Zrzur refused it ($this->type).",
        };
    }
}

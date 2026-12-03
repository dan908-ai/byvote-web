<?php

namespace App\Services;

use RuntimeException;

/** Kesalahan bisnis saat voting/checkout; pesannya aman ditampilkan ke pengguna. */
class VoteException extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason = 'invalid')
    {
        parent::__construct($message);
    }
}

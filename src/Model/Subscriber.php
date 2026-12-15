<?php

namespace App\Model;

final readonly class Subscriber
{
    public string $email;

    public function __construct(
        string $email,
        public \DateTimeImmutable $subscribedAt,
    ) {
        $this->email = mb_strtolower(trim($email));
    }
}

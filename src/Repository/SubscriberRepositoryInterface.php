<?php

namespace App\Repository;

use App\Model\Subscriber;

interface SubscriberRepositoryInterface
{
    /** @return list<Subscriber> sorted by email */
    public function all(): array;

    /** Keeps the existing subscription when the address is already there: its date is the proof of consent. */
    public function add(Subscriber $subscriber): void;

    public function remove(string $email): void;
}

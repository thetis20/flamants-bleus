<?php

namespace App\Repository\InMemory;

use App\Model\Subscriber;
use App\Repository\SubscriberRepositoryInterface;

final class InMemorySubscriberRepository implements SubscriberRepositoryInterface
{
    /** @var array<string, Subscriber> */
    private array $subscribers = [];

    public function all(): array
    {
        ksort($this->subscribers);

        return array_values($this->subscribers);
    }

    public function add(Subscriber $subscriber): void
    {
        $this->subscribers[$subscriber->email] ??= $subscriber;
    }

    public function remove(string $email): void
    {
        unset($this->subscribers[mb_strtolower(trim($email))]);
    }
}

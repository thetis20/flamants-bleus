<?php

namespace App\Repository\Firestore;

use App\Model\Subscriber;
use App\Repository\SubscriberRepositoryInterface;
use Google\Cloud\Core\Exception\ConflictException;
use Google\Cloud\Core\Timestamp;
use Google\Cloud\Firestore\DocumentReference;
use Google\Cloud\Firestore\FirestoreClient;

final class FirestoreSubscriberRepository implements SubscriberRepositoryInterface
{
    private const COLLECTION = 'newsletter_subscribers';

    public function __construct(private FirestoreClient $db)
    {
    }

    public function all(): array
    {
        $subscribers = [];
        foreach ($this->db->collection(self::COLLECTION)->documents() as $doc) {
            $subscribers[] = new Subscriber(
                $doc['email'],
                \DateTimeImmutable::createFromInterface($doc['subscribedAt']->get()),
            );
        }
        usort($subscribers, fn (Subscriber $a, Subscriber $b) => strcmp($a->email, $b->email));

        return $subscribers;
    }

    public function add(Subscriber $subscriber): void
    {
        try {
            $this->document($subscriber->email)->create([
                'email' => $subscriber->email,
                'subscribedAt' => new Timestamp($subscriber->subscribedAt),
            ]);
        } catch (ConflictException) {
        }
    }

    public function remove(string $email): void
    {
        $this->document(mb_strtolower(trim($email)))->delete();
    }

    /** A valid address may contain a slash, which a document id may not. */
    private function document(string $email): DocumentReference
    {
        return $this->db->collection(self::COLLECTION)->document(hash('sha256', $email));
    }
}

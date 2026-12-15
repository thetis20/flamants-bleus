<?php

namespace App;

use App\Model\Subscriber;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** The mailto link that opens a newsletter draft in the member's own mail client. */
final class NewsletterDraft
{
    /** Some mail clients cut longer links, which would silently drop subscribers. */
    private const MAX_LENGTH = 2000;

    public function __construct(
        private UrlGeneratorInterface $urls,
        #[Autowire('%app.contact_email%')] private string $contactEmail,
    ) {
    }

    /** @param list<Subscriber> $subscribers */
    public function fits(array $subscribers): bool
    {
        return \strlen($this->link($subscribers)) <= self::MAX_LENGTH;
    }

    /** @param list<Subscriber> $subscribers put in Bcc so that they cannot see each other */
    public function link(array $subscribers = []): string
    {
        $fields = [
            'subject' => 'Les Flamants Bleus : nos prochaines dates',
            'body' => implode("\r\n", [
                '', '', '',
                '--',
                'Vous recevez cet email car vous êtes inscrit·e à la newsletter des Flamants Bleus.',
                'Se désinscrire : '.$this->urls->generate('newsletter_unsubscribe', [], UrlGeneratorInterface::ABSOLUTE_URL),
            ]),
        ];
        $query = http_build_query($fields, '', '&', \PHP_QUERY_RFC3986);
        if ($subscribers) {
            $query = 'bcc='.implode(',', array_map(rawurlencode(...), array_column($subscribers, 'email'))).'&'.$query;
        }

        return 'mailto:'.$this->contactEmail.'?'.$query;
    }
}

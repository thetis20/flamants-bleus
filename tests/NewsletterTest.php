<?php

namespace App\Tests;

use App\Model\Subscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

final class NewsletterTest extends WebTestCase
{
    public function testVisitorSubscribesFromTheEndOfTheHomePage(): void
    {
        $crawler = $this->client->request('GET', '/');
        self::assertCount(1, $crawler->filter('main > section:last-child.newsletter'));

        $this->client->submitForm('S\'inscrire', ['newsletter[email]' => 'Camille@Example.org']);

        self::assertResponseRedirects('/newsletter/merci');
        $subscribers = $this->subscribers()->all();
        self::assertCount(1, $subscribers);
        self::assertSame('camille@example.org', $subscribers[0]->email);
        self::assertSame('2026-10-27 15:00', $subscribers[0]->subscribedAt->format('Y-m-d H:i'));

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('main a[href="/newsletter/desinscription"]');
    }

    public function testVisitorGetsNoCookie(): void
    {
        $this->client->request('GET', '/');
        $this->client->submitForm('S\'inscrire', ['newsletter[email]' => 'camille@example.org']);
        $this->client->followRedirect();

        self::assertSame([], $this->client->getCookieJar()->all());
    }

    public function testSubscribingTwiceLooksTheSameAndKeepsTheFirstDate(): void
    {
        $this->givenSubscriber('camille@example.org', '2026-01-05');

        $this->client->request('GET', '/newsletter');
        $this->client->submitForm('S\'inscrire', ['newsletter[email]' => 'camille@example.org']);

        self::assertResponseRedirects('/newsletter/merci');
        self::assertCount(1, $this->subscribers()->all());
        self::assertSame('2026-01-05', $this->subscribers()->all()[0]->subscribedAt->format('Y-m-d'));
    }

    #[DataProvider('invalidEmails')]
    public function testInvalidAddressIsRefused(string $email): void
    {
        $this->client->request('GET', '/');
        $this->client->submitForm('S\'inscrire', ['newsletter[email]' => $email]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.newsletter .field-errors');
        self::assertSame([], $this->subscribers()->all());
    }

    public static function invalidEmails(): iterable
    {
        yield 'empty' => [''];
        yield 'not an address' => ['camille'];
        yield 'two addresses' => ['camille@example.org,bob@example.org'];
        yield 'too long' => [str_repeat('a', 250).'@example.org'];
    }

    public function testRobotFillingTheHiddenFieldIsNotSubscribed(): void
    {
        $this->client->request('GET', '/');
        $this->client->submitForm('S\'inscrire', [
            'newsletter[email]' => 'robot@example.org',
            'newsletter[website]' => 'https://spam.example',
        ]);

        self::assertResponseRedirects('/newsletter/merci');
        self::assertSame([], $this->subscribers()->all());
    }

    public function testSubscriberUnsubscribes(): void
    {
        $this->givenSubscriber('camille@example.org');
        $this->givenSubscriber('bob@example.org');

        $this->client->request('GET', '/newsletter/desinscription');
        $this->client->submitForm('Se désinscrire', ['newsletter[email]' => ' Camille@example.org ']);

        self::assertResponseRedirects('/newsletter/desinscription/confirmee');
        self::assertSame(['bob@example.org'], array_column($this->subscribers()->all(), 'email'));
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testUnknownAddressGetsTheSameAnswerAsAKnownOne(): void
    {
        $this->client->request('GET', '/newsletter/desinscription');
        $this->client->submitForm('Se désinscrire', ['newsletter[email]' => 'inconnue@example.org']);

        self::assertResponseRedirects('/newsletter/desinscription/confirmee');
    }

    #[DataProvider('secondaryPages')]
    public function testSecondaryPagesStayOutOfSearchResults(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('meta[name="robots"][content="noindex"]');
    }

    public static function secondaryPages(): iterable
    {
        yield ['/newsletter/merci'];
        yield ['/newsletter/desinscription'];
        yield ['/newsletter/desinscription/confirmee'];
    }

    public function testListIsReservedToMembers(): void
    {
        $this->client->request('GET', '/admin/newsletter');

        self::assertResponseRedirects('/connexion');
    }

    public function testMemberSeesAndCopiesTheList(): void
    {
        $this->givenSubscriber('camille@example.org', '2026-01-05');
        $this->givenSubscriber('bob@example.org');
        $this->loginAsMember();

        $crawler = $this->client->request('GET', '/admin/newsletter');

        self::assertAnySelectorTextContains('td', '5 janv. 2026');
        self::assertSame('bob@example.org, camille@example.org', $crawler->selectButton('Copier la liste')->attr('data-copy'));
    }

    public function testDraftHidesSubscribersFromEachOther(): void
    {
        $this->givenSubscriber('bob@example.org');
        $this->givenSubscriber('a&to=x@example.org');
        $this->loginAsMember();

        $crawler = $this->client->request('GET', '/admin/newsletter');
        [$to, $fields] = $this->draft($crawler);

        self::assertSame('contact@cielesflamantsbleus.fr', $to);
        self::assertSame(['bcc', 'subject', 'body'], array_keys($fields));
        self::assertSame('a&to=x@example.org,bob@example.org', $fields['bcc']);
        self::assertStringContainsString('http://localhost/newsletter/desinscription', $fields['body']);
        // RFC 6068: an encoded comma would belong to an address instead of separating two.
        self::assertStringContainsString('bcc=a%26to%3Dx%40example.org,bob%40example.org&', $crawler->selectLink('Créer un email')->attr('href'));
    }

    public function testListTooLongForALinkMustBePasted(): void
    {
        for ($i = 0; $i < 100; ++$i) {
            $this->givenSubscriber(\sprintf('personne-%03d@example.org', $i));
        }
        $this->loginAsMember();

        $crawler = $this->client->request('GET', '/admin/newsletter');
        [, $fields] = $this->draft($crawler);

        self::assertArrayNotHasKey('bcc', $fields);
        self::assertStringContainsString('/newsletter/desinscription', $fields['body']);
        self::assertSelectorTextContains('.newsletter-paste', 'Cci');
        self::assertCount(100, explode(', ', $crawler->selectButton('Copier la liste')->attr('data-copy')));
    }

    public function testEmptyListHasNothingToSend(): void
    {
        $this->loginAsMember();

        $crawler = $this->client->request('GET', '/admin/newsletter');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->selectLink('Créer un email'));
        self::assertCount(0, $crawler->selectButton('Copier la liste'));
    }

    public function testMemberErasesASubscriber(): void
    {
        $this->givenSubscriber('camille@example.org');
        $this->loginAsMember();

        $crawler = $this->client->request('GET', '/admin/newsletter');
        $this->client->submit($crawler->selectButton('Supprimer')->form());

        self::assertResponseRedirects('/admin/newsletter');
        self::assertSame([], $this->subscribers()->all());
    }

    public function testErasingNeedsAValidToken(): void
    {
        $this->givenSubscriber('camille@example.org');
        $this->loginAsMember();

        $this->client->request('POST', '/admin/newsletter/supprimer', ['email' => 'camille@example.org', '_token' => 'faux']);

        self::assertCount(1, $this->subscribers()->all());
    }

    public function testLegalPageDescribesTheNewsletter(): void
    {
        $this->client->request('GET', '/mentions-legales');

        self::assertSelectorExists('main a[href="/newsletter/desinscription"]');
        self::assertSelectorTextNotContains('main', 'pas de formulaire');
    }

    private function givenSubscriber(string $email, string $date = '2026-10-01'): void
    {
        $this->subscribers()->add(new Subscriber($email, new \DateTimeImmutable($date)));
    }

    /** @return array{string, array<string, string>} recipient and decoded fields of the mailto link */
    private function draft(Crawler $crawler): array
    {
        $href = $crawler->selectLink('Créer un email')->attr('href');
        self::assertStringStartsWith('mailto:', $href);
        [$to, $query] = explode('?', substr($href, 7), 2);
        $fields = [];
        foreach (explode('&', $query) as $pair) {
            [$name, $value] = explode('=', $pair, 2);
            $fields[$name] = rawurldecode($value);
        }

        return [$to, $fields];
    }
}

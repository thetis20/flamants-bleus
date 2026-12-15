<?php

namespace App\Controller;

use App\Form\NewsletterType;
use App\Model\Subscriber;
use App\Repository\SubscriberRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Answers never tell whether an address was on the list, and confirmations are pages
 * rather than flash messages, which would give visitors a session cookie.
 */
#[Route('/newsletter')]
final class NewsletterController extends AbstractController
{
    public function __construct(private SubscriberRepositoryInterface $subscribers)
    {
    }

    #[Route('', name: 'newsletter', methods: ['GET', 'POST'])]
    public function subscribe(Request $request, ClockInterface $clock): Response
    {
        $form = $this->createForm(NewsletterType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null === $form->get('website')->getData()) {
                $this->subscribers->add(new Subscriber($form->get('email')->getData(), $clock->now()));
            }

            return $this->redirectToRoute('newsletter_thanks');
        }

        return $this->render('newsletter/subscribe.html.twig', ['form' => $form]);
    }

    #[Route('/merci', name: 'newsletter_thanks', methods: ['GET'])]
    public function thanks(): Response
    {
        return $this->render('newsletter/thanks.html.twig');
    }

    #[Route('/desinscription', name: 'newsletter_unsubscribe', methods: ['GET', 'POST'])]
    public function unsubscribe(Request $request): Response
    {
        $form = $this->createForm(NewsletterType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->subscribers->remove($form->get('email')->getData());

            return $this->redirectToRoute('newsletter_unsubscribed');
        }

        return $this->render('newsletter/unsubscribe.html.twig', ['form' => $form]);
    }

    #[Route('/desinscription/confirmee', name: 'newsletter_unsubscribed', methods: ['GET'])]
    public function unsubscribed(): Response
    {
        return $this->render('newsletter/unsubscribed.html.twig');
    }
}

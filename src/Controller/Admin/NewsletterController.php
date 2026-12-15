<?php

namespace App\Controller\Admin;

use App\NewsletterDraft;
use App\Repository\SubscriberRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/newsletter')]
final class NewsletterController extends AbstractController
{
    public function __construct(private SubscriberRepositoryInterface $subscribers)
    {
    }

    #[Route('', name: 'admin_newsletter', methods: ['GET'])]
    public function list(NewsletterDraft $draft): Response
    {
        $subscribers = $this->subscribers->all();
        $fits = $draft->fits($subscribers);

        return $this->render('admin/newsletter/list.html.twig', [
            'subscribers' => $subscribers,
            'draft_fits' => $fits,
            'draft_link' => $draft->link($fits ? $subscribers : []),
        ]);
    }

    #[Route('/supprimer', name: 'admin_newsletter_delete', methods: ['POST'])]
    public function delete(Request $request): Response
    {
        $email = $request->getPayload()->getString('email');

        if ($this->isCsrfTokenValid('delete-subscriber-'.$email, $request->getPayload()->getString('_token'))) {
            $this->subscribers->remove($email);
            $this->addFlash('success', \sprintf('%s retiré·e de la newsletter.', $email));
        }

        return $this->redirectToRoute('admin_newsletter');
    }
}

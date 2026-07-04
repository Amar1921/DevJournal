<?php


namespace App\Controller;

use App\Entity\ContactMessage;
use App\Form\ContactType;
use App\Repository\ContactMessageRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

class ContactController extends AbstractController
{
    public function __construct(
        #[Autowire(service: 'limiter.contact_form')]
        private readonly RateLimiterFactory $contactFormLimiter,
        #[Autowire('%env(CONTACT_RECIPIENT)%')]
        private readonly string             $recipientEmail,
        #[Autowire('%env(MAILER_FROM)%')]
        private readonly string             $fromEmail,
    )
    {
    }

    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(
        Request                  $request,
        ContactMessageRepository $repository,
        MailerInterface          $mailer,
    ): Response
    {
        $contactMessage = new ContactMessage();
        $form = $this->createForm(ContactType::class, $contactMessage);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // 1. Honeypot : si ce champ caché est rempli, c'est un bot -> on fait
            // semblant que tout s'est bien passé, sans rien envoyer ni enregistrer.
            $honeypot = $form->get('website')->getData();
            if (!empty($honeypot)) {
                $this->addFlash('success', 'Votre message a bien été envoyé, merci !');

                return $this->redirectToRoute('app_contact');
            }

            // 2. Timing : un formulaire rempli en moins de 3 secondes est
            // très probablement soumis par un script, pas par un humain.
            $renderedAt = (int)$form->get('renderedAt')->getData();
            if (time() - $renderedAt < 3) {
                $this->addFlash('error', "Une erreur est survenue, merci de réessayer.");

                return $this->redirectToRoute('app_contact');
            }

            // 3. Rate limiting par IP : 5 messages max par heure.
            $limiter = $this->contactFormLimiter->create($request->getClientIp());
            if (!$limiter->consume(1)->isAccepted()) {
                $this->addFlash('error', 'Trop de messages envoyés récemment, merci de réessayer plus tard.');

                return $this->redirectToRoute('app_contact');
            }

            $contactMessage->setIpAddress($request->getClientIp());
            $repository->save($contactMessage);

            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, 'Blog — Formulaire de contact'))
                ->to($this->recipientEmail)
                ->replyTo(new Address($contactMessage->getEmail(), $contactMessage->getName()))
                ->subject(sprintf('[Contact blog] %s', $contactMessage->getSubject()))
                ->htmlTemplate('contact/email.html.twig')
                ->context(['contactMessage' => $contactMessage]);

            $mailer->send($email);

            $this->addFlash('success', 'Votre message a bien été envoyé, merci ! Je réponds généralement sous 24-48h.');

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'form' => $form,
        ]);
    }
}

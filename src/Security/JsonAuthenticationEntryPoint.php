<?php


namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Point d'entree d'authentification.
 *
 * - Si la requete attend du JSON (appels fetch de la SPA vers /api/admin),
 *   on renvoie un 401 JSON. La SPA intercepte ce 401 et redirige vers /login.
 * - Sinon (navigation HTML classique, ex. /admin-spa tape dans l'URL),
 *   on redirige vers le formulaire de login standard.
 */
final class JsonAuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    )
    {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if ($this->expectsJson($request)) {
            return new JsonResponse(
                ['error' => 'authentication_required', 'message' => 'Authentification requise.'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }

    private function expectsJson(Request $request): bool
    {
        // appels API ou requetes XHR/fetch demandant du JSON
        return str_starts_with($request->getPathInfo(), '/api/')
            || 'json' === $request->getContentTypeFormat()
            || str_contains((string)$request->headers->get('Accept'), 'application/json')
            || 'XMLHttpRequest' === $request->headers->get('X-Requested-With');
    }
}

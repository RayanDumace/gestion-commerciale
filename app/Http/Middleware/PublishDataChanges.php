<?php

namespace App\Http\Middleware;

use App\Support\DataChanges;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute l'en-tête X-Data-Changed aux mutations réussies.
 *
 * Les fenêtres du front s'abonnent uniquement aux tags qu'elles affichent :
 * une facture créée ne rafraîchit donc pas la fenêtre de décaissement.
 */
class PublishDataChanges
{
    public function __construct(private readonly DataChanges $dataChanges) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->dataChanges->reset();

        $response = $next($request);

        if (! $this->isMutation($request) || $response->getStatusCode() >= 400) {
            return $response;
        }

        if ($response->isRedirect() && str_contains((string) $response->headers->get('Location'), 'login')) {
            return $response;
        }

        $route = $request->route();
        $action = $route?->getActionName();
        $tags = $this->dataChanges->resolve(
            $request->method(),
            is_string($action) ? $action : null,
            trim($request->path(), '/'),
            $route?->parameters() ?? [],
        );

        if ($tags !== []) {
            $response->headers->set(
                config('data-changes.header', 'X-Data-Changed'),
                implode(',', $tags),
            );
        }

        return $response;
    }

    private function isMutation(Request $request): bool
    {
        return in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }
}

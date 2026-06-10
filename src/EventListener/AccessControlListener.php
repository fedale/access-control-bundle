<?php

namespace Fedale\AccessControlBundle\EventListener;

use Fedale\AccessControlBundle\Contract\AccessDecisionManagerInterface;
use Fedale\AccessControlBundle\Enum\AccessDecision;
use Fedale\AccessControlBundle\Event\AccessDeniedEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(
 event: KernelEvents::REQUEST,
 priority: -10
)]
final class AccessControlListener
{
    public function __construct(
        private readonly AccessDecisionManagerInterface $manager,
        private readonly EventDispatcherInterface $dispatcher,
    ) {
    }

    public function __invoke(
        RequestEvent $event
    ): void {

        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (AccessDecision::DENY !== $this->manager->decide($request)) {
            return;
        }

        // L'evento permette di sovrascrivere la risposta (logging, JSON
        // custom, pagina di errore brandizzata, ...). Se nessun listener
        // imposta una risposta, si ricade sul default negoziato.
        $deniedEvent = new AccessDeniedEvent($request);
        $this->dispatcher->dispatch($deniedEvent);

        $event->setResponse(
            $deniedEvent->getResponse() ?? $this->defaultResponse($request),
        );
    }

    private function defaultResponse(Request $request): Response
    {
        if ($this->expectsJson($request)) {
            return new JsonResponse(
                ['error' => 'Access denied'],
                Response::HTTP_FORBIDDEN,
            );
        }

        return new Response(
            'Access denied',
            Response::HTTP_FORBIDDEN,
        );
    }

    private function expectsJson(Request $request): bool
    {
        foreach ($request->getAcceptableContentTypes() as $type) {
            if (str_contains($type, 'json')) {
                return true;
            }
        }

        return false;
    }
}

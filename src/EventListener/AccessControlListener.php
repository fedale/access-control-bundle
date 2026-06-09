<?php

namespace Fedale\AccessControlBundle\EventListener;

use Fedale\AccessControlBundle\Contract\AccessDecisionManagerInterface;
use Fedale\AccessControlBundle\Enum\AccessDecision;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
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
        private readonly AccessDecisionManagerInterface $manager
    ) {
    }

    public function __invoke(
        RequestEvent $event
    ): void {

        if (!$event->isMainRequest()) {
            return;
        }

        $decision = $this->manager
            ->decide(
                $event->getRequest()
            );

        if (
            $decision === AccessDecision::DENY
        ) {
            $event->setResponse(
                new Response(
                    'Access denied',
                    Response::HTTP_FORBIDDEN
                )
            );
        }
    }
}

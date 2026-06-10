<?php

namespace Fedale\AccessControlBundle\Event;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched right before the access-control listener denies a request.
 *
 * Listeners can inspect the request and set a custom Response (a JSON body,
 * a branded error page, a redirect, ...). If no listener sets one, the
 * AccessControlListener falls back to a content-negotiated 403.
 */
final class AccessDeniedEvent extends Event
{
    private ?Response $response = null;

    public function __construct(
        private readonly Request $request,
    ) {
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    public function setResponse(?Response $response): void
    {
        $this->response = $response;
    }

    public function hasResponse(): bool
    {
        return null !== $this->response;
    }
}

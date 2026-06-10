<?php

namespace Fedale\AccessControlBundle\Tests\EventListener;

use Fedale\AccessControlBundle\Contract\AccessDecisionManagerInterface;
use Fedale\AccessControlBundle\Enum\AccessDecision;
use Fedale\AccessControlBundle\Event\AccessDeniedEvent;
use Fedale\AccessControlBundle\EventListener\AccessControlListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[CoversClass(AccessControlListener::class)]
final class AccessControlListenerTest extends TestCase
{
    public function testAllowDecisionSetsNoResponse(): void
    {
        $event = $this->dispatch(AccessDecision::ALLOW, Request::create('/'));

        self::assertNull($event->getResponse());
    }

    public function testSubRequestIsIgnoredWithoutDeciding(): void
    {
        $manager = $this->createMock(AccessDecisionManagerInterface::class);
        $manager->expects(self::never())->method('decide');

        $listener = new AccessControlListener($manager, new EventDispatcher());

        $event = new RequestEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create('/'),
            HttpKernelInterface::SUB_REQUEST,
        );

        $listener($event);

        self::assertNull($event->getResponse());
    }

    public function testDenyProducesPlainTextByDefault(): void
    {
        $event = $this->dispatch(AccessDecision::DENY, Request::create('/admin'));

        $response = $event->getResponse();
        self::assertInstanceOf(Response::class, $response);
        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertSame('Access denied', $response->getContent());
    }

    public function testDenyProducesJsonWhenClientAcceptsJson(): void
    {
        $request = Request::create('/admin', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);

        $event = $this->dispatch(AccessDecision::DENY, $request);

        $response = $event->getResponse();
        self::assertInstanceOf(JsonResponse::class, $response);
        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertSame(['error' => 'Access denied'], json_decode((string) $response->getContent(), true));
    }

    public function testListenerCanOverrideTheResponse(): void
    {
        $custom = new Response('blocked', Response::HTTP_I_AM_A_TEAPOT);

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(
            AccessDeniedEvent::class,
            static fn(AccessDeniedEvent $e) => $e->setResponse($custom),
        );

        $event = $this->dispatch(AccessDecision::DENY, Request::create('/admin'), $dispatcher);

        self::assertSame($custom, $event->getResponse());
    }

    private function dispatch(
        AccessDecision $decision,
        Request $request,
        ?EventDispatcher $dispatcher = null,
    ): RequestEvent {
        $manager = $this->createMock(AccessDecisionManagerInterface::class);
        $manager->method('decide')->willReturn($decision);

        $listener = new AccessControlListener($manager, $dispatcher ?? new EventDispatcher());

        $event = new RequestEvent(
            $this->createMock(HttpKernelInterface::class),
            $request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $listener($event);

        return $event;
    }
}

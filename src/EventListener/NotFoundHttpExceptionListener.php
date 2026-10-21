<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 50)]
class NotFoundHttpExceptionListener
{
    public function __construct(private Environment $twig)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof NotFoundHttpException) {
            return;
        }

        $request = $event->getRequest();
        // Allow developer bypass with query parameter ?showException=1 if needed
        if ($request->query->getBoolean('showException')) {
            return;
        }

        $accept = (string) $request->headers->get('Accept', '');
        $format = $request->getRequestFormat();

        // Only intercept HTML / browser requests
        if ($format !== 'html' && !str_contains($accept, 'text/html') && $accept !== '*/*') {
            return;
        }

        $content = $this->twig->render('@Twig/Exception/error404.html.twig', [
            'status_code' => 404,
            'status_text' => 'Not Found',
            'exception' => $exception,
        ]);

        $event->setResponse(new Response($content, Response::HTTP_NOT_FOUND));
    }
}

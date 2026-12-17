<?php

declare(strict_types=1);

namespace App\Modules\Shared\Infrastructure\EventSubscriber;

use App\Modules\Shared\Domain\Exception\DomainException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly string $appEnv,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 10],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $throwable = $event->getThrowable();

        if ($throwable instanceof DomainException) {
            $event->setResponse(new JsonResponse([
                'type' => 'https://profilats.app/errors/' . strtolower($throwable->getErrorCode()),
                'title' => $throwable->getErrorCode(),
                'status' => $throwable->getHttpStatus(),
                'detail' => $throwable->getMessage(),
            ], $throwable->getHttpStatus()));

            return;
        }

        $previous = $throwable->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $violations = [];
            foreach ($previous->getViolations() as $violation) {
                $violations[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => (string) $violation->getMessage(),
                ];
            }

            $event->setResponse(new JsonResponse([
                'type' => 'https://profilats.app/errors/validation',
                'title' => 'VALIDATION_ERROR',
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'detail' => 'Les données fournies sont invalides.',
                'violations' => $violations,
            ], Response::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }

        if ($throwable instanceof HttpExceptionInterface) {
            $status = $throwable->getStatusCode();
            $message = $status >= 500 && $this->appEnv === 'prod'
                ? 'Une erreur interne est survenue.'
                : $throwable->getMessage();

            $event->setResponse(new JsonResponse([
                'type' => 'https://profilats.app/errors/http_' . $status,
                'title' => Response::$statusTexts[$status] ?? 'HTTP_ERROR',
                'status' => $status,
                'detail' => $message,
            ], $status));

            return;
        }

        $this->logger->error('Unhandled API exception', [
            'exception_class' => $throwable::class,
            'path' => $request->getPathInfo(),
        ]);

        $event->setResponse(new JsonResponse([
            'type' => 'https://profilats.app/errors/internal_error',
            'title' => 'INTERNAL_ERROR',
            'status' => Response::HTTP_INTERNAL_SERVER_ERROR,
            'detail' => $this->appEnv === 'dev' ? $throwable->getMessage() : 'Une erreur interne est survenue.',
        ], Response::HTTP_INTERNAL_SERVER_ERROR));
    }
}

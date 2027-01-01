<?php

namespace App\Controller\Smarthome;

use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use App\Service\Smarthome\MetricsClient;
use App\Service\Smarthome\MetricsException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Service\Smarthome\SmarthomeOverviewBuilder;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/api/smarthome', name: 'smarthome_')]
final class SmarthomeController extends AbstractController
{
    #[Route('/overview', name: 'overview', methods: ['GET'])]
    public function overview(
        MetricsClient $metrics,
        SmarthomeOverviewBuilder $builder,
        LoggerInterface $logger,
    ): JsonResponse {
        try {
            $current = $metrics->fetchCurrent();
        } catch (MetricsException $exception) {
            if ($exception->notConfigured) {
                return $this->json(
                    ['message' => 'Smarthome is not configured.'],
                    Response::HTTP_SERVICE_UNAVAILABLE,
                );
            }

            $logger->error($exception->getMessage(), ['exception' => $exception]);

            // Auch ein 401 der Metrics-API wird zu 502, sonst sähe es wie ein abgelaufener Login aus.
            return $this->json(['message' => 'Smarthome data is unavailable.'], Response::HTTP_BAD_GATEWAY);
        }

        return $this->json($builder->build($current['endpoints'], $current['latest'], new DateTimeImmutable()));
    }
}

<?php

namespace App\Controller\Smarthome;

use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use App\Service\Smarthome\HistoryRange;
use App\Service\Smarthome\MetricsClient;
use App\Service\Smarthome\MetricsException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Service\Smarthome\SmarthomeHistoryProvider;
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
            return $this->metricsError($exception, $logger);
        }

        return $this->json($builder->build($current['endpoints'], $current['latest'], new DateTimeImmutable()));
    }

    /** Parameter: endpoint (endpointId aus der Übersicht) und range (1h, 12h, 24h, 7d oder 30d) */
    #[Route('/history', name: 'history', methods: ['GET'])]
    public function history(
        Request $request,
        MetricsClient $metrics,
        SmarthomeOverviewBuilder $builder,
        SmarthomeHistoryProvider $provider,
        LoggerInterface $logger,
    ): JsonResponse {
        $endpointId = filter_var($request->query->all()['endpoint'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $rangeValue = $request->query->all()['range'] ?? '24h';
        $range = is_string($rangeValue) ? HistoryRange::tryFrom($rangeValue) : null;

        if (false === $endpointId || null === $range) {
            return $this->json(['message' => 'Invalid endpoint or range.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            if (!$builder->isVisible($metrics->fetchCurrent()['endpoints'], $endpointId)) {
                return $this->json(['message' => 'Endpoint not found.'], Response::HTTP_NOT_FOUND);
            }

            $points = $provider->history($endpointId, $range, new DateTimeImmutable());
        } catch (MetricsException $exception) {
            return $this->metricsError($exception, $logger);
        }

        return $this->json(['range' => $range->value, 'interval' => $range->interval(), 'points' => $points]);
    }

    private function metricsError(MetricsException $exception, LoggerInterface $logger): JsonResponse
    {
        if ($exception->notConfigured) {
            return $this->json(['message' => 'Smarthome is not configured.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $logger->error($exception->getMessage(), ['exception' => $exception]);

        // Auch ein 401 der Metrics-API wird zu 502, sonst sähe es wie ein abgelaufener Login aus.
        return $this->json(['message' => 'Smarthome data is unavailable.'], Response::HTTP_BAD_GATEWAY);
    }
}

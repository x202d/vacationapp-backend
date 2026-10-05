<?php

namespace App\Controller;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class InformationController extends AbstractController
{
    public function __construct(
        #[Autowire('%app.version%')]
        private readonly string $appVersion,

        #[Autowire('%app.commit%')]
        private readonly string $appCommit,

        #[Autowire('%app.branch%')]
        private readonly string $appBranch,

        #[Autowire('%app.build_date%')]
        private readonly string $appBuildDate,
    ) {
    }

    #[Route('/api/version', methods: ['GET'])]
    public function version(): JsonResponse
    {
        return $this->json([
            'version' => $this->appVersion,
            'commit' => $this->appCommit,
            'branch' => $this->appBranch,
            'buildDate' => $this->appBuildDate,
        ]);
    }
}

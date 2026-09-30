<?php

namespace App\Controller\Pdf;

use App\Entity\Events\Event;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\Pdf\EventChecklistPdfGenerator;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

class PdfController
{
    #[Route(
        '/api/{eventId}/checklist/pdf',
        name: 'checklist_pdf',
        methods: ['GET'],
    )]
    public function checklistPdf(
        #[MapEntity(mapping: ['eventId' => 'id'])] Event $event,
        EventChecklistPdfGenerator $pdfGenerator,
    ): Response {
        $pdf = $pdfGenerator->generate($event);

        return new Response(
            $pdf,
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf(
                    'inline; filename="checkliste-%s.pdf"',
                    $event->getEventName(),
                ),
            ],
        );
    }
}

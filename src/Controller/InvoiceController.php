<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Order;
use App\Order\InvoicePdf;
use App\Security\OrderVoter;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class InvoiceController
{
    #[Route('/mon-compte/commande/{id}/facture', name: 'app_order_invoice', requirements: ['id' => '\d{1,9}'], methods: ['GET'])]
    #[IsGranted(OrderVoter::INVOICE, 'order')]
    public function __invoke(Order $order, InvoicePdf $invoice): Response
    {
        return new Response($invoice->render($order), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                \sprintf('facture-%s.pdf', $order->getOrderNumber()),
            ),
        ]);
    }
}

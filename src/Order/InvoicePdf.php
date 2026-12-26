<?php

declare(strict_types=1);

namespace App\Order;

use App\Entity\Order;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

/**
 * Facture d'une commande payée, en PDF.
 */
final readonly class InvoicePdf
{
    public function __construct(
        private Environment $twig,
        #[Autowire('%kernel.cache_dir%/dompdf')]
        private string $workDirectory,
    ) {
    }

    public function render(Order $order): string
    {
        if (!is_dir($this->workDirectory)) {
            mkdir($this->workDirectory, recursive: true);
        }

        // Ni script, ni PHP, ni fichier distant : la facture ne contient que du texte. Dossier de travail dans le cache,
        // car le code est en lecture seule en production.
        $pdf = new Dompdf(new Options([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'fontCache' => $this->workDirectory,
            'tempDir' => $this->workDirectory,
        ]));
        $pdf->loadHtml($this->twig->render('account/invoice.html.twig', ['order' => $order]));
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }
}

<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Page A4 à partir de HTML : ni réseau, ni PHP, ni JavaScript dans le document. */
final class Pdf
{
    private const FONT = 'DejaVu Sans';

    public static function render(string $html): string
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont(self::FONT);
        $options->setFontCache(WRITEPATH . 'cache');
        $options->setTempDir(WRITEPATH . 'cache');

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        // Le nombre de pages n'est connu qu'une fois le document composé.
        $canvas = $pdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 72, $canvas->get_height() - 32, 'Page {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont(self::FONT), 7, [0.36, 0.40, 0.47]);

        return (string) $pdf->output();
    }
}

<?php
declare(strict_types=1);
namespace App\Support;

/** PDF de facture autonome, sans bibliothèque tierce. */
final class ReceiptPdf
{
    private const H = 842;
    private array $ops = [];

    public static function build(array $invoice): string
    {
        $pdf = new self();
        $items = array_values($invoice['items'] ?? []);
        $pages = array_chunk($items, 14);
        if (!$pages) $pages = [[]];
        $streams = [];
        foreach ($pages as $index => $pageItems) {
            $pdf->ops = [];
            $pdf->header($invoice, $index + 1, count($pages));
            if ($index === 0) $pdf->details($invoice);
            else $pdf->txt(42, 140, 'DÉTAIL DES ARTICLES — SUITE', 10, [0.05,0.25,0.38], true);
            $pdf->table($pageItems);
            if ($index === count($pages) - 1) $pdf->total($invoice);
            $pdf->footer($index + 1, count($pages));
            $streams[] = implode("\n", $pdf->ops);
        }
        return self::assemble($streams);
    }

    private function header(array $d, int $page, int $pages): void
    {
        $this->box(0, 0, 595, 116, [0.97,0.985,0.995]);
        // Marque typographique SachaSmart, dessinée en vectoriel pour rester nette à l'impression.
        $this->txt(39, 23, 'S', 55, [0.02,0.37,0.60], true, true);
        $this->txt(91, 42, 'SachaSmart', 20, [0.02,0.07,0.13], true);
        $this->txt(204, 42, '· dot', 18, [0.12,0.18,0.58]);
        $this->txt(93, 65, 'solution provider', 10, [0.20,0.25,0.31]);
        $this->txt(93, 84, 'Plateforme de confection sur mesure', 8, [0.38,0.43,0.48]);
        $this->txt(370, 30, 'FACTURE', 23, [0.02,0.20,0.34], true);
        $this->txt(371, 54, 'REÇU DE PAIEMENT', 9, [0.12,0.35,0.53], true);
        $this->txt(371, 76, 'N° ' . ($d['number'] ?? '—'), 8, [0.22,0.27,0.32]);
        $this->txt(371, 92, 'Page ' . $page . ' / ' . $pages, 8, [0.40,0.44,0.48]);
        $this->rule(40, 116, 555, 116, [0.05,0.39,0.61], 2);
    }

    private function details(array $d): void
    {
        $this->txt(42, 139, 'INFORMATIONS DE LA COMMANDE', 9, [0.12,0.35,0.53], true);
        $this->txt(42, 163, 'Date', 8, [0.43,0.47,0.51]);
        $this->txt(42, 179, (string)($d['date'] ?? '—'), 10, [0.08,0.12,0.16], true);
        $this->txt(220, 163, 'Référence commande', 8, [0.43,0.47,0.51]);
        $this->txt(220, 179, (string)($d['number'] ?? '—'), 9, [0.08,0.12,0.16], true);
        $this->txt(420, 163, 'Paiement', 8, [0.43,0.47,0.51]);
        $this->txt(420, 179, 'CONFIRMÉ', 9, [0.08,0.43,0.25], true);

        $this->box(40, 198, 248, 76, [0.965,0.976,0.985]);
        $this->box(307, 198, 248, 76, [0.965,0.976,0.985]);
        $this->txt(53, 211, 'CLIENT', 8, [0.12,0.35,0.53], true);
        $this->txt(53, 232, $this->fit((string)($d['client'] ?? 'Client'), 32), 11, [0.08,0.12,0.16], true);
        $this->txt(53, 250, 'Acheteur', 8, [0.43,0.47,0.51]);
        $this->txt(320, 211, 'TAILLEUR / VENDEUR', 8, [0.12,0.35,0.53], true);
        $this->txt(320, 232, $this->fit((string)($d['tailor'] ?? 'Tailleur'), 32), 11, [0.08,0.12,0.16], true);
        $this->txt(320, 250, 'Prestataire de confection', 8, [0.43,0.47,0.51]);
        $this->txt(42, 296, 'Réf. paiement :', 8, [0.43,0.47,0.51]);
        $this->txt(125, 296, $this->fit((string)($d['payment_reference'] ?? 'Non renseignée'), 65), 8, [0.12,0.16,0.20]);
    }

    private function table(array $items): void
    {
        $top = 318;
        $this->box(40, $top, 515, 27, [0.035,0.19,0.30]);
        $this->txt(52, $top + 8, 'DÉSIGNATION', 8, [1,1,1], true);
        $this->txt(378, $top + 8, 'QTÉ', 8, [1,1,1], true);
        $this->txt(414, $top + 8, 'PRIX UNIT.', 7, [1,1,1], true);
        $this->txt(500, $top + 8, 'TOTAL', 7, [1,1,1], true);
        $y = $top + 27;
        foreach ($items as $i => $item) {
            $qty = max(1, (int)($item['quantity'] ?? $item['quantite'] ?? 1));
            $line = (float)($item['prix'] ?? $item['total'] ?? 0);
            $unit = $line / $qty;
            $this->box(40, $y, 515, 29, $i % 2 ? [0.965,0.976,0.985] : [1,1,1]);
            $this->txt(52, $y + 9, $this->fit((string)($item['title'] ?? $item['nom'] ?? 'Article'), 49), 8, [0.08,0.12,0.16], true);
            $this->txt(380, $y + 9, (string)$qty, 8, [0.08,0.12,0.16]);
            $this->txt(414, $y + 9, self::money($unit), 7, [0.18,0.22,0.26]);
            $this->txt(500, $y + 9, self::money($line), 7, [0.08,0.12,0.16], true);
            $y += 29;
        }
        if (!$items) $this->txt(52, $y + 9, 'Aucun article détaillé.', 9, [0.35,0.39,0.43]);
    }

    private function total(array $d): void
    {
        $count = count($d['items'] ?? []);
        $y = 318 + 27 + (max(1, $count) * 29) + 16;
        $this->rule(330, $y, 555, $y, [0.78,0.83,0.87], 0.8);
        $this->txt(350, $y + 15, 'TOTAL PAYÉ', 10, [0.08,0.16,0.22], true);
        $this->box(445, $y + 5, 110, 34, [0.035,0.19,0.30]);
        $this->txt(454, $y + 16, self::money((float)($d['total'] ?? 0)) . ' FCFA', 9, [1,1,1], true);
        $this->txt(42, $y + 60, 'Paiement confirmé. Merci pour votre confiance.', 9, [0.08,0.43,0.25], true);
        $this->txt(42, $y + 78, 'Cette facture atteste du paiement de la commande référencée ci-dessus.', 8, [0.38,0.42,0.46]);
    }

    private function footer(int $page, int $pages): void
    {
        $this->rule(40, 790, 555, 790, [0.83,0.87,0.90], 0.7);
        $this->txt(42, 805, 'Document généré automatiquement par Tailor Platform.', 7, [0.38,0.42,0.46]);
        $this->txt(42, 818, 'Solution développée par SachaSmart dot · solution provider', 7, [0.12,0.28,0.43], true);
        $this->txt(500, 805, $page . ' / ' . $pages, 7, [0.38,0.42,0.46]);
    }

    private function txt(float $x, float $top, string $value, int $size, array $rgb, bool $bold = false, bool $italic = false): void
    {
        $font = $italic ? 'F3' : ($bold ? 'F2' : 'F1');
        $value = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        $value = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], (string)$value);
        $this->ops[] = sprintf("BT /%s %d Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, self::H - $top - $size, $value);
    }

    private function box(float $x, float $top, float $w, float $h, array $rgb): void
    {
        $this->ops[] = sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f",
            $rgb[0], $rgb[1], $rgb[2], $x, self::H - $top - $h, $w, $h);
    }

    private function rule(float $x1, float $t1, float $x2, float $t2, array $rgb, float $width): void
    {
        $this->ops[] = sprintf("%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S",
            $rgb[0], $rgb[1], $rgb[2], $width, $x1, self::H - $t1, $x2, self::H - $t2);
    }

    private function fit(string $s, int $max): string
    {
        $s = trim(preg_replace('/\s+/', ' ', $s) ?? $s);
        return strlen($s) <= $max ? $s : substr($s, 0, $max - 3) . '...';
    }

    private static function money(float $n): string { return number_format($n, 0, ',', ' '); }

    private static function assemble(array $streams): string
    {
        $o = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $kids = [];
        foreach ($streams as $i => $stream) {
            $cid = 6 + $i * 2; $pid = $cid + 1;
            $o[$cid] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $o[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents ' . $cid . ' 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> >>';
            $kids[] = $pid . ' 0 R';
        }
        $o[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $o[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $o[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-BoldOblique /Encoding /WinAnsiEncoding >>';
        ksort($o); $pdf = "%PDF-1.4\n"; $offsets = [];
        foreach ($o as $id => $obj) { $offsets[$id] = strlen($pdf); $pdf .= "$id 0 obj\n$obj\nendobj\n"; }
        $xref = strlen($pdf); $size = max(array_keys($o)) + 1;
        $pdf .= "xref\n0 $size\n0000000000 65535 f \n";
        for ($i=1; $i<$size; $i++) $pdf .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 00000 f \n";
        return $pdf . "trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}

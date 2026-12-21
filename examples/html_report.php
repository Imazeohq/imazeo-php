<?php

declare(strict_types=1);

namespace Imazeo\Examples;

use Imazeo\Imazeo;

require_once __DIR__ . '/cli.php';

return runExample(__FILE__, ['inventory.pdf'], static function (Imazeo $client): array {
    $report = $client->pdf->fromHtml([
        'paperSize' => 'A4',
        'marginTop' => 18,
        'html' => <<<'HTML'
            <!doctype html>
            <html lang="en">
            <head><meta charset="utf-8"><title>Print stock</title></head>
            <body>
              <h1>Print stock</h1>
              <table>
                <thead><tr><th>Paper</th><th>Sheets on hand</th></tr></thead>
                <tbody>
                  <tr><td>A4 matte</td><td>320</td></tr>
                  <tr><td>A3 gloss</td><td>150</td></tr>
                </tbody>
              </table>
            </body>
            </html>
            HTML,
        'css' => <<<'CSS'
            body { font: 12pt sans-serif; color: #152746; }
            table { width: 100%; border-collapse: collapse; }
            th, td { text-align: left; padding: 8pt; border-bottom: 1pt solid #b9c7da; }
            th:last-child, td:last-child { text-align: right; }
            CSS,
    ]);
    return ['inventory.pdf' => $report->data];
});

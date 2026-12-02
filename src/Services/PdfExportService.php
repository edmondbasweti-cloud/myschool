<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Config;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;

class PdfExportService
{
    public function __construct(
        private Config $config,
        private PermissionService $permissions
    ) {
    }

    public function render(
        string $title,
        string $bodyHtml,
        string $permission,
        string $orientation = 'P',
        array $signatures = []
    ): string {
        return $this->renderDocument($title, $bodyHtml, $permission, $orientation, $signatures);
    }

    /** Render public static guidance that contains no protected school records. */
    public function renderPublic(string $title, string $bodyHtml, string $orientation = 'P'): string
    {
        return $this->renderDocument($title, $bodyHtml, null, $orientation, []);
    }

    private function renderDocument(
        string $title,
        string $bodyHtml,
        ?string $permission,
        string $orientation,
        array $signatures
    ): string {
        if ($permission !== null) {
            $this->assertPermission($permission);
        }

        $orientation = strtoupper($orientation);
        if (!in_array($orientation, ['P', 'L'], true)) {
            throw new \InvalidArgumentException('PDF orientation must be portrait (P) or landscape (L).');
        }

        $tempDirectory = BASE_PATH . '/storage/cache/mpdf';
        if (!is_dir($tempDirectory) && !mkdir($tempDirectory, 0750, true) && !is_dir($tempDirectory)) {
            throw new RuntimeException('Unable to create the PDF temporary directory.');
        }
        if (!is_writable($tempDirectory)) {
            throw new RuntimeException('The PDF temporary directory is not writable.');
        }

        $schoolName = htmlspecialchars(
            (string)$this->config->get('documents.school_name', 'EBAS SOFTWARES'),
            ENT_QUOTES,
            'UTF-8'
        );
        $schoolMotto = trim((string)$this->config->get('documents.school_motto', ''));
        $schoolCode = trim((string)$this->config->get('documents.school_code', ''));
        $principalName = trim((string)$this->config->get('documents.principal_name', ''));
        $schoolEmail = trim((string)$this->config->get('documents.school_email', ''));
        $schoolPhone = trim((string)$this->config->get('documents.school_phone', ''));
        $schoolAddress = trim((string)$this->config->get('documents.school_address', ''));
        $letterheadDetails = '';
        if ($schoolMotto !== '') {
            $letterheadDetails .= '<div style="font-size:9px;font-style:italic;color:#45534b;">'
                . htmlspecialchars($schoolMotto, ENT_QUOTES, 'UTF-8') . '</div>';
        }
        $identityDetails = array_filter([
            $schoolCode !== '' ? 'School Code: ' . $schoolCode : '',
            $principalName !== '' ? 'Principal: ' . $principalName : '',
        ]);
        if ($identityDetails !== []) {
            $letterheadDetails .= '<div style="font-size:8px;color:#45534b;">'
                . htmlspecialchars(implode(' | ', $identityDetails), ENT_QUOTES, 'UTF-8') . '</div>';
        }
        if ($schoolAddress !== '') {
            $letterheadDetails .= '<div style="font-size:8px;color:#45534b;">'
                . nl2br(htmlspecialchars($schoolAddress, ENT_QUOTES, 'UTF-8'))
                . '</div>';
        }
        $contactDetails = array_filter([$schoolPhone, $schoolEmail]);
        if ($contactDetails !== []) {
            $letterheadDetails .= '<div style="font-size:8px;color:#45534b;">'
                . htmlspecialchars(implode(' | ', $contactDetails), ENT_QUOTES, 'UTF-8') . '</div>';
        }
        $logo = $this->logoDataUri();

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $orientation,
            'tempDir' => $tempDirectory,
            'default_font' => 'dejavusans',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 42,
            'margin_bottom' => 24,
            'margin_header' => 8,
            'margin_footer' => 8,
        ]);
        $pdf->SetTitle($title);
        $pdf->SetHTMLHeader(
            '<table width="100%" style="border-bottom:2px solid #087A48;padding-bottom:7px;">'
            . '<tr><td width="70" style="vertical-align:middle;">' . $logo . '</td>'
            . '<td style="vertical-align:middle;color:#087A48;font-size:16px;font-weight:bold;">'
            . $schoolName . $letterheadDetails . '<span style="font-size:11px;color:#45534b;">'
            . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
            . '</span></td></tr></table>'
        );
        $pdf->SetHTMLFooter(
            '<table width="100%" style="border-top:1px solid #cfe3d8;color:#5d6b63;font-size:8pt;">'
            . '<tr><td>Generated ' . date('Y-m-d H:i') . '</td>'
            . '<td align="right">Page {PAGENO} of {nbpg}</td></tr></table>'
        );

        $signatureHtml = $this->signatureHtml($signatures);
        $pdf->WriteHTML(
            '<style>
                body { font-family: dejavusans, sans-serif; color: #23332a; font-size: 10pt; }
                h1, h2 { color: #087A48; }
                table.report { width: 100%; border-collapse: collapse; }
                table.report th { background: #087A48; color: #fff; padding: 7px; text-align: left; }
                table.report td { border-bottom: 1px solid #dce8e1; padding: 6px; }
                table.report tr:nth-child(even) td { background: #f3f8f5; }
                .signatures { width: 100%; margin-top: 40px; }
                .signature-line { border-top: 1px solid #52645a; padding-top: 6px; text-align: center; }
            </style>'
            . '<body>' . $bodyHtml . $signatureHtml . '</body>'
        );

        return $pdf->Output('', Destination::STRING_RETURN);
    }

    private function assertPermission(string $permission): void
    {
        if (!$this->permissions->can($permission)) {
            throw new RuntimeException('You are not authorized to export this information.');
        }
    }

    private function signatureHtml(array $signatures): string
    {
        if ($signatures === []) {
            return '';
        }
        if (count($signatures) > 4) {
            throw new \InvalidArgumentException('A PDF may contain at most four signature lines.');
        }

        $cells = '';
        foreach ($signatures as $label) {
            $cells .= '<td width="' . (100 / count($signatures)) . '%"><div class="signature-line">'
                . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8') . '</div></td>';
        }

        return '<table class="signatures"><tr>' . $cells . '</tr></table>';
    }

    private function logoDataUri(): string
    {
        $configuredPath = trim((string)$this->config->get('documents.logo_path', ''));
        if ($configuredPath === '') {
            return '';
        }

        $basePath = realpath(BASE_PATH);
        $candidate = realpath(BASE_PATH . DIRECTORY_SEPARATOR . str_replace(
            ['/', '\\'],
            DIRECTORY_SEPARATOR,
            ltrim($configuredPath, '/\\')
        ));
        if ($basePath === false || $candidate === false) {
            throw new RuntimeException('The configured school logo file could not be found.');
        }

        $basePrefix = $basePath . DIRECTORY_SEPARATOR;
        if (strncasecmp($candidate, $basePrefix, strlen($basePrefix)) !== 0 || !is_file($candidate)) {
            throw new RuntimeException('The configured school logo must be a file inside the application directory.');
        }
        if (filesize($candidate) > 2 * 1024 * 1024) {
            throw new RuntimeException('The configured school logo must be no larger than 2 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($candidate);
        if (!in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('The configured school logo must be a PNG or JPEG image.');
        }

        $contents = file_get_contents($candidate);
        if ($contents === false) {
            throw new RuntimeException('The configured school logo could not be read.');
        }

        return '<img src="data:' . $mime . ';base64,' . base64_encode($contents)
            . '" style="max-width:58px;max-height:46px;">';
    }
}

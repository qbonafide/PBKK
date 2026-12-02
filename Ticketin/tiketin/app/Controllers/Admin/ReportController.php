<?php

namespace App\Controllers\Admin;

use App\Services\ReportService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/** Laporan + ekspor PDF/Excel (FR-061 s.d. FR-067). */
class ReportController extends AdminBaseController
{
    public function index(): string
    {
        $f       = $this->filters();
        $service = new ReportService();

        return view('admin/reports', [
            'title'   => 'Laporan',
            'events'  => $this->eventOptions(),
            'f'       => $f,
            'types'   => ReportService::TYPES,
            'counts'  => array_map(static fn ($t) => count($service->build($t, $f)['rows']), array_combine(array_keys(ReportService::TYPES), array_keys(ReportService::TYPES))),
            'revenue' => $service->build('revenue', $f),
        ]);
    }

    public function export(string $type, string $format): ResponseInterface
    {
        if (! isset(ReportService::TYPES[$type]) || ! in_array($format, ['pdf', 'xlsx'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $f        = $this->filters();
        $service  = new ReportService();
        $data     = $service->build($type, $f);
        $title    = 'Laporan ' . ReportService::TYPES[$type][1];
        $subtitle = 'Periode ' . tgl($f['from']) . ' – ' . tgl($f['to']) . ($f['event_id'] ? ' · ' . ($this->eventOr404($f['event_id'])['event_name']) : '');
        $file     = 'laporan-' . $type . '-' . $f['from'] . '_' . $f['to'] . '.' . $format;

        $body = $format === 'pdf' ? $service->pdf($title, $data, $subtitle) : $service->xlsx($title, $data, $subtitle);
        $mime = $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return $this->response->setHeader('Content-Type', $mime)->setHeader('Content-Disposition', 'attachment; filename="' . $file . '"')->setBody($body);
    }

    private function filters(): array
    {
        $d = static fn ($v, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? $v : $def;

        $f = [
            'from'         => $d($this->request->getGet('from'), date('Y-m-d', strtotime('-29 days'))),
            'to'           => $d($this->request->getGet('to'), date('Y-m-d')),
            'event_id'     => (int) $this->request->getGet('event') ?: null,
            'organizer_id' => auth_role() === 'organizer' ? auth_id() : null,
        ];
        if ($f['event_id']) {
            $this->eventOr404($f['event_id']);
        }
        if ($f['from'] > $f['to']) {
            [$f['from'], $f['to']] = [$f['to'], $f['from']];
        }

        return $f;
    }
}

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\AuditEvent;
use App\Enums\ExportFormat;
use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ExportReportRequest;
use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use App\Services\Reports\ReportBuilder;
use App\Services\Reports\ReportExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /**
     * The reports, each with a preview of its key figures and export buttons.
     */
    public function index(ReportBuilder $builder): View
    {
        Gate::authorize('export-reports');

        return view('super-admin.reports.index', [
            'reports' => collect(ReportType::cases())->map(fn (ReportType $type): array => [
                'type' => $type,
                'period' => ReportBuilder::defaultPeriod($type),
                'preview' => $builder->build($type),
            ]),
            'formats' => ExportFormat::cases(),
            'recentExports' => ActivityLog::query()->with('user')->where('event', AuditEvent::ReportExported)->latest('id')->limit(6)->get(),
        ]);
    }

    /**
     * Generate the report from live data and download it. Every export is
     * written to the audit log.
     */
    public function export(ExportReportRequest $request, ReportType $report, ReportBuilder $builder, ReportExporter $exporter, ActivityLogger $logger): Response
    {
        $format = $request->exportFormat();
        $generated = $builder->build($report, $request->fromDate(), $request->toDate());
        $contents = $exporter->render($generated, $format, $request->user()->name);
        $fileName = $generated->fileName($format->extension());

        $logger->log(AuditEvent::ReportExported, "Exported the {$report->label()} report as {$format->label()}", properties: [
            'report' => $report->value,
            'format' => $format->value,
            'period' => $generated->period,
        ]);

        return response($contents, Response::HTTP_OK, [
            'Content-Type' => $format->contentType(),
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            'Content-Length' => (string) strlen($contents),
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

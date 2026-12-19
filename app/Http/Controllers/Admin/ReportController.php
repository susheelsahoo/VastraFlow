<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reporting\BuildAdminReport;
use App\Enums\UserPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request, BuildAdminReport $reports): View
    {
        $filters = $this->filters($request);
        $report = $reports->handle($filters, $request->user());
        $allRows = collect($report['rows']);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $report['rows'] = new LengthAwarePaginator(
            $allRows->forPage($page, 50)->values(),
            $allRows->count(),
            50,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
        $user = $request->user();

        return view('admin.reports.index', [
            'report' => $report,
            'filters' => $filters,
            'reportTypes' => BuildAdminReport::REPORTS,
            'stores' => Store::query()->where('is_active', true)->orderBy('name')->get(),
            'cashiers' => User::query()->where('is_active', true)->whereNotNull('store_id')->orderBy('name')->get(),
            'canExport' => $user->hasPermission(UserPermission::ExportReports),
        ]);
    }

    public function export(ReportRequest $request, BuildAdminReport $reports): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission(UserPermission::ExportReports), 403);
        $report = $reports->handle($this->filters($request), $user);
        $filename = 'vastraflow-'.$report['type'].'-'.now()->format('Ymd-His').'.csv';
        $columns = $report['columns'];
        $rows = collect($report['rows']);

        return response()->streamDownload(function () use ($columns, $rows): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_column($columns, 'label'));
            foreach ($rows as $row) {
                $values = [];
                foreach ($columns as $column) {
                    $value = data_get($row, $column['key']);
                    if (is_string($value) && ! is_numeric($value) && preg_match('/^[\s]*[=+@\-]/u', $value) === 1) {
                        $value = "'".$value;
                    }
                    $values[] = $value;
                }
                fputcsv($output, $values);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function filters(ReportRequest $request): array
    {
        $filters = $request->validated();
        $filters['report'] ??= 'sales';
        $filters['from'] ??= Carbon::today()->startOfMonth()->toDateString();
        $filters['to'] ??= Carbon::today()->toDateString();
        if ($filters['store_id'] ?? null) {
            $store = Store::find($filters['store_id']);
            abort_unless($store && $request->user()->canAccessStore($store), 403);
        }

        return $filters;
    }
}

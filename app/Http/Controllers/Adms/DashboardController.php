<?php

namespace App\Http\Controllers\Adms;

use App\Http\Controllers\Controller;
use App\Models\AdmsRawRequestLog;
use App\Models\IclockTerminal;
use App\Models\IclockTransaction;
use App\Models\IclockUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('adms.dashboard', [
            'stats' => [
                'terminal'       => IclockTerminal::count(),
                'log_attendance' => IclockTransaction::count(),
                'user'           => IclockUser::count(),
                'raw_logs'       => AdmsRawRequestLog::count(),
            ],
        ]);
    }

    public function rawLogs(Request $request): View
    {
        $perPage = (int) $request->integer('per_page', 50);
        if (! in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $logs = AdmsRawRequestLog::query()
            ->when(
                $request->filled('sn'),
                fn ($q) => $q->where('device_sn', (string) $request->string('sn'))
            )
            ->when(
                $request->filled('method'),
                fn ($q) => $q->where('http_method', strtoupper((string) $request->string('method')))
            )
            ->when(
                $request->filled('table'),
                fn ($q) => $q->where('table_type', strtoupper((string) $request->string('table')))
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $terminals = IclockTerminal::query()->orderBy('sn')->get(['sn', 'alias']);

        // Distinct table types for filter dropdown
        $tablTypes = AdmsRawRequestLog::query()
            ->select('table_type')
            ->whereNotNull('table_type')
            ->where('table_type', '!=', '')
            ->distinct()
            ->orderBy('table_type')
            ->pluck('table_type');

        return view('adms.raw-logs', [
            'logs'      => $logs,
            'terminals' => $terminals,
            'tablTypes' => $tablTypes,
        ]);
    }

    public function clearRawLogs(): \Illuminate\Http\RedirectResponse
    {
        AdmsRawRequestLog::truncate();

        return redirect()->route('adms.raw-logs')->with('status', 'Raw logs berhasil dihapus.');
    }
}

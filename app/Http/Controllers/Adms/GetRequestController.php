<?php

namespace App\Http\Controllers\Adms;

use App\Http\Controllers\Controller;
use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use App\Services\AdmsProtocolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GetRequestController extends Controller
{
    public function __construct(private readonly AdmsProtocolService $protocolService)
    {
    }

    public function __invoke(Request $request)
    {
        $serialNumber = (string) $request->query('SN', 'UNKNOWN');

        IclockTerminal::where('sn', $serialNumber)->update([
            'last_activity' => now(),
        ]);

        $commands = IclockTerminalCommand::query()
            ->where('terminal_sn', $serialNumber)
            ->where('status', 'pending')
            ->orderBy('id')
            ->get();

        if ($commands->isEmpty()) {
            return response('OK')->header('Content-Type', 'text/plain');
        }

        IclockTerminalCommand::query()
            ->whereIn('id', $commands->pluck('id'))
            ->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

        Log::channel('adms')->info('GET /iclock/getrequest', [
            'sn' => $serialNumber,
            'commands' => $commands->pluck('command')->all(),
        ]);

        return response($this->protocolService->buildCommandPayload($commands))
            ->header('Content-Type', 'text/plain');
    }
}

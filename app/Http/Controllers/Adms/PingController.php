<?php

namespace App\Http\Controllers\Adms;

use App\Http\Controllers\Controller;
use App\Models\IclockTerminal;
use Illuminate\Http\Request;

class PingController extends Controller
{
    public function __invoke(Request $request)
    {
        $serialNumber = (string) $request->query('SN', 'UNKNOWN');

        IclockTerminal::where('sn', $serialNumber)->update([
            'last_activity' => now(),
        ]);

        return response('OK')->header('Content-Type', 'text/plain');
    }
}

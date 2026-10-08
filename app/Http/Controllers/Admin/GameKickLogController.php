<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameKickLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameKickLogController extends Controller
{
    /**
     * Danh sách lịch sử giải kẹt tài khoản (Kick Game).
     */
    public function index(Request $request): View
    {
        $stats = [
            'total'   => GameKickLog::count(),
            'success' => GameKickLog::where('code', '1')->count(),
            'pending' => GameKickLog::where('code', '0')->count(),
            'failed'  => GameKickLog::where('code', '2')->count(),
            'today'   => GameKickLog::whereDate('created_at', today())->count(),
        ];

        $logs = GameKickLog::query()
            ->with('user')
            ->when($request->filled('type'), function ($q) use ($request) {
                $q->where('type', $request->string('type'));
            })
            ->when($request->filled('code'), function ($q) use ($request) {
                $q->where('code', $request->string('code'));
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = $request->string('q');
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('role_name', 'like', "%{$search}%")
                        ->orWhere('target', 'like', "%{$search}%")
                        ->orWhere('by', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('from'), function ($q) use ($request) {
                $q->whereDate('created_at', '>=', $request->date('from'));
            })
            ->when($request->filled('to'), function ($q) use ($request) {
                $q->whereDate('created_at', '<=', $request->date('to'));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.game-kicks.index', compact('stats', 'logs'));
    }

    /**
     * Chi tiết một lượt kick game.
     */
    public function show(GameKickLog $gameKickLog): View
    {
        $gameKickLog->load('user');

        return view('admin.game-kicks.show', ['log' => $gameKickLog]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.name as user_name', 'users.email as user_email')
            ->orderByDesc('audit_logs.id');

        if ($request->filled('action')) {
            $query->where('audit_logs.action', $request->input('action'));
        }

        if ($request->filled('model_type')) {
            $query->where('audit_logs.model_type', $request->input('model_type'));
        }

        if ($request->filled('user_id')) {
            $query->where('audit_logs.user_id', (int) $request->input('user_id'));
        }

        $logs = $query->paginate(30)->withQueryString();
        $users = DB::table('users')->orderBy('name')->get(['id', 'name']);
        $actions = DB::table('audit_logs')->select('action')->distinct()->orderBy('action')->pluck('action');
        $models = DB::table('audit_logs')->select('model_type')->distinct()->orderBy('model_type')->pluck('model_type');

        return view('audit.index', compact('logs', 'users', 'actions', 'models'));
    }
}

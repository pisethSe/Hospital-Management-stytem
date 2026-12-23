<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }
        if ($model = $request->input('model')) {
            $query->where('auditable_type', 'App\\Models\\'.$model);
        }
        if ($from = $request->input('from')) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        $logs = $query->latest()->paginate(30);
        $users = User::where('role', 'admin')->get();

        return response()->json(compact('logs', 'users'));
    }

    public function show(AuditLog $auditLog)
    {
        $auditLog->load('user');

        return response()->json(compact('auditLog'));
    }
}

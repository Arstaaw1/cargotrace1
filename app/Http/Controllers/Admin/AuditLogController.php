<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display a comprehensive, filtered, and paginated listing of security audit logs.
     */
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->latest();

        // 1. Search Filter (Tracking number, Description, Action, IP, User Name/Email)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // 2. Module Filter
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        // 3. User Filter
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // 4. Action Type Filter
        if ($request->filled('action_type')) {
            $query->where('action', $request->action_type);
        }

        // 5. Category Scope Filter (Operational, Administrative, Testing)
        if ($request->filled('category')) {
            $category = $request->category;
            if ($category === 'testing') {
                $query->where(function ($q) {
                    $q->where('description', 'like', '%CT-TEST-%')
                      ->orWhere('description', 'like', '%CT-NAV-%')
                      ->orWhere('description', 'like', '%test_%')
                      ->orWhere('description', 'like', "%'Departed Waypoint Hub' added to shipment CT-JKT-1001%");
                });
            } elseif ($category === 'administrative') {
                $query->whereIn('module', ['auth', 'user', 'role', 'system'])
                      ->where('description', 'not like', '%CT-TEST-%')
                      ->where('description', 'not like', '%CT-NAV-%')
                      ->where('description', 'not like', '%test_%')
                      ->where('description', 'not like', "%'Departed Waypoint Hub' added to shipment CT-JKT-1001%");
            } elseif ($category === 'operational') {
                $query->whereNotIn('module', ['auth', 'user', 'role', 'system'])
                      ->where('description', 'not like', '%CT-TEST-%')
                      ->where('description', 'not like', '%CT-NAV-%')
                      ->where('description', 'not like', '%test_%')
                      ->where('description', 'not like', "%'Departed Waypoint Hub' added to shipment CT-JKT-1001%");
            }
        }

        // 6. Date Range Filters
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Dynamic Dropdown Lists
        $availableModules = AuditLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $availableActions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');
        $availableUsers = User::whereIn('id', AuditLog::select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        // Overall Aggregate Metrics (Accurate Source Classification)
        $totalLogsCount = AuditLog::count();
        $testLogsCount = AuditLog::where(function ($q) {
            $q->where('description', 'like', '%CT-TEST-%')
              ->orWhere('description', 'like', '%CT-NAV-%')
              ->orWhere('description', 'like', '%test_%')
              ->orWhere('description', 'like', "%'Departed Waypoint Hub' added to shipment CT-JKT-1001%");
        })->count();

        $adminLogsCount = AuditLog::whereIn('module', ['auth', 'user', 'role', 'system'])
            ->where('description', 'not like', '%CT-TEST-%')
            ->where('description', 'not like', '%CT-NAV-%')
            ->where('description', 'not like', '%test_%')
            ->where('description', 'not like', "%'Departed Waypoint Hub' added to shipment CT-JKT-1001%")
            ->count();

        $opLogsCount = max(0, $totalLogsCount - $testLogsCount - $adminLogsCount);

        // Pagination (15 items per page default)
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50])) {
            $perPage = 15;
        }

        $logs = $query->paginate($perPage)->withQueryString();

        return view('admin.audit.index', compact(
            'logs',
            'availableModules',
            'availableActions',
            'availableUsers',
            'totalLogsCount',
            'testLogsCount',
            'adminLogsCount',
            'opLogsCount'
        ));
    }
}

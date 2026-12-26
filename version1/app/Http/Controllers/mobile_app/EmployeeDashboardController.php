<?php
// app/Http/Controllers/mobile_app/EmployeeDashboardController.php

namespace App\Http\Controllers\mobile_app;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Punch;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EmployeeDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->tokenCan('employee') && $user->status == 1, 401);

        // Always the signed-in employee. Never take an ID from the app.
        $employee = Employee::findOrFail($user->emp_id);
        abort_unless($employee->status == 1, 401);
        $id = $employee->id;

        $month = fn () => Attendance::where('user_id', $id)
            ->whereBetween('att_date', [now()->startOfMonth()->toDateString(), now()->toDateString()]);

        // Declined requests (11) don't use up leave
        $taken = fn ($type) => LeaveRequest::where('user_id', $id)
            ->where('leave_type', $type)->where('status', '!=', 11)->sum('total_days');

        return response()->json([
            'today' => Punch::where('user_id', $id)
                ->whereDate('punch_date', now()->toDateString())
                ->orderBy('punch_date')->get()
                ->map(fn ($p) => [
                    'type' => $p->c1 == 1 ? 'In' : 'Out',
                    'time' => Carbon::parse($p->punch_date)->format('h:i A'),
                ]),
            'month' => [
                'present' => $month()->whereIn('status', [4, 5])->count(),
                'absent'  => $month()->where('status', 3)->count(),
            ],
            'leave' => [
                'medical' => max(0, ($employee->ml ?? 0) - $taken(6)),
                'casual'  => max(0, ($employee->lwp ?? 0) - $taken(7)),
            ],
            'recent' => Attendance::with('statusInfo')->where('user_id', $id)
                ->orderByDesc('att_date')->limit(7)->get()
                ->map(fn ($a) => [
                    'date'   => Carbon::parse($a->att_date)->format('d M, D'),
                    'status' => $a->statusInfo->name ?? '-',
                    'hours'  => $a->work_time ?? '-',
                ]),
        ]);
    }
}

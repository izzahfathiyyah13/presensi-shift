<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\ShiftSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ShiftScheduleController extends Controller
{
    public function index(Request $request)
    {
        $userId = (int) Auth::id();
        abort_if($userId <= 0, 403);

        $start = $request->query('start_date', now()->startOfMonth()->toDateString());
        $end = $request->query('end_date', now()->endOfMonth()->toDateString());

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $start)) {
            $start = now()->startOfMonth()->toDateString();
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $end)) {
            $end = now()->endOfMonth()->toDateString();
        }

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        $schedules = ShiftSchedule::query()
            ->with('shift')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_khusus', [$start, $end])
            ->orderBy('tanggal_khusus')
            ->paginate(12)
            ->withQueryString();

        $allSchedules = ShiftSchedule::query()
            ->with('shift')
            ->where('user_id', $userId)
            ->whereBetween('tanggal_khusus', [$start, $end])
            ->orderBy('tanggal_khusus')
            ->get();

        $today = now()->toDateString();
        $upcomingSchedule = $allSchedules->first(fn ($item) => optional($item->tanggal_khusus)?->toDateString() >= $today);
        $todaySchedule = $allSchedules->first(fn ($item) => optional($item->tanggal_khusus)?->toDateString() === $today);

        $totalSchedules = $allSchedules->count();
        $overnightSchedules = $allSchedules->filter(fn ($item) => (bool) optional($item->shift)->is_overnight)->count();
        $weekSchedules = $allSchedules->filter(function ($item) {
            $date = optional($item->tanggal_khusus);

            return $date
                && $date->betweenIncluded(now()->startOfWeek(), now()->endOfWeek());
        })->count();

        return view('pegawai.shift_schedule.index', [
            'schedules' => $schedules,
            'start' => $start,
            'end' => $end,
            'todaySchedule' => $todaySchedule,
            'upcomingSchedule' => $upcomingSchedule,
            'totalSchedules' => $totalSchedules,
            'overnightSchedules' => $overnightSchedules,
            'weekSchedules' => $weekSchedules,
            'periodLabel' => Carbon::parse($start)->isSameMonth(Carbon::parse($end))
                ? Carbon::parse($start)->translatedFormat('F Y')
                : Carbon::parse($start)->translatedFormat('d M Y') . ' - ' . Carbon::parse($end)->translatedFormat('d M Y'),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = Carbon::now();
        $today = $now->toDateString();

        // 未退勤のレコード（日跨ぎ含む）または本日分の最新レコードを取得
        $attendance = AttendanceRecord::with('breakRecords')
            ->where('user_id', $user->id)
            ->where(function ($query) use ($today) {
                $query->whereNull('clock_out')
                    ->orWhere('date_in', $today);
            })
            ->latest('id')
            ->first();

        $status = $this->resolveStatus($attendance);

        return view('attendance.index', [
            'attendance' => $attendance,
            'status' => $status,
            'now' => $now,
        ]);
    }

    public function list(Request $request): View
    {
        $currentMonth = $this->resolveMonth($request->query('month'));
        $startDate = $currentMonth->copy()->startOfMonth();
        $endDate = $currentMonth->copy()->endOfMonth();

        $records = AttendanceRecord::with('breakRecords')
            ->where('user_id', $request->user()->id)
            ->whereBetween('date_in', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('date_in')
            ->orderBy('id')
            ->get()
            ->keyBy(fn (AttendanceRecord $record) => Carbon::parse($record->date_in)->toDateString());

        $weekDays = ['日', '月', '火', '水', '木', '金', '土'];
        $rows = [];

        for ($day = $startDate->copy(); $day->lte($endDate); $day->addDay()) {
            $dateKey = $day->toDateString();
            $record = $records->get($dateKey);

            $breakMinutes = null;
            $workMinutes = null;

            if ($record) {
                $breakMinutes = $this->calculateBreakMinutes($record);

                if ($record->clock_out) {
                    $dateIn = Carbon::parse($record->date_in)->toDateString();
                    $dateOut = $record->date_out
                        ? Carbon::parse($record->date_out)->toDateString()
                        : $dateIn;

                    $inAt = Carbon::parse("{$dateIn} {$record->clock_in}");
                    $outAt = Carbon::parse("{$dateOut} {$record->clock_out}");

                    if ($outAt->lt($inAt)) {
                        $outAt->addDay();
                    }

                    $workMinutes = max(0, (int) $inAt->diffInMinutes($outAt) - $breakMinutes);
                }
            }

            $rows[] = [
                'label' => $day->format('m/d') . '(' . $weekDays[$day->dayOfWeek] . ')',
                'record' => $record,
                'break_time' => $breakMinutes !== null ? $this->formatMinutes($breakMinutes) : '',
                'work_time' => $workMinutes !== null ? $this->formatMinutes($workMinutes) : '',
            ];
        }

        return view('attendance.list', [
            'currentMonth' => $currentMonth,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'rows' => $rows,
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $user = $request->user();
        $now = Carbon::now();
        $today = $now->toDateString();

        $alreadyStarted = AttendanceRecord::where('user_id', $user->id)
            ->where(function ($query) use ($today) {
                $query->whereNull('clock_out')
                    ->orWhere('date_in', $today);
            })
            ->exists();

        if ($alreadyStarted) {
            return back()->withErrors(['attendance' => 'すでに出勤打刻済みです。']);
        }

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date_in' => $today,
            'clock_in' => $now->format('H:i:s'),
        ]);

        return redirect()->route('attendance.index');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $attendance = $this->findActiveAttendance($request->user()->id);

        if (!$attendance || $this->hasOpenBreak($attendance)) {
            return back()->withErrors(['attendance' => '現在は退勤打刻できません。']);
        }

        $now = Carbon::now();

        $attendance->update([
            'date_out' => $now->toDateString(),
            'clock_out' => $now->format('H:i:s'),
        ]);

        return redirect()->route('attendance.index')->with('message', 'お疲れ様でした。');
    }

    public function breakStart(Request $request): RedirectResponse
    {
        $attendance = $this->findActiveAttendance($request->user()->id);

        if (!$attendance || $this->hasOpenBreak($attendance)) {
            return back()->withErrors(['attendance' => '現在は休憩入の打刻ができません。']);
        }

        $attendance->breakRecords()->create([
            'break_start' => Carbon::now()->format('H:i:s'),
        ]);

        return redirect()->route('attendance.index');
    }

    public function breakEnd(Request $request): RedirectResponse
    {
        $attendance = $this->findActiveAttendance($request->user()->id);
        $openBreak = $attendance?->breakRecords()->whereNull('break_end')->latest('id')->first();

        if (!$openBreak) {
            return back()->withErrors(['attendance' => '終了できる休憩がありません。']);
        }

        $openBreak->update([
            'break_end' => Carbon::now()->format('H:i:s'),
        ]);

        return redirect()->route('attendance.index');
    }

    private function resolveMonth(mixed $monthParam): Carbon
    {
        if (is_string($monthParam) && preg_match('/^(\d{4})-(\d{2})$/', $monthParam, $matches)) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];

            if (checkdate($month, 1, $year)) {
                try {
                    return Carbon::createFromDate($year, $month, 1)->startOfDay();
                } catch (Throwable) {
                    // 当月へフォールバック
                }
            }
        }

        return Carbon::now()->startOfMonth();
    }

    private function calculateBreakMinutes(AttendanceRecord $record): int
    {
        $total = 0;
        $dateIn = Carbon::parse($record->date_in)->toDateString();
        $inAt = Carbon::parse("{$dateIn} {$record->clock_in}");

        foreach ($record->breakRecords as $break) {
            if (!$break->break_end) {
                continue;
            }

            $start = Carbon::parse("{$dateIn} {$break->break_start}");
            $end = Carbon::parse("{$dateIn} {$break->break_end}");

            if ($start->lt($inAt)) {
                $start->addDay();
                $end->addDay();
            } elseif ($end->lt($start)) {
                $end->addDay();
            }

            $total += (int) $start->diffInMinutes($end);
        }

        return $total;
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private function findActiveAttendance(int $userId): ?AttendanceRecord
    {
        return AttendanceRecord::with('breakRecords')
            ->where('user_id', $userId)
            ->whereNull('clock_out')
            ->latest('id')
            ->first();
    }

    private function hasOpenBreak(AttendanceRecord $attendance): bool
    {
        return $attendance->breakRecords->contains(fn ($break) => is_null($break->break_end));
    }

    private function resolveStatus(?AttendanceRecord $attendance): string
    {
        if (!$attendance) {
            return 'before_work';
        }

        if (!is_null($attendance->clock_out)) {
            return 'finished';
        }

        if ($this->hasOpenBreak($attendance)) {
            return 'on_break';
        }

        return 'working';
    }
}
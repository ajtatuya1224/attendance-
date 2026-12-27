@php
    $statusLabels = [
        'before_work' => '勤務外',
        'working' => '出勤中',
        'on_break' => '休憩中',
        'finished' => '退勤済',
    ];
    $weekDays = ['日', '月', '火', '水', '木', '金', '土'];
@endphp

<div>
    <p>{{ $statusLabels[$status] ?? '勤務外' }}</p>
    <p>{{ $now->format('Y年n月j日') }}({{ $weekDays[$now->dayOfWeek] }})</p>
    <p id="current-time">{{ $now->format('H:i') }}</p>

    @if ($errors->has('attendance'))
        <p>{{ $errors->first('attendance') }}</p>
    @endif

    @if ($status === 'before_work')
        <form method="POST" action="{{ route('attendance.clock_in') }}">
            @csrf
            <button type="submit">出勤</button>
        </form>
    @elseif ($status === 'working')
        <form method="POST" action="{{ route('attendance.clock_out') }}">
            @csrf
            <button type="submit">退勤</button>
        </form>
        <form method="POST" action="{{ route('attendance.break_start') }}">
            @csrf
            <button type="submit">休憩入</button>
        </form>
    @elseif ($status === 'on_break')
        <form method="POST" action="{{ route('attendance.break_end') }}">
            @csrf
            <button type="submit">休憩戻</button>
        </form>
    @elseif ($status === 'finished')
        <p>{{ session('message', 'お疲れ様でした。') }}</p>
    @endif
</div>

<script>
    setInterval(() => {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        document.getElementById('current-time').textContent = `${hh}:${mm}`;
    }, 1000);
</script>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>勤怠一覧</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main>
        <h1>勤怠一覧</h1>

        <nav aria-label="月切り替え">
            <a href="{{ route('attendance.list', ['month' => $prevMonth]) }}">← 前月</a>
            <span>{{ $currentMonth->format('Y/m') }}</span>
            <a href="{{ route('attendance.list', ['month' => $nextMonth]) }}">翌月 →</a>
        </nav>

        <table>
            <thead>
                <tr>
                    <th scope="col">日付</th>
                    <th scope="col">出勤</th>
                    <th scope="col">退勤</th>
                    <th scope="col">休憩</th>
                    <th scope="col">合計</th>
                    <th scope="col">詳細</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php $record = $row['record']; @endphp
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ $record?->clock_in ? substr($record->clock_in, 0, 5) : '' }}</td>
                        <td>{{ $record?->clock_out ? substr($record->clock_out, 0, 5) : '' }}</td>
                        <td>{{ $row['break_time'] }}</td>
                        <td>{{ $row['work_time'] }}</td>
                        <td>
                            @if ($record)
                                <a href="{{ route('attendance.detail', $record->id) }}">詳細</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </main>
</body>
</html>
</table>

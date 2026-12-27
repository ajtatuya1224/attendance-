<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\BreakRecord;
use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceCorrectionRequestBreak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. 管理者アカウント作成
        $admin = User::create([
            'name' => '管理者 太郎',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 2. 一般ユーザーアカウント作成（テストログイン用）
        $user = User::create([
            'name' => '一般 花子',
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        // その他ダミーユーザーを3名作成
        User::factory(3)->create();

        // 3. 一般花子の過去10日分の勤怠＆休憩データを作成
        for ($i = 10; $i >= 1; $i--) {
            $targetDate = Carbon::today()->subDays($i)->format('Y-m-d');

            $attendance = AttendanceRecord::create([
                'user_id' => $user->id,
                'date_in' => $targetDate,
                'date_out' => $targetDate,
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
                'comment' => $i === 1 ? '電車遅延のため修正申請予定' : null,
            ]);

            // 休憩データ（12:00〜13:00）
            BreakRecord::create([
                'attendance_record_id' => $attendance->id,
                'break_start' => '12:00:00',
                'break_end' => '13:00:00',
            ]);

            // 最新の1件（昨日分）に対して「承認待ちの修正申請」を作成
            if ($i === 1) {
                $request = AttendanceCorrectionRequest::create([
                    'attendance_record_id' => $attendance->id,
                    'user_id' => $user->id,
                    'reviewer_id' => null,
                    'requested_clock_in' => '09:30:00',
                    'requested_clock_out' => '18:30:00',
                    'requested_comment' => '電車遅延のため出退勤時刻の修正をお願いします。',
                    'status' => 'pending',
                ]);

                AttendanceCorrectionRequestBreak::create([
                    'correction_request_id' => $request->id,
                    'break_start' => '12:30:00',
                    'break_end' => '13:30:00',
                ]);
            }
        }
    }
}

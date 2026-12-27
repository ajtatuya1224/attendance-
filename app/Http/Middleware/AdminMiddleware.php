<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        //ログイン済み、かつ実行者が'admin'でなければアクセスを拒否する
        if(!Auth::check() || Auth::user()->role !=='admin'){
            abort(403,'管理者権限がありません。');
        }

        return $next($request);
    }
}

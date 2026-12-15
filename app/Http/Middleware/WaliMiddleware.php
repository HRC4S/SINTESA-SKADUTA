<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class WaliMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $guru = auth('guru')->user();

        // Jika tidak login / bukan guru
        if (!$guru) {
            return redirect()->route('login');
        }

        // Harus punya kelas walikelas
        if (!$guru->walikelas) {
            return redirect()->route('login')->with('error', 'Anda bukan wali kelas.');
        }

        // Akun lama dengan walikelas tetap kompatibel; akun baru memakai role walikelas.
        if (!in_array($guru->role, ['walikelas', 'guru'], true)) {
            return redirect()->route('login')->with('error', 'Anda tidak memiliki akses Wali Kelas.');
        }

        return $next($request);
    }
}

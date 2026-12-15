<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StaffAccess
{
    public function handle(Request $request, Closure $next)
    {
        $guru = auth('guru')->user();

        if (! $guru) {
            return redirect()->route('login');
        }

        $role = $guru->role;

        if ($role === 'admin') {
            return $next($request);
        }

        $path = '/' . ltrim($request->path(), '/');
        $method = strtolower($request->method());
        $readOnlyMethod = in_array($method, ['get', 'head', 'options'], true);

        if ($role === 'kesiswaan') {
            $allowedPrefixes = [
                '/admin/datasiswa',
                '/admin/presensi',
                '/admin/keterlambatan',
                '/admin/prestasi',
                '/admin/dokumensiswa',
            ];

            if ($readOnlyMethod) {
                foreach ($allowedPrefixes as $prefix) {
                    if (str_starts_with($path, $prefix)) {
                        if (str_starts_with($path, '/admin/dokumensiswa') && $method === 'delete') {
                            break;
                        }
                        return $next($request);
                    }
                }
            }

            abort(403, 'Akses ditolak sesuai hak akses role Kesiswaan.');
        }

        if ($role === 'admin_kesiswaan') {
            $allowedPrefixes = [
                '/admin/datasiswa',
                '/admin/presensi',
                '/admin/keterlambatan',
                '/admin/prestasi',
                '/admin/kartupelajar',
                '/admin/password',
            ];

            foreach ($allowedPrefixes as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    if (str_starts_with($path, '/admin/password')) {
                        if (str_starts_with($path, '/admin/password/update-self')) {
                            abort(403, 'Admin Kesiswaan hanya dapat mengubah password siswa.');
                        }
                        if (preg_match('#^/admin/password/edit/(?!siswa/)#', $path)
                            || preg_match('#^/admin/password/update/(?!siswa/)#', $path)) {
                            abort(403, 'Admin Kesiswaan hanya dapat mengubah password siswa.');
                        }
                    }
                    return $next($request);
                }
            }

            abort(403, 'Akses ditolak sesuai hak akses role Admin Kesiswaan.');
        }

        if ($role === 'guru_bk') {
            $allowed = str_starts_with($path, '/admin/presensi')
                || str_starts_with($path, '/admin/keterlambatan')
                || str_starts_with($path, '/admin/konseling')
                || str_starts_with($path, '/bk/');

            $readOnlyPrefixes = ['/admin/datasiswa', '/admin/prestasi', '/admin/dokumensiswa'];
            $isReadOnlyPrefix = false;
            foreach ($readOnlyPrefixes as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    $isReadOnlyPrefix = true;
                    break;
                }
            }

            if ($allowed || ($isReadOnlyPrefix && $readOnlyMethod)) {
                if (str_starts_with($path, '/admin/dokumensiswa') && $method === 'delete') {
                    abort(403, 'Dokumen siswa tidak dapat dihapus.');
                }
                return $next($request);
            }

            abort(403, 'Akses ditolak sesuai hak akses role Guru BK.');
        }

        abort(403, 'Role tidak memiliki akses ke modul ini.');
    }
}

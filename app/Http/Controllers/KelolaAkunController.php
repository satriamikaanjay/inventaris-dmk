<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KelolaAkunController extends Controller
{
    private const MODUL = 'Kelola Akun';

    private const ROLES = [
        'master_admin' => 'Master Admin',
        'admin'        => 'Admin',
        'user'         => 'User',
    ];

    private const DAPAT_DIHAPUS = ['admin', 'user'];

    private function pastikanKolomCabangUser(): void
    {
        try {
            if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'cabang_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->unsignedBigInteger('cabang_id')->nullable()->after('role')->index();
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public function index()
    {
        $this->wajibMasterAdmin();
        $this->pastikanKolomCabangUser();
        Cabang::pastikanHeadOfficeSelaras();

        $daftarCabang = Schema::hasTable('cabangs')
            ? Cabang::orderBy('nama_cabang')->get(['id', 'nama_cabang'])
            : collect();

        $akuns = User::with('cabang')->orderBy('nama_lengkap')->get()
            ->groupBy(fn ($u) => $this->normalisasiRole($u->role));

        return view('masteradmin.kelola_akun', [
            'roles'        => self::ROLES,
            'akuns'        => $akuns,
            'idSaya'       => Auth::id(),
            'daftarCabang' => $daftarCabang,
        ]);
    }

    public function store(Request $request)
    {
        $this->wajibMasterAdmin();
        $this->pastikanKolomCabangUser();

        $data = $request->validate([
            'role'         => ['required', Rule::in(array_keys(self::ROLES))],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:150', Rule::unique((new User)->getTable(), 'email')],
            'password'     => ['required', 'string', 'min:8', 'max:100'],
            'cabang_id'    => ['nullable', 'integer', 'exists:cabangs,id'],
        ], $this->pesan());

        $roleIdMap = [
            'master_admin' => 1,
            'admin'        => 2,
            'user'         => 3,
        ];

        $user = new User();
        $user->nama_lengkap = trim($data['nama_lengkap']);
        $user->email        = $data['email'];
        $user->password     = Hash::make($data['password']);
        $user->role         = $data['role'];
        $user->role_id      = $roleIdMap[$data['role']] ?? 3;
        if (Schema::hasColumn('users', 'cabang_id')) {
            $user->cabang_id = ! empty($data['cabang_id']) ? (int) $data['cabang_id'] : null;
        }
        $user->save();

        $label = self::ROLES[$data['role']];
        $cabInfo = '';
        if (! empty($user->cabang_id)) {
            $cabObj = Cabang::find($user->cabang_id);
            if ($cabObj) {
                $cabInfo = " [Cabang: {$cabObj->nama_cabang}]";
            }
        }
        $this->catat("Menambahkan akun {$label}: {$user->nama_lengkap} ({$user->email}){$cabInfo}");

        return redirect()->route('kelola_akun.index')
            ->with('success', "Akun {$label} \"{$user->nama_lengkap}\" berhasil ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $this->wajibMasterAdmin();
        $this->pastikanKolomCabangUser();

        $user = User::findOrFail($id);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email'        => [
                'required', 'email', 'max:150',
                Rule::unique($user->getTable(), 'email')->ignore($user->getKey(), $user->getKeyName()),
            ],
            'password'     => ['nullable', 'string', 'min:8', 'max:100'],
            'cabang_id'    => ['nullable', 'integer', 'exists:cabangs,id'],
        ], $this->pesan());

        $diubah = [];
        if ($user->nama_lengkap !== trim($data['nama_lengkap'])) {
            $diubah[] = 'nama';
        }
        if ($user->email !== $data['email']) {
            $diubah[] = 'email';
        }

        if (Schema::hasColumn('users', 'cabang_id') && $request->has('cabang_id')) {
            $cabangBaru = ! empty($data['cabang_id']) ? (int) $data['cabang_id'] : null;
            $cabangLama = ! empty($user->cabang_id) ? (int) $user->cabang_id : null;
            if ($cabangBaru !== $cabangLama) {
                $user->cabang_id = $cabangBaru;
                $diubah[] = 'cabang';
            }
        }

        if (empty($user->role_id)) {
            $roleIdMap = ['master_admin' => 1, 'admin' => 2, 'user' => 3];
            $user->role_id = $roleIdMap[$user->role] ?? 3;
        }

        $user->nama_lengkap = trim($data['nama_lengkap']);
        $user->email        = $data['email'];

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $diubah[] = 'password';
        }

        if (empty($diubah)) {
            return redirect()->route('kelola_akun.index')->with('success', 'Tidak ada perubahan yang disimpan.');
        }

        $user->save();

        if ($this->normalisasiRole($user->role) === 'admin') {
            $lockFilePath = storage_path('app/admin_login_locks.json');
            try {
                file_put_contents($lockFilePath, json_encode([
                    'failed_count' => 0,
                    'is_blocked'   => false,
                    'last_email'   => '',
                    'blocked_at'   => null,
                    'updated_at'   => round(microtime(true) * 1000),
                    'clients'      => [],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            } catch (\Throwable $e) {
            }

            $resetReqFilePath = storage_path('app/password_reset_requests.json');
            if (is_file($resetReqFilePath)) {
                try {
                    $daftarReq = json_decode((string) file_get_contents($resetReqFilePath), true);
                    if (is_array($daftarReq)) {
                        foreach ($daftarReq as &$reqItem) {
                            if (strtolower((string) ($reqItem['email'] ?? '')) === strtolower((string) $user->email) || (int) ($reqItem['user_id'] ?? 0) === (int) $user->getKey()) {
                                $reqItem['status'] = 'completed';
                                $reqItem['completed_at'] = now()->format('d M Y, H:i');
                            }
                        }
                        unset($reqItem);
                        file_put_contents($resetReqFilePath, json_encode($daftarReq, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $label = $this->labelRole($user->role);
        $this->catat("Memperbarui akun {$label}: {$user->nama_lengkap} ({$user->email}) - yang diubah: " . implode(', ', $diubah));

        return redirect()->route('kelola_akun.index')
            ->with('success', "Akun \"{$user->nama_lengkap}\" berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $this->wajibMasterAdmin();

        $user  = User::findOrFail($id);
        $label = $this->labelRole($user->role);
        $info  = "{$label}: {$user->nama_lengkap} ({$user->email})";

        if ((int) $user->getKey() === (int) Auth::id()) {
            $this->catat("Mencoba menghapus akunnya sendiri - ditolak", 'Peringatan');

            return redirect()->route('kelola_akun.index')
                ->withErrors(['Anda tidak dapat menghapus akun yang sedang Anda gunakan.']);
        }

        if (!in_array($this->normalisasiRole($user->role), self::DAPAT_DIHAPUS, true)) {
            $this->catat("Mencoba menghapus akun {$info} - ditolak (Master Admin tidak dapat dihapus)", 'Peringatan');

            return redirect()->route('kelola_akun.index')
                ->withErrors(['Akun Master Admin tidak dapat dihapus.']);
        }

        try {
            $userId = $user->getKey();
            $user->delete();
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->where('user_id', $userId)->delete();
        } catch (QueryException $e) {
            $this->catat("Gagal menghapus akun {$info} - masih terhubung dengan data lain", 'Peringatan');

            return redirect()->route('kelola_akun.index')
                ->withErrors(['Akun tidak dapat dihapus karena masih terhubung dengan data lain.']);
        }

        $this->catat("Menghapus akun {$info}");

        return redirect()->route('kelola_akun.index')
            ->with('success', "Akun \"{$user->nama_lengkap}\" berhasil dihapus.");
    }

    private function wajibMasterAdmin(): void
    {
        $pengguna = Auth::user();

        if (!$pengguna || $this->normalisasiRole($pengguna->role) !== 'master_admin') {
            $this->catat('Mencoba mengakses menu Kelola Akun tanpa hak akses', 'Peringatan');
            throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect(\Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin-dashboard'))->with('error', 'Hanya Master Admin yang dapat mengelola akun.'));
        }
    }

    private function normalisasiRole($role): string
    {
        return strtolower(str_replace([' ', '-'], '_', trim((string) $role)));
    }

    private function labelRole($role): string
    {
        return self::ROLES[$this->normalisasiRole($role)] ?? (string) $role;
    }

    private function catat(string $aktivitas, string $status = 'Berhasil'): void
    {
        RiwayatAktivitas::create([
            'user_id'   => Auth::id(),
            'aktivitas' => Str::limit($aktivitas, 250, ''),
            'modul'     => self::MODUL,
            'status'    => $status,
        ]);
    }

    private function pesan(): array
    {
        return [
            'role.required'         => 'Role akun tidak valid.',
            'role.in'               => 'Role akun tidak valid.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 100 karakter.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email sudah digunakan akun lain.',
            'password.required'     => 'Password wajib diisi.',
            'password.min'          => 'Password minimal 8 karakter.',
            'password.max'          => 'Password maksimal 100 karakter.',
        ];
    }
}

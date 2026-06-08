<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Log as UserLog;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log as SystemLog;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    private const ROLE_LABELS = [
        'admin' => 'Admin',
        'pegawai' => 'Pegawai',
        'atasan' => 'Atasan',
        'kepegawaian' => 'Kepegawaian',
    ];

    private const ROLES_WITH_UNIT = [
        'pegawai',
        'atasan',
        'kepegawaian',
    ];

    public function index(Request $request)
    {
        return $this->renderIndexPage($request, null);
    }

    public function rolePage(Request $request, string $role)
    {
        $activeRole = $this->normalizeRole($role);
        if (!$activeRole || $activeRole === 'admin') {
            abort(404);
        }

        return $this->renderIndexPage($request, $activeRole);
    }

    private function renderIndexPage(Request $request, ?string $activeRole)
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with(['atasan:id,nama', 'unitKerja:id,nama_unit'])
            ->when($request->filled('unit_id'), fn ($query) => $query->where('unit_id', $request->integer('unit_id')))
            ->when($activeRole, fn ($query) => $query->where('role', $activeRole))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhereHas('unitKerja', fn ($unitQuery) => $unitQuery->where('nama_unit', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $selectedUnitId = $request->query('unit_id');
        $unitKerjas = UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);
        $activeRoleLabel = $activeRole ? (self::ROLE_LABELS[$activeRole] ?? ucfirst($activeRole)) : 'Semua Role';
        $pageTitle = $activeRole ? "Kelola User {$activeRoleLabel}" : 'Kelola Semua User';

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'activeRole' => $activeRole,
            'activeRoleLabel' => $activeRoleLabel,
            'pageTitle' => $pageTitle,
            'roleCounts' => $roleCounts,
            'unitKerjas' => $unitKerjas,
            'selectedUnitId' => $selectedUnitId,
        ]);
    }

    public function show(Request $request, User $user)
    {
        $redirectRole = $this->normalizeRole($request->query('role')) ?? $this->normalizeRole($user->role);
        $backUrl = $redirectRole && $redirectRole !== 'admin'
            ? route('admin.users.role', $redirectRole)
            : route('admin.users.index');

        $user->load(['atasan:id,nama', 'unitKerja:id,nama_unit']);

        $loginLogsQuery = UserLog::query()
            ->where('user_id', $user->id)
            ->where('aktivitas', 'Login Berhasil');

        $lastLogin = (clone $loginLogsQuery)->latest()->first();
        $lastActivity = UserLog::where('user_id', $user->id)->latest()->first();
        $recentActivities = UserLog::where('user_id', $user->id)
            ->whereDate('created_at', now()->toDateString())
            ->latest()
            ->limit(8)
            ->get();
        $lastLoginOs = $this->resolveOperatingSystem($lastLogin?->user_agent, $lastLogin?->keterangan);
        $isActive = $lastActivity && $lastActivity->created_at->gte(now()->subDays(30));
        $todayShift = method_exists($user, 'shiftHariIni') ? $user->shiftHariIni() : null;

        $stats = [
            'login_bulan_ini' => (clone $loginLogsQuery)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'presensi_sukses' => $user->presensis()->whereIn('status', ['disetujui', 'auto'])->count(),
            'aktivitas_hari_ini' => UserLog::where('user_id', $user->id)->whereDate('created_at', now()->toDateString())->count(),
            'presensi_menunggu' => $user->presensis()->where('status', 'menunggu')->count(),
            'presensi_ditolak' => $user->presensis()->where('status', 'ditolak')->count(),
        ];

        return view('admin.users.show', [
            'user' => $user,
            'redirectRole' => $redirectRole,
            'backUrl' => $backUrl,
            'lastLogin' => $lastLogin,
            'lastLoginOs' => $lastLoginOs,
            'lastActivity' => $lastActivity,
            'recentActivities' => $recentActivities,
            'isActive' => $isActive,
            'stats' => $stats,
            'roleLabel' => self::ROLE_LABELS[$user->role] ?? ucfirst($user->role),
            'todayShift' => $todayShift,
        ]);
    }

    private function resolveOperatingSystem(?string $userAgent, ?string $keterangan = null): string
    {
        $agent = strtolower((string) $userAgent);

        if ($agent !== '') {
            return match (true) {
                str_contains($agent, 'windows') => 'Windows',
                str_contains($agent, 'android') => 'Android',
                str_contains($agent, 'iphone'),
                str_contains($agent, 'ipad'),
                str_contains($agent, 'ios') => 'iOS',
                str_contains($agent, 'mac os'),
                str_contains($agent, 'macintosh') => 'macOS',
                str_contains($agent, 'linux') => 'Linux',
                default => 'Lainnya',
            };
        }

        if (preg_match('/OS:\s*([^|]+)/i', (string) $keterangan, $matches)) {
            return trim($matches[1]) ?: '-';
        }

        return '-';
    }

    public function create(Request $request)
    {
        $redirectRole = $this->normalizeRole($request->query('role'));
        $atasans = $this->getAtasanOptions();
        $unitKerjas = $this->getUnitKerjaOptions();

        return view('admin.users.create', compact('redirectRole', 'atasans', 'unitKerjas'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required',
            'nip' => 'required|digits:18|unique:users,nip',
            'jabatan' => 'required',
            'tanggal_lahir' => ['required', 'date'],
            'role' => 'required|in:pegawai,atasan,kepegawaian',
            'atasan_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'atasan'))],
            'unit_id' => ['nullable', Rule::exists('unit_kerja', 'id')],
        ]);

        if ($validated['role'] === 'pegawai' && empty($validated['atasan_id'])) {
            return back()->withInput()->with('error', 'Pegawai wajib memiliki atasan penanggung jawab.');
        }

        if (in_array($validated['role'], self::ROLES_WITH_UNIT, true) && empty($validated['unit_id'])) {
            return back()->withInput()->with('error', 'Role yang dipilih wajib memiliki unit kerja.');
        }

        $userPayload = [
            'nama' => $validated['nama'],
            'nip' => $validated['nip'],
            'jabatan' => $validated['jabatan'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['nip']),
            'atasan_id' => $validated['role'] === 'pegawai' ? ($validated['atasan_id'] ?? null) : null,
            'unit_id' => in_array($validated['role'], self::ROLES_WITH_UNIT, true) ? ($validated['unit_id'] ?? null) : null,
        ];

        if (Schema::hasColumn('users', 'tanggal_lahir')) {
            $userPayload['tanggal_lahir'] = $validated['tanggal_lahir'];
        }

        $user = User::create($userPayload);

        $this->syncAtasanAssignmentsByUnitIds([$user->unit_id]);

        SystemLog::info('User ditambahkan', [
            'oleh' => Auth::user()->nama ?? 'System',
            'user_ditambahkan' => $user->nama,
            'nip' => $user->nip,
        ]);

        return redirect($this->resolveListRedirectUrl($request, $user->role))
            ->with('success', 'User berhasil ditambahkan');
    }

    public function edit(Request $request, User $user)
    {
        $redirectRole = $this->normalizeRole($request->query('role'));
        $atasans = $this->getAtasanOptions();
        $unitKerjas = $this->getUnitKerjaOptions();

        return view('admin.users.edit', compact('user', 'redirectRole', 'atasans', 'unitKerjas'));
    }

    public function update(Request $request, User $user)
    {
        $oldRole = $user->role;
        $oldUnitId = $user->unit_id;

        $validated = $request->validate([
            'nama' => 'required',
            'nip' => 'required|digits:18|unique:users,nip,' . $user->id,
            'jabatan' => 'required',
            'role' => 'required|in:pegawai,atasan,kepegawaian',
            'atasan_id' => ['nullable', 'different:id', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'atasan'))],
            'unit_id' => ['nullable', Rule::exists('unit_kerja', 'id')],
        ]);

        $newRole = $validated['role'];
        if ($newRole === 'pegawai' && empty($validated['atasan_id'])) {
            return back()->withInput()->with('error', 'Pegawai wajib memiliki atasan penanggung jawab.');
        }
        if (in_array($newRole, self::ROLES_WITH_UNIT, true) && empty($validated['unit_id'])) {
            return back()->withInput()->with('error', 'Role yang dipilih wajib memiliki unit kerja.');
        }
        $user->update([
            'nama' => $validated['nama'],
            'nip' => $validated['nip'],
            'jabatan' => $validated['jabatan'],
            'role' => $newRole,
            'atasan_id' => $newRole === 'pegawai' ? ($validated['atasan_id'] ?? null) : null,
            'unit_id' => in_array($newRole, self::ROLES_WITH_UNIT, true) ? ($validated['unit_id'] ?? null) : null,
        ]);

        if ($request->filled('password')) {
            $request->validate([
                'password' => ['required', Password::min(8)->mixedCase()],
            ]);

            $user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        if ($oldRole === 'atasan' && $newRole !== 'atasan') {
            User::where('atasan_id', $user->id)->update(['atasan_id' => null]);
        }

        $this->syncAtasanAssignmentsByUnitIds([$oldUnitId, $user->unit_id]);

        SystemLog::info('User diupdate', [
            'oleh' => Auth::user()->nama ?? 'System',
            'user_diupdate' => $user->nama,
        ]);

        return redirect($this->resolveListRedirectUrl($request, $user->role))
            ->with('success', 'User berhasil diupdate');
    }

    public function destroy(Request $request, User $user)
    {
        $namaUser = $user->nama;
        $userRole = $user->role;
        $userUnitId = $user->unit_id;

        User::where('atasan_id', $user->id)->update(['atasan_id' => null]);
        $user->delete();

        $this->syncAtasanAssignmentsByUnitIds([$userUnitId]);

        SystemLog::warning('User dihapus', [
            'oleh' => Auth::user()->nama ?? 'System',
            'user_dihapus' => $namaUser,
        ]);

        return redirect($this->resolveListRedirectUrl($request, $userRole))
            ->with('success', 'User berhasil dihapus');
    }

    private function getAtasanOptions()
    {
        return User::query()->where('role', 'atasan')->orderBy('nama')->get(['id', 'nama', 'nip']);
    }

    private function getUnitKerjaOptions()
    {
        return UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);
    }

    private function syncAtasanAssignmentsByUnitIds(array $unitIds): void
    {
        $unitIds = collect($unitIds)
            ->filter(fn ($unitId) => !is_null($unitId) && (int) $unitId > 0)
            ->map(fn ($unitId) => (int) $unitId)
            ->unique()
            ->values();

        foreach ($unitIds as $unitId) {
            $atasans = User::query()
                ->where('role', 'atasan')
                ->where('unit_id', $unitId)
                ->orderBy('nama')
                ->get(['id']);

            if ($atasans->count() === 1) {
                User::query()
                    ->where('role', 'pegawai')
                    ->where('unit_id', $unitId)
                    ->update(['atasan_id' => $atasans->first()->id]);
                continue;
            }

            if ($atasans->isEmpty()) {
                User::query()
                    ->where('role', 'pegawai')
                    ->where('unit_id', $unitId)
                    ->update(['atasan_id' => null]);
            }
        }
    }

    private function resolveListRedirectUrl(Request $request, string $fallbackRole): string
    {
        $redirectRole = $this->normalizeRole($request->input('redirect_role'))
            ?? $this->normalizeRole($fallbackRole);

        if ($redirectRole && $redirectRole !== 'admin') {
            return route('admin.users.role', $redirectRole);
        }

        return route('admin.users.index');
    }

    private function normalizeRole(?string $role): ?string
    {
        if (!$role) {
            return null;
        }

        $role = strtolower(trim($role));

        return array_key_exists($role, self::ROLE_LABELS) ? $role : null;
    }


}




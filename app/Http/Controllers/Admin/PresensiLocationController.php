<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PresensiLocation;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PresensiLocationController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::user()?->role === 'kepegawaian') {
            return $this->kepegawaianIndex($request);
        }

        $locations = PresensiLocation::query()
            ->with('unitKerja:id,nama_unit')
            ->orderBy('unit_id')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $latestLocation = PresensiLocation::query()
            ->with('unitKerja:id,nama_unit')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        $availableLocations = PresensiLocation::query()->get();

        $unitKerjas = $this->unitKerjaOptions(null);

        return view('admin.locations.index', [
            'locations' => $locations,
            'latestLocation' => $latestLocation,
            'availableLocations' => $availableLocations,
            'unitKerjas' => $unitKerjas,
            'routePrefix' => 'admin',
            'managedUnit' => null,
            'isScopedByUnit' => false,
        ]);
    }

    private function kepegawaianIndex(Request $request)
    {
        $managedUnit = $this->managedUnit();
        abort_if(!$managedUnit, 403, 'Akun kepegawaian ini belum memiliki unit kerja.');

        $pegawai = User::query()
            ->with(array_filter([
                Schema::hasColumn('users', 'presensi_location_id') ? 'presensiLocation:id,nama_lokasi,unit_id' : null,
                'unitKerja:id,nama_unit',
            ]))
            ->where('role', 'pegawai')
            ->where('unit_id', $managedUnit->id)
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $availableLocations = PresensiLocation::query()
            ->with('unitKerja:id,nama_unit')
            ->where(function ($query) use ($managedUnit) {
                $query->whereNull('unit_id')
                    ->orWhere('unit_id', $managedUnit->id);
            })
            ->orderBy('nama_lokasi')
            ->get();

        return view('kepegawaian.locations.index', [
            'pegawai' => $pegawai,
            'availableLocations' => $availableLocations,
            'managedUnit' => $managedUnit,
            'supportsRadiusToggle' => Schema::hasColumn('users', 'is_presensi_radius_active'),
        ]);
    }

    public function assignPegawaiLocations(Request $request)
    {
        $managedUnit = $this->managedUnit();
        abort_if(!$managedUnit, 403, 'Akun kepegawaian ini belum memiliki unit kerja.');
        abort_unless(Schema::hasColumn('users', 'presensi_location_id'), 500, 'Kolom penetapan lokasi pegawai belum tersedia. Jalankan migrate terlebih dahulu.');

        $allowedLocationIds = PresensiLocation::query()
            ->where(function ($query) use ($managedUnit) {
                $query->whereNull('unit_id')
                    ->orWhere('unit_id', $managedUnit->id);
            })
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'assignments' => ['nullable', 'array'],
            'assignments.*' => ['nullable', Rule::in($allowedLocationIds)],
            'radius_statuses' => ['nullable', 'array'],
            'radius_statuses.*' => ['nullable', 'boolean'],
        ]);

        $pegawaiIds = User::query()
            ->where('role', 'pegawai')
            ->where('unit_id', $managedUnit->id)
            ->pluck('id')
            ->all();

        $assignments = $validated['assignments'] ?? [];
        $radiusStatuses = $validated['radius_statuses'] ?? [];
        $supportsRadiusToggle = Schema::hasColumn('users', 'is_presensi_radius_active');

        foreach ($pegawaiIds as $pegawaiId) {
            $payload = [
                'presensi_location_id' => $assignments[$pegawaiId] ?? null,
            ];

            if ($supportsRadiusToggle) {
                $payload['is_presensi_radius_active'] = array_key_exists($pegawaiId, $radiusStatuses);
            }

            User::query()
                ->where('id', $pegawaiId)
                ->update($payload);
        }

        return redirect()->route('kepegawaian.locations.index')
            ->with('success', 'Lokasi absen dan status radius per pegawai berhasil diperbarui.');
    }

    public function create()
    {
        $this->ensureCanManageLocationRecords();
        $unitKerjas = $this->unitKerjaOptions(null);

        return view('admin.locations.create', [
            'unitKerjas' => $unitKerjas,
            'routePrefix' => 'admin',
            'managedUnit' => null,
            'isScopedByUnit' => false,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureCanManageLocationRecords();

        $validated = $request->validate([
            'nama_lokasi' => 'required|string|max:100',
            'unit_id' => 'nullable|exists:unit_kerja,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meter' => 'required|integer|min:10|max:10000',
            'alamat' => 'nullable|string|max:500',
        ]);

        PresensiLocation::create([
            'nama_lokasi' => $validated['nama_lokasi'],
            'unit_id' => $validated['unit_id'] ?? null,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'radius_meter' => $validated['radius_meter'],
            'alamat' => $validated['alamat'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.locations.index')->with('success', 'Lokasi presensi berhasil ditambahkan.');
    }

    public function parseGoogleMaps(Request $request)
    {
        $validated = $request->validate([
            'maps_url' => 'required|string|max:2000',
        ]);

        $mapsUrl = trim((string) $validated['maps_url']);
        $coords = $this->extractCoordinates($mapsUrl);

        if (!$coords) {
            $effectiveUrl = null;
            $responseBody = '';

            try {
                $response = Http::withOptions([
                    'allow_redirects' => true,
                    'on_stats' => function ($stats) use (&$effectiveUrl) {
                        $effective = $stats->getEffectiveUri();
                        if ($effective) {
                            $effectiveUrl = (string) $effective;
                        }
                    },
                ])->timeout(12)->get($mapsUrl);

                $responseBody = (string) $response->body();
            } catch (\Throwable $e) {
                // ignore and continue fallback parsing
            }

            if ($effectiveUrl) {
                $coords = $this->extractCoordinates($effectiveUrl);
            }

            if (!$coords && $responseBody !== '') {
                $coords = $this->extractCoordinates($responseBody);
            }
        }

        if (!$coords) {
            return response()->json([
                'success' => false,
                'message' => 'Koordinat tidak ditemukan dari link Google Maps tersebut.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'latitude' => $coords['lat'],
            'longitude' => $coords['lng'],
        ]);
    }

    public function edit(PresensiLocation $location)
    {
        $this->ensureCanManageLocationRecords();
        $unitKerjas = $this->unitKerjaOptions(null);

        return view('admin.locations.edit', [
            'location' => $location,
            'unitKerjas' => $unitKerjas,
            'routePrefix' => 'admin',
            'managedUnit' => null,
            'isScopedByUnit' => false,
        ]);
    }

    public function update(Request $request, PresensiLocation $location)
    {
        $this->ensureCanManageLocationRecords();

        $validated = $request->validate([
            'nama_lokasi' => 'required|string|max:100',
            'unit_id' => 'nullable|exists:unit_kerja,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meter' => 'required|integer|min:10|max:10000',
            'alamat' => 'nullable|string|max:500',
        ]);

        $location->update([
            'nama_lokasi' => $validated['nama_lokasi'],
            'unit_id' => $validated['unit_id'] ?? null,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'radius_meter' => $validated['radius_meter'],
            'alamat' => $validated['alamat'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.locations.index')->with('success', 'Lokasi presensi berhasil diperbarui.');
    }

    public function destroy(PresensiLocation $location)
    {
        $this->ensureCanManageLocationRecords();
        if (Schema::hasColumn('users', 'presensi_location_id')) {
            User::query()->where('presensi_location_id', $location->id)->update(['presensi_location_id' => null]);
        }
        $location->delete();

        return back()->with('success', 'Lokasi presensi berhasil dihapus.');
    }

    public function toggleActive(PresensiLocation $location)
    {
        $this->ensureCanManageLocationRecords();

        return back()->with('success', 'Lokasi master selalu tersedia. Aktif/nonaktif sekarang diatur pada status radius pegawai oleh kepegawaian.');
    }

    private function routePrefix(): string
    {
        return Auth::user()?->role === 'kepegawaian' ? 'kepegawaian' : 'admin';
    }

    private function managedUnit(): ?UnitKerja
    {
        $user = Auth::user();

        if (!$user || $user->role !== 'kepegawaian' || !$user->unit_id) {
            return null;
        }

        return UnitKerja::query()->find($user->unit_id, ['id', 'nama_unit']);
    }

    private function ensureCanManageLocationRecords(): void
    {
        if (Auth::user()?->role !== 'admin') {
            abort(403, 'Hanya admin yang dapat mengelola lokasi master.');
        }
    }

    private function unitKerjaOptions(?int $managedUnitId)
    {
        return UnitKerja::query()
            ->when($managedUnitId, fn ($query) => $query->where('id', $managedUnitId))
            ->orderBy('nama_unit')
            ->get(['id', 'nama_unit']);
    }

    private function extractCoordinates(string $text): ?array
    {
        $patterns = [
            '/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',
            '/(?:\?|&)(?:q|query|ll|center)=(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',
            '/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/',
            '/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];

                if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                    return ['lat' => $lat, 'lng' => $lng];
                }
            }
        }

        return null;
    }
}

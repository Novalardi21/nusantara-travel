<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TravelMasterDataController extends Controller
{
    private const RESOURCES = [
        'kota-asal' => [
            'title' => 'Kota Asal', 'table' => 'kota_asal', 'key' => 'id_kota_asal', 'reference' => 'id_kota_asal',
            'fields' => ['nm_kota_asal' => ['label' => 'Nama Kota Asal', 'max' => 27, 'unique' => true]],
        ],
        'kota-tujuan' => [
            'title' => 'Kota Tujuan', 'table' => 'kota_tujuan', 'key' => 'id_kota_tujuan', 'reference' => 'id_kota_tujuan',
            'fields' => ['nm_kota_tujuan' => ['label' => 'Nama Kota Tujuan', 'max' => 26, 'unique' => true]],
        ],
        'armada' => [
            'title' => 'Armada', 'table' => 'kendaraan', 'key' => 'id_mobil', 'reference' => 'id_mobil',
            'fields' => [
                'jenis_mobil' => ['label' => 'Jenis Kendaraan', 'max' => 20, 'unique' => false],
                'nomor_polisi' => ['label' => 'Nomor Polisi', 'max' => 20, 'unique' => true],
                'warna_mobil' => ['label' => 'Warna Kendaraan', 'max' => 20, 'unique' => false],
            ],
        ],
    ];

    public function index(Request $request, string $type): View
    {
        return $this->listing($request, $type);
    }

    public function edit(Request $request, string $type, int $record): View
    {
        $metadata = $this->metadata($type);
        $editing = DB::table($metadata['table'])->where($metadata['key'], $record)->first();
        abort_unless($editing, 404);

        return $this->listing($request, $type, $editing);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $metadata = $this->metadata($type);
        DB::table($metadata['table'])->insert($this->validatedInput($request, $metadata));

        return redirect()->route('operations.master.index', $type)->with('status', $metadata['title'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $record): RedirectResponse
    {
        $metadata = $this->metadata($type);
        DB::transaction(function () use ($request, $metadata, $record): void {
            $existing = DB::table($metadata['table'])->where($metadata['key'], $record)->lockForUpdate()->first();
            abort_unless($existing, 404);
            $input = $this->validatedInput($request, $metadata, (int) $existing->{$metadata['key']});
            DB::table($metadata['table'])->where($metadata['key'], $record)->update($input);
        });

        return redirect()->route('operations.master.index', $type)->with('status', $metadata['title'].' berhasil diperbarui.');
    }

    public function destroy(string $type, int $record): RedirectResponse
    {
        $metadata = $this->metadata($type);
        DB::transaction(function () use ($metadata, $record): void {
            $existing = DB::table($metadata['table'])->where($metadata['key'], $record)->lockForUpdate()->first();
            abort_unless($existing, 404);
            if (DB::table('jadwal')->where($metadata['reference'], $record)->exists()) {
                throw ValidationException::withMessages(['record' => 'Data ini masih digunakan oleh jadwal dan tidak dapat dihapus.']);
            }
            DB::table($metadata['table'])->where($metadata['key'], $record)->delete();
        });

        return redirect()->route('operations.master.index', $type)->with('status', $metadata['title'].' berhasil dihapus.');
    }

    private function listing(Request $request, string $type, ?object $editing = null): View
    {
        $metadata = $this->metadata($type);
        $search = $request->validate(['cari' => ['nullable', 'string', 'max:100']])['cari'] ?? '';
        $records = DB::table($metadata['table'].' as data')->select('data.*')
            ->selectSub(DB::table('jadwal')->selectRaw('COUNT(*)')
                ->whereColumn('jadwal.'.$metadata['reference'], 'data.'.$metadata['key']), 'schedule_count')
            ->when($search !== '', function ($query) use ($search, $metadata): void {
                $query->where(function ($query) use ($search, $metadata): void {
                    foreach (array_keys($metadata['fields']) as $field) {
                        $query->orWhere('data.'.$field, 'like', '%'.$search.'%');
                    }
                });
            })
            ->orderBy('data.'.array_key_first($metadata['fields']))->orderBy('data.'.$metadata['key'])
            ->paginate(10)->withQueryString();

        return view('pages.operations.master-data', compact('metadata', 'type', 'records', 'editing', 'search'));
    }

    /** @return array{title: string, table: string, key: string, reference: string, fields: array<string, array{label: string, max: int, unique: bool}>} */
    private function metadata(string $type): array
    {
        abort_unless(isset(self::RESOURCES[$type]), 404);

        return self::RESOURCES[$type];
    }

    /**
     * @param  array{table: string, key: string, fields: array<string, array{label: string, max: int, unique: bool}>}  $metadata
     * @return array<string, string>
     */
    private function validatedInput(Request $request, array $metadata, ?int $existingId = null): array
    {
        if (is_string($request->input('nomor_polisi'))) {
            $request->merge(['nomor_polisi' => mb_strtoupper(trim($request->input('nomor_polisi')))]);
        }
        $rules = [];
        $labels = [];
        foreach ($metadata['fields'] as $field => $settings) {
            $labels[$field] = $settings['label'];
            $rules[$field] = ['required', 'string', 'max:'.$settings['max']];
            if ($settings['unique']) {
                $unique = Rule::unique($metadata['table'], $field);
                if ($existingId !== null) {
                    $unique->ignore($existingId, $metadata['key']);
                }
                $rules[$field][] = $unique;
            }
        }

        return $request->validate($rules, [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'unique' => ':attribute sudah terdaftar.',
        ], $labels);
    }
}

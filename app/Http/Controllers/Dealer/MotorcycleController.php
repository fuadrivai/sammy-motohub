<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Services\MotorcycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MotorcycleController extends Controller
{
    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [5, 10, 15, 20, 100, 200];

    /**
     * @var array<string, string>
     */
    private const DOCUMENT_PATH_ATTRIBUTES = [
        'stnk' => 'stnk_path',
        'bpkb' => 'bpkb_path',
    ];

    /**
     * @var array<string, string>
     */
    private const DOCUMENT_LABELS = [
        'stnk' => 'STNK',
        'bpkb' => 'BPKB',
    ];

    public function __construct(private readonly MotorcycleService $motorcycleService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['brand', 'model', 'variant', 'branch', 'location']);
        $user = $request->user();
        if ($user->isBranchAdmin()) {
            $filters['branch'] = $user->branch_id;
        }
        $pagination = $request->validate([
            'per_page' => ['nullable', Rule::in(self::PER_PAGE_OPTIONS)],
        ]);
        $perPage = (int) ($pagination['per_page'] ?? 20);
        $motorcycles = $this->motorcycleService->paginate($filters, $perPage);

        return view('dealer.motorcycles.index', [
            'motorcycles' => $motorcycles,
            'filters' => $filters,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'summary' => $this->motorcycleService->summary($filters),
            'brands' => Brand::orderBy('name')->get(),
            'models' => MotorcycleModel::with('brand')->orderBy('name')->get(),
            'variants' => MotorcycleVariant::with('motorcycleModel.brand')->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->whereKey($user->branch_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::with('branch')
                ->where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->where('branch_id', $user->branch_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(Request $request)
    {
        $formData = $this->motorcycleService->formData();
        if ($request->user()->isBranchAdmin()) {
            $formData['locations'] = Location::with('branch')
                ->where('is_active', true)
                ->where('branch_id', $request->user()->branch_id)
                ->orderBy('name')
                ->get();
        }

        return view('dealer.motorcycles.create', $formData);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $locationRule = Rule::exists('locations', 'id');
        if ($user->isBranchAdmin()) {
            $locationRule->where('branch_id', $user->branch_id)->where('is_active', true);
        }
        $validated = $request->validate([
            'stock_code' => ['required', 'string', 'max:255', 'unique:motorcycles,stock_code'],
            'motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'motorcycle_variant_id' => ['nullable', 'exists:motorcycle_variants,id'],
            'motorcycle_color_id' => ['nullable', 'exists:motorcycle_colors,id'],
            'engine_number' => ['required', 'string', 'max:255', 'unique:motorcycles,engine_number'],
            'chassis_number' => ['required', 'string', 'max:255', 'unique:motorcycles,chassis_number'],
            'production_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'arrival_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,used'],
            'color' => ['nullable', 'string', 'max:255'],
            'current_location_id' => [
                Rule::requiredIf(fn (): bool => $user->isBranchAdmin()),
                'nullable',
                $locationRule,
            ],
            'stock_status' => ['required', 'string', 'max:30'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ...$this->documentUploadRules(),
        ], $this->documentUploadMessages());

        $images = $validated['images'];
        $documents = $this->extractDocumentFiles($validated);
        unset($validated['images']);

        $motorcycle = $this->motorcycleService->create($validated, $user->id);
        foreach ($images as $index => $image) {
            $path = $image->store('motorcycles/'.$motorcycle->id, 'public');
            $motorcycle->images()->create([
                'disk' => 'public',
                'path' => $path,
                'is_primary' => $index === 0,
                'sort_order' => $index,
            ]);
        }
        $this->storeDocuments($motorcycle, $documents);

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', 'Unit motor berhasil didaftarkan.');
    }

    public function show(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $motorcycle = $this->motorcycleService->findForDetail($motorcycle);

        return view('dealer.motorcycles.show', compact('motorcycle'));
    }

    public function edit(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $formData = $this->motorcycleService->formData();
        if ($request->user()->isBranchAdmin()) {
            $formData['locations'] = Location::with('branch')
                ->where('is_active', true)
                ->where('branch_id', $request->user()->branch_id)
                ->orderBy('name')
                ->get();
        }

        return view('dealer.motorcycles.edit', [
            'motorcycle' => $motorcycle,
            ...$formData,
        ]);
    }

    public function update(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $user = $request->user();
        $locationRule = Rule::exists('locations', 'id');
        if ($user->isBranchAdmin()) {
            $locationRule->where('branch_id', $user->branch_id)->where('is_active', true);
        }
        $validated = $request->validate([
            'stock_code' => ['required', 'string', 'max:255', 'unique:motorcycles,stock_code,'.$motorcycle->id],
            'motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'motorcycle_variant_id' => ['nullable', 'exists:motorcycle_variants,id'],
            'motorcycle_color_id' => ['nullable', 'exists:motorcycle_colors,id'],
            'engine_number' => ['required', 'string', 'max:255', 'unique:motorcycles,engine_number,'.$motorcycle->id],
            'chassis_number' => ['required', 'string', 'max:255', 'unique:motorcycles,chassis_number,'.$motorcycle->id],
            'production_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'arrival_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,used'],
            'color' => ['nullable', 'string', 'max:255'],
            'current_location_id' => [
                Rule::requiredIf(fn (): bool => $user->isBranchAdmin()),
                'nullable',
                $locationRule,
            ],
            'stock_status' => ['required', 'string', 'max:30'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            ...$this->documentUploadRules(),
        ], $this->documentUploadMessages());

        $documents = $this->extractDocumentFiles($validated);
        $motorcycle = $this->motorcycleService->update($motorcycle, $validated);
        $this->storeDocuments($motorcycle, $documents);

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', 'Data unit motor berhasil diperbarui.');
    }

    public function destroy(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $this->motorcycleService->delete($motorcycle);

        return redirect()->route('motorcycles.index')
            ->with('success', 'Unit motor berhasil dihapus.');
    }

    public function previewDocument(Request $request, Motorcycle $motorcycle, string $documentType): StreamedResponse
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $filePath = $this->documentPath($motorcycle, $documentType);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($filePath), 404);

        $mimeType = $disk->mimeType($filePath);
        abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true), 415);

        return $disk->response(
            $filePath,
            basename($filePath),
            [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }

    public function destroyDocument(Request $request, Motorcycle $motorcycle, string $documentType): RedirectResponse
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $attribute = $this->documentPathAttribute($documentType);
        $filePath = $this->documentPath($motorcycle, $documentType);
        $disk = Storage::disk('local');
        if ($disk->exists($filePath) && ! $disk->delete($filePath)) {
            throw new \RuntimeException('Dokumen gagal dihapus. Silakan coba kembali.');
        }

        $motorcycle->setAttribute($attribute, null);
        if (! $motorcycle->save()) {
            throw new \RuntimeException('Data dokumen gagal diperbarui. Silakan coba kembali.');
        }

        return back()->with('success', 'Dokumen '.self::DOCUMENT_LABELS[$documentType].' berhasil dihapus.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function documentUploadRules(): array
    {
        return [
            'stnk_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'bpkb_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function documentUploadMessages(): array
    {
        return [
            'stnk_file.mimes' => 'STNK harus berformat JPEG, JPG, PNG, atau PDF.',
            'bpkb_file.mimes' => 'BPKB harus berformat JPEG, JPG, PNG, atau PDF.',
            'stnk_file.max' => 'Ukuran file STNK maksimal 5 MB.',
            'bpkb_file.max' => 'Ukuran file BPKB maksimal 5 MB.',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, UploadedFile|null>
     */
    private function extractDocumentFiles(array &$validated): array
    {
        $documents = [
            'stnk' => $validated['stnk_file'] ?? null,
            'bpkb' => $validated['bpkb_file'] ?? null,
        ];

        unset($validated['stnk_file'], $validated['bpkb_file']);

        return $documents;
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     */
    private function storeDocuments(Motorcycle $motorcycle, array $documents): void
    {
        $disk = Storage::disk('local');
        $storedPaths = [];
        $previousPaths = [];
        $newPaths = [];

        foreach (self::DOCUMENT_PATH_ATTRIBUTES as $documentType => $attribute) {
            $file = $documents[$documentType] ?? null;
            if (! $file) {
                continue;
            }

            $previousPath = $motorcycle->getAttribute($attribute);
            if ($previousPath !== null) {
                $this->documentPath($motorcycle, $documentType);
                $previousPaths[] = $previousPath;
            }

            $filePath = $file->store('motorcycles/'.$motorcycle->id.'/documents', 'local');
            if (! is_string($filePath) || $filePath === '') {
                if ($storedPaths !== [] && ! $disk->delete($storedPaths)) {
                    throw new \RuntimeException('Dokumen gagal disimpan dan file sementara gagal dibersihkan.');
                }

                throw new \RuntimeException('Dokumen gagal disimpan. Silakan coba kembali.');
            }

            $motorcycle->setAttribute($attribute, $filePath);
            $storedPaths[] = $filePath;
            $newPaths[] = $filePath;
        }

        if ($newPaths === []) {
            return;
        }

        if (! $motorcycle->save()) {
            if (! $disk->delete($storedPaths)) {
                throw new \RuntimeException('Dokumen gagal dikaitkan ke unit motor dan file sementara gagal dibersihkan.');
            }

            throw new \RuntimeException('Dokumen gagal dikaitkan ke unit motor. Silakan coba kembali.');
        }

        foreach ($previousPaths as $previousPath) {
            if ($disk->exists($previousPath) && ! $disk->delete($previousPath)) {
                throw new \RuntimeException('Dokumen lama gagal dihapus setelah penggantian.');
            }
        }
    }

    private function documentPathAttribute(string $documentType): string
    {
        $attribute = self::DOCUMENT_PATH_ATTRIBUTES[$documentType] ?? null;
        abort_unless(is_string($attribute), 404);

        return $attribute;
    }

    private function documentPath(Motorcycle $motorcycle, string $documentType): string
    {
        $attribute = $this->documentPathAttribute($documentType);
        $filePath = $motorcycle->getAttribute($attribute);
        $directory = 'motorcycles/'.$motorcycle->id.'/documents/';
        $filename = is_string($filePath) ? substr($filePath, strlen($directory)) : '';

        abort_unless(
            $filename !== ''
                && ! str_contains($filename, '/')
                && ! str_contains($filename, '\\')
                && $filePath === $directory.$filename,
            404,
        );

        return $filePath;
    }

    private function authorizeMotorcycle(Request $request, Motorcycle $motorcycle): void
    {
        if ($request->user()->isBranchAdmin()) {
            abort_unless(
                $motorcycle->location()->where('branch_id', $request->user()->branch_id)->exists(),
                404,
            );
        }
    }
}

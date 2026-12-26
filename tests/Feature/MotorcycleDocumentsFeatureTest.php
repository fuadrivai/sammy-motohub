<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleImage;
use App\Models\MotorcycleModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MotorcycleDocumentsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_shows_optional_document_uploads_with_preview_and_remove_controls(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('motorcycles.create'))
            ->assertOk()
            ->assertSee('name="stnk_file"', false)
            ->assertSee('name="bpkb_file"', false)
            ->assertSee('accept="image/jpeg,image/png,application/pdf"', false)
            ->assertSee('data-remove-document', false)
            ->assertSee('data-preview-image', false)
            ->assertSee('data-preview-pdf', false);
    }

    public function test_motorcycle_index_shows_primary_images_and_an_illustration_when_a_photo_is_missing(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $location = $this->createLocation($this->createBranch('DOC-INDEX'));
        $model = $this->createMotorcycleModel();
        $motorcycleWithImage = $this->createMotorcycle($model, $location, '02');
        $motorcycleWithoutImage = $this->createMotorcycle($model, $location, '03');
        $imagePath = 'motorcycles/'.$motorcycleWithImage->id.'/demo.jpg';
        Storage::disk('public')->put($imagePath, 'demo image');
        MotorcycleImage::create([
            'motorcycle_id' => $motorcycleWithImage->id,
            'disk' => 'public',
            'path' => $imagePath,
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('motorcycles.index'))
            ->assertOk()
            ->assertSee(asset('storage/'.$imagePath), false)
            ->assertSee(asset('images/motorcycle-placeholder.svg'), false)
            ->assertDontSee('Belum ada gambar');
    }

    public function test_motorcycle_can_be_created_with_private_documents_that_can_be_previewed_and_deleted(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::factory()->create();
        $model = $this->createMotorcycleModel();

        $this->actingAs($admin)
            ->post(route('motorcycles.store'), [
                ...$this->validMotorcyclePayload($model),
                'stnk_file' => UploadedFile::fake()->create('stnk.pdf', 128, 'application/pdf'),
                'bpkb_file' => UploadedFile::fake()->image('bpkb.png'),
            ])
            ->assertRedirect();

        $motorcycle = Motorcycle::where('stock_code', 'DOC-UNIT-01')->firstOrFail();
        $stnkPath = $motorcycle->stnk_path;
        $bpkbPath = $motorcycle->bpkb_path;
        $this->assertNotNull($stnkPath);
        $this->assertNotNull($bpkbPath);
        $this->assertStringStartsWith('motorcycles/'.$motorcycle->id.'/documents/', $stnkPath);
        $this->assertStringStartsWith('motorcycles/'.$motorcycle->id.'/documents/', $bpkbPath);
        $this->assertFalse(array_key_exists('stnk_path', $motorcycle->toArray()));
        $this->assertFalse(array_key_exists('bpkb_path', $motorcycle->toArray()));
        Storage::disk('local')->assertExists([$stnkPath, $bpkbPath]);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stnk_path' => $stnkPath,
            'bpkb_path' => $bpkbPath,
        ]);
        $this->assertDatabaseHas('motorcycle_acquisitions', [
            'motorcycle_id' => $motorcycle->id,
            'acquisition_type' => 'initial',
            'purchase_cost' => null,
            'condition' => 'new',
        ]);

        $this->actingAs($admin)
            ->get(route('motorcycles.documents.preview', [$motorcycle, 'stnk']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline');

        $this->actingAs($admin)
            ->get(route('motorcycles.documents.preview', [$motorcycle, 'bpkb']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($admin)
            ->get(route('motorcycles.show', $motorcycle))
            ->assertOk()
            ->assertSee(route('motorcycles.documents.preview', [$motorcycle, 'stnk']))
            ->assertSee(route('motorcycles.documents.destroy', [$motorcycle, 'stnk']));

        $this->actingAs($admin)
            ->delete(route('motorcycles.documents.destroy', [$motorcycle, 'stnk']))
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen STNK berhasil dihapus.');

        Storage::disk('local')->assertMissing($stnkPath);
        Storage::disk('local')->assertExists($bpkbPath);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stnk_path' => null,
            'bpkb_path' => $bpkbPath,
        ]);
    }

    public function test_replacing_a_saved_document_removes_the_previous_private_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $location = $this->createLocation($this->createBranch('DOC-REPLACE'));
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), $location);
        $previousPath = 'motorcycles/'.$motorcycle->id.'/documents/old-stnk.pdf';
        Storage::disk('local')->put($previousPath, '%PDF-1.4 old document');
        $motorcycle->stnk_path = $previousPath;
        $motorcycle->save();

        $this->actingAs($admin)
            ->put(route('motorcycles.update', $motorcycle), [
                'stock_code' => $motorcycle->stock_code,
                'motorcycle_model_id' => $motorcycle->motorcycle_model_id,
                'engine_number' => $motorcycle->engine_number,
                'chassis_number' => $motorcycle->chassis_number,
                'production_year' => $motorcycle->production_year,
                'arrival_date' => '2026-12-01',
                'condition' => 'new',
                'stock_status' => 'available',
                'stnk_file' => UploadedFile::fake()->create('new-stnk.pdf', 128, 'application/pdf'),
            ])
            ->assertRedirect();

        $motorcycle->refresh();
        $this->assertNotSame($previousPath, $motorcycle->stnk_path);
        Storage::disk('local')->assertMissing($previousPath);
        Storage::disk('local')->assertExists($motorcycle->stnk_path);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stnk_path' => $motorcycle->stnk_path,
        ]);
    }

    public function test_motorcycle_can_be_created_without_stnk_or_bpkb(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $model = $this->createMotorcycleModel();

        $this->actingAs($admin)
            ->post(route('motorcycles.store'), $this->validMotorcyclePayload($model))
            ->assertRedirect();

        $motorcycle = Motorcycle::where('stock_code', 'DOC-UNIT-01')->firstOrFail();
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stnk_path' => null,
            'bpkb_path' => null,
        ]);
    }

    public function test_registration_documents_reject_unsupported_upload_types(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $model = $this->createMotorcycleModel();

        $this->actingAs($admin)
            ->post(route('motorcycles.store'), [
                ...$this->validMotorcyclePayload($model),
                'stnk_file' => UploadedFile::fake()->create('stnk.txt', 128, 'text/plain'),
            ])
            ->assertInvalid([
                'stnk_file' => 'STNK harus berformat JPEG, JPG, PNG, atau PDF.',
            ]);

        $this->assertDatabaseMissing('motorcycles', ['stock_code' => 'DOC-UNIT-01']);
    }

    public function test_branch_admin_cannot_preview_or_delete_documents_from_another_branch(): void
    {
        Storage::fake('local');
        $ownBranch = $this->createBranch('DOC-OWN');
        $otherBranch = $this->createBranch('DOC-OTHER');
        $otherLocation = $this->createLocation($otherBranch);
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), $otherLocation);
        $filePath = UploadedFile::fake()
            ->create('stnk.pdf', 128, 'application/pdf')
            ->store('motorcycles/'.$motorcycle->id.'/documents', 'local');
        $motorcycle->stnk_path = $filePath;
        $motorcycle->save();
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $ownBranch->id,
        ]);

        $this->actingAs($branchAdmin)
            ->get(route('motorcycles.documents.preview', [$motorcycle, 'stnk']))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->delete(route('motorcycles.documents.destroy', [$motorcycle, 'stnk']))
            ->assertNotFound();

        Storage::disk('local')->assertExists($filePath);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stnk_path' => $filePath,
        ]);
    }

    public function test_document_preview_rejects_unsupported_stored_mime_types(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $motorcycle = $this->createMotorcycle(
            $this->createMotorcycleModel(),
            $this->createLocation($this->createBranch('DOC-MIME')),
        );
        $filePath = 'motorcycles/'.$motorcycle->id.'/documents/untrusted.html';
        Storage::disk('local')->put($filePath, '<script>alert(1)</script>');
        $motorcycle->stnk_path = $filePath;
        $motorcycle->save();

        $this->actingAs($admin)
            ->get(route('motorcycles.documents.preview', [$motorcycle, 'stnk']))
            ->assertUnsupportedMediaType();
    }

    /**
     * @return array<string, mixed>
     */
    private function validMotorcyclePayload(MotorcycleModel $model): array
    {
        return [
            'stock_code' => 'DOC-UNIT-01',
            'motorcycle_model_id' => $model->id,
            'engine_number' => 'DOC-ENGINE-01',
            'chassis_number' => 'DOC-CHASSIS-01',
            'production_year' => 2025,
            'arrival_date' => '2026-12-01',
            'condition' => 'new',
            'stock_status' => 'available',
            'images' => [UploadedFile::fake()->image('unit.jpg')],
        ];
    }

    private function createBranch(string $code): Branch
    {
        return Branch::create([
            'code' => $code,
            'name' => $code,
            'address' => 'Jakarta',
            'is_active' => true,
        ]);
    }

    private function createLocation(Branch $branch): Location
    {
        return Location::create([
            'branch_id' => $branch->id,
            'code' => 'DOC-SHOW',
            'name' => 'Showroom',
            'type' => 'showroom',
            'is_active' => true,
        ]);
    }

    private function createMotorcycleModel(): MotorcycleModel
    {
        $brand = Brand::create([
            'code' => 'DOC-BRAND',
            'name' => 'Dokumentasi',
        ]);

        return MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => 'DOC-MODEL',
            'name' => 'Dokumentasi',
        ]);
    }

    private function createMotorcycle(
        MotorcycleModel $model,
        Location $location,
        string $suffix = '02',
    ): Motorcycle {
        return Motorcycle::create([
            'stock_code' => 'DOC-UNIT-'.$suffix,
            'motorcycle_model_id' => $model->id,
            'engine_number' => 'DOC-ENGINE-'.$suffix,
            'chassis_number' => 'DOC-CHASSIS-'.$suffix,
            'production_year' => 2025,
            'arrival_date' => '2026-12-01',
            'condition' => 'new',
            'current_location_id' => $location->id,
            'stock_status' => 'available',
        ]);
    }
}

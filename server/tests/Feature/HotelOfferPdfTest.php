<?php

namespace Tests\Feature;

use App\Filament\Resources\Hotels\Pages\CreateHotel;
use App\Filament\Resources\Hotels\Pages\EditHotel;
use App\Models\Hotel;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HotelOfferPdfTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake(Hotel::PDF_DISK);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_employee_can_upload_replace_and_remove_a_hotel_pdf(): void
    {
        $this->actingAs(User::factory()->active()->create());

        Livewire::test(CreateHotel::class)->fillForm([
            'name' => 'Hotel Jadran',
            'destination' => 'Split',
            'offer_pdf' => [UploadedFile::fake()->create('ponuda.pdf', 20480, 'application/pdf')],
        ])->call('create')->assertHasNoFormErrors();

        $hotel = Hotel::sole();
        $first = $hotel->offer_pdf;
        $disk = Storage::disk(Hotel::PDF_DISK);
        $disk->assertExists($first);

        Livewire::test(EditHotel::class, ['record' => $hotel->id])
            ->fillForm(['offer_pdf' => [UploadedFile::fake()->image('cover.jpg')]])
            ->call('save')->assertHasFormErrors(['offer_pdf']);

        $disk->put('tuda-ponuda.pdf', '%PDF-1.4');
        Hotel::factory()->create(['offer_pdf' => 'tuda-ponuda.pdf']);
        Livewire::test(EditHotel::class, ['record' => $hotel->id])
            ->fillForm(['offer_pdf' => ['tuda-ponuda.pdf']])
            ->call('save')->assertHasFormErrors(['offer_pdf']);
        $this->assertSame($first, $hotel->refresh()->offer_pdf);

        Livewire::test(EditHotel::class, ['record' => $hotel->id])
            ->fillForm(['offer_pdf' => [UploadedFile::fake()->create('nova.pdf', 40, 'application/pdf')]])
            ->call('save')->assertHasNoFormErrors();

        $replacement = $hotel->refresh()->offer_pdf;
        $disk->assertMissing($first)->assertExists([$replacement, 'tuda-ponuda.pdf']);

        Livewire::test(EditHotel::class, ['record' => $hotel->id])
            ->fillForm(['offer_pdf' => []])->call('save')->assertHasNoFormErrors();

        $this->assertNull($hotel->refresh()->offer_pdf);
        $disk->assertMissing($replacement);
    }

    public function test_saved_pdf_appears_in_the_offer_with_or_without_text(): void
    {
        $hotel = Hotel::factory()->create(['offer_pdf' => 'ponuda.pdf', 'status' => 'published']);
        Storage::disk(Hotel::PDF_DISK)->put('ponuda.pdf', "%PDF-1.4\nOgledna hotelska ponuda");
        $page = route('hotels.show', $hotel->slug);
        $pdf = route('hotels.offer-pdf', $hotel->slug);

        $this->get($page)->assertOk()->assertSee('id="ponuda"', false)
            ->assertSee('href="'.$pdf.'" target="_blank"', false)->assertSee('Pogledaj cijelu ponudu (PDF)')
            ->assertDontSee('Za aktualne hotelske ponude javite se agenciji.');
        $this->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=hotelska-ponuda.pdf')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeaderMissing('Set-Cookie');

        $hotel->update(['offer_description' => 'Doručak uključen']);
        $this->get($page)->assertOk()->assertSeeInOrder(['Pogledaj cijelu ponudu (PDF)', 'Doručak uključen']);
        Storage::disk(Hotel::PDF_DISK)->delete('ponuda.pdf');
        $this->get($page)->assertOk()->assertDontSee('Pogledaj cijelu ponudu (PDF)')->assertSee('Doručak uključen');
        $this->get($pdf)->assertNotFound();
    }

    public function test_unpublished_pdf_requires_an_active_employee_and_can_be_restored_with_the_hotel(): void
    {
        $hotel = Hotel::factory()->create(['offer_pdf' => 'ponuda.pdf', 'status' => 'draft']);
        $disk = Storage::disk(Hotel::PDF_DISK);
        $disk->put('ponuda.pdf', '%PDF-1.4');
        $public = route('hotels.offer-pdf', $hotel->slug);
        $preview = route('admin.preview.hotels.offer-pdf', $hotel);

        $this->get($public)->assertNotFound();
        $this->get($preview)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->actingAs(User::factory()->active()->create())->get($preview)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('admin.preview.hotels', $hotel))->assertOk()->assertSee($preview);

        $hotel->update(['status' => 'published']);
        $hotel->delete();
        $this->get($public)->assertNotFound();
        $this->get($preview)->assertNotFound();
        $disk->assertExists('ponuda.pdf');

        $hotel->restore();
        $this->get($public)->assertOk();
        $hotel->forceDelete();
        $disk->assertMissing('ponuda.pdf');
    }
}

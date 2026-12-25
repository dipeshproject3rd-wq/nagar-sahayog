<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\LocationSource;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplaintSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function uploadPhoto(User $user): string
    {
        return $this->actingAs($user)
            ->postJson(route('citizen.complaints.uploads.store'), [
                'photo' => UploadedFile::fake()->image('road.jpg', 800, 600),
            ])
            ->assertCreated()
            ->json('token');
    }

    private function complaintData(string $token, Category $category, array $overrides = []): array
    {
        return array_merge([
            'upload_token' => $token,
            'category_id' => $category->id,
            'description' => 'Deep pothole in the middle of the road near the school.',
            'ward_no' => 3,
            'latitude' => 26.6440,
            'longitude' => 87.9930,
            'location_source' => 'manual',
        ], $overrides);
    }

    public function test_citizen_can_submit_a_complaint_with_a_photo(): void
    {
        $citizen = User::factory()->create();
        $category = Category::factory()->create();
        $token = $this->uploadPhoto($citizen);

        $response = $this->actingAs($citizen)
            ->post(route('citizen.complaints.store'), $this->complaintData($token, $category));

        $complaint = Complaint::query()->firstOrFail();
        $response->assertRedirect(route('citizen.complaints.show', $complaint));

        $this->assertSame(ComplaintStatus::Pending, $complaint->status);
        $this->assertMatchesRegularExpression('/^NS-\d{4}-\d{6}$/', $complaint->reference);

        $image = $complaint->images()->firstOrFail();
        Storage::disk('local')->assertExists($image->original_path);
        Storage::disk('public')->assertExists($image->display_path);
        $this->assertSame(16, strlen($image->phash));

        $this->assertDatabaseHas('complaint_status_logs', [
            'complaint_id' => $complaint->id,
            'to_status' => 'pending',
        ]);

        $this->actingAs($citizen)->get(route('citizen.complaints.show', $complaint))->assertOk();
    }

    public function test_a_fake_exif_location_is_stored_as_manual(): void
    {
        // The fake photo has no GPS, so a browser claiming "exif" must not be believed.
        $citizen = User::factory()->create();
        $category = Category::factory()->create();
        $token = $this->uploadPhoto($citizen);

        $this->actingAs($citizen)
            ->post(route('citizen.complaints.store'), $this->complaintData($token, $category, ['location_source' => 'exif']))
            ->assertSessionHasNoErrors();

        $this->assertSame(LocationSource::Manual, Complaint::query()->firstOrFail()->location_source);
    }

    public function test_an_upload_token_cannot_be_used_by_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create();
        $token = $this->uploadPhoto($owner);

        $this->actingAs($other)
            ->post(route('citizen.complaints.store'), $this->complaintData($token, $category))
            ->assertSessionHasErrors('upload_token');

        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_a_location_outside_the_service_area_is_rejected(): void
    {
        $citizen = User::factory()->create();
        $category = Category::factory()->create();
        $token = $this->uploadPhoto($citizen);

        $this->actingAs($citizen)
            ->post(route('citizen.complaints.store'), $this->complaintData($token, $category, [
                'latitude' => 27.7172, // Kathmandu
                'longitude' => 85.3240,
            ]))
            ->assertSessionHasErrors('latitude');
    }

    public function test_duplicate_check_finds_an_open_pothole_nearby_but_not_far_away(): void
    {
        $pothole = Category::factory()->pothole()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($first)
            ->post(route('citizen.complaints.store'), $this->complaintData($this->uploadPhoto($first), $pothole))
            ->assertSessionHasNoErrors();

        $token = $this->uploadPhoto($second);

        $this->actingAs($second)->postJson(route('citizen.complaints.duplicates.check'), [
            'upload_token' => $token, 'category_id' => $pothole->id, 'latitude' => 26.64402, 'longitude' => 87.99302,
        ])->assertOk()->assertJsonCount(1, 'matches');

        $this->actingAs($second)->postJson(route('citizen.complaints.duplicates.check'), [
            'upload_token' => $token, 'category_id' => $pothole->id, 'latitude' => 26.6600, 'longitude' => 88.0100,
        ])->assertOk()->assertJsonCount(0, 'matches');
    }

    public function test_a_similar_pothole_is_flagged_and_a_citizen_can_follow_the_original(): void
    {
        $pothole = Category::factory()->pothole()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($first)
            ->post(route('citizen.complaints.store'), $this->complaintData($this->uploadPhoto($first), $pothole));
        $original = Complaint::query()->firstOrFail();

        // Citizen said "different": the complaint is created but flagged for the admin.
        $this->actingAs($second)
            ->post(route('citizen.complaints.store'), $this->complaintData($this->uploadPhoto($second), $pothole));
        $flagged = Complaint::query()->latest('id')->firstOrFail();
        $this->assertSame($original->id, $flagged->suspected_duplicate_of);

        // Citizen said "same": becomes a supporter instead of creating a complaint.
        $token = $this->uploadPhoto($second);
        $this->actingAs($second)
            ->postJson(route('citizen.complaints.support', $original), [
                'upload_token' => $token, 'latitude' => 26.6440, 'longitude' => 87.9930,
            ])
            ->assertOk()
            ->assertJsonStructure(['redirect']);

        $this->assertTrue($original->supporters()->where('users.id', $second->id)->exists());
        $this->assertDatabaseCount('complaints', 2);
    }

    public function test_following_a_complaint_that_does_not_match_is_refused(): void
    {
        $citizen = User::factory()->create();
        $unrelated = Complaint::factory()->create(); // different category, no photo

        $this->actingAs($citizen)
            ->postJson(route('citizen.complaints.support', $unrelated), [
                'upload_token' => $this->uploadPhoto($citizen), 'latitude' => 26.6440, 'longitude' => 87.9930,
            ])
            ->assertUnprocessable();
    }
}

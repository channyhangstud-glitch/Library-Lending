<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_create_member_with_generated_membership_number_201(): void
    {
        $this->seedRoles();

        $response = $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/members', [
                'name' => 'Alex Reader',
                'email' => 'alex@example.com',
                'joined_at' => '2026-01-15',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Alex Reader')
            ->assertJsonStructure(['data' => ['membership_number']]);

        $this->assertDatabaseHas('members', ['email' => 'alex@example.com', 'is_active' => true]);
    }

    public function test_cannot_delete_member_with_active_loans_409(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['member_id' => $member->id, 'book_copy_id' => $copy->id]);

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->deleteJson('/api/v1/members/'.$member->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot delete a member with active loans.');

        $this->assertModelExists($member);
    }

    public function test_librarian_can_update_member_and_filter_directory(): void
    {
        $this->seedRoles();
        $active = Member::factory()->create(['name' => 'Alice Active']);
        $inactive = Member::factory()->inactive()->create(['name' => 'Bob Inactive']);
        $librarian = $this->withApiToken($this->userWithRoleSlug('librarian'));

        $librarian->patchJson('/api/v1/members/'.$inactive->id, ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('members', ['id' => $inactive->id, 'is_active' => true]);

        $librarian->getJson('/api/v1/members?active=1&search=Alice')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_member_role_cannot_manage_members_403(): void
    {
        $this->seedRoles();

        $this->withApiToken($this->userWithRoleSlug('member'))
            ->getJson('/api/v1/members')
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_create_member_201(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole(Role::MEMBER);

        $response = $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/members', [
                'user_id' => $user->user_id,
                'full_name' => 'Alex Reader',
                'email' => 'alex@example.com',
                'member_type' => Member::TYPE_STUDENT,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.full_name', 'Alex Reader')
            ->assertJsonPath('data.status', Member::STATUS_ACTIVE);

        $this->assertDatabaseHas('members', ['email' => 'alex@example.com', 'user_id' => $user->user_id, 'status' => Member::STATUS_ACTIVE]);
    }

    public function test_cannot_delete_member_with_active_loans_409(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        $copy = BookCopy::factory()->borrowed()->create();
        Loan::factory()->create(['member_id' => $member->member_id, 'copy_id' => $copy->copy_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->deleteJson('/api/v1/members/'.$member->member_id)
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot delete a member with active loans.');

        $this->assertModelExists($member);
    }

    public function test_librarian_can_update_member_and_filter_directory(): void
    {
        $this->seedRoles();
        $active = Member::factory()->create(['full_name' => 'Alice Active']);
        $inactive = Member::factory()->inactive()->create(['full_name' => 'Bob Inactive']);
        $librarian = $this->withApiToken($this->userWithRole(Role::LIBRARIAN));

        $librarian->patchJson('/api/v1/members/'.$inactive->member_id, ['status' => Member::STATUS_ACTIVE])
            ->assertOk()
            ->assertJsonPath('data.status', Member::STATUS_ACTIVE);

        $this->assertDatabaseHas('members', ['member_id' => $inactive->member_id, 'status' => Member::STATUS_ACTIVE]);

        $librarian->getJson('/api/v1/members?active=1&search=Alice')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->member_id);
    }

    public function test_member_role_cannot_manage_members_403(): void
    {
        $this->seedRoles();

        $this->withApiToken($this->userWithRole(Role::MEMBER))
            ->getJson('/api/v1/members')
            ->assertForbidden();
    }

    public function test_cannot_delete_member_with_loan_history_409(): void
    {
        $this->seedRoles();
        $member = Member::factory()->create();
        Loan::factory()->returned()->create(['member_id' => $member->member_id]);

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->deleteJson('/api/v1/members/'.$member->member_id)
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot delete a member who has a loan history.');

        $this->assertModelExists($member);
    }
}

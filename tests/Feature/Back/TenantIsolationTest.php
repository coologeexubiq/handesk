<?php

namespace Tests\Feature;

use App\Attachment;
use App\Lead;
use App\Task;
use App\Team;
use App\Ticket;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function agentInTeam()
    {
        $user = factory(User::class)->create();
        $team = factory(Team::class)->create();
        $team->memberships()->create(['user_id' => $user->id]);

        return [$user, $team];
    }

    /** @test */
    public function agent_cannot_update_another_teams_ticket()
    {
        [$user] = $this->agentInTeam();
        $ticket = factory(Ticket::class)->create(['subject' => 'Original']);

        $response = $this->actingAs($user)->put("tickets/{$ticket->id}", [
            'requester' => ['name' => 'Attacker', 'email' => 'attacker@example.com'],
            'priority'  => 3,
            'type'      => 1,
            'subject'   => 'Changed',
            'summary'   => 'Changed',
        ]);

        $response->assertStatus(Response::HTTP_FORBIDDEN);
        $this->assertEquals('Original', $ticket->fresh()->subject);
    }

    /** @test */
    public function agent_cannot_reopen_another_teams_ticket()
    {
        [$user] = $this->agentInTeam();
        $ticket = factory(Ticket::class)->create(['status' => Ticket::STATUS_CLOSED]);

        $response = $this->actingAs($user)->post("tickets/{$ticket->id}/reopen");

        $response->assertStatus(Response::HTTP_FORBIDDEN);
        $this->assertEquals(Ticket::STATUS_CLOSED, $ticket->fresh()->status);
    }

    /** @test */
    public function agent_cannot_update_another_teams_lead()
    {
        [$user] = $this->agentInTeam();
        $otherTeam = factory(Team::class)->create();
        $lead = factory(Lead::class)->create(['team_id' => $otherTeam->id, 'company' => 'Original']);

        $response = $this->actingAs($user)->put("leads/{$lead->id}", ['company' => 'Hacked', 'team_id' => $otherTeam->id]);

        $response->assertStatus(Response::HTTP_FORBIDDEN);
        $this->assertEquals('Original', $lead->fresh()->company);
    }

    /** @test */
    public function lead_update_cannot_mass_assign_team_or_owner()
    {
        $user = factory(User::class)->create();
        $otherUser = factory(User::class)->create();
        $otherTeam = factory(Team::class)->create();
        $lead = factory(Lead::class)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->put("leads/{$lead->id}", [
            'company' => 'Updated Co',
            'team_id' => $otherTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $response->assertStatus(Response::HTTP_FOUND);
        $this->assertEquals('Updated Co', $lead->fresh()->company);
        $this->assertNull($lead->fresh()->team_id);
        $this->assertEquals($user->id, $lead->fresh()->user_id);
    }

    /** @test */
    public function agent_cannot_add_tags_to_another_teams_lead()
    {
        [$user] = $this->agentInTeam();
        $otherTeam = factory(Team::class)->create();
        $lead = factory(Lead::class)->create(['team_id' => $otherTeam->id]);

        $response = $this->actingAs($user)->post("leads/{$lead->id}/tags", ['tag' => 'Hacked']);

        $response->assertStatus(Response::HTTP_FORBIDDEN);
        $this->assertCount(0, $lead->fresh()->tags);
    }

    /** @test */
    public function webhook_rejects_missing_secret()
    {
        config(['services.bitbucket.webhook_secret' => 'top-secret']);

        $response = $this->postJson('webhook/bitbucket', []);

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    /** @test */
    public function webhook_accepts_valid_secret()
    {
        config(['services.bitbucket.webhook_secret' => 'top-secret']);

        $response = $this->withHeaders(['X-Webhook-Secret' => 'top-secret'])
                         ->postJson('webhook/bitbucket', []);

        $response->assertStatus(Response::HTTP_OK);
    }

    /** @test */
    public function attachment_upload_rejects_dangerous_file_types()
    {
        Storage::fake('public');
        Notification::fake();
        $user = factory(User::class)->create();
        $ticket = factory(Ticket::class)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post("tickets/{$ticket->id}/comments", [
            'body'       => 'Here is a file',
            'attachment' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ]);

        $response->assertSessionHasErrors('attachment');
        $this->assertCount(0, Attachment::all());
    }

    /** @test */
    public function attachment_upload_accepts_safe_file_types()
    {
        Storage::fake('public');
        Notification::fake();
        $user = factory(User::class)->create();
        $ticket = factory(Ticket::class)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post("tickets/{$ticket->id}/comments", [
            'body'       => 'Here is a file',
            'attachment' => UploadedFile::fake()->image('photo.png'),
        ]);

        $response->assertStatus(Response::HTTP_FOUND);
        $this->assertCount(1, Attachment::all());
        $this->assertStringEndsWith('.png', Attachment::first()->path);
    }

    /** @test */
    public function agent_cannot_update_or_delete_another_teams_team()
    {
        [$user] = $this->agentInTeam();
        $otherTeam = factory(Team::class)->create(['name' => 'Other team']);

        $this->actingAs($user)->put("teams/{$otherTeam->id}", ['name' => 'Hacked'])
            ->assertStatus(Response::HTTP_FORBIDDEN);
        $this->actingAs($user)->delete("teams/{$otherTeam->id}")
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertEquals('Other team', $otherTeam->fresh()->name);
    }

    /** @test */
    public function team_admin_can_update_own_team()
    {
        [$user, $team] = $this->agentInTeam();
        $team->memberships()->where('user_id', $user->id)->update(['admin' => true]);

        $this->actingAs($user)->put("teams/{$team->id}", ['name' => 'Renamed'])
            ->assertStatus(Response::HTTP_FOUND);
        $this->assertEquals('Renamed', $team->fresh()->name);
    }

    /** @test */
    public function agent_cannot_see_another_teams_agents()
    {
        [$user] = $this->agentInTeam();
        $otherTeam = factory(Team::class)->create();

        $this->actingAs($user)->get("teams/{$otherTeam->id}/agents")
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    /** @test */
    public function agent_cannot_complete_or_delete_another_users_task()
    {
        [$user] = $this->agentInTeam();
        $other = factory(User::class)->create();
        $otherLead = factory(Lead::class)->create(['user_id' => $other->id]);
        $task = factory(Task::class)->create(['user_id' => $other->id, 'lead_id' => $otherLead->id]);

        $this->actingAs($user)->put("tasks/{$task->id}", ['completed' => true])
            ->assertStatus(Response::HTTP_FORBIDDEN);
        $this->actingAs($user)->delete("tasks/{$task->id}")
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertFalse((bool) $task->fresh()->completed);
    }
}

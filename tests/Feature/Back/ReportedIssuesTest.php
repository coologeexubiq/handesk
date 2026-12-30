<?php

namespace Tests\Feature;

use App\Filters\TicketFilters;
use App\Team;
use App\Ticket;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportedIssuesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function ticket_filters_qualify_columns_on_joined_queries()
    {
        $ticket = factory(Ticket::class)->create();

        $query = Ticket::join("requesters", "requesters.id", "=", "tickets.requester_id");
        $results = (new TicketFilters)->apply($query, ["id" => $ticket->id])->get();

        $this->assertCount(1, $results);
        $this->assertEquals($ticket->id, $results->first()->id);
    }

    /** @test */
    public function guest_404_page_does_not_fail_with_missing_user()
    {
        $response = $this->get("/this-page-does-not-exist");

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    /** @test */
    public function attachment_route_serves_files_from_public_attachments_folder()
    {
        Storage::fake("local");
        Storage::put("public/attachments/test-file.txt", "attachment-content");
        $user = factory(User::class)->create();

        $response = $this->actingAs($user)->get(route("attachments", "test-file.txt"));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertHeader("Content-Disposition", 'attachment; filename=test-file.txt');
    }

    /** @test */
    public function attachment_route_returns_404_for_missing_files()
    {
        Storage::fake("local");
        $user = factory(User::class)->create();

        $response = $this->actingAs($user)->get(route("attachments", "missing.txt"));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    /** @test */
    public function admin_can_open_agent_edit_page()
    {
        $admin = factory(User::class)->states("admin")->create();
        $agent = factory(User::class)->create();

        $response = $this->actingAs($admin)->get(route("thrust.edit", ["users", $agent->id]));

        $response->assertStatus(Response::HTTP_OK);
    }

    /** @test */
    public function non_admin_cannot_open_agent_edit_page()
    {
        $user  = factory(User::class)->create();
        $agent = factory(User::class)->create();

        $response = $this->actingAs($user)->get(route("thrust.edit", ["users", $agent->id]));

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    /** @test */
    public function admin_can_see_users_page()
    {
        $admin = factory(User::class)->states("admin")->create();
        $agent = factory(User::class)->create(["name" => "Visible Agent"]);

        $response = $this->actingAs($admin)->get(route("users.index"));

        $response->assertStatus(Response::HTTP_OK);
        $response->assertSee("Visible Agent");
    }
}

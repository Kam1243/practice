<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Company;
use App\Models\ShortUrl;
use Illuminate\Support\Facades\Hash;

class UrlShortenerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    protected function createRoleUser($roleName, $company = null)
    {
        $roleId = Role::where('name',$roleName)->value('id');
        $user = User::factory()->create(['role_id' => $roleId, 'company_id' => $company?->id]);
        return $user;
    }

    public function test_superadmin_cannot_create_short_urls()
    {
        $roleId = Role::where('name','SuperAdmin')->value('id');
        $user = User::factory()->create(['role_id'=>$roleId,'company_id'=>null]);
        $this->actingAs($user)->post('/urls',['original_url'=>'https://example.com'])->assertStatus(403);
    }

    public function test_admin_and_member_can_create_short_urls()
    {
        $company = Company::factory()->create();
        $admin = $this->createRoleUser('Admin',$company);
        $member = $this->createRoleUser('Member',$company);

        $this->actingAs($admin)->post('/urls',['original_url'=>'https://a.com'])->assertRedirect('/urls');
        $this->actingAs($member)->post('/urls',['original_url'=>'https://b.com'])->assertRedirect('/urls');
    }

    public function test_sales_and_manager_cannot_create_short_urls()
    {
        $company = Company::factory()->create();
        $sales = $this->createRoleUser('Sales',$company);
        $manager = $this->createRoleUser('Manager',$company);

        $this->actingAs($sales)->post('/urls',['original_url'=>'https://a.com'])->assertStatus(403);
        $this->actingAs($manager)->post('/urls',['original_url'=>'https://b.com'])->assertStatus(403);
    }

    public function test_admin_sees_only_company_urls()
    {
        $c1 = Company::factory()->create();
        $c2 = Company::factory()->create();
        $admin1 = $this->createRoleUser('Admin',$c1);
        $admin2 = $this->createRoleUser('Admin',$c2);

        ShortUrl::factory()->create(['company_id'=>$c1->id,'user_id'=>$admin1->id]);
        ShortUrl::factory()->create(['company_id'=>$c2->id,'user_id'=>$admin2->id]);

        $res = $this->actingAs($admin1)->get('/urls');
        $res->assertSeeText($admin1->name);
        $res->assertDontSeeText($admin2->name);
    }

    public function test_member_sees_only_their_urls()
    {
        $company = Company::factory()->create();
        $member1 = $this->createRoleUser('Member',$company);
        $member2 = $this->createRoleUser('Member',$company);

        ShortUrl::factory()->create(['company_id'=>$company->id,'user_id'=>$member1->id]);
        ShortUrl::factory()->create(['company_id'=>$company->id,'user_id'=>$member2->id]);

        $res = $this->actingAs($member1)->get('/urls');
        $res->assertSeeText($member1->name);
        $res->assertDontSeeText($member2->name);
    }

    public function test_superadmin_sees_all_urls()
    {
        $c1 = Company::factory()->create();
        $c2 = Company::factory()->create();
        $admin1 = $this->createRoleUser('Admin',$c1);
        $admin2 = $this->createRoleUser('Admin',$c2);
        $super = User::factory()->create(['role_id' => Role::where('name','SuperAdmin')->value('id'),'company_id'=>null]);

        ShortUrl::factory()->create(['company_id'=>$c1->id,'user_id'=>$admin1->id]);
        ShortUrl::factory()->create(['company_id'=>$c2->id,'user_id'=>$admin2->id]);

        $res = $this->actingAs($super)->get('/urls');
        $res->assertSeeText($admin1->name);
        $res->assertSeeText($admin2->name);
    }

    public function test_public_resolve_redirects()
    {
        $company = Company::factory()->create();
        $member = $this->createRoleUser('Member',$company);
        $su = ShortUrl::factory()->create(['company_id'=>$company->id,'user_id'=>$member->id,'short_code'=>'ABC123','original_url'=>'https://laravel.com']);

        $this->get('/s/ABC123')->assertRedirect('https://laravel.com');
    }

    public function test_invitations_permissions()
    {
        $super = User::factory()->create(['role_id' => Role::where('name','SuperAdmin')->value('id'),'company_id'=>null]);
        $this->actingAs($super)->get('/invitations/create')->assertOk();

        $company = Company::factory()->create();
        $admin = $this->createRoleUser('Admin',$company);
        $this->actingAs($admin)->get('/invitations/create')->assertOk();

        $member = $this->createRoleUser('Member',$company);
        $this->actingAs($member)->get('/invitations/create')->assertStatus(403);
    }
}

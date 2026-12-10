<?php

namespace Tests\Feature;

use App\Models\CampusStudent;
use App\Models\CollegeAdmin;
use App\Models\CollegeDepartment;
use App\Models\CollegeExam;
use App\Models\StaffChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_main_admin_and_finance_credentials_and_panel_isolation(): void
    {
        // Migration seeds Main Admin (admin@learningcurve.com / admin123) and Finance (admin@gmail.com / admin)
        $mainAdmin = User::where('email', 'admin@learningcurve.com')->first();
        $finance   = User::where('email', 'admin@gmail.com')->first();

        $this->assertNotNull($mainAdmin);
        $this->assertEquals('admin', $mainAdmin->role);
        $this->assertTrue(Hash::check('admin123', $mainAdmin->password));

        $this->assertNotNull($finance);
        $this->assertEquals('finance', $finance->role);
        $this->assertTrue(Hash::check('admin', $finance->password));

        // Finance cannot log in on student /login
        $resp = $this->post('/login', ['email' => 'admin@gmail.com', 'password' => 'admin']);
        $resp->assertSessionHasErrors('email');
        $this->assertGuest('web');

        // Finance logs in via /finance/login -> reaches finance.dashboard, NEVER student /dashboard
        $this->post('/finance/login', ['email' => 'admin@gmail.com', 'password' => 'admin'])
            ->assertRedirect(route('finance.dashboard'));

        $this->get('/dashboard')->assertRedirect(route('finance.dashboard'));

        // Finance logout clears session and prevents access
        $this->post('/finance/logout')->assertRedirect(route('finance.login'));
        $this->assertGuest('web');
        $this->get('/finance')->assertRedirect(route('finance.login'));
    }

    public function test_staff_and_admin_isolation_and_logout_cleanup(): void
    {
        $staff = User::create([
            'name' => 'Staff User',
            'email' => 'staff.test@learningcurve.com',
            'password' => Hash::make('staff1234'),
            'role' => 'staff',
        ]);

        $this->post('/staff/login', ['email' => 'staff.test@learningcurve.com', 'password' => 'staff1234'])
            ->assertRedirect(route('staff.dashboard'));

        // Staff cannot access student dashboard or main admin
        $this->get('/dashboard')->assertRedirect(route('staff.dashboard'));
        $this->get('/admin')->assertRedirect(route('admin.panel-select'));

        // Staff logout -> guest
        $this->post('/staff/logout')->assertRedirect(route('staff.login'));
        $this->assertGuest('web');
    }

    public function test_main_admin_can_manage_finance_team_website_data_tech_team_and_tech_dashboard(): void
    {
        $mainAdmin = User::where('email', 'admin@learningcurve.com')->firstOrFail();

        $this->actingAs($mainAdmin)
            ->withSession(['active_department' => 'admin']);

        // Create new finance ID
        $this->post(route('admin.finance-team.store'), [
            'name' => 'New Finance',
            'email' => 'fin2@learningcurve.com',
            'password' => 'secret12',
            'position' => 'Auditor',
        ])->assertSessionHas('success');

        $fin2 = User::where('email', 'fin2@learningcurve.com')->firstOrFail();
        $this->assertEquals('finance', $fin2->role);

        // Toggle block
        $this->post(route('admin.finance-team.toggle-block', $fin2));
        $this->assertTrue($fin2->fresh()->is_blocked);

        // Website Data, Our Technical Team (3 Developers), Technical Dashboard
        $this->get(route('admin.website-data'))->assertOk()->assertSee('Complete Website Data');
        $this->get(route('admin.tech-team'))
            ->assertOk()
            ->assertSee('Pratik Savaliya')
            ->assertSee('Hani Boghara')
            ->assertSee('Arpit Kalathiya')
            ->assertSee('LJ University');
        $this->get(route('admin.tech-dashboard'))->assertOk()->assertSee('Advanced Technical Dashboard');
    }

    public function test_college_departments_id_cards_and_exam_result_gating(): void
    {
        $college = CollegeAdmin::create([
            'college_name' => 'LJ Institute',
            'email'        => 'college@lj.edu',
            'password'     => Hash::make('college123'),
            'status'       => 'active',
        ]);

        $this->actingAs($college, 'college');

        $this->post(route('college.departments.store'), [
            'name' => 'Computer Science',
            'code' => 'CS',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('college_departments', ['name' => 'Computer Science', 'college_admin_id' => $college->id]);

        $student = CampusStudent::create([
            'name'             => 'Riya Patel',
            'college_email'    => 'riya@lj.edu',
            'password'         => Hash::make('pass1234'),
            'college_name'     => 'LJ Institute',
            'college_admin_id' => $college->id,
            'student_id'       => 'LJ-CS-001',
            'department'       => 'Computer Science',
            'course'           => 'BCA',
            'semester'         => '5th',
            'status'           => 'approved',
            'email_verified'   => true,
        ]);

        // Exam result hidden when not published
        $exam = CollegeExam::create([
            'college_admin_id' => $college->id,
            'title'            => 'Midterm Exam',
            'exam_date'        => now()->toDateString(),
            'start_time'       => '10:00',
            'duration_minutes' => 60,
            'total_marks'      => 50,
            'status'           => 'results_progress',
            'faculty_name'     => 'Prof. A',
            'principal_name'   => 'Dr. B',
        ]);

        $this->actingAs($student, 'campus');
        $this->get(route('campus.exams.result', $exam))->assertStatus(403);

        // ID card & verification
        $this->get(route('campus.id-card'))->assertOk()->assertSee('LJ-CS-001')->assertSee('Computer Science');
        $this->get(route('id-card.verify', ['type' => 'campus', 'code' => $student->id]))
            ->assertOk()
            ->assertSee('Verified Official ID');
    }

    public function test_team_chat_after_id_polling_and_ai_roles(): void
    {
        $admin = User::where('email', 'admin@learningcurve.com')->firstOrFail();
        $finance = User::where('email', 'admin@gmail.com')->firstOrFail();

        $m1 = StaffChatMessage::create(['sender_id' => $finance->id, 'receiver_id' => $admin->id, 'message' => 'Hello Admin']);
        $m2 = StaffChatMessage::create(['sender_id' => $finance->id, 'receiver_id' => $admin->id, 'message' => 'Second Msg']);

        $this->actingAs($admin)->withSession(['active_department' => 'admin']);
        $res = $this->getJson(route('team-chat.poll', ['user' => $finance->id, 'after_id' => $m1->id]));
        $res->assertOk()->assertJsonCount(1, 'messages');

        // Role-aware AI bot
        $this->postJson(route('ai.chat'), ['message' => 'hi'])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}

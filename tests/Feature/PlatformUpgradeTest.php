<?php

namespace Tests\Feature;

use App\Helpers\GoogleSheetHelper;
use App\Http\Controllers\AccountDeletionController;
use App\Models\CampusStudent;
use App\Models\CollegeAdmin;
use App\Models\CollegeExam;
use App\Models\StaffChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlatformUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_admin_adminweb_and_finance_credentials_and_panel_isolation(): void
    {
        $portalAdmin = User::where('email', 'admin@gmail.com')->first();
        $mainAdmin   = User::where('email', 'adminweb@gmail.com')->first();
        $finance     = User::where('email', 'admin@fi.com')->first();

        $this->assertNotNull($portalAdmin);
        $this->assertTrue(Hash::check('admin', $portalAdmin->password));
        $this->assertNotNull($mainAdmin);
        $this->assertTrue(Hash::check('admin123', $mainAdmin->password));
        $this->assertNotNull($finance);
        $this->assertEquals('finance', $finance->role);
        $this->assertTrue(Hash::check('admin', $finance->password));

        // 1. admin@gmail.com / admin -> opens 4-screen Admin Panel Select
        $this->post('/admin/login', ['email' => 'admin@gmail.com', 'password' => 'admin'])
            ->assertRedirect(route('admin.panel-select'));
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        // 2. adminweb@gmail.com / admin123 -> opens Main Admin Panel directly
        $this->post('/admin/login', ['email' => 'adminweb@gmail.com', 'password' => 'admin123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        // 3. admin@fi.com / admin -> opens Finance Department directly, never student /dashboard
        $this->post('/finance/login', ['email' => 'admin@fi.com', 'password' => 'admin'])
            ->assertRedirect(route('finance.dashboard'));
        $this->get('/dashboard')->assertRedirect(route('finance.dashboard'));
        $this->post('/finance/logout')->assertRedirect(route('finance.login'));
        $this->assertGuest('web');
        $this->get('/finance')->assertRedirect(route('finance.login'));
    }

    public function test_self_delete_30_day_restore_and_permanent_purge(): void
    {
        $student = User::create([
            'name' => 'Self Delete Student',
            'email' => 'delete.me@learningcurve.com',
            'password' => Hash::make('pass1234'),
            'role' => 'student',
        ]);

        // Self-delete account
        $this->actingAs($student)
            ->post(route('account.delete.web'), ['password' => 'pass1234'])
            ->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->assertNotNull($student->fresh()->deleted_at);

        // Logging in within 30 days redirects to Restore Account page
        $this->post('/login', ['email' => 'delete.me@learningcurve.com', 'password' => 'pass1234'])
            ->assertRedirect(route('account.restore.show'));
        $this->assertGuest('web');

        // Confirm restore -> logs in to dashboard
        $this->post(route('account.restore.confirm'))->assertRedirect(route('dashboard'));
        $this->assertNull($student->fresh()->deleted_at);

        // Past 30 days -> permanent purge deletes account
        $student->update([
            'deleted_at' => now()->subDays(31),
            'permanent_delete_at' => now()->subDay(),
        ]);
        AccountDeletionController::purgeExpiredAccounts();
        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    public function test_main_admin_can_access_finance_team_website_data_tech_team_and_live_code(): void
    {
        $mainAdmin = User::where('email', 'adminweb@gmail.com')->firstOrFail();

        $this->actingAs($mainAdmin)
            ->withSession(['active_department' => 'admin']);

        $this->get(route('admin.website-data'))->assertOk()->assertSee('Complete Website Data');
        $this->get(route('admin.tech-team'))
            ->assertOk()
            ->assertSee('Pratik Savaliya')
            ->assertSee('Hani Boghara')
            ->assertSee('Arpit Kalathiya');
        $this->get(route('admin.tech-dashboard'))->assertOk()->assertSee('Advanced Technical Dashboard');
        $this->get(route('admin.live-code', ['file' => 'routes/web.php']))
            ->assertOk()
            ->assertSee('Live Website Code Explorer');
    }

    public function test_college_departments_id_cards_and_exam_controls(): void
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

        $exam = CollegeExam::create([
            'college_admin_id' => $college->id,
            'title'            => 'Midterm Exam',
            'exam_date'        => now()->toDateString(),
            'start_time'       => '10:00',
            'duration_minutes' => 60,
            'total_marks'      => 50,
            'status'           => 'scheduled',
            'faculty_name'     => 'Prof. A',
            'principal_name'   => 'Dr. B',
        ]);

        // Manual start -> close -> publish lifecycle
        $this->post(route('college.exams.start', $exam))->assertSessionHas('success');
        $this->assertEquals('live', $exam->fresh()->status);

        $this->post(route('college.exams.close', $exam))->assertSessionHas('success');
        $this->assertEquals('results_progress', $exam->fresh()->status);

        $this->actingAs($student, 'campus');
        $this->get(route('campus.exams.result', $exam))->assertStatus(403);
        $this->get(route('campus.id-card'))->assertOk()->assertSee('LJ-CS-001');
    }

    public function test_team_chat_and_google_sheets_full_sync(): void
    {
        $admin = User::where('email', 'adminweb@gmail.com')->firstOrFail();
        $finance = User::where('email', 'admin@fi.com')->firstOrFail();

        $m1 = StaffChatMessage::create(['sender_id' => $finance->id, 'receiver_id' => $admin->id, 'message' => 'Hello Admin']);
        StaffChatMessage::create(['sender_id' => $finance->id, 'receiver_id' => $admin->id, 'message' => 'Second Msg']);

        $this->actingAs($admin)->withSession(['active_department' => 'admin']);
        $this->getJson(route('team-chat.poll', ['user' => $finance->id, 'after_id' => $m1->id]))
            ->assertOk()
            ->assertJsonCount(1, 'messages');

        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $results = GoogleSheetHelper::syncFullDB();
        $this->assertArrayHasKey('U-Users', $results);
        $this->assertArrayHasKey('C-CollegeDepartments', $results);
        $this->assertArrayHasKey('C-CollegeExams', $results);
        $this->assertArrayHasKey('A-ScheduledPayments', $results);
    }
}

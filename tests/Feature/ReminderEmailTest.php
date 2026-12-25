<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReminderEmailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default'                    => 'mysql',
            'database.connections.mysql.database' => 'hvm_internal',
        ]);
        DB::purge('mysql');
        DB::connection('mysql')->beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::connection('mysql')->rollBack();
        parent::tearDown();
    }

    public function test_reminder_template_matches_invoice_paid_design_and_command_deduplicates(): void
    {
        Mail::fake();

        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_host'],
            ['setting_value' => 'smtp.hostinger.com']
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_port'],
            ['setting_value' => '587']
        );
        DB::table('ai_settings')->updateOrInsert(
            ['setting_key' => 'smtp_from_address'],
            ['setting_value' => 'bisnis@hvmdigital.id']
        );

        $targetDate = Carbon::today()->addDays(14)->toDateString();

        Client::create([
            'client_id'    => '9981',
            'company_name' => 'PT Reminder Test',
            'email'        => 'client-rem@example.com',
            'status'       => 'Active',
            'service_type' => 'Web Development',
            'contract_end' => $targetDate,
        ]);

        Invoice::create([
            'id'           => 'inv_rem_9981',
            'inv_no'       => 'HVM/REM/9981',
            'client_name'  => 'PT Reminder Test',
            'email'        => 'inv-rem@example.com',
            'total'        => 1500000,
            'due_date'     => $targetDate,
            'status'       => 'Pending',
        ]);

        // Render check: shares exact aurora gradient + logohvm.png + footer
        $html = view('emails.reminder_14d', [
            'subjectTitle' => 'Pengingat Layanan',
            'heading'      => 'Pengingat Layanan (14 Hari Lagi)',
            'bodyText'     => 'Agar website tetap berjalan lancar tanpa kendala.',
            'clientName'   => 'PT Reminder Test',
        ])->render();

        $this->assertStringContainsString('linear-gradient(156deg,#040608 38%,#0b2117 58%,#22632c 74%,#a3e635 88%,#f7fee7 96%,#ffffff 100%)', $html);
        $this->assertStringContainsString('https://internal.hvmdigital.id/uploads/logohvm.png', $html);
        $this->assertStringContainsString('Digital &amp; IT Solution Pengusaha Indonesia', $html);

        // Run command once -> logs 2 reminders (1 contract + 1 invoice)
        $this->artisan('hvm:send-reminders')->assertExitCode(0);
        $this->assertEquals(1, DB::table('reminder_logs')->where('kind', 'contract')->where('ref_id', '9981')->count());
        $this->assertEquals(1, DB::table('reminder_logs')->where('kind', 'invoice')->where('ref_id', 'HVM/REM/9981')->count());

        // Run command second time -> no duplicate rows
        $this->artisan('hvm:send-reminders')->assertExitCode(0);
        $this->assertEquals(1, DB::table('reminder_logs')->where('kind', 'contract')->where('ref_id', '9981')->count());

        // Manual endpoint on client detail
        $this->withSession(['admin' => 'Ilham Maulana', 'role' => 'super_admin'])
            ->postJson('/dashboard/clients/9981/send-reminder')
            ->assertStatus(200)
            ->assertJsonPath('ok', true);
    }

    public function test_meeting_and_paid_invoice_notify_handling_pic_email(): void
    {
        Mail::fake();

        DB::table('ai_settings')->updateOrInsert(['setting_key' => 'smtp_host'], ['setting_value' => 'smtp.hostinger.com']);
        DB::table('ai_settings')->updateOrInsert(['setting_key' => 'smtp_port'], ['setting_value' => '587']);
        DB::table('ai_settings')->updateOrInsert(['setting_key' => 'smtp_from_address'], ['setting_value' => 'bisnis@hvmdigital.id']);

        \App\Models\Team::create([
            'team_id'  => '9982',
            'name'     => 'Evi PIC Test',
            'email'    => 'evi-pic@example.com',
            'password' => bcrypt('secret'),
            'role'     => 'staff',
            'status'   => 'Active',
        ]);

        Client::create([
            'client_id'    => '9983',
            'company_name' => 'PT PIC Notify',
            'email'        => 'client-pic@example.com',
            'pic_team'     => 'Evi PIC Test',
            'status'       => 'Active',
        ]);

        $inv = Invoice::create([
            'id'              => 'inv_pic_9983',
            'inv_no'          => 'HVM/PIC/9983',
            'client_ref_type' => 'client',
            'client_ref_id'   => '9983',
            'client_name'     => 'PT PIC Notify',
            'total'           => 2000000,
            'status'          => 'Lunas',
            'payment_method'  => 'bca_va',
        ]);

        $mailer = app(\App\Services\InvoiceMailService::class);
        $this->assertTrue($mailer->notifyPicPaid($inv));

        $sentCount = $mailer->notifyMeetingPic([
            'title'          => 'Visit PT PIC Notify',
            'event_date'     => Carbon::today()->toDateString(),
            'time_start'     => '10:00',
            'meeting_mode'   => 'Offline',
            'location'       => 'Surabaya',
            'teams_involved' => 'Evi PIC Test',
        ]);
        $this->assertEquals(1, $sentCount);
    }
}

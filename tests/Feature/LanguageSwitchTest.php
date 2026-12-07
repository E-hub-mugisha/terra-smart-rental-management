<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\TerraAlert;
use App\Support\Translation\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Only English and Kinyarwanda are offered, and choosing Kinyarwanda translates the whole page. */
class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Translator::flush();
        parent::tearDown();
    }

    public function test_only_english_and_kinyarwanda_are_supported(): void
    {
        $this->assertSame(['en', 'rw'], array_keys(User::LOCALES));
        $this->assertFileDoesNotExist(lang_path('fr.json'));

        $user = User::factory()->create(['role' => 'admin', 'locale' => 'en']);

        $this->actingAs($user)->post(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->assertSame('en', $user->fresh()->locale);

        $this->actingAs($user)->post(route('locale.update'), ['locale' => 'rw'])->assertSessionHasNoErrors();
        $this->assertSame('rw', $user->fresh()->locale);
    }

    public function test_translator_handles_text_attributes_prompts_and_patterns(): void
    {
        $t = new Translator('rw');

        $this->assertSame('Ikibaho', $t->text('Dashboard'));
        $this->assertSame('  Ikibaho  ', $t->text('  Dashboard  '));
        $this->assertSame('Imiterere:', $t->text('Status:'));
        $this->assertSame('BITEGEREJE', $t->text('PENDING'));
        $this->assertSame('Hagaragazwa 1 kugeza kuri 10 mu 42', $t->text('Showing 1 to 10 of 42 results'));
        $this->assertSame('Murakaza neza nanone, Aline!', $t->text('Welcome back, Aline!'));
        $this->assertSame('Not a known phrase', $t->text('Not a known phrase'));

        $html = $t->html('<p title="Save">Save changes</p>'
            . '<button onclick="return confirm(\'Reject this application?\')">Reject</button>'
            . '<script>var label = "Save";</script><textarea>Save</textarea>');

        $this->assertStringContainsString('<p title="Bika">Bika impinduka</p>', $html);
        $this->assertStringContainsString("confirm('Wanga ubu busabe?')", $html);
        $this->assertStringContainsString('>Anga</button>', $html);
        $this->assertStringContainsString('var label = "Save";', $html, 'scripts are left alone');
        $this->assertStringContainsString('<textarea>Save</textarea>', $html, 'user input is left alone');
    }

    public function test_page_switches_language_with_the_users_choice(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'locale' => 'en']);

        $english = $this->actingAs($user)->get(route('admin.users.index'))->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en"', $english);
        $this->assertStringContainsString('User Management', $english);

        $user->update(['locale' => 'rw']);

        $kinyarwanda = $this->actingAs($user->fresh())->get(route('admin.users.index'))->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="rw"', $kinyarwanda);
        $this->assertStringContainsString('Gucunga abakoresha', $kinyarwanda);
        $this->assertStringNotContainsString('>User Management<', $kinyarwanda);
    }

    public function test_guest_can_switch_language_from_the_session(): void
    {
        $this->post(route('locale.update'), ['locale' => 'rw']);

        $this->get(route('login'))->assertOk()->assertSee('Injira muri konti yawe', false);
    }

    public function test_notification_feed_and_email_follow_the_users_language(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'locale' => 'rw']);
        $user->notify(new TerraAlert('system', 'Payment received', 'New message from Terra'));

        $this->actingAs($user)->getJson(route('notifications.feed', ['since' => now()->subMinute()->toIso8601String()]))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Ubwishyu bwakiriwe'])
            ->assertJsonFragment(['message' => 'Ubutumwa bushya buvuye kuri Terra']);

        $mail = (new TerraAlert('system', 'Payment received', 'Payment received'))->toMail($user);
        $this->assertStringStartsWith('Ubwishyu bwakiriwe', $mail->subject);
    }
}

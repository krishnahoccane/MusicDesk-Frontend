<?php

namespace Tests\Feature;

use App\Mail\SupportTicketMail;
use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** support.musicdesk.tech: public knowledge base + guest ticketing that flows into the admin inbox and user dashboards. */
class SupportSiteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        Http::fake(['ipapi.co/*' => Http::response(['error' => true], 429)]);
        Mail::fake();
        $this->admin = User::where('email', 'admin@musicdesk.test')->firstOrFail();
    }

    // ------------------------------------------------------------ knowledge base

    public function test_knowledge_base_is_public_searchable_and_counts_views(): void
    {
        $this->get(route('support.home'))->assertOk()->assertSee('How can we help')->assertSee('Getting started')->assertSee('Add-ons');

        $category = KbCategory::where('slug', 'installation')->firstOrFail();
        $this->get(route('support.kb.category', $category))->assertOk()->assertSee('Server requirements');

        $article = KbArticle::where('slug', 'server-requirements')->firstOrFail();
        $before = $article->views;
        $this->get(route('support.kb.article', [$category, $article]))->assertOk()
            ->assertSee($article->title)->assertSee('pdo_mysql')->assertSee('TechArticle', false);   // rendered body + structured data
        $this->assertSame($before + 1, $article->fresh()->views);

        $this->get(route('support.kb.search', ['q' => 'update']))->assertOk()->assertSee('result');

        // Unpublished content 404s.
        $article->update(['published' => false]);
        $this->get(route('support.kb.article', [$category, $article]))->assertNotFound();
    }

    // ------------------------------------------------------------ guest tickets

    public function test_a_guest_opens_a_ticket_and_can_view_it_through_the_signed_link(): void
    {
        $this->get(route('support.tickets.create'))->assertOk()->assertSee('Submit a support ticket');

        $res = $this->post(route('support.tickets.store'), [
            'name' => 'Sam Guest', 'email' => 'sam@newlabel.example', 'subject' => 'Install fails on cPanel',
            'category' => 'installation', 'priority' => 'normal', 'body' => 'The installer says the upload is incomplete.',
        ]);

        $ticket = SupportTicket::latest('id')->firstOrFail();
        $this->assertTrue($ticket->isGuest());
        $this->assertSame([SupportTicket::SUPPORT_SITE, 'sam@newlabel.example', null], [$ticket->source, $ticket->guest_email, $ticket->organisation_id]);
        $res->assertRedirect($ticket->guestUrl());

        Mail::assertSent(SupportTicketMail::class, fn ($m) => $m->toStaff && $m->isNew);          // staff notified
        Mail::assertSent(SupportTicketMail::class, fn ($m) => ! $m->toStaff && $m->isNew && $m->hasTo('sam@newlabel.example'));  // confirmation

        // The signed link works; a wrong token is refused.
        $this->get($ticket->guestUrl())->assertOk()->assertSee('Install fails on cPanel')->assertSee('upload is incomplete');
        $bad = str_replace('token='.$ticket->access_token, 'token=wrong', $ticket->guestUrl());
        $this->get($bad)->assertForbidden();
        $this->get(route('support.tickets.guest', ['ticket' => $ticket->number, 'token' => $ticket->access_token]))->assertForbidden(); // unsigned

        // The guest replies through the signed reply link.
        Mail::fake();
        $this->post(\Illuminate\Support\Facades\URL::signedRoute('support.tickets.guest.reply', ['ticket' => $ticket->number, 'token' => $ticket->access_token]), ['body' => 'Here is the error log.'])
            ->assertRedirect();
        $this->assertSame(2, $ticket->publicMessages()->count());
        Mail::assertSent(SupportTicketMail::class, fn ($m) => $m->toStaff);
    }

    public function test_a_ticket_from_a_matching_email_links_to_the_account_and_shows_in_the_dashboard(): void
    {
        $customer = User::where('email', 'demo@lowtide.test')->firstOrFail();

        $this->post(route('support.tickets.store'), [
            'name' => 'Someone', 'email' => strtoupper('Demo@Lowtide.test'), 'subject' => 'Royalty statement question',
            'category' => 'other', 'priority' => 'normal', 'body' => 'How do I export statements?',
        ])->assertRedirect(route('dashboard.support', ['t' => SupportTicket::latest('id')->value('number')]));

        $ticket = SupportTicket::latest('id')->firstOrFail();
        $this->assertFalse($ticket->isGuest());
        $this->assertSame([$customer->organisation_id, $customer->id], [$ticket->organisation_id, $ticket->user_id]);

        // It appears in the customer's own dashboard support page.
        $this->actingAs($customer)->get(route('dashboard.support'))->assertOk()->assertSee('Royalty statement question');
    }

    public function test_guest_tickets_appear_in_the_admin_inbox_and_admin_can_reply(): void
    {
        $this->post(route('support.tickets.store'), [
            'name' => 'Pat Guest', 'email' => 'pat@example.net', 'subject' => 'Licensing help',
            'category' => 'licensing', 'priority' => 'high', 'body' => 'My key will not activate.',
        ]);
        $ticket = SupportTicket::latest('id')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.support'))->assertOk()->assertSee('Pat Guest')->assertSee('Guest');
        $this->actingAs($this->admin)->get(route('admin.support.show', $ticket))->assertOk()->assertSee('pat@example.net')->assertSee('No account');

        Mail::fake();
        $this->actingAs($this->admin)->post(route('admin.support.reply', $ticket), ['body' => 'Please check the domain is added.', 'then' => 'awaiting'])->assertRedirect();
        Mail::assertSent(SupportTicketMail::class, fn ($m) => ! $m->toStaff && $m->hasTo('pat@example.net'));
    }

    // ------------------------------------------------------------ admin knowledge base

    public function test_admin_manages_the_knowledge_base(): void
    {
        $this->actingAs($this->admin)->get(route('admin.kb'))->assertOk()->assertSee('Knowledge base')->assertSee('Getting started');

        // New category + article.
        $this->actingAs($this->admin)->post(route('admin.kb.categories.store'), ['name' => 'Billing FAQ', 'icon' => 'receipt'])->assertRedirect();
        $category = KbCategory::where('slug', 'billing-faq')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.kb.store'), [
            'kb_category_id' => $category->id, 'title' => 'How refunds work', 'body' => "## Refunds\n\nWithin 30 days.", 'published' => '1',
        ])->assertRedirect();
        $article = KbArticle::where('slug', 'how-refunds-work')->firstOrFail();
        $this->assertSame($this->admin->id, $article->updated_by);

        // It is live on the support site.
        $this->get(route('support.kb.article', [$category, $article]))->assertOk()->assertSee('Refunds');

        // Edit then delete.
        $this->actingAs($this->admin)->put(route('admin.kb.update', $article), ['kb_category_id' => $category->id, 'title' => 'How refunds work', 'body' => 'Updated body.', 'published' => '1'])->assertRedirect();
        $this->actingAs($this->admin)->delete(route('admin.kb.destroy', $article))->assertRedirect(route('admin.kb'));
        $this->assertFalse(KbArticle::whereKey($article->id)->exists());
    }

    public function test_admin_imports_articles_from_markdown_json_and_zip_and_exports(): void
    {
        $category = KbCategory::where('slug', 'getting-started')->firstOrFail();

        // Markdown file — title from its first heading.
        $md = \Illuminate\Http\UploadedFile::fake()->createWithContent('intro.md', "# Imported guide\n\nSome **body** text.");
        $this->actingAs($this->admin)->post(route('admin.kb.import'), ['file' => $md, 'kb_category_id' => $category->id])->assertRedirect();
        $article = KbArticle::where('slug', 'imported-guide')->firstOrFail();
        $this->assertSame([$category->id, 'Imported guide'], [$article->kb_category_id, $article->title]);
        $this->assertStringNotContainsString('# Imported guide', $article->body);

        // Markdown without a category is refused.
        $this->actingAs($this->admin)->post(route('admin.kb.import'), ['file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('x.md', 'body')])
            ->assertRedirect()->assertSessionHas('toast_tone', 'danger');

        // JSON export round-trips (restores categories + articles, matched by slug).
        $json = $this->actingAs($this->admin)->get(route('admin.kb.export'))->assertOk()
            ->assertHeader('Content-Type', 'application/json')->getContent();
        $this->assertStringContainsString('"categories"', $json);
        $payload = json_encode(['categories' => [['name' => 'Imported Cat', 'slug' => 'imported-cat', 'articles' => [
            ['title' => 'From JSON', 'slug' => 'from-json', 'body' => 'JSON body'],
        ]]]]);
        $this->actingAs($this->admin)->post(route('admin.kb.import'), ['file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('kb.json', $payload)])->assertRedirect();
        $this->assertTrue(KbCategory::where('slug', 'imported-cat')->exists());
        $this->assertSame('From JSON', KbArticle::where('slug', 'from-json')->value('title'));

        // ZIP of Markdown files.
        $zipPath = tempnam(sys_get_temp_dir(), 'kb').'.zip';
        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE);
        $zip->addFromString('one.md', "# First\n\nbody one");
        $zip->addFromString('two.md', "# Second\n\nbody two");
        $zip->addFromString('skip.png', 'not markdown');
        $zip->close();
        $this->actingAs($this->admin)->post(route('admin.kb.import'), [
            'file' => new \Illuminate\Http\UploadedFile($zipPath, 'articles.zip', 'application/zip', null, true), 'kb_category_id' => $category->id,
        ])->assertRedirect();
        $this->assertTrue(KbArticle::where('slug', 'first')->exists() && KbArticle::where('slug', 'second')->exists());
        @unlink($zipPath);
    }

    public function test_json_import_handles_the_flat_labeldesk_schema_without_duplicating_categories(): void
    {
        // The LabelDesk export: a flat top-level "articles" list referencing a category id, with
        // body_markdown / summary, and category ids that differ from slug(name).
        $payload = json_encode([
            'categories' => [
                ['id' => 'addon-sso', 'name' => 'Add-on: Single sign-on', 'description' => 'SSO help.'],
                ['id' => 'quality-control', 'name' => 'Quality Control (QC)'],
            ],
            'articles' => [
                ['id' => 'sso-setup', 'title' => 'Set up SSO', 'slug' => 'set-up-sso', 'category' => 'addon-sso', 'summary' => 'Connect your IdP.', 'body_markdown' => '## SSO\n\nSteps here.'],
                ['id' => 'qc-basics', 'title' => 'QC basics', 'slug' => 'qc-basics', 'category' => 'quality-control', 'body_markdown' => 'Review flow.'],
                ['id' => 'orphan', 'title' => 'No category', 'slug' => 'no-category', 'category' => 'missing-id', 'body_markdown' => 'Falls back.'],
            ],
        ]);

        // Simulate the earlier categories-only import (name-based slugs) so re-import must not duplicate.
        KbCategory::create(['slug' => 'add-on-single-sign-on', 'name' => 'Add-on: Single sign-on', 'icon' => 'book']);
        KbCategory::create(['slug' => 'quality-control-qc', 'name' => 'Quality Control (QC)', 'icon' => 'book']);
        $before = KbCategory::count();

        $this->actingAs($this->admin)->post(route('admin.kb.import'), ['file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('kb.json', $payload)])
            ->assertRedirect()->assertSessionMissing('toast_tone');

        // Articles landed in the existing categories (matched by name), only the orphan's "Uncategorized" is new.
        $this->assertSame($before + 1, KbCategory::count());
        $sso = KbArticle::where('slug', 'set-up-sso')->firstOrFail();
        $this->assertSame('add-on-single-sign-on', $sso->category->slug);
        $this->assertSame('Connect your IdP.', $sso->excerpt);        // summary → excerpt
        $this->assertStringContainsString('SSO', $sso->body);          // body_markdown → body
        $this->assertSame('quality-control-qc', KbArticle::where('slug', 'qc-basics')->firstOrFail()->category->slug);
        $this->assertSame('uncategorized', KbArticle::where('slug', 'no-category')->firstOrFail()->category->slug);
    }

    public function test_replace_import_rebuilds_the_knowledge_base_and_clears_duplicates(): void
    {
        // Leftover duplicate categories from earlier imports.
        KbCategory::create(['slug' => 'add-on-single-sign-on', 'name' => 'Add-on: Single sign-on', 'icon' => 'book']);
        KbCategory::create(['slug' => 'addon-sso', 'name' => 'Add-on: Single sign-on', 'icon' => 'book']);

        $payload = json_encode(['categories' => [['id' => 'addon-sso', 'name' => 'Add-on: Single sign-on']],
            'articles' => [['title' => 'Set up SSO', 'slug' => 'set-up-sso', 'category' => 'addon-sso', 'body_markdown' => 'Steps.']]]);

        $this->actingAs($this->admin)->post(route('admin.kb.import'), [
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('kb.json', $payload), 'replace' => '1',
        ])->assertRedirect()->assertSessionMissing('toast_tone');

        // The KB now contains exactly the file's content — the seed and the duplicates are gone.
        $this->assertSame(1, KbCategory::count());
        $this->assertSame(1, KbArticle::count());
        $this->assertSame('Set up SSO', KbArticle::sole()->title);

        // Replace is ignored for a Markdown upload (partial import), so the category stays.
        $category = KbCategory::sole();
        $this->actingAs($this->admin)->post(route('admin.kb.import'), [
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('x.md', '# Extra'), 'kb_category_id' => $category->id, 'replace' => '1',
        ])->assertRedirect();
        $this->assertSame(1, KbCategory::count());
        $this->assertSame(2, KbArticle::count());
    }

    public function test_support_site_shows_a_login_button_for_guests(): void
    {
        $this->get(route('support.home'))->assertOk()->assertSee(config('app.url').'/login', false)->assertSee('Log in');
    }

    public function test_managing_the_knowledge_base_needs_the_storefront_permission(): void
    {
        $role = \App\Models\AdminRole::create(['name' => 'Support only', 'permissions' => ['support']]);
        $member = User::factory()->create(['is_admin' => true, 'admin_role_id' => $role->id, 'organisation_id' => null]);
        $this->actingAs($member)->get(route('admin.kb'))->assertForbidden();
    }
}

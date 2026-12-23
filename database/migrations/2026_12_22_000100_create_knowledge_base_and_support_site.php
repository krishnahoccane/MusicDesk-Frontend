<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Knowledge base (admin-managed articles about LabelDesk and its add-ons) and the support-site
 * additions to tickets: a ticket can now be raised by a guest (no account) from support.musicdesk.tech,
 * so organisation_id becomes optional and guest contact details and a view token are stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('description', 500)->nullable();
            $t->string('icon', 40)->default('book');
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('published')->default(true);
            $t->timestamps();
        });

        Schema::create('kb_articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kb_category_id')->constrained()->cascadeOnDelete();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('excerpt', 500)->nullable();
            $t->longText('body');                              // Markdown
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('published')->default(true);
            $t->unsignedBigInteger('views')->default(0);
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['kb_category_id', 'sort']);
        });

        // Tickets can now come from a guest on the support site (no account).
        Schema::table('support_tickets', function (Blueprint $t) {
            $t->foreignId('organisation_id')->nullable()->change();
            $t->string('guest_name', 120)->nullable()->after('user_id');
            $t->string('guest_email', 190)->nullable()->after('guest_name');
            $t->string('source', 20)->default('portal')->after('guest_email');   // portal | support_site
            $t->string('access_token', 64)->nullable()->after('source');          // guest view link
            $t->index('guest_email');
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $t) {
            $t->dropIndex(['guest_email']);
            $t->dropColumn(['guest_name', 'guest_email', 'source', 'access_token']);
            // organisation_id left nullable; re-tightening it would drop guest tickets.
        });
        Schema::dropIfExists('kb_articles');
        Schema::dropIfExists('kb_categories');
    }
};

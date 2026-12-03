<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enterprise Connect (MusicDesk.tech 2.1.0): the portal is the trusted record of which domain is the
 * root host of an enterprise, and which white-label domains the root has authorized. The enterprise is
 * a main license carrying the enterprise_connect add-on; its uuid is the enterprise id, and its domains
 * (activations) are the member installations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $t) {
            $t->string('enterprise_root_domain', 253)->nullable()->after('trial_started_at');   // the registered root host
        });

        Schema::table('license_activations', function (Blueprint $t) {
            $t->boolean('is_enterprise_root')->default(false)->after('environment');
        });

        // White-label / member domains the root host has authorized, per enterprise (durable record).
        Schema::create('enterprise_authorized_domains', function (Blueprint $t) {
            $t->id();
            $t->foreignId('license_id')->constrained()->cascadeOnDelete();   // the enterprise (main) license
            $t->string('domain', 253);
            $t->string('status', 12)->default('approved');                   // approved | revoked
            $t->string('approved_by_domain', 253)->nullable();               // the root domain that recorded it
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['license_id', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enterprise_authorized_domains');
        Schema::table('license_activations', fn (Blueprint $t) => $t->dropColumn('is_enterprise_root'));
        Schema::table('licenses', fn (Blueprint $t) => $t->dropColumn('enterprise_root_domain'));
    }
};

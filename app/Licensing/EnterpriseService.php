<?php

namespace App\Licensing;

use App\Models\EnterpriseDomain;
use App\Models\License;
use App\Models\LicenseActivation;
use Illuminate\Support\Facades\DB;

/**
 * Enterprise Connect (MusicDesk.tech 2.1.0). The portal is the trusted record of which domain is the
 * root host of an enterprise and which white-label domains the root has authorized.
 *
 * An enterprise is a main license carrying the enterprise_connect add-on; its uuid is the enterprise id,
 * and its non-deactivated activations are the member installations. See docs/licensing.md and the add-on's
 * docs/MUSICDESK_LICENSING_PORTAL_UPDATES.md.
 */
class EnterpriseService
{
    public function __construct(private LicenseService $licenses) {}

    /**
     * Resolve (or, first time, claim) the root host of the enterprise the caller belongs to.
     * The add-on treats itself as root only when is_root is true AND its own domain equals root_domain.
     *
     * @return array{enterprise_id: string, is_root: bool, root_domain: ?string}
     */
    public function rootHost(License $enterprise, string $domain): array
    {
        $domain = ActivationService::normalise($domain);

        return DB::transaction(function () use ($enterprise, $domain) {
            $enterprise = License::query()->whereKey($enterprise->id)->lockForUpdate()->firstOrFail();

            // First caller claims the root when the admin hasn't set one; it must be a live domain of the enterprise.
            if (! $enterprise->enterprise_root_domain && $this->isMemberDomain($enterprise, $domain)) {
                $this->setRoot($enterprise, $domain, 'enterprise root claimed by first install');
                $enterprise->refresh();
            }

            $root = $enterprise->enterprise_root_domain;

            return ['enterprise_id' => $enterprise->uuid, 'is_root' => $root !== null && $domain === $root, 'root_domain' => $root];
        });
    }

    /**
     * Which enterprise a domain belongs to (for a parent to confirm a connecting child is in the same one).
     *
     * @return array{enterprise_id: string, root_domain: ?string, is_root: bool}|null null when the domain is in no enterprise
     */
    public function membership(string $domain): ?array
    {
        $domain = ActivationService::normalise($domain);
        $activation = LicenseActivation::query()->where('domain', $domain)->where('status', '!=', LicenseActivation::DEACTIVATED)
            ->whereHas('license', fn ($q) => $q->whereNull('addon_id'))->with('license')->latest('id')->first();
        $license = $activation?->license;
        if (! $license || ! $license->hasEnterpriseConnect()) {
            return null;
        }

        return ['enterprise_id' => $license->uuid, 'root_domain' => $license->enterprise_root_domain, 'is_root' => $domain === $license->enterprise_root_domain];
    }

    /** Record a root-approved white-label / member domain (durable portal record). Only the root may record. */
    public function authorizeDomain(License $enterprise, string $callerDomain, string $domain, string $status = EnterpriseDomain::APPROVED): EnterpriseDomain
    {
        $callerDomain = ActivationService::normalise($callerDomain);
        if ($enterprise->enterprise_root_domain === null || $callerDomain !== $enterprise->enterprise_root_domain) {
            throw new LicenseException('not_enterprise_root', 'Only the enterprise root host can authorize domains.', 403);
        }
        $domain = ActivationService::normalise($domain);
        if (! ActivationService::validDomain($domain)) {
            throw new LicenseException('invalid_domain', 'That is not a valid domain.', 422, 'domain');
        }

        return DB::transaction(function () use ($enterprise, $callerDomain, $domain, $status) {
            $record = EnterpriseDomain::updateOrCreate(
                ['license_id' => $enterprise->id, 'domain' => $domain],
                ['status' => $status === EnterpriseDomain::REVOKED ? EnterpriseDomain::REVOKED : EnterpriseDomain::APPROVED,
                    'approved_by_domain' => $callerDomain, 'approved_at' => now()],
            );
            $this->licenses->event($enterprise, 'enterprise_domain_'.($record->status === EnterpriseDomain::REVOKED ? 'revoked' : 'authorized'),
                ['domain' => $domain, 'by' => $callerDomain], 'enterprise root');

            return $record;
        });
    }

    /** @return array<int, array{domain: string, status: string, approved_at: ?string}> */
    public function authorizedDomains(License $enterprise): array
    {
        return $enterprise->enterpriseDomains()->orderBy('domain')->get()
            ->map(fn (EnterpriseDomain $d) => ['domain' => $d->domain, 'status' => $d->status, 'approved_at' => $d->approved_at?->utc()->format('Y-m-d\TH:i:s\Z')])
            ->all();
    }

    // ------------------------------------------------------------ admin + migration

    /** Admin (or the first-claim path) designates the root host. Pass null to clear it. */
    public function setRoot(License $enterprise, ?string $domain, string $actor): void
    {
        $domain = $domain === null ? null : ActivationService::normalise($domain);
        if ($domain !== null && ! $this->isMemberDomain($enterprise, $domain)) {
            throw new LicenseException('not_a_member_domain', 'The root host must be a live domain of this enterprise license.', 422, 'domain');
        }
        DB::transaction(function () use ($enterprise, $domain, $actor) {
            $enterprise->activations()->update(['is_enterprise_root' => false]);
            if ($domain !== null) {
                $enterprise->activations()->where('domain', $domain)->where('status', '!=', LicenseActivation::DEACTIVATED)->update(['is_enterprise_root' => true]);
            }
            $enterprise->update(['enterprise_root_domain' => $domain]);
            $this->licenses->event($enterprise, $domain ? 'enterprise_root_set' : 'enterprise_root_cleared', $domain ? ['domain' => $domain] : null, $actor);
        });
    }

    /**
     * Keep the enterprise root in step when a member domain moves or is deactivated (host migration):
     * membership follows the license, so it is preserved; only the root pointer needs updating.
     */
    public function onDomainChanged(License $license, string $oldDomain, ?string $newDomain, string $actor): void
    {
        if ($license->isAddon() || $license->enterprise_root_domain !== ActivationService::normalise($oldDomain)) {
            return;
        }
        if ($newDomain !== null) {
            $this->setRoot($license->fresh(), $newDomain, $actor);   // root moved: re-point atomically
        } else {
            $this->setRoot($license->fresh(), null, $actor);         // root gone: next install may claim it
        }
    }

    private function isMemberDomain(License $enterprise, string $domain): bool
    {
        return $enterprise->activations()->where('domain', $domain)->where('status', '!=', LicenseActivation::DEACTIVATED)->exists();
    }
}

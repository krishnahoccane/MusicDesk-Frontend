<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Support & knowledge-base site (support.musicdesk.tech)
    |--------------------------------------------------------------------------
    | The support site (public knowledge base + ticket submission) is served by
    | this same app. In production set SUPPORT_DOMAIN to the subdomain so its
    | routes answer there; for local development leave it blank and the same
    | routes are mounted under the /support path instead.
    |
    | For a signed-in musicdesk.tech user's session to carry over to the
    | subdomain, set SESSION_DOMAIN=.musicdesk.tech in production.
    */
    'domain' => env('SUPPORT_DOMAIN') ?: null,

    // Guest ticket view links (emailed) stay valid this many days.
    'guest_link_days' => (int) env('SUPPORT_GUEST_LINK_DAYS', 30),
];

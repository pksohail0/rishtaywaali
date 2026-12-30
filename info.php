<?php
require __DIR__ . '/app/bootstrap.php';
$user = current_user($pdo);
$pages = [
    'terms' => ['Terms of Use', 'These draft terms describe the current Amanah MVP. They must be reviewed and approved before public launch.', [
        ['Using Amanah', 'Use accurate information, keep your sign-in credentials private, and use the service only for respectful, marriage-minded introductions. You are responsible for activity from your account.'],
        ['Profiles and sharing', 'Members control whether an eligible profile is shared with approved partners. Do not copy, publish, contact, or use profile information outside the permissions shown in Amanah.'],
        ['Plans and payments', 'Prices and access are shown on the Plans page. Payments in this MVP are handled and confirmed manually; online payment processing and automatic renewals are not available.'],
        ['Limits and account actions', 'Amanah may restrict an account that appears to misuse the service or put members at risk. Amanah cannot guarantee a match, a response, or the accuracy of information supplied by another user.'],
        ['Before launch', 'These terms are a working draft, not legal advice. Final governing law, dispute handling, cancellation, and account-deletion terms need owner and legal review.']
    ]],
    'privacy' => ['Privacy Policy', 'This draft explains the information the current MVP is designed to handle. Final vendors, retention periods, rights requests, and contact channels must be confirmed before launch.', [
        ['Information', 'Amanah may store account email and password hash, member profile fields you submit, partner account details, subscription and manual payment records, sharing choices, and limited security or profile-access logs. Do not put contact details in profile descriptions.'],
        ['How it is used', 'Information is used to operate accounts, display eligible profiles according to plan and sharing settings, administer subscriptions, protect the service, and investigate misuse.'],
        ['Sharing and access', 'Approved partners may see profile fields (including age, background, work, and an optional income range) and approved photos according to their active plan and the member’s sharing choice. Level 2 does not show the separate phone field; Level 3 may. Administrators may access information needed to operate the service. Hosting and infrastructure providers may process data for Amanah; the final provider list is not yet published.'],
        ['Security and retention', 'The MVP uses access checks and password hashing, but no system can promise perfect security. Retention, deletion, backup handling, and a member data-request process still need to be finalized.'],
        ['Contact and status', 'The application does not yet provide a verified privacy-request contact channel. This draft must be completed and reviewed before real member data is collected.']
    ]],
    'refunds' => ['Refund Policy', 'This is a draft for the current manual-payment MVP. Publish a final policy before accepting member or partner payments.', [
        ['Current payment flow', 'Online payment processing, automatic renewals, and in-app refunds are not implemented. An administrator manually confirms a payment and activates a subscription.'],
        ['Requests', 'If a payment was duplicated, applied to the wrong account, or recorded incorrectly, request a review through Amanah’s published contact channel. A contact channel has not yet been configured in this MVP.'],
        ['Decision and timing', 'Eligibility, partial-month treatment, processing time, and the method for issuing an approved refund must be disclosed in the final policy. No refund outcome or processing time is promised by this draft.']
    ]],
    'contact' => ['Contact Amanah', 'A verified support email, phone number, and response hours have not been configured in this MVP. Amanah should publish and verify those details before opening registration or taking payments.', [
        ['Member support', 'For account, profile, privacy, or billing help, use the official contact details once they are published on this page. Do not send passwords, payment credentials, or identity documents through an unverified channel.'],
        ['Safety reports', 'The current MVP has no in-app report/block workflow. If you are in immediate danger, contact local emergency services. Amanah must publish a monitored safety-reporting route before launch.']
    ]],
    'help' => ['Help and FAQ', 'Quick answers about what the current Amanah MVP supports.', [
        ['Can I browse public profiles?', 'No. Public pages do not display member profiles. Eligible profile browsing requires an account with the appropriate approved, active partner plan and a member’s sharing enabled.'],
        ['How do payments work?', 'Payment processing is not connected. Administrators manually confirm payments and activate subscriptions for one month.'],
        ['Can members change profile sharing?', 'Yes. Members can turn partner sharing off or hide their profile in profile settings.'],
        ['Can partners message members?', 'No. Direct messaging is not included in this MVP.'],
        ['How do I get support?', 'A verified contact channel is not configured yet. Contact and safety reporting need to be completed before public launch.']
    ]],
    'safety' => ['Safety Center', 'Amanah is intended for respectful introductions. Use these precautions while the service’s reporting and verification features are still being developed.', [
        ['Protect personal information', 'Keep your home address, financial details, identity documents, passwords, and private contact details out of profile text and images. Arrange early conversations through trusted channels.'],
        ['Take time to verify', 'A profile or account is not proof of identity, intentions, or background. Verify important details independently and involve trusted family or friends when appropriate.'],
        ['Meet carefully', 'For an in-person meeting, choose a public place, tell someone you trust, and arrange your own transport. Do not send money to someone you have not independently verified.'],
        ['Get help', 'The MVP does not yet include in-app reporting or blocking. Amanah must publish a monitored reporting contact before launch. For immediate danger, contact local emergency services.']
    ]],
    'guidelines' => ['Community Guidelines', 'Every member, partner, and administrator is expected to protect the dignity and privacy of people using Amanah.', [
        ['Be honest and respectful', 'Use truthful profile information and communicate courteously. Do not harass, threaten, discriminate against, impersonate, or pressure anyone.'],
        ['Respect consent and privacy', 'Use profile information only for the purpose and access level granted. Do not screenshot, copy, scrape, publish, or share a profile outside Amanah. Do not attempt to identify or contact a member using hidden information.'],
        ['Keep contact details out of profile content', 'Do not add phone numbers, email addresses, social handles, messaging IDs, or contact links to profile text or images. Use only contact details intentionally provided through an approved Amanah feature.'],
        ['Partner responsibilities', 'Partners must follow member sharing choices and plan limits, keep client information confidential, and not misrepresent their relationship with Amanah.'],
        ['Enforcement', 'Amanah may restrict access after suspected misuse. A monitored report/block process is not yet implemented; it must be in place before public launch.']
    ]],
];
$slug = (string)($_GET['page'] ?? 'help');
if (!isset($pages[$slug])) {
    http_response_code(404);
    $slug = 'help';
}
[$title, $intro, $sections] = $pages[$slug];
page_start($title, $user);
?>
<article class="form-card policy-card">
  <p class="eyebrow">Amanah information</p><h1><?= e($title) ?></h1>
  <p class="lead"><?= e($intro) ?></p>
  <?php foreach ($sections as [$heading, $body]): ?>
    <section><h2><?= e($heading) ?></h2><p><?= e($body) ?></p></section>
  <?php endforeach; ?>
</article>
<?php page_end(); ?>

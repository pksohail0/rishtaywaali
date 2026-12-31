<?php
if (($_GET['page'] ?? '') === 'contact') {
    header('Location: contact.php', true, 302);
    exit;
}

require __DIR__ . '/app/bootstrap.php';
$user = current_user($pdo);
$pages = [
    'terms' => ['Terms of Use', 'These draft terms describe the current Rishtaywaali MVP. They must be reviewed and approved before public launch.', [
        ['Using Rishtaywaali', 'Use accurate information, keep your sign-in credentials private, and use the service only for respectful, marriage-minded introductions. You are responsible for activity from your account.'],
        ['Profiles and sharing', 'Members control whether an eligible profile is shared with approved partners. Do not copy, publish, contact, or use profile information outside the permissions shown in Rishtaywaali.'],
        ['Plans and payments', 'Prices and access are shown on the Plans page. Payments in this MVP are handled and confirmed manually; online payment processing and automatic renewals are not available.'],
        ['Limits and account actions', 'Rishtaywaali may restrict an account that appears to misuse the service or put members at risk. Rishtaywaali cannot guarantee a match, a response, or the accuracy of information supplied by another user.'],
        ['Before launch', 'These terms are a working draft, not legal advice. Final governing law, dispute handling, cancellation, and account-deletion terms need owner and legal review.']
    ]],
    'privacy' => ['Privacy Policy', 'This Privacy Policy explains how Rishtaywaali collects, uses, shares, and protects information when you use the service.', [
        ['Information we collect', 'We collect account details such as your email address, password hash, and any phone number you provide; profile details and photos you submit; partner account information; subscription and payment records; profile visibility and sharing choices; messages, reports, and blocks; and limited account, access, and security records. Keep private contact details out of profile text and images.'],
        ['How information is used', 'We use information to create and secure accounts, verify email addresses, operate profiles and search, apply your sharing choices and plan permissions, support introductions and accepted conversations, administer subscriptions and payments, respond to support requests, review reports, and protect the service.'],
        ['Sharing and access', 'Member profiles are not public. Approved partners can view only profiles members have enabled for partner sharing and the fields allowed by the partner plan. A wali can view or participate only where a member has granted that access. Authorized administrators may access information to provide support, moderate the service, and protect users. Hosting and communications providers process information as needed to provide those services. Rishtaywaali does not sell member profile information.'],
        ['Storage and security', 'Passwords are stored as hashes, access is limited by account permissions, and profile photos are kept in access-controlled storage. We use safeguards to protect information, but no online service can guarantee absolute security.'],
        ['Retention', 'We keep account, profile, message, payment, and safety records while needed to operate the service, protect users, resolve disputes, and meet applicable obligations. When an account or profile is removed, copies may remain in backups until those backups are replaced or expire.'],
        ['Your choices and requests', 'You can change profile visibility and sharing settings in your account. To ask about your information or request a correction or account removal, use the Contact Us page. We review requests and may retain records needed for safety, payment, dispute, or legal purposes.'],
        ['Age requirement', 'Rishtaywaali is for adults aged 18 and over. We do not knowingly allow anyone under 18 to create or use a member account.'],
        ['Contact', 'For a privacy question or request, use the Contact Us form linked from this page and the site footer.']
    ]],
    'refunds' => ['Refund Policy', 'This is a draft for the current manual-payment MVP. Publish a final policy before accepting member or partner payments.', [
        ['Current payment flow', 'Online payment processing, automatic renewals, and in-app refunds are not implemented. An administrator manually confirms a payment and activates a subscription.'],
        ['Requests', 'If a payment was duplicated, applied to the wrong account, or recorded incorrectly, request a review through Rishtaywaali’s published contact channel. A contact channel has not yet been configured in this MVP.'],
        ['Decision and timing', 'Eligibility, partial-month treatment, processing time, and the method for issuing an approved refund must be disclosed in the final policy. No refund outcome or processing time is promised by this draft.']
    ]],
    'help' => ['Help and FAQ', 'Quick answers about what the current Rishtaywaali MVP supports.', [
        ['Can I browse public profiles?', 'No. Public pages do not display member profiles. Eligible profile browsing requires an account with the appropriate approved, active partner plan and a member’s sharing enabled.'],
        ['How do payments work?', 'Payment processing is not connected. Administrators manually confirm payments and activate subscriptions for one month.'],
        ['Can members change profile sharing?', 'Yes. Members can turn partner sharing off or hide their profile in profile settings.'],
        ['Can partners message members?', 'No. Direct messaging is not included in this MVP.'],
        ['How do I get support?', 'Use the Contact Us form linked in the footer.']
    ]],
    'safety' => ['Safety Center', 'Rishtaywaali supports respectful, marriage-minded introductions. These steps can help protect your privacy and wellbeing.', [
        ['Protect personal information', 'Keep your home address, financial details, identity documents, passwords, phone number, email address, and social handles out of profile text and images. Share personal details only when you choose and trust the recipient.'],
        ['Verify independently', 'A profile, account, or verification badge is not a guarantee of identity, intentions, or background. Confirm important details independently and involve trusted family or friends when appropriate.'],
        ['Use reporting and blocking', 'Use the report or block controls on profiles and in chat if someone behaves inappropriately or makes you feel unsafe. Reports are sent for administrator review. Blocking limits further interaction through the service.'],
        ['Chat and wali support', 'In-app chat is available after both members accept an interest. You may invite a wali and set the access you want to grant. Keep conversations within the permissions you and the other member have chosen.'],
        ['Meet carefully', 'For an in-person meeting, choose a public place, tell someone you trust, and arrange your own transport. Do not send money to someone you have not independently verified.'],
        ['Get help', 'For account or safety concerns, report the profile or message and use the Contact Us page. If you face immediate danger, contact local emergency services.']
    ]],
    'guidelines' => ['Community Guidelines', 'Every member, partner, and administrator is expected to protect the dignity and privacy of people using Rishtaywaali.', [
        ['Be honest and respectful', 'Use truthful profile information and communicate courteously. Do not harass, threaten, discriminate against, impersonate, or pressure anyone.'],
        ['Respect consent and privacy', 'Use profile information only for the purpose and access level granted. Do not screenshot, copy, scrape, publish, or share a profile outside Rishtaywaali. Do not attempt to identify or contact a member using hidden information.'],
        ['Keep contact details out of profile content', 'Do not add phone numbers, email addresses, social handles, messaging IDs, or contact links to profile text or images. Use only contact details intentionally provided through an approved Rishtaywaali feature.'],
        ['Partner responsibilities', 'Partners must follow member sharing choices and plan limits, keep client information confidential, and not misrepresent their relationship with Rishtaywaali.'],
        ['Enforcement', 'Rishtaywaali may restrict access after suspected misuse. A monitored report/block process is not yet implemented; it must be in place before public launch.']
    ]],
];
$slug = (string)($_GET['page'] ?? 'help');
if (!isset($pages[$slug])) {
    http_response_code(404);
    $slug = 'help';
}
[$title, $intro, $sections] = $pages[$slug];
 $brand = 'Rishtaywaali';
page_start($title, $user, $brand);
?>
<article class="form-card policy-card">
  <p class="eyebrow"><?= e($brand) ?> information</p><h1><?= e($title) ?></h1>
  <p class="lead"><?= e($intro) ?></p>
  <?php foreach ($sections as [$heading, $body]): ?>
    <section><h2><?= e($heading) ?></h2><p><?= e($body) ?></p></section>
  <?php endforeach; ?>
</article>
<?php page_end($brand); ?>

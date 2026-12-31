<?php
if (($_GET['page'] ?? '') === 'contact') {
    header('Location: contact.php', true, 302);
    exit;
}

require __DIR__ . '/app/bootstrap.php';
$user = current_user($pdo);
$pages = [
    'terms' => ['Terms of Use', 'These Terms govern your access to and use of Rishtaywaali. By creating an account or using the service, you agree to follow them.', [
        ['Eligibility and accounts', 'Rishtaywaali is for adults aged 18 and over. Provide accurate, current information and keep your sign-in credentials private. You are responsible for activity from your account. Contact us promptly if you believe your account has been accessed without permission.'],
        ['Respectful and lawful use', 'Use Rishtaywaali for genuine, marriage-minded introductions. Do not harass, threaten, discriminate against, impersonate, scam, solicit, scrape, or misuse another person’s information. Do not bypass privacy settings or post phone numbers, email addresses, social handles, or other contact details in profile text, photos, or chat.'],
        ['Profiles, photos, and sharing', 'Submit information and photos that are accurate and that you have permission to share. You keep your rights to your content and give Rishtaywaali permission to store and display it only to operate the service and according to your privacy and sharing settings. You choose whether eligible partners may view your profile and can change that choice in your account. Changes cannot recall copies someone lawfully accessed earlier.'],
        ['Introductions, chat, and wali access', 'Members may send, accept, or decline interests. In-app chat opens only after both members accept. Sending an interest does not disclose a member’s private contact details. A wali may view or participate only in the areas a member has enabled; wali permissions start off and remain under the member’s control.'],
        ['Verification, reports, and moderation', 'Verification badges show that a stated verification step was recorded; they do not guarantee a person’s identity, intentions, or background. Use report and block controls for safety concerns. Rishtaywaali may review reports, moderate profiles, photos, and messages, and restrict or close accounts that break these Terms or create a safety risk.'],
        ['Plans and payments', 'Current plans, prices, and included access are listed on the Plans page. Subscription payments are submitted and confirmed manually by an administrator. Access starts after confirmation, plans cover the period shown, and subscriptions do not renew automatically. Refund requests can be sent through Contact Us and are reviewed against the payment record and applicable requirements. Never share a password, one-time code, or payment PIN.'],
        ['Service limits', 'Rishtaywaali helps people make introductions but does not guarantee a match, a response, or the accuracy of information another user provides. You are responsible for decisions you make based on another person’s profile or communications. The service may be unavailable during maintenance or provider outages.'],
        ['Account closure and privacy', 'You may stop using the service and request account closure through Contact Us. We may suspend or close an account for a breach of these Terms or to protect members. Information handling and any records retained after closure are described in the Privacy Policy.'],
        ['Updates and applicable law', 'We may update these Terms by publishing a revised version on this page with its effective date. These Terms are governed by the laws of Pakistan, subject to any mandatory rights that apply to you. Contact us first if you have a concern so we can try to resolve it.'],
        ['Effective date', 'These Terms take effect on 31 December 2026.']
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

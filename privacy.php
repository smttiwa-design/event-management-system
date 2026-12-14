<?php
require_once __DIR__ . '/includes/bootstrap.php';
render_header('Privacy Policy');
?>
<article class="container narrow section">
    <header class="page-head">
        <span class="eyebrow">Event Management System</span>
        <h1>Privacy Policy</h1>
        <p>Last updated December 13, 2026</p>
    </header>
    <h2>Account and event information</h2>
    <p>We store your name, roll number, college, email address, password hash and account role, plus any phone number or photo you provide. We use these details to manage access, display profiles and help you recover your account.</p>
    <p>We use your interests to recommend events. When you register, we record your attendee name, registration status, pass details and check-in. We store ratings and feedback you submit to help organizers review events.</p>

    <h2>Google sign-in</h2>
    <p>If you connect your Google account, the app stores its account identifier and uses your verified email to link your local profile.</p>
    <h2>Who can see your information</h2>
<p>Administrators can view account details, registrations, attendance and feedback, and export attendance reports.</p>
    <p>The local installation stores records in MySQL. If email delivery is enabled, the configured mail service processes the recipient address and message.</p>

    
<h2>Sessions and retention</h2>
    <p>We use a session cookie to keep you signed in and protect form submissions. Password reset codes expire after fifteen minutes. We store a hash of the code for verification. Account and event records remain in the database until removed. Copies may remain in previously exported reports or browser caches.</p>

    <h2>Your choices and privacy requests</h2>
    <p>You can edit your personal details or remove your photo in Profile. For access, corrections, account deletion or questions about how your data is used, contact the administrator at the college or organization that manages your events. Include your roll number and the request, but never send a password or verification code.</p>
</article>
<?php render_footer(); ?>

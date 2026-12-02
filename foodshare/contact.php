<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Contact FoodShare';
$pageLayout = 'public';
$activePage = 'contact';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('contact.php');
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
        set_old_input($_POST);
        set_flash('error', 'Please complete all fields with a valid email address.');
        redirect('contact.php');
    }

    set_flash('success', 'Thank you, ' . $name . '! Your message has been received by the FoodShare team.');
    redirect('contact.php');
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow">Get In Touch</span>
        <h1>Contact FoodShare Support</h1>
        <p>Questions about onboarding your hotel, verifying your NGO, or reporting an issue? Send us a message.</p>
    </div>
</section>

<section class="section">
    <div class="container grid-2">
        <div class="card">
            <h2>Send a Message</h2>
            <form method="post" action="<?= e(url('contact.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-group">
                    <label for="name">Your Name / Organization</label>
                    <input type="text" id="name" name="name" value="<?= old('name') ?>" required placeholder="e.g. Grand Horizon Hotel">
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required placeholder="name@organization.org">
                </div>
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" value="<?= old('subject') ?>" required placeholder="Account verification / Partnership inquiry">
                </div>
                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" required placeholder="Write your message here..."><?= old('message') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Send Message</button>
            </form>
        </div>

        <div class="card">
            <h2>Coordinator Desk</h2>
            <p>Our platform administrators review NGO &amp; hotel inquiries daily to keep food pickups smooth and reliable.</p>
            <div style="display: grid; gap: 16px; margin-top: 20px;">
                <div>
                    <strong>Support Email</strong>
                    <p style="margin: 2px 0 0;">support@foodshare.local</p>
                </div>
                <div>
                    <strong>Helpline Hours</strong>
                    <p style="margin: 2px 0 0;">Mon – Sun, 8:00 AM – 10:00 PM</p>
                </div>
                <div>
                    <strong>Headquarters</strong>
                    <p style="margin: 2px 0 0;">MG Road, Bengaluru, India</p>
                </div>
                <div style="padding: 14px; background: var(--green-50); border-radius: 10px; border: 1px solid var(--slate-200);">
                    <strong>Need to flag an active food listing?</strong>
                    <p style="margin: 4px 0 0; font-size: 0.9rem;">NGOs can report suspicious listings directly from the Food Details page inside the NGO Dashboard.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

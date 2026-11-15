<?php
$page_title = "Contact Atelier Concierge — Thread & Tale";
require_once __DIR__ . '/includes/header.php';
$submitted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = true;
}
?>

<div style="background: var(--tt-bg); min-height: 80vh; padding: 4rem 1.5rem;">
    <div style="max-width: 1000px; margin: 0 auto;">
        <nav style="font-size: 0.85rem; color: var(--tt-muted); margin-bottom: 2rem;">
            <a href="index.php" style="color: var(--tt-espresso); text-decoration: none;">Home</a> / 
            <span style="color: var(--tt-gold-dark);">Contact Concierge</span>
        </nav>

        <header style="margin-bottom: 3.5rem; text-align: center;">
            <span style="font-size: 0.75rem; letter-spacing: 0.25em; text-transform: uppercase; color: var(--tt-gold-dark); font-weight: 600;">Client Services</span>
            <h1 style="font-family: var(--tt-font-heading); font-size: clamp(2rem, 4vw, 2.75rem); color: var(--tt-espresso); margin-top: 0.5rem; font-weight: 400;">
                Get in Touch With Our Atelier
            </h1>
            <p style="color: var(--tt-muted); font-size: 0.95rem; margin-top: 0.75rem; max-width: 580px; margin-left: auto; margin-right: auto;">
                Have questions regarding orders, styling consultation, or custom measurements? Our advisors are here to assist you.
            </p>
        </header>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 3rem; align-items: start;">
            <!-- Contact Info -->
            <div style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 2.5rem;">
                <h2 style="font-family: var(--tt-font-heading); font-size: 1.5rem; color: var(--tt-espresso); margin-bottom: 1.5rem; font-weight: 500;">
                    Atelier Headquarters
                </h2>
                <div style="display: flex; flex-direction: column; gap: 1.5rem; color: var(--tt-espresso); font-size: 0.92rem;">
                    <div>
                        <div style="font-weight: 600; color: var(--tt-gold-dark); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.35rem;">Bespoke Flagship</div>
                        <div>Thread & Tale Luxury Atelier, Heritage Fashion Avenue, Ahmedabad, Gujarat 380015, India</div>
                    </div>
                    <div>
                        <div style="font-weight: 600; color: var(--tt-gold-dark); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.35rem;">Customer Concierge</div>
                        <div><a href="mailto:care@threadandtale.com" style="color: var(--tt-espresso); text-decoration: none;">care@threadandtale.com</a></div>
                        <div style="margin-top: 0.25rem;"><a href="tel:+919876543210" style="color: var(--tt-espresso); text-decoration: none;">+91 (079) 2658-9000</a></div>
                    </div>
                    <div>
                        <div style="font-weight: 600; color: var(--tt-gold-dark); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.35rem;">Concierge Hours</div>
                        <div>Monday – Saturday: 10:00 AM – 8:00 PM IST</div>
                        <div>Sunday: 11:00 AM – 5:00 PM IST</div>
                    </div>
                </div>

                <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--tt-border-light);">
                    <div style="font-weight: 600; color: var(--tt-espresso); margin-bottom: 0.5rem; font-size: 0.9rem;">Instant Stylist Assistance</div>
                    <p style="color: var(--tt-muted); font-size: 0.85rem; margin-bottom: 1rem;">Chat directly with our styling master for instant size guidance and bespoke queries.</p>
                    <a href="https://wa.me/919876543210" target="_blank" rel="noopener" class="tt-btn tt-btn-outline" style="width: 100%; text-align: center;">
                        Chat on WhatsApp
                    </a>
                </div>
            </div>

            <!-- Contact Form -->
            <div style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 2.5rem;">
                <?php if ($submitted): ?>
                    <div style="background: #E8F5E9; border: 1px solid #C8E6C9; color: #2E7D32; padding: 1.5rem; border-radius: var(--tt-radius-sm); text-align: center;">
                        <h3 style="font-family: var(--tt-font-heading); margin-bottom: 0.5rem; font-size: 1.25rem;">Thank You for Reaching Out</h3>
                        <p style="font-size: 0.9rem; line-height: 1.6;">Our client advisor has received your message and will respond within 4 business hours.</p>
                        <a href="index.php" class="tt-btn tt-btn-primary" style="margin-top: 1rem; display: inline-block;">Return to Collections</a>
                    </div>
                <?php else: ?>
                    <h2 style="font-family: var(--tt-font-heading); font-size: 1.5rem; color: var(--tt-espresso); margin-bottom: 1.5rem; font-weight: 500;">
                        Send an Inquiry
                    </h2>
                    <form method="POST" action="contact.php" style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 500; color: var(--tt-espresso); margin-bottom: 0.35rem;">Full Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Radhika Sharma" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); font-family: var(--tt-font-body); font-size: 0.9rem; outline: none; box-sizing: border-box;">
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div>
                                <label style="display: block; font-size: 0.85rem; font-weight: 500; color: var(--tt-espresso); margin-bottom: 0.35rem;">Email *</label>
                                <input type="email" name="email" required placeholder="radhika@example.com" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); font-family: var(--tt-font-body); font-size: 0.9rem; outline: none; box-sizing: border-box;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.85rem; font-weight: 500; color: var(--tt-espresso); margin-bottom: 0.35rem;">Phone Number</label>
                                <input type="tel" name="phone" placeholder="+91 98765 43210" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); font-family: var(--tt-font-body); font-size: 0.9rem; outline: none; box-sizing: border-box;">
                            </div>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 500; color: var(--tt-espresso); margin-bottom: 0.35rem;">Subject / Reason</label>
                            <select name="subject" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); font-family: var(--tt-font-body); font-size: 0.9rem; outline: none; background: #fff; box-sizing: border-box;">
                                <option value="Order Status">Order Status & Tracking</option>
                                <option value="Bespoke Sizing">Bespoke Sizing & Customization</option>
                                <option value="Returns">Returns & Exchange</option>
                                <option value="Styling Advice">Atelier Styling Consultation</option>
                                <option value="Other">Other Inquiry</option>
                            </select>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 500; color: var(--tt-espresso); margin-bottom: 0.35rem;">Your Message *</label>
                            <textarea name="message" rows="4" required placeholder="How may our advisors assist you today?" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); font-family: var(--tt-font-body); font-size: 0.9rem; outline: none; resize: vertical; box-sizing: border-box;"></textarea>
                        </div>

                        <button type="submit" class="tt-btn tt-btn-primary" style="margin-top: 0.5rem; width: 100%; padding: 0.9rem;">
                            Submit Inquiry
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


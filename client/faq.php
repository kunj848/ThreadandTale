<?php
$page_title = "Frequently Asked Questions — Thread & Tale";
require_once __DIR__ . '/includes/header.php';
?>

<div style="background: var(--tt-bg); min-height: 80vh; padding: 4rem 1.5rem;">
    <div style="max-width: 860px; margin: 0 auto;">
        <nav style="font-size: 0.85rem; color: var(--tt-muted); margin-bottom: 2rem;">
            <a href="index.php" style="color: var(--tt-espresso); text-decoration: none;">Home</a> / 
            <span style="color: var(--tt-gold-dark);">Frequently Asked Questions</span>
        </nav>

        <header style="margin-bottom: 3rem; text-align: center;">
            <span style="font-size: 0.75rem; letter-spacing: 0.25em; text-transform: uppercase; color: var(--tt-gold-dark); font-weight: 600;">Client Services</span>
            <h1 style="font-family: var(--tt-font-heading); font-size: clamp(2rem, 4vw, 2.75rem); color: var(--tt-espresso); margin-top: 0.5rem; font-weight: 400;">
                Frequently Asked Questions
            </h1>
            <p style="color: var(--tt-muted); font-size: 0.95rem; margin-top: 0.75rem;">
                Find quick answers to common queries regarding bespoke curation, orders, shipping, and fabric care.
            </p>
        </header>

        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
            <details style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 1.25rem 1.75rem;" open>
                <summary style="font-weight: 600; color: var(--tt-espresso); cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>How do I place an order for custom sizing or bespoke alterations?</span>
                    <span style="color: var(--tt-gold-dark); font-size: 1.25rem;">+</span>
                </summary>
                <div style="margin-top: 1rem; color: var(--tt-muted); font-size: 0.92rem; line-height: 1.7; border-top: 1px solid var(--tt-border-light); padding-top: 1rem;">
                    For bespoke adjustments, you can add your preferred size to the bag and specify measurements during checkout in the special instructions field. Alternatively, connect directly with our Atelier Concierge via WhatsApp or email prior to shipment dispatch.
                </div>
            </details>

            <details style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 1.25rem 1.75rem;">
                <summary style="font-weight: 600; color: var(--tt-espresso); cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>What are the domestic and international delivery timelines?</span>
                    <span style="color: var(--tt-gold-dark); font-size: 1.25rem;">+</span>
                </summary>
                <div style="margin-top: 1rem; color: var(--tt-muted); font-size: 0.92rem; line-height: 1.7; border-top: 1px solid var(--tt-border-light); padding-top: 1rem;">
                    Domestic express orders across India are delivered within 3–5 business days. Handcrafted or custom-tailored luxury garments may require up to 7–10 business days for perfection. International shipping is handled via DHL Express within 6–9 business days.
                </div>
            </details>

            <details style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 1.25rem 1.75rem;">
                <summary style="font-weight: 600; color: var(--tt-espresso); cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>Are payments secure on Thread & Tale?</span>
                    <span style="color: var(--tt-gold-dark); font-size: 1.25rem;">+</span>
                </summary>
                <div style="margin-top: 1rem; color: var(--tt-muted); font-size: 0.92rem; line-height: 1.7; border-top: 1px solid var(--tt-border-light); padding-top: 1rem;">
                    Yes, all transactions are secured with 256-bit SSL encryption. We accept UPI, Net Banking, Credit/Debit cards (Visa, MasterCard, RuPay, Amex) through secure PCI-DSS compliant payment gateways, as well as Cash on Delivery for eligible domestic pin codes.
                </div>
            </details>

            <details style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 1.25rem 1.75rem;">
                <summary style="font-weight: 600; color: var(--tt-espresso); cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>What is your exchange and return policy?</span>
                    <span style="color: var(--tt-gold-dark); font-size: 1.25rem;">+</span>
                </summary>
                <div style="margin-top: 1rem; color: var(--tt-muted); font-size: 0.92rem; line-height: 1.7; border-top: 1px solid var(--tt-border-light); padding-top: 1rem;">
                    We offer a seamless 7-day doorstep return and exchange policy on all standard garments in unused condition with security tags intact. Please visit our <a href="shipping-returns.php" style="color: var(--tt-gold-dark);">Shipping & Returns</a> page to initiate a return.
                </div>
            </details>

            <details style="background: #fff; border: 1px solid var(--tt-border); border-radius: var(--tt-radius-sm); padding: 1.25rem 1.75rem;">
                <summary style="font-weight: 600; color: var(--tt-espresso); cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>How should I care for pure silk and embroidered garments?</span>
                    <span style="color: var(--tt-gold-dark); font-size: 1.25rem;">+</span>
                </summary>
                <div style="margin-top: 1rem; color: var(--tt-muted); font-size: 0.92rem; line-height: 1.7; border-top: 1px solid var(--tt-border-light); padding-top: 1rem;">
                    All pure silks, hand-embroidered kurtis, and bespoke wool blazers require professional dry clean only. Store garments in breathable muslin bags away from direct sunlight to preserve the zari and silk luster for generations.
                </div>
            </details>
        </div>

        <div style="margin-top: 3.5rem; text-align: center; padding: 2rem; background: var(--tt-secondary); border-radius: var(--tt-radius-sm);">
            <h3 style="font-family: var(--tt-font-heading); color: var(--tt-espresso); margin-bottom: 0.5rem; font-weight: 500;">Still have questions?</h3>
            <p style="color: var(--tt-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">Our customer concierge team is at your disposal 7 days a week.</p>
            <a href="contact.php" class="tt-btn tt-btn-primary">Contact Concierge</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


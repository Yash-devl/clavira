// Standard policy content for a fine-jewellery storefront.
// DRAFT copy — to be reviewed/approved by the client and their legal counsel before launch.
// (Website plan task 14: About, FAQ and Cookie policy added Dec 2026, awaiting that review.)

export const POLICIES = {
    'shipping': {
        title: 'Shipping Policy',
        intro: 'Every Clavira piece is dispatched fully insured, in tamper-evident luxury packaging.',
        sections: [
            ['Dispatch time', 'In-stock pieces are dispatched within 3–5 business days. Made-to-order and Jadau Kundan pieces are handcrafted to your specification and typically ship in 3–5 weeks; your order confirmation will carry an indicative date.'],
            ['Delivery charges', 'Delivery is charged at our courier BVC Logistics\u2019 rates for your pincode or country, and is fully insured. Where checkout does not show the amount, we confirm it with you by email and collect it before dispatch. A signature is required on delivery for security.'],
            ['International shipping (NRI)', 'We ship, fully insured, to over 50 countries with BVC Logistics. International orders may attract customs duties and import taxes levied by the destination country, which are payable by the recipient.'],
            ['Courier', 'Pieces travel with BVC Logistics, a specialist carrier for jewellery and valuables, fully insured in transit. Product pages show the delivery window for your pincode where BVC delivers.'],
            ['Payment', 'Every order is paid in full online, in advance, including made-to-order pieces. Cash on delivery is not available.'],
            ['Tracking', 'A tracking link is shared by email and SMS the moment your order is dispatched.'],
        ],
    },
    'returns': {
        title: 'Returns & Exchange',
        intro: 'Your confidence matters. Clavira offers a considered returns and lifetime exchange framework.',
        sections: [
            ['15-day returns', 'Ready-to-ship pieces may be returned within 15 days of delivery, unworn and in their original condition with all certificates, tags and packaging intact. Refunds are processed to the original payment method within 7–10 business days of inspection.'],
            ['Made-to-order & customised', 'Bespoke, engraved, resized and made-to-order pieces are crafted uniquely for you and are not eligible for return, though our exchange promise below still applies.'],
            ['Lifetime exchange', 'Exchange your Clavira gold jewellery for a new Clavira piece at any time, with no making-charge deduction. Separately, you can sell Clavira gold back for up to 98% of its gold value. Diamonds are eligible for up to 70% value return under our lifetime exchange promise.'],
            ['How to begin', 'Write to care@clavira.in or contact your jewellery consultant with your order number to initiate a return or exchange.'],
        ],
    },
    'exchange': {
        title: 'Gold & Diamond Exchange Promise',
        intro: 'Jewellery that holds its worth — backed in writing.',
        sections: [
            ['Zero deduction on gold', 'Exchange your Clavira gold for another Clavira creation with no making-charge deduction on the gold value.'],
            ['Up to 98% on sell-back', 'On buy-back, receive up to 98% of the prevailing gold value — among the most generous in the industry.'],
            ['70% diamond value return', 'Our lifetime exchange promise returns up to 70% of your diamond’s value toward a future Clavira purchase.'],
            ['Gold bought elsewhere', 'We also accept gold jewellery bought from other jewellers. It is weighed and its purity tested in front of you; the estimate you see online becomes a final value only after that test. Clavira pays 98% of the tested gold value.'],
            ['Certified & transparent', 'Every valuation references your BIS hallmark and IGI certificate, and the published gold rate of the day. No hidden deductions.'],
        ],
    },
    'privacy': {
        title: 'Privacy Policy',
        intro: 'We collect only what we need to serve you, and we never sell your data.',
        sections: [
            ['What we collect', 'Contact and delivery details you provide (name, email, phone, address), your order history, and standard technical data (device, browser, and analytics) used to improve the site.'],
            ['Payments', 'Card, UPI and banking details are handled entirely by our PCI-DSS-compliant payment gateway (Razorpay). Clavira never sees or stores your full payment credentials.'],
            ['How we use it', 'To process and deliver orders, provide support, honour certificates and exchanges, and — only with your consent — to share collection updates.'],
            ['Your rights', 'You may request access to, correction of, or deletion of your personal data at any time by writing to privacy@clavira.in.'],
        ],
    },
    'terms': {
        title: 'Terms & Conditions',
        intro: 'The terms on which we offer this website and our jewellery.',
        sections: [
            ['Products & pricing', 'Prices are shown in Indian Rupees and reflect the prevailing gold rate, which fluctuates daily. We reserve the right to correct pricing errors and confirm final pricing at order acceptance.'],
            ['Reference designs', 'Images are curated reference designs; as each piece is handcrafted, minor variations in finish, weight and stone placement are natural and expected.'],
            ['Certification', 'Lab-grown and natural diamond pieces are sold as separate products and each is described as such; one is never supplied in place of the other. Applicable pieces carry IGI certification and BIS hallmarking.'],
            ['Prices and the gold rate', 'Where a price is worked out from the day’s gold rate, it is recalculated at checkout. If it has changed since the piece went into your cart, you are shown the new price before you pay, and once payment starts the price is held for 15 minutes. A piece without a confirmed weight or stone rate is shown as “Price on request”.'],
            ['Governing law', 'These terms are governed by the laws of India, with exclusive jurisdiction of the courts at the seller’s registered location.'],
        ],
    },
    'cookies': {
        title: 'Cookie Policy',
        intro: 'What we store in your browser, and the choice you have over it.',
        sections: [
            ['Essential cookies', 'A session cookie keeps you signed in and remembers your cart, and a security cookie protects forms against forgery. The site cannot work without these, so they are always on.'],
            ['Analytics (optional)', 'With your consent we use Google Analytics to understand which pages are useful. It is off until you allow it.'],
            ['Marketing (optional)', 'With your consent we use the Meta Pixel to measure our advertising. It is off until you allow it.'],
            ['Your choice', 'Use “Cookie settings” at the foot of any page to change your choice at any time. Declining optional cookies does not affect shopping.'],
        ],
    },
    'about': {
        title: 'About Clavira',
        intro: 'Fine jewellery from India: certified diamonds, hallmarked gold and the Jadau Kundan tradition.',
        sections: [
            ['What we make', 'Clavira makes fine jewellery in BIS-hallmarked gold: IGI-certified lab-grown and natural diamonds, plain 22kt gold, Jadau Kundan heritage pieces and Powermark professional brooches.'],
            ['How we price', 'Prices follow the published gold rate of the day, and every piece carries a price break-up so you can see what you are paying for: metal, making, stones and charges.'],
            ['Our promises', 'No making-charge deduction when you exchange Clavira gold for a new piece, up to 98% of gold value when you sell it back, insured delivery across India and to 50+ countries, and certificates you can verify online.'],
            ['Made for you', 'Most pieces are made to order, and we take custom designs: send us a photo or an idea and we will cost it for you.'],
        ],
    },
    'faq': {
        title: 'Help & FAQs',
        intro: 'Quick answers to what customers ask us most.',
        sections: [
            ['How is the price worked out?', 'Gold is valued at the day’s rate for its purity, then making charges, diamonds or stones, and charges such as hallmarking are added. GST at 3% applies to orders in India. Open “Price breakup” on any product to see each line.'],
            ['Why does a piece say “Price on request”?', 'Its final weight or stone rate is not confirmed yet, and we do not guess. Enquire and we will send today’s price.'],
            ['Are your diamonds lab-grown or natural?', 'Both, sold as separate pieces and labelled clearly on each product. Lab-grown diamonds are IGI certified.'],
            ['Is the gold hallmarked?', 'Yes. Every gold piece is BIS hallmarked. You can verify certificates on our Verify Certificate page.'],
            ['Can I exchange or sell back my jewellery?', 'Exchange Clavira gold for a new Clavira piece with no making-charge deduction, or sell it back for up to 98% of its gold value. Gold bought elsewhere is accepted after a purity test.'],
            ['How long does delivery take?', 'Ready pieces ship in 3–5 business days; made-to-order pieces usually take 3–5 weeks. Delivery is insured, in India and to 50+ countries.'],
            ['Can I return a piece?', 'Ready-to-ship pieces can be returned within 15 days, unworn and with certificates and packaging. Custom and made-to-order pieces cannot be returned, but the exchange promise still applies.'],
            ['Can you make a design I have in mind?', 'Yes. Use “Make a new design” to send us a photo and details, and we will send a quote.'],
            ['Can I pay cash on delivery?', 'No. Every order is paid in full online at checkout (UPI, cards, net banking or wallets via Razorpay), including made-to-order pieces. Cash on delivery (COD) is not available.'],
            ['Which courier do you use?', 'BVC Logistics, a specialist carrier for jewellery and valuables. Every parcel is fully insured. Enter your pincode on a product page to see the delivery window.'],
            ['Do prices include GST?', 'Product prices are shown before GST. GST at 3% is added at checkout for delivery in India; exports are zero-rated.'],
        ],
    },
    'contact-info': {
        title: 'Care & Contact',
        intro: 'We are here to help — from selection to sizing to certification.',
        sections: [
            ['Client care', 'Email care@clavira.in for orders, exchanges, and certification queries. We respond within one business day.'],
            ['Book a consultation', 'Request a virtual or in-atelier consultation through our Contact page — ideal for bridal and bespoke commissions.'],
            ['Certificate verification', 'Verify any IGI or BIS report number instantly on our Verify Certificate page.'],
        ],
    },
};

export const POLICY_LINKS = [
    ['Shipping Policy', '/policies/shipping'],
    ['Returns & Exchange', '/policies/returns'],
    ['Exchange Promise', '/policies/exchange'],
    ['Privacy Policy', '/policies/privacy'],
    ['Terms & Conditions', '/policies/terms'],
];

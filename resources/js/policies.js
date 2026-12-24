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
            ['How to begin', 'Send us a message through our Contact page (clavira.in/contact), or contact your jewellery consultant, with your order number to initiate a return or exchange.'],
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
            ['Your rights', 'You may request access to, correction of, or deletion of your personal data at any time by sending us a message through our Contact page (clavira.in/contact).'],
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
            ['Cancellation', 'Orders cannot be cancelled once placed and paid, including made-to-order and customised pieces. Returns and exchange after delivery are covered by our Returns & Exchange policy.'],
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
    'international-shipping': {
        title: 'International Shipping',
        intro: 'Fully insured delivery from India to over 50 countries, with BVC Logistics.',
        sections: [
            ['Where we ship', 'We ship from India, fully insured, to over 50 countries through BVC Logistics, a specialist carrier for jewellery and valuables. If your country is not listed at checkout, send us a message through our Contact page (clavira.in/contact) and we will check for you.'],
            ['Delivery time', 'Dispatch time is the same as for India: 3–5 business days for ready pieces and 3–5 weeks for made-to-order. Transit time depends on the country and is confirmed with your order.'],
            ['Delivery charges', 'Delivery is charged at BVC Logistics’ rates for your country. Where checkout does not show the amount, we confirm it with you by email and collect it before dispatch.'],
            ['Customs duties and taxes', 'Export orders are zero-rated for Indian GST. Customs duties and import taxes levied by the destination country are payable by the recipient.'],
            ['Prices and currency', 'Prices in other currencies are an indicative conversion for your convenience. Every order is charged in Indian Rupees, and your bank sets the final exchange rate.'],
        ],
    },
    'payment-options': {
        title: 'Payment Options',
        intro: 'Every order is paid in full online, through Razorpay.',
        sections: [
            ['Ways to pay', 'UPI, debit and credit cards (Visa, Mastercard, RuPay), net banking and popular wallets, all through Razorpay’s secure checkout.'],
            ['Full payment in advance', 'Every order is paid in full at checkout, including made-to-order and custom pieces. Cash on delivery is not available.'],
            ['Currency', 'All payments are charged in Indian Rupees (INR). Prices shown in other currencies are indicative only.'],
            ['Your card details', 'Card, UPI and banking details are entered on Razorpay’s PCI-DSS-compliant page. Clavira never sees or stores them.'],
            ['Refunds', 'Approved refunds go back to the original payment method, as set out in our Returns policy.'],
        ],
    },
    'your-rights': {
        title: 'Exercise Your Rights',
        intro: 'Your personal data is yours. Here is how to see it, correct it or ask us to delete it.',
        sections: [
            ['Your rights', 'Under India’s Digital Personal Data Protection Act, 2023 you may ask what personal data we hold about you, ask us to correct or complete it, ask us to erase it, and withdraw any consent you have given.'],
            ['What you can do yourself', 'Signed in to your account, you can update your name, phone and saved addresses, and remove addresses you no longer use. Use “Cookie settings” at the foot of any page to change your cookie choice.'],
            ['How to ask us', 'Send us a message through our Contact page (clavira.in/contact), using the email address on your account and saying what you would like us to do. We may ask you to confirm who you are before acting.'],
            ['What we must keep', 'Tax invoices and order records have to be kept for the period Indian law requires, even after other data is deleted.'],
            ['Complaints', 'If you are unhappy with our reply, write to us again through our Contact page (clavira.in/contact). You may also complain to the Data Protection Board of India.'],
        ],
    },
    'disclaimer': {
        title: 'Disclaimer',
        intro: 'What the pictures, prices, rates and estimates on this website do and do not promise.',
        sections: [
            ['Pictures', 'Images are curated reference designs. As each piece is handcrafted, minor variations in finish, weight and stone placement are natural and expected.'],
            ['Prices and the gold rate', 'Prices follow the day’s gold rate and are confirmed at checkout. The gold rate shown on this website is for information and is the rate we use; it may differ from rates quoted elsewhere.'],
            ['Calculators and estimates', 'The old gold exchange calculator, costing estimates and delivery windows are estimates. A final value for old gold is given only after it is weighed and tested in front of you.'],
            ['Other currencies', 'Prices in other currencies are an indicative conversion. Orders are charged in Indian Rupees.'],
            ['Links to other websites', 'Links to other websites, such as certificate verification by IGI, are for your convenience. We are not responsible for their content.'],
        ],
    },
    'cyber-security': {
        title: 'Cyber Security Policy',
        intro: 'How Clavira protects your account, your payments and your data.',
        sections: [
            ['Secure connection', 'Every page of clavira.in is served over an encrypted HTTPS connection.'],
            ['Payments', 'Payments are taken on Razorpay’s PCI-DSS-compliant checkout. Your card, UPI and banking details never reach our servers.'],
            ['Your account', 'Passwords are stored only as one-way hashes, and nobody at Clavira can read them. Choose a password you do not use elsewhere.'],
            ['Our staff', 'Only invited Clavira staff can reach the shop’s admin area, and each sign-in is restricted and recorded.'],
            ['We will never ask', 'Clavira will never ask for your password, card number, CVV or OTP by phone, email or WhatsApp. If anyone does, it is not us.'],
            ['Report a problem', 'If you think you have found a security weakness, or receive a suspicious message using our name, send us a message through our Contact page (clavira.in/contact).'],
        ],
    },
    'cancellation': {
        title: 'Cancellation Policy',
        intro: 'Once an order is placed, it cannot be cancelled.',
        sections: [
            ['No cancellation after payment', 'An order is placed when it is paid in full. From then on it cannot be cancelled, whether the piece is ready to ship, made to order or customised. Please check your choice of piece, size, metal and delivery details before you pay.'],
            ['Before payment', 'Until you pay, nothing is ordered or charged, and you can leave checkout at any time.'],
            ['After delivery', 'Our Returns & Exchange policy still applies once your piece is delivered: ready-to-ship pieces can be returned within 15 days, unworn, and our exchange promise covers every Clavira piece.'],
        ],
    },
    'price-assurance': {
        title: 'Price Assurance',
        intro: 'How Clavira prices its jewellery, openly and at the day’s gold rate.',
        sections: [
            ['The day’s gold rate', 'Gold is priced at the rate we publish for the day, shown on every page with the date it is for.'],
            ['Every charge shown', 'Each product page has a price break-up: the gold, making charge, stones, hallmarking and GST, so you can see what you are paying for.'],
            ['Price held at checkout', 'If the gold rate moves after a piece goes into your cart, you see the new price before you pay, and once payment starts the price is held for 15 minutes.'],
            ['Certified, not just claimed', 'Gold is BIS hallmarked and diamonds carry IGI reports you can verify yourself on our Verify Certificate page.'],
            ['Value that lasts', 'Exchange Clavira gold for a new piece with no making-charge deduction, or sell it back for up to 98% of its gold value.'],
        ],
    },
    'why-clavira': {
        title: 'Why Choose Clavira',
        page: true,
        intro: 'Fine jewellery, made in India, priced openly and backed in writing.',
        sections: [
            ['Hallmarked and certified', 'BIS-hallmarked gold, and IGI-certified lab-grown diamonds. Lab-grown and natural diamonds are always sold as what they are.'],
            ['Open pricing', 'Priced at the day’s gold rate, with every charge shown in the price break-up.'],
            ['Exchange and sell back', 'No making-charge deduction when you exchange Clavira gold, and up to 98% of gold value on sell-back.'],
            ['Made for you', 'Make a new design from your idea or a photo, or have an old piece remade through our jewellery makeover service.'],
            ['Insured delivery', 'Fully insured delivery with BVC Logistics across India and to over 50 countries.'],
            ['15-day returns', 'Ready-to-ship pieces can be returned within 15 days, unworn.'],
        ],
    },
    'press': {
        title: 'Press',
        intro: 'News and media enquiries.',
        page: true,
        sections: [
            ['Media enquiries', 'For interviews, product images or information about Clavira, send us a message through our Contact page (clavira.in/contact) and mention that it is a press enquiry.'],
            ['About Clavira', 'Clavira makes fine jewellery in India: lab-grown and natural diamonds and Jadau Kundan heritage pieces, set in BIS-hallmarked gold and priced openly at the day’s gold rate.'],
        ],
    },
    'careers': {
        title: 'Careers',
        intro: 'Work with us on fine jewellery, made in India.',
        page: true,
        sections: [
            ['Open roles', 'We have no openings listed right now. New roles will be posted here.'],
            ['Introduce yourself', 'If you are a craftsperson, designer or jewellery professional and would like to hear from us, send us a message through our Contact page (clavira.in/contact) with a little about your work.'],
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
            ['Can I cancel my order?', 'No. Once an order is placed and paid it cannot be cancelled, including made-to-order pieces. Ready-to-ship pieces can still be returned within 15 days of delivery, unworn, under our Returns policy.'],
            ['Can I pay cash on delivery?', 'No. Every order is paid in full online at checkout (UPI, cards, net banking or wallets via Razorpay), including made-to-order pieces. Cash on delivery (COD) is not available.'],
            ['Which courier do you use?', 'BVC Logistics, a specialist carrier for jewellery and valuables. Every parcel is fully insured. Enter your pincode on a product page to see the delivery window.'],
            ['Do prices include GST?', 'Product prices are shown before GST. GST at 3% is added at checkout for delivery in India; exports are zero-rated.'],
        ],
    },
    'contact-info': {
        title: 'Care & Contact',
        intro: 'We are here to help — from selection to sizing to certification.',
        sections: [
            ['Client care', 'Send us a message through our Contact page (clavira.in/contact) for orders, exchanges and certification queries.'],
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

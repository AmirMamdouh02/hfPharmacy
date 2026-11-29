<?php

// Static page texts. Review and adapt them to the pharmacy's actual policies before launch.
return [
    'about' => 'About us',
    'faq' => 'FAQ',
    'contact' => 'Contact us',
    'delivery_returns' => 'Delivery & returns',
    'privacy' => 'Privacy policy',
    'terms' => 'Terms & conditions',
    'last_updated' => 'Last updated: :date',
    'help_center' => 'Help center',
    'still_need_help' => 'Still need help?',
    'still_need_help_text' => 'Our pharmacists answer by phone or WhatsApp.',
    'call_us' => 'Call us',
    'whatsapp' => 'WhatsApp',
    'email_us' => 'Email us',
    'visit_branch' => 'Or visit your nearest branch',
    'open_map' => 'Open map',
    'delivery_fee' => 'Delivery fee :amount',

    'sections' => [
        'about' => [
            'intro' => 'H&F Pharmacies serves customers from its branches and online with one goal: the right medicine, at the right time, at the right price.',
            'blocks' => [
                ['title' => 'Our mission', 'text' => 'Make it easy for every home to get its medicines and medical supplies without a trip, with a pharmacist ready to review and answer any question.'],
                ['title' => 'Genuine products', 'text' => 'All products come from authorised agents and distributors, are stored properly in our branches, and expiry dates are checked continuously.'],
                ['title' => 'Qualified pharmacists', 'text' => 'Every prescription uploaded online is reviewed by a pharmacist before preparation. If there is an alternative or a question, we call you first.'],
                ['title' => 'From your nearest branch', 'text' => 'Your order is prepared at the branch closest to your address so it arrives faster, or you can pick it up yourself.'],
            ],
        ],
        'delivery_returns' => [
            'intro' => 'Everything you need to know about delivery, cancellation and returns.',
            'blocks' => [
                ['title' => 'Delivery areas & times', 'text' => 'We deliver from our branches to nearby areas. Orders confirmed early usually arrive the same day; orders after branch hours arrive the next day.'],
                ['title' => 'Delivery fees', 'text' => 'Delivery fees depend on the branch and are shown before you place the order. Delivery is free for orders above the amount shown at the top of the site.'],
                ['title' => 'Branch pickup', 'text' => 'Choose "Pick up from branch" at checkout and we will let you know as soon as it is ready.'],
                ['title' => 'Cancelling an order', 'text' => 'You can cancel from "My orders" while the order is still awaiting pharmacy confirmation. After that, contact us and we will help.'],
                ['title' => 'Returns & exchanges', 'text' => 'For everyone\'s safety, medicines cannot be returned once they leave the pharmacy, unless they arrived damaged, wrong or expired. In that case contact us within 48 hours of delivery and we will replace or refund them. Other products (care, devices) can be returned within 14 days if sealed and in original condition.'],
                ['title' => 'Refunds', 'text' => 'Cash-on-delivery orders are refunded in cash or to a wallet; online payments are refunded to the same payment method.'],
            ],
        ],
        'privacy' => [
            'intro' => 'Your privacy matters to us, especially because health data is sensitive. This page explains what we collect and how we use it.',
            'blocks' => [
                ['title' => 'What we collect', 'text' => 'Your name, mobile number, email (if provided), delivery addresses, your orders and the prescription photos you upload.'],
                ['title' => 'How we use it', 'text' => 'To prepare and deliver your orders, notify you about them, review prescriptions and answer your questions. We do not sell your data.'],
                ['title' => 'Prescriptions', 'text' => 'Prescription photos are stored privately on the server and are only visible to you and the branch pharmacists who review them.'],
                ['title' => 'Messages', 'text' => 'We only send you messages and emails about your orders and prescriptions, in the site language you chose.'],
                ['title' => 'Your rights', 'text' => 'You can edit your details from "My details" at any time. To delete your account, contact us and we will do so within what the law allows.'],
            ],
        ],
        'terms' => [
            'intro' => 'By using the H&F Pharmacies website you agree to these terms.',
            'blocks' => [
                ['title' => 'Your account', 'text' => 'You are responsible for the accuracy of your details and for keeping your password secret. The mobile number must be yours so we can reach you about orders.'],
                ['title' => 'Prescription medicines', 'text' => 'These are only dispensed with a valid doctor\'s prescription. The pharmacist may refuse or adjust the order if the prescription is unclear or unsuitable.'],
                ['title' => 'Prices & availability', 'text' => 'Prices are in Egyptian pounds and include tax. Availability is confirmed by the branch when the order is confirmed; if an item runs out we will offer an alternative or remove it.'],
                ['title' => 'Coupons & offers', 'text' => 'Each coupon has conditions (minimum order, validity, usage limits) shown when you apply it, and only one coupon can be used per order.'],
                ['title' => 'Medical information', 'text' => 'Information on the site is for guidance only and is not a substitute for consulting a doctor.'],
            ],
        ],
    ],

    'faq_page' => [
        'intro' => 'Quick answers to the questions we get most.',
        'items' => [
            ['q' => 'How do I order a prescription medicine?', 'a' => 'Add it to your cart as usual; at checkout you will be asked to upload a photo of the prescription. Or upload the prescription on its own from "Upload prescription" and a pharmacist will prepare the order and call you with the price.'],
            ['q' => 'How long does delivery take?', 'a' => 'Usually the same day if the order is confirmed during branch hours. You will get a message when the order is confirmed and when it is out for delivery.'],
            ['q' => 'What payment methods are available?', 'a' => 'Cash on delivery is always available; other methods appear on the checkout page when enabled.'],
            ['q' => 'Can I cancel my order?', 'a' => 'Yes, from "My orders" while the order is still awaiting pharmacy confirmation. After that, call our hotline.'],
            ['q' => 'What if a medicine is out of stock?', 'a' => 'We will call you to offer an alternative with the same active ingredient, or remove it and adjust the total. Each product page also lists available alternatives.'],
            ['q' => 'Can I pick up my order from a branch?', 'a' => 'Yes, choose "Pick up from branch" at checkout and we will notify you when it is ready.'],
            ['q' => 'I forgot my password, what do I do?', 'a' => 'On the sign-in page tap "Forgot password?" and enter your mobile number to get a code, or your email to get a link.'],
            ['q' => 'Are my details and prescriptions safe?', 'a' => 'Yes. Prescription photos are stored privately and only you and the branch pharmacist can see them. See the privacy policy for details.'],
        ],
    ],
];

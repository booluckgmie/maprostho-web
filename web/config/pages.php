<?php

/**
 * Static public copy ported from the legacy site (about.php, contact.php, requirements.php,
 * map_care.php, icaard.php). Review wording with MAP before launch. Fees are intentionally not
 * hard-coded here: they are read from the database once fee data is imported.
 */
return [
    'about' => [
        'title' => 'About Us',
        'sections' => [
            ['heading' => 'Who we are', 'body' => 'The Malaysian Association for Prosthodontics (MAP) was set up in 2016 by dentists, dental hygienists/therapists, training providers, insurance providers and business consultants who felt it was time to organise a professional association for prosthodontics. We work with other professionals and regulatory groups to provide the highest level of information to our members and to the public.'],
            ['heading' => 'Our objectives', 'list' => [
                'Promote the science and art of prosthodontics as a speciality of dentistry.',
                'Foster and preserve the identity of prosthodontics and its practice.',
                'Disseminate knowledge of prosthodontics and related disciplines throughout the dental profession.',
                'Maintain a high standard of ethics and professional conduct within the specialty.',
                'Encourage study, research and practice of prosthodontics and related disciplines.',
                'Provide outreach services to communities in need.',
            ]],
            ['heading' => 'Logo', 'body' => 'The three crowns represent unity among members for continuous prosthodontic education and development.'],
        ],
    ],

    'contact' => [
        'title' => 'Contact Us',
        'sections' => [
            ['heading' => 'Address', 'body' => "c/o Malaysian Dental Association\nD-5-1, Pusat Komersial Parklane, Jalan SS7/26, Kelana Jaya\n47301 Petaling Jaya, Selangor, Malaysia"],
            ['heading' => 'Enquiries & suggestions', 'body' => 'Write to the Honorary Secretary at the address above. (Contact e-mail to be confirmed by MAP before launch.)'],
        ],
    ],

    'membership' => [
        'title' => 'Membership',
        'sections' => [
            ['heading' => 'Categories', 'list' => [
                'Ordinary: Malaysian dentists registered with the Malaysian Dental Council, residing in Malaysia, with a special interest in prosthodontics.',
                'Life: Ordinary members with ten years of continuous membership, or who pay the balance of those years, or who pay the life-member lump sum.',
                'Associate: non-Malaysian dentists, doctors or scientists residing in Malaysia, or Malaysians abroad holding a recognised dental qualification, interested in the Association\'s activities.',
                'Honorary: members who have rendered distinguished service to the Association or to prosthodontics.',
                'Student: undergraduate and postgraduate students in any dental institution in Malaysia (dean\'s approval required).',
            ]],
            ['heading' => 'Obligations', 'list' => [
                'Abide by the Constitution and act consistently with the Association\'s objectives.',
                'Notify the Honorary Secretary of any change of address.',
            ]],
        ],
    ],

    'map-care' => [
        'title' => 'MAP CARE',
        'sections' => [
            ['heading' => 'Oral health promotion for geriatric patients', 'body' => 'MAP CARE is a community project delivered through webinars and social media, aligned with the World Oral Health Day 2024 theme "Happy Mouth, Happy Body", and supported by the Malaysian Dental Association under the MDA-WOHD Community Service Grant 2024.'],
            ['heading' => 'Posters', 'list' => [
                'How to brush your teeth effectively',
                'How to protect your mouth as you get older',
                'Caring for your denture',
                'Healthy eating for the elderly',
            ]],
        ],
    ],

    'icaard' => [
        'title' => 'ICAARD',
        'sections' => [
            ['heading' => 'Status', 'body' => 'New intakes are currently on hold. Follow our social media for updates on when registration reopens.'],
        ],
    ],

    // DRAFT placeholder: MAP must supply/approve the final wording (PDPA 2010). Version matches the consent record.
    'privacy' => [
        'title' => 'Privacy Notice (draft)',
        'sections' => [
            ['heading' => 'Status', 'body' => 'This notice is a draft (version 2026-draft) and will be replaced by wording approved by the Malaysian Association of Prosthodontists.'],
            ['heading' => 'What we collect', 'body' => 'Name, e-mail, telephone, address, NRIC or passport number, professional qualifications, membership and payment records.'],
            ['heading' => 'Why we collect it', 'body' => 'To manage membership, process conference registrations and payments, and communicate with members.'],
            ['heading' => 'How we protect it', 'body' => 'NRIC, telephone and address are stored encrypted. Staff access is limited by role and every reveal of personal data is logged.'],
            ['heading' => 'Your rights', 'body' => 'You may request access to, or correction of, your personal data by contacting the Association through the Contact page.'],
        ],
    ],
];

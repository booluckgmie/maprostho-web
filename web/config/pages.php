<?php

/**
 * Static public copy ported from the legacy site (about.php, contact.php, requirements.php,
 * map_care.php, icaard.php). Review wording with MAP before launch. Membership fees are static
 * copy from the live site (confirm with MAP); conference fees live in the database.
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
            ['heading' => 'Logo', 'body' => 'The three crowns represent unity among members for continuous prosthodontic education and development.',
                'images' => [['src' => '/img/logo3.svg', 'alt' => 'Malaysian Association for Prosthodontics logo: three crowns']]],
        ],
    ],

    'contact' => [
        'title' => 'Contact Us',
        'sections' => [
            ['heading' => 'Address', 'body' => "c/o Malaysian Dental Association\nD-5-1, Pusat Komersial Parklane, Jalan SS7/26, Kelana Jaya\n47301 Petaling Jaya, Selangor, Malaysia"],
            ['heading' => 'Map', 'map' => ['lat' => 3.1087079, 'lon' => 101.5938762, 'label' => 'Pusat Komersial Parklane, Jalan SS7/26, Kelana Jaya, 47301 Petaling Jaya']],
            ['heading' => 'Enquiries & suggestions', 'body' => 'Write to the Honorary Secretary at the address above, or e-mail maprostho@gmail.com.'],
            ['heading' => 'Social', 'links' => [
                ['label' => 'Facebook: MalaysianAssociationForProsthodontics', 'href' => 'https://www.facebook.com/MalaysianAssociationForProsthodontics/'],
                ['label' => 'Instagram: @maprostho', 'href' => 'https://www.instagram.com/maprostho/'],
            ]],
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
            ['heading' => 'Fees', 'list' => [
                'Student: RM 30 per year.',
                'Ordinary: RM 80 per year. First year RM 160, which includes the RM 80 entrance fee.',
                'Associate: RM 80 per year. First year RM 160, which includes the RM 80 entrance fee.',
                'Life: RM 880.',
            ]],
            ['heading' => 'Documents', 'links' => [
                ['label' => 'Constitution 2018 (PDF)', 'href' => 'https://dev.maprostho.com.my/archieve/wp-content/uploads/2015/10/MAP-CONSTITUTION-update-231019-mobile.pdf'],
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
            ['heading' => 'Programme', 'body' => 'International Certification in Advanced Aesthetic and Restorative Dentistry.',
                'images' => [
                    ['src' => '/img/ref/icaard1.jpg', 'alt' => 'ICAARD programme brochure: course overview, faculty, curriculum, contacts and fees'],
                    ['src' => '/img/ref/icaard2.jpg', 'alt' => 'ICAARD programme brochure, second page'],
                ]],
        ],
    ],

    'president' => [
        'title' => 'Message from the President',
        'sections' => [
            ['heading' => 'President 2025-2027', 'people' => [['name' => 'A/P Dr Lim Ghee Seong', 'photo' => '/img/council/lim-ghee-seong.jpg']]],
            ['heading' => 'Welcome message from the Immediate Past President (2023-2025), A/P Dr Tengku Fazrina Tengku Mohd Ariff', 'body' => "Greetings Fellow Members,\n\nIt is with great enthusiasm that I welcome you as the newly elected President. I am honoured to lead this organization of top professionals advancing the art and science of prosthodontics.\n\nOur mission is to support dental professionals by promoting education, research, and the highest standards of patient care. We aim to be the leading resource for prosthodontics knowledge and community for all members. Members will have the opportunity to reconnect with friends, meet new colleagues, and expand their knowledge through the events conducted by MAP.\n\nOn this website, you will find a wealth of resources: news and updates, membership information, events listings, and more. We hope this site serves you by providing the latest information impacting our field as well as opportunities to get involved and collaborate.\n\nThe executive council is committed to making MAP an indispensable organization. To do this, we need your active participation and feedback. Please do not hesitate to contact me with your ideas on how we can better serve you and fulfil our mission.\n\nI look forward to working with you to support the growth and advancement of prosthodontics. Thank you for being a part of this community and for the difference you make in restoring function and improving lives every day. Let's continue driving our specialty forward together.\n\nSincerely,\nA/P Dr Tengku Fazrina Tengku Mohd Ariff\nPresident 2023-2025, Malaysian Association for Prosthodontics"],
        ],
    ],

    'agm-report' => [
        'title' => '16th AGM: annual report 2025-2026',
        'sections' => [
            ['heading' => 'Agenda', 'list' => [
                'Call to order by the President',
                'Establish and confirm the quorum',
                'Welcoming remarks',
                'Receive and pass the minutes of the 15th AGM (Secretary)',
                'Present the 2025/26 annual reports: President, Secretary and Honorary Treasurer',
                'Other matters arising',
            ]],
            ['heading' => 'President report (A/P Dr Lim Ghee Seong)', 'list' => [
                '15th Scientific Conference and AGM, 4-5 July 2025, Courtyard by Marriott KL. Online scientific competition on 4 July, AGM on 5 July.',
                'Pre-conference workshop, 22-23 June 2025.',
                'Sculpting Smiles Symposium, 12 July 2025, with Dr Muhammad Yazid, Dr Joan Lim Zhi Yin and Dr Munin Chaichalotthorn (Mahidol University).',
                'USM-MAP Roadshow East Coast, 2 April 2026, USM.',
                'DENTSCAPE, 19 April 2026, Lincoln University.',
                'Webinar: Exploring Vertical Motion in Endodontic Instrumentation, 14 May 2026.',
                'MAP x MAAD Joint Conference, 10-12 July 2026, with a pre-conference workshop and scientific competition (IMU and Straumann, Eco City).',
            ]],
            ['heading' => 'Secretary report (Dr Melati Mahmud)', 'list' => [
                'Executive council meetings (Google Meet): 20 August 2025, 9 December 2025, 3 February 2026.',
                'Membership: 131 life members. New life members for 2026: Dr Mohamad Syahrizal Halim and Dr Mohd Azmi Razak.',
            ]],
            ['heading' => 'Best Student in Prosthodontics Award 2025', 'list' => [
                'UM: Aishah Binti Chung Shau Keong @ Dennis Chung',
                'IIUM: Mirza Nazran Bin Rosli',
                'UiTM: Nurul Ain Mohd Nizam',
                'UKM: Too Jing Ting',
                'USIM: Muhamad Haziq Husin',
                'MAHSA: Elliot Heng Fook Juan',
            ]],
            ['heading' => 'Treasurer report (Dr Arilatha A/P Arimuthu)', 'body' => 'The 2025 and 2026 financial statements are not yet on the site.'],
        ],
    ],

    'executive-council' => [
        'title' => 'Executive Committee 2025-2027',
        'sections' => [
            ['heading' => 'Office bearers', 'people' => [
                ['name' => 'A/P Dr Lim Ghee Seong', 'role' => 'President', 'photo' => '/img/council/lim-ghee-seong.jpg'],
                ['name' => 'A/P Dr Tengku Fazrina Tengku Mohd Ariff', 'role' => 'Immediate Past President', 'photo' => '/img/council/tengku-fazrina.jpg'],
                ['name' => 'Dr Intan Azimah Azman', 'role' => 'Vice President', 'photo' => '/img/council/intan-azimah-azman.jpg'],
                ['name' => 'Dr Melati Mahmud', 'role' => 'Honorary Secretary', 'photo' => '/img/council/melati-mahmud.jpg'],
                ['name' => 'Dr Nor Faharina Abdul Hamid', 'role' => 'Assistant Honorary Secretary', 'photo' => '/img/council/nor-faharina-abdul-hamid.jpg'],
                ['name' => 'Dr Arilatha A/P Arimuthu', 'role' => 'Honorary Treasurer'],
                ['name' => 'Dr Beh Yew Hin', 'role' => 'Assistant Honorary Treasurer', 'photo' => '/img/council/beh-yew-hin.jpg'],
            ]],
            ['heading' => 'Council members', 'people' => [
                ['name' => 'Dr Kweh Ting Jing', 'photo' => '/img/council/kweh-ting-jing.jpg'],
                ['name' => 'Dr Zubaidah Zanul Abidin', 'photo' => '/img/council/zubaidah-zanul-abidin.jpg'],
                ['name' => 'Dr Noor Huda Ismail', 'photo' => '/img/council/noor-huda-ismail.jpg'],
            ]],
            ['heading' => 'Internal auditor', 'people' => [['name' => 'Dr Ho Ting Kee']]],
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

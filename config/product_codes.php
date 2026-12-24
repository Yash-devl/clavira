<?php

// Product codes from docs/Jewellery_Master_Classification.xlsx (Category_Master),
// the owners' master sheet: [category 2]-[sub-category 3]-[type 3], then
// metal/purity and a 4-digit serial, e.g. RG-ENG-SOL-18Y-0001. Regenerate
// from the sheet rather than editing by hand.

return [
    'Rings' => [
        'Engagement Rings' => [
            ['Solitaire Ring', 'RG-ENG-SOL', 'Women'],
            ['Halo Ring', 'RG-ENG-HAL', 'Women'],
            ['Three-Stone Ring', 'RG-ENG-TRI', 'Women'],
            ['Side-Stone / Shoulder-set Ring', 'RG-ENG-SST', 'Women'],
            ['Vintage / Milgrain Ring', 'RG-ENG-VIN', 'Women'],
        ],
        'Wedding Bands' => [
            ['Plain Band', 'RG-WED-PLN', 'Unisex'],
            ['Full Eternity Band', 'RG-WED-ETN', 'Women'],
            ['Half Eternity Band', 'RG-WED-HET', 'Women'],
        ],
        'Couple Rings' => [
            ['Couple Band Set', 'RG-CPL-SET', 'Couple'],
        ],
        'Fashion Rings' => [
            ['Cocktail Ring', 'RG-FSH-CKT', 'Women'],
            ['Daily-wear / Office-wear Ring', 'RG-FSH-DLY', 'Women'],
            ['Stackable Ring', 'RG-FSH-STK', 'Women'],
            ['Adjustable / Open Ring', 'RG-FSH-ADJ', 'Unisex'],
            ['Midi / Knuckle Ring', 'RG-FSH-MID', 'Women'],
        ],
        'Men\'s Rings' => [
            ['Signet Ring', 'RG-MEN-SIG', 'Men'],
            ['Diamond Ring (Men)', 'RG-MEN-DIA', 'Men'],
            ['Gemstone / Astrological Ring', 'RG-MEN-GEM', 'Men'],
            ['Band (Men)', 'RG-MEN-BND', 'Men'],
        ],
        'Traditional Rings' => [
            ['Navratna Ring', 'RG-TRD-NAV', 'Unisex'],
            ['Kundan / Polki Ring', 'RG-TRD-KUN', 'Women'],
        ],
        'Kids Rings' => [
            ['Kids Ring', 'RG-KID-RNG', 'Kids'],
        ],
    ],
    'Earrings' => [
        'Studs' => [
            ['Solitaire Stud', 'ER-STD-SOL', 'Women'],
            ['Cluster / Floral Stud', 'ER-STD-CLU', 'Women'],
            ['Tops (Gold)', 'ER-STD-TOP', 'Women'],
            ['Men\'s Stud', 'ER-STD-MEN', 'Men'],
        ],
        'Hoops' => [
            ['Bali / Hoop', 'ER-HOP-BAL', 'Women'],
            ['Huggies', 'ER-HOP-HUG', 'Women'],
        ],
        'Drops' => [
            ['Drops & Danglers', 'ER-DRP-DNG', 'Women'],
            ['Chandelier Earring', 'ER-DRP-CHD', 'Women'],
        ],
        'Traditional' => [
            ['Jhumka / Jhumki', 'ER-TRD-JHU', 'Women'],
            ['Chandbali', 'ER-TRD-CHB', 'Women'],
            ['Kaan / Ear Chain (Sahara)', 'ER-TRD-KCH', 'Women'],
            ['Bugadi / Ear-top Cuff', 'ER-TRD-BUG', 'Women'],
        ],
        'Contemporary' => [
            ['Ear Cuff', 'ER-CON-CUF', 'Women'],
            ['Ear Climber / Crawler', 'ER-CON-CLM', 'Women'],
            ['Sui Dhaga / Threader', 'ER-CON-THR', 'Women'],
        ],
        'Kids Earrings' => [
            ['Kids Stud / Bali', 'ER-KID-STD', 'Kids'],
        ],
    ],
    'Necklaces' => [
        'Chains' => [
            ['Plain Chain (see Chain_Types)', 'NK-CHN-PLN', 'Unisex'],
            ['Chain with Pendant', 'NK-CHN-PND', 'Unisex'],
        ],
        'Pendants' => [
            ['Solitaire Pendant', 'NK-PND-SOL', 'Women'],
            ['Initial / Alphabet Pendant', 'NK-PND-INI', 'Unisex'],
            ['Religious Pendant (Om, Ganesh, Cross, Allah, Khanda etc.)', 'NK-PND-REL', 'Unisex'],
            ['Heart / Love Pendant', 'NK-PND-HRT', 'Women'],
            ['Evil Eye / Nazar Pendant', 'NK-PND-EVL', 'Unisex'],
            ['Locket', 'NK-PND-LCK', 'Unisex'],
            ['Pendant Set (Pendant + Earrings)', 'NK-PND-SET', 'Women'],
        ],
        'Necklace' => [
            ['Choker', 'NK-NCK-CHK', 'Women'],
            ['Collar / Hasli', 'NK-NCK-HAS', 'Women'],
            ['Short Necklace', 'NK-NCK-SHT', 'Women'],
            ['Long Haar / Rani Haar', 'NK-NCK-HAR', 'Women'],
            ['Layered / Multi-strand Necklace', 'NK-NCK-LAY', 'Women'],
            ['Tennis Necklace', 'NK-NCK-TEN', 'Women'],
            ['Lariat / Y-Necklace', 'NK-NCK-LAR', 'Women'],
            ['Temple Necklace', 'NK-NCK-TMP', 'Women'],
            ['Kasu Mala / Lakshmi Coin Necklace', 'NK-NCK-KAS', 'Women'],
            ['Mango Mala / Manga Malai', 'NK-NCK-MNG', 'Women'],
            ['Guttapusalu', 'NK-NCK-GUT', 'Women'],
            ['Necklace Set (Necklace + Earrings)', 'NK-NCK-SET', 'Women'],
            ['Bridal Set (Necklace + Earrings + Tikka)', 'NK-NCK-BRD', 'Women'],
        ],
    ],
    'Mangalsutra' => [
        'Mangalsutra' => [
            ['Short Mangalsutra', 'MS-MSL-SHT', 'Women'],
            ['Long Mangalsutra', 'MS-MSL-LNG', 'Women'],
            ['Diamond Mangalsutra', 'MS-MSL-DIA', 'Women'],
            ['Mangalsutra Bracelet', 'MS-MSL-BRC', 'Women'],
        ],
        'Regional Marriage Jewellery' => [
            ['Thali / Tali / Minnu', 'MS-REG-THL', 'Women'],
            ['Loha / Noa (gold-covered iron bangle – Bengal)', 'MS-REG-LOH', 'Women'],
            ['Shakha-Pola gold capping (Bengal)', 'MS-REG-SKP', 'Women'],
        ],
    ],
    'Bangles & Bracelets' => [
        'Bangles' => [
            ['Plain / Daily-wear Bangle (Chudi)', 'BG-BNG-PLN', 'Women'],
            ['Designer / Machine-cut Bangle', 'BG-BNG-DSN', 'Women'],
            ['Openable / Screw Bangle', 'BG-BNG-OPN', 'Women'],
            ['Diamond Bangle', 'BG-BNG-DIA', 'Women'],
            ['Kundan / Polki Bangle', 'BG-BNG-KUN', 'Women'],
            ['Pacheli / Broad Bangle', 'BG-BNG-PCH', 'Women'],
            ['Baby Bangle', 'BG-BNG-BBY', 'Kids'],
        ],
        'Kada' => [
            ['Women\'s Kada', 'BG-KDA-WMN', 'Women'],
            ['Men\'s Kada', 'BG-KDA-MEN', 'Men'],
        ],
        'Bracelets' => [
            ['Chain Bracelet', 'BG-BRC-CHN', 'Unisex'],
            ['Tennis Bracelet', 'BG-BRC-TEN', 'Women'],
            ['Charm Bracelet', 'BG-BRC-CHM', 'Women'],
            ['Cuff Bracelet', 'BG-BRC-CUF', 'Unisex'],
            ['Bangle Bracelet / Flexi', 'BG-BRC-FLX', 'Women'],
            ['Men\'s Bracelet (ID / Link)', 'BG-BRC-MEN', 'Men'],
            ['Nazariya (Kids, black beads)', 'BG-BRC-NAZ', 'Kids'],
        ],
        'Hand Ornaments' => [
            ['Haathphool / Hand Harness', 'BG-HND-HTP', 'Women'],
        ],
    ],
    'Nose Jewellery' => [
        'Nose Pins' => [
            ['Nose Pin / Stud (screw, L-shape, bone)', 'NS-PIN-STD', 'Women'],
        ],
        'Nose Rings' => [
            ['Nose Ring / Nath', 'NS-RNG-NTH', 'Women'],
            ['Bridal Nath with Chain', 'NS-RNG-BRD', 'Women'],
            ['Septum Ring', 'NS-RNG-SEP', 'Women'],
        ],
    ],
    'Head & Hair' => [
        'Head Jewellery' => [
            ['Maang Tikka', 'HD-HDJ-TIK', 'Women'],
            ['Matha Patti', 'HD-HDJ-MTP', 'Women'],
            ['Passa / Jhoomar', 'HD-HDJ-PAS', 'Women'],
            ['Sheeshphool / Borla', 'HD-HDJ-SHP', 'Women'],
        ],
        'Hair Accessories' => [
            ['Hair Clip / Juda Pin / Jadai Billai', 'HD-HAR-CLP', 'Women'],
        ],
    ],
    'Waist' => [
        'Waist Jewellery' => [
            ['Kamarbandh / Oddiyanam / Vaddanam', 'WS-WST-KMB', 'Women'],
            ['Waist Chain / Kardhani', 'WS-WST-CHN', 'Women'],
            ['Key-bunch / Chabi Challa (Saree hook)', 'WS-WST-CHB', 'Women'],
        ],
    ],
    'Arm' => [
        'Arm Jewellery' => [
            ['Bajuband / Armlet / Vanki', 'AR-ARM-BAJ', 'Women'],
        ],
    ],
    'Feet' => [
        'Anklets' => [
            ['Payal / Anklet', 'FT-ANK-PAY', 'Women'],
            ['Kids Anklet', 'FT-ANK-KID', 'Kids'],
        ],
        'Toe Rings' => [
            ['Bichhiya / Toe Ring', 'FT-TOE-BCH', 'Women'],
        ],
    ],
    'Men\'s Accessories' => [
        'Accessories' => [
            ['Cufflinks', 'MA-ACC-CUF', 'Men'],
            ['Tie Pin / Tie Clip', 'MA-ACC-TIE', 'Men'],
            ['Kurta / Sherwani Buttons', 'MA-ACC-BTN', 'Men'],
            ['Collar Tips / Lapel Pin', 'MA-ACC-LAP', 'Men'],
            ['Rudraksha Mala / Bracelet in Gold', 'MA-ACC-RUD', 'Men'],
        ],
    ],
    'Brooches & Pins' => [
        'Brooches' => [
            ['Brooch', 'BR-BRO-BRO', 'Unisex'],
            ['Saree Pin / Pallu Pin', 'BR-BRO-SAR', 'Women'],
        ],
    ],
    'Kids Jewellery' => [
        'Kids' => [
            ['Kids Chain / Pendant', 'KD-KID-PND', 'Kids'],
            ['Kamarbandh (Kids Waist Thread)', 'KD-KID-KMB', 'Kids'],
        ],
    ],
    'Bullion & Coins' => [
        'Coins' => [
            ['Gold Coin (0.5 g – 100 g)', 'BL-COI-GLD', 'Unisex'],
            ['Silver Coin', 'BL-COI-SLV', 'Unisex'],
        ],
        'Bars' => [
            ['Gold Bar / Biscuit', 'BL-BAR-GLD', 'Unisex'],
        ],
    ],
    'Religious & Puja' => [
        'Religious Articles' => [
            ['Idol / Murti', 'RL-REL-IDL', 'Unisex'],
            ['Puja Articles (diya, plate, mukut)', 'RL-REL-PUJ', 'Unisex'],
            ['Deity Ornaments (mukut, haar)', 'RL-REL-DTY', 'Unisex'],
        ],
    ],
];

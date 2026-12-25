<?php

// The design library on each category page: hand-picked supplier CAD designs
// (public/images/cad/<CODE>.jpg, put on the stage as public/images/cad-stage/<CODE>.jpg),
// each with a "Get this made" link and, where its CAD model has been converted,
// a turning 3D view of the gold setting.
//
// 'models' maps a design code to its converted model in public/models/cad/.
// 'rotation' stands the CAD upright for the viewer (most CAD is Z-up).
// The first ten designs of a category also become its header's turning ring
// (public/images/showcase/categories/{slug}/).

return [
    'categories' => [
        'rings' => [
            'SR-01', 'SR-21', 'SR-67', 'SR-89',
            'LR-0239', 'DDLR-157', 'DDLR-262', 'DDLR-326',
            'DDLR-454', 'DDLR-621', 'DDLR-642', 'L03-LR-704',
        ],
        'earrings' => [
            'L10-ER-9-10007E', 'L10-ER-9-10013E', 'L10-ER-9-10038E', 'L10-ER-9-10076E',
            'L12-ER-9-10014E', 'L02-ER-320', 'L02-ER-339', 'L02-ER-400',
            'L03-ER-323', 'GER-0363', 'GER-0376', 'L06-ER-12-10021-E',
        ],
        'pendants' => [
            'PND-0003', 'L12-PD-9-10004P', 'L12-PD-9-10023P', 'L12-PD-9-10028P',
            'GNK-0004', 'GNK-0011', 'L07-PD-12-10007P', 'L07-PD-12-10012P',
            'GPD-0008', 'GPD-0018', 'GPD-0023', 'GPD-0027',
        ],
        'bracelets' => [
            'GLBR-0086', 'GLBR-0111', 'GLBR-0116', 'L03-BR-GLBR-0005',
            'L03-BR-GLBR-0045', 'FBR0137-2', 'GLBR-0004', 'GLBR-0017',
            'GLBR-0030', 'GLBR-0039', 'GLBR-0052', 'L06-BR-12-10001-LB',
        ],
        'necklaces' => [
            'L03-NK-GNK-0003', 'L03-NK-GNK-0021', 'L03-NK-GNK-0027', 'L03-NK-GNK-0048',
            'GNK-0013', 'GNK-0017', 'GNK-0019', 'GNK-0023',
            'GNK-0025', 'GNK-0029', 'L04-NK-GNK-0021', 'L04-NK-GNK-0003',
        ],
    ],

    'models' => [
    ],
];

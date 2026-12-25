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

    // Rings and bangle-type bracelets stand upright ([-90, 0, 0], the CAD is Z-up);
    // earrings, pendants and necklaces face the shopper as drawn ([0, 0, 0]).
    // Designs whose CAD is a casting layout (links laid out in rows) are left out.
    'models' => [
        'DDLR-262' => ['model' => '/models/cad/DDLR-262.glb', 'rotation' => [-90, 0, 0]],
        'DDLR-454' => ['model' => '/models/cad/DDLR-454.glb', 'rotation' => [-90, 0, 0]],
        'DDLR-621' => ['model' => '/models/cad/DDLR-621.glb', 'rotation' => [-90, 0, 0]],
        'DDLR-642' => ['model' => '/models/cad/DDLR-642.glb', 'rotation' => [-90, 0, 0]],
        'GER-0363' => ['model' => '/models/cad/GER-0363.glb', 'rotation' => [0, 0, 0]],
        'GER-0376' => ['model' => '/models/cad/GER-0376.glb', 'rotation' => [0, 0, 0]],
        'GNK-0004' => ['model' => '/models/cad/GNK-0004.glb', 'rotation' => [0, 0, 0]],
        'GNK-0011' => ['model' => '/models/cad/GNK-0011.glb', 'rotation' => [0, 0, 0]],
        'GNK-0029' => ['model' => '/models/cad/GNK-0029.glb', 'rotation' => [0, 0, 0]],
        'GPD-0008' => ['model' => '/models/cad/GPD-0008.glb', 'rotation' => [0, 0, 0]],
        'GPD-0018' => ['model' => '/models/cad/GPD-0018.glb', 'rotation' => [0, 0, 0]],
        'GPD-0023' => ['model' => '/models/cad/GPD-0023.glb', 'rotation' => [0, 0, 0]],
        'GPD-0027' => ['model' => '/models/cad/GPD-0027.glb', 'rotation' => [0, 0, 0]],
        'L02-ER-320' => ['model' => '/models/cad/L02-ER-320.glb', 'rotation' => [0, 0, 0]],
        'L02-ER-339' => ['model' => '/models/cad/L02-ER-339.glb', 'rotation' => [0, 0, 0]],
        'L02-ER-400' => ['model' => '/models/cad/L02-ER-400.glb', 'rotation' => [0, 0, 0]],
        'L03-BR-GLBR-0005' => ['model' => '/models/cad/L03-BR-GLBR-0005.glb', 'rotation' => [-90, 0, 0]],
        'L03-ER-323' => ['model' => '/models/cad/L03-ER-323.glb', 'rotation' => [0, 0, 0]],
        'L03-LR-704' => ['model' => '/models/cad/L03-LR-704.glb', 'rotation' => [-90, 0, 0]],
        'L03-NK-GNK-0021' => ['model' => '/models/cad/L03-NK-GNK-0021.glb', 'rotation' => [0, 0, 0]],
        'L03-NK-GNK-0027' => ['model' => '/models/cad/L03-NK-GNK-0027.glb', 'rotation' => [0, 0, 0]],
        'L04-NK-GNK-0003' => ['model' => '/models/cad/L04-NK-GNK-0003.glb', 'rotation' => [0, 0, 0]],
        'L06-BR-12-10001-LB' => ['model' => '/models/cad/L06-BR-12-10001-LB.glb', 'rotation' => [-90, 0, 0]],
        'L06-ER-12-10021-E' => ['model' => '/models/cad/L06-ER-12-10021-E.glb', 'rotation' => [0, 0, 0]],
        'L07-PD-12-10012P' => ['model' => '/models/cad/L07-PD-12-10012P.glb', 'rotation' => [0, 0, 0]],
        'L10-ER-9-10007E' => ['model' => '/models/cad/L10-ER-9-10007E.glb', 'rotation' => [0, 0, 0]],
        'L10-ER-9-10013E' => ['model' => '/models/cad/L10-ER-9-10013E.glb', 'rotation' => [0, 0, 0]],
        'L10-ER-9-10038E' => ['model' => '/models/cad/L10-ER-9-10038E.glb', 'rotation' => [0, 0, 0]],
        'L10-ER-9-10076E' => ['model' => '/models/cad/L10-ER-9-10076E.glb', 'rotation' => [0, 0, 0]],
        'L12-ER-9-10014E' => ['model' => '/models/cad/L12-ER-9-10014E.glb', 'rotation' => [0, 0, 0]],
        'L12-PD-9-10004P' => ['model' => '/models/cad/L12-PD-9-10004P.glb', 'rotation' => [0, 0, 0]],
        'L12-PD-9-10023P' => ['model' => '/models/cad/L12-PD-9-10023P.glb', 'rotation' => [0, 0, 0]],
        'L12-PD-9-10028P' => ['model' => '/models/cad/L12-PD-9-10028P.glb', 'rotation' => [0, 0, 0]],
        'LR-0239' => ['model' => '/models/cad/LR-0239.glb', 'rotation' => [-90, 0, 0]],
        'PND-0003' => ['model' => '/models/cad/PND-0003.glb', 'rotation' => [0, 0, 0]],
        'SR-01' => ['model' => '/models/cad/SR-01.glb', 'rotation' => [-90, 0, 0]],
        'SR-21' => ['model' => '/models/cad/SR-21.glb', 'rotation' => [-90, 0, 0]],
        'SR-67' => ['model' => '/models/cad/SR-67.glb', 'rotation' => [-90, 0, 0]],
        'SR-89' => ['model' => '/models/cad/SR-89.glb', 'rotation' => [-90, 0, 0]],
    ],
];

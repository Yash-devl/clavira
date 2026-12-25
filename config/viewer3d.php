<?php

// "View in 3D" on the product page: a turntable of the real piece on the same
// maroon stage as the photos (--stage-backdrop in resources/css/app.css), with
// studio reflections, a soft contact shadow and a faint floor reflection.
//
// A product shows the 3D view ONLY when it has a model here (or a 3D try-on
// model in config/tryon.php). Everything else keeps its photos, which carry the
// live-light effect instead. As with try-on, never point a product at a model
// of a different piece: the customer must see what they are buying.
//
//   '<product-slug>' => [
//       'model'    => '/models/tryon/design-64-cad.glb',
//       'rotation' => [x, y, z],   // degrees, to stand the piece upright
//       'metal'    => 'yellow',    // tint for untextured CAD meshes: yellow | white | rose
//   ],
//
// public/models/tryon holds converted CAD models. Only pieces the owner has
// confirmed are the same design are listed here (see docs/cad/).

return [
    'pieces' => [
        // Supplier design SR-61 (SOLITER RINGS), confirmed the same ring by the
        // owner on 25 Dec 2026. The CAD ships the mounting only; the 10 x 7 mm
        // oval stone was added to fit its four prongs. CAD is Z-up, so -90 on X.
        'oval-lab-grown-ring' => [
            'model' => '/models/tryon/sr-61.glb',
            'rotation' => [-90, 0, 0],
            'metal' => 'rose',
        ],
    ],
];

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
// public/models/tryon holds 44 converted CAD models (design-64-cad, lr-00xx,
// 20-10002l). None has been matched to a Clavira SKU yet, so this is empty.

return [
    'pieces' => [],
];

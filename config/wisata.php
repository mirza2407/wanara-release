<?php

$ambang = filter_var(env('WANARA_POI_RADIUS_M', 1000), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

return [
    'radius_poi_meter' => $ambang ?: 1000,
];

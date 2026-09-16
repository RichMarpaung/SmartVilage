<?php

return [
    // Production activation requires clinical sign-off of this deployed version.
    'clinical_standard_reviewed' => (bool) env('STUNTING_CLINICAL_STANDARD_REVIEWED', false),
];

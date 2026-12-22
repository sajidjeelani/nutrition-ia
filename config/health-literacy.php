<?php
return [
    'max_annotations'=>(int)env('HEALTH_LITERACY_MAX_ANNOTATIONS',20),
    'max_explanation_length'=>(int)env('HEALTH_LITERACY_MAX_EXPLANATION_LENGTH',400),
    'max_term_length'=>(int)env('HEALTH_LITERACY_MAX_TERM_LENGTH',120),
    'max_section_length'=>6000,'max_total_length'=>50000,
];

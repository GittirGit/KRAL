<?php
declare(strict_types=1);
return [
    'byteplus' => [
        'base_url' => getenv('BYTEPLUS_BASE_URL') ?: 'https://ark.ap-southeast.bytepluses.com/api/v3',
        'api_key' => getenv('BYTEPLUS_API_KEY') ?: '',
        'enabled' => false,
    ],
    'alibaba_wan' => [
        'base_url' => getenv('ALIBABA_MODEL_STUDIO_BASE_URL') ?: '',
        'api_key' => getenv('ALIBABA_MODEL_STUDIO_API_KEY') ?: '',
        'enabled' => false,
    ],
];

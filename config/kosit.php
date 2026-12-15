<?php

// KoSIT validator settings. Relative paths are resolved against the project root.

return [
    'java' => env('JAVA_BINARY', 'java'),
    'validator_jar' => env('KOSIT_VALIDATOR_JAR', 'tools/validator-1.6.3-standalone.jar'),
    'config_dir' => env('KOSIT_CONFIG_DIR', 'tools/xrechnung-config'),
    'timeout' => (int) env('KOSIT_TIMEOUT', 60),
];

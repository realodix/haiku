<?php

$start = microtime(true);

const ROOT_ZONE_DATABASE = 'https://data.iana.org/TLD/tlds-alpha-by-domain.txt';
const TEMPLATE = __DIR__.'/tld.template';
const OUTPUT_FILE = __DIR__.'/../src/Support/Tld_Generated.php';

function getContents(string $path): string
{
    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new \RuntimeException("Unable to read $path\n");
    }

    return $contents;
}

echo "Get New Top-Level Domain Registry\n";
$lines = explode("\n", getContents(ROOT_ZONE_DATABASE));
$tld_version = $lines[0];
$tld_data = array_values(array_filter(array_slice($lines, 1), 'strlen'));

// Check whether TLDs have changed
$tld_hash = hash('xxh128', implode("\n", $tld_data));
if (file_exists(OUTPUT_FILE)) {
    require_once OUTPUT_FILE;
}
if ($tld_hash === Realodix\Haiku\Support\Tld_Generated::HASH) {
    echo "Top-Level Domain Registry is identical\n";
    exit(0);
}

// Format TLDs for the template
$tld_data = array_map(
    static fn(string $tld): string => "'".strtolower($tld)."' => true,",
    $tld_data,
);
$replacements = [
    '%VERSION_LINE%' => ltrim($tld_version, '# '),
    '%HASH%' => $tld_hash,
    '%TLDS%' => implode(PHP_EOL.'        ', $tld_data),
];

$output = getContents(TEMPLATE);
$output = str_replace(array_keys($replacements), array_values($replacements), $output);

echo "Storing new database\n";
if (file_put_contents(OUTPUT_FILE, $output) === false) {
    throw new \RuntimeException('Unable to write '.OUTPUT_FILE."\n");
}

$end = microtime(true);
printf("Time used in seconds: %f\n", $end - $start);
exit(0);

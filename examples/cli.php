<?php

declare(strict_types=1);

namespace Imazeo\Examples;

use Imazeo\Errors\ImazeoError;
use Imazeo\Imazeo;

/** Execute only when invoked as the main CLI script. Tests can call the returned function offline. */
function runExample(string $script, array $outputs, \Closure $generate): \Closure
{
    if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME']) !== $script) {
        return $generate;
    }

    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    require is_file($autoload) ? $autoload : dirname(__DIR__, 3) . '/autoload.php';
    try {
        $key = getenv('IMAZEO_API_KEY');
        if ($key === false || trim($key) === '') {
            throw new \InvalidArgumentException('Set IMAZEO_API_KEY in the server environment.');
        }
        foreach ($outputs as $name) {
            if (file_exists($name)) {
                throw new \RuntimeException("Move $name before running this example.");
            }
        }
        $client = new Imazeo(['apiKey' => $key, 'projectId' => getenv('IMAZEO_PROJECT_ID') ?: null]);
        foreach ($generate($client, $_SERVER['argv'][1] ?? null) as $name => $bytes) {
            $file = fopen($name, 'xb');
            if ($file === false) {
                throw new \RuntimeException("Cannot create $name.");
            }
            try {
                if (fwrite($file, $bytes) !== strlen($bytes)) {
                    throw new \RuntimeException("Incomplete write to $name.");
                }
            } finally {
                fclose($file);
            }
            echo "Saved $name", PHP_EOL;
        }
    } catch (ImazeoError $error) {
        fprintf(STDERR, "Imazeo request failed (%s), request ID %s\n", $error->errorCode ?? 'network', $error->requestId ?? 'unavailable');
        exit(1);
    } catch (\InvalidArgumentException|\RuntimeException $error) {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);
        exit(1);
    }
    return $generate;
}

function readInput(?string $path): string
{
    if (!$path || !is_file($path) || ($bytes = file_get_contents($path)) === false || $bytes === '') {
        throw new \InvalidArgumentException('Pass a readable, nonempty file as the first argument.');
    }
    return $bytes;
}

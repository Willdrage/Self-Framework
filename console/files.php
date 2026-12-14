<?php

require_once __DIR__ . '/help.php';

/**
 * Writes a generated file, refusing to overwrite an existing one.
 *
 * @param string $filename Path of the file to create.
 * @param string $template Content of the file.
 * @param string $type     Kind of file (controller, model, migration…), used in messages.
 * @return bool True if the file was created, false if it already existed.
 */
function createFiles($filename, $template, $type): bool
{
    if (file_exists($filename)) {
        showFileExistsError($filename);
        return false;
    }

    file_put_contents($filename, $template);
    showFileCreated($type, $filename);
    return true;
}

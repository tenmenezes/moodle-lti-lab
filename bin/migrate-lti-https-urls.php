<?php
/**
 * Rewrite stored LTI URLs from http://host:port to https://host.
 *
 * Usage (inside container):
 *   php /var/www/html/../admin-tools-not-used
 * Better: mounted at /opt/moodle-lti-migrate-https.php
 */
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';

global $DB, $CFG;

$replacements = [
    'http://moodle-provider.test:8001' => 'https://moodle-provider.test',
    'http://moodle-consumer.test:8002' => 'https://moodle-consumer.test',
    'moodle-provider.test:8001' => 'moodle-provider.test',
    'moodle-consumer.test:8002' => 'moodle-consumer.test',
];

$tables = [
    'enrol_lti_app_registration' => ['platformid', 'authenticationrequesturl', 'jwksurl', 'accesstokenurl'],
    'lti_types' => ['baseurl', 'tooldomain'],
    'lti_types_config' => ['value'],
];

$changed = 0;
foreach ($tables as $table => $fields) {
    if (!$DB->get_manager()->table_exists($table)) {
        continue;
    }
    foreach ($DB->get_records($table) as $record) {
        $update = false;
        foreach ($fields as $field) {
            if (!isset($record->$field) || !is_string($record->$field)) {
                continue;
            }
            $original = $record->$field;
            foreach ($replacements as $from => $to) {
                if (str_contains($record->$field, $from)) {
                    $record->$field = str_replace($from, $to, $record->$field);
                }
            }
            if ($field === 'tooldomain') {
                $record->$field = preg_replace('#^https?://#', '', $record->$field);
            }
            if ($record->$field !== $original) {
                $update = true;
            }
        }
        if ($update) {
            $DB->update_record($table, $record);
            $changed++;
        }
    }
}

// Platformid changes invalidate enrol_lti lookup hashes — recompute them.
if ($DB->get_manager()->table_exists('enrol_lti_app_registration')) {
    foreach ($DB->get_records('enrol_lti_app_registration') as $reg) {
        if (empty($reg->platformid)) {
            continue;
        }
        $clienthash = !empty($reg->clientid) ? hash('sha256', $reg->platformid . ':' . $reg->clientid) : null;
        $uniquehash = !empty($reg->uniqueid) ? hash('sha256', $reg->platformid . ':' . $reg->uniqueid) : null;
        if ($reg->platformclienthash !== $clienthash || $reg->platformuniqueidhash !== $uniquehash) {
            $reg->platformclienthash = $clienthash;
            $reg->platformuniqueidhash = $uniquehash;
            $DB->update_record('enrol_lti_app_registration', $reg);
            $changed++;
        }
    }
}

echo $CFG->wwwroot . ": updated {$changed} row(s)\n";

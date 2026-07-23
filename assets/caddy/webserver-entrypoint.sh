#!/bin/bash
# Install local lab CA, then hand off to the Moodle PHP Apache image entrypoint.
set -e
if [[ -f /usr/local/share/ca-certificates/moodle-lti-lab.crt ]]; then
  update-ca-certificates >/dev/null 2>&1 || true
fi
exec /usr/local/bin/moodle-docker-php-entrypoint apache2-foreground
